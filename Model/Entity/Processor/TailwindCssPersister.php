<?php

declare(strict_types=1);

namespace Fom\SetupFixturesCmsHyvaTailwindJit\Model\Entity\Processor;

use Fom\SetupFixtures\Model\Entity\DataProcessorInterface;
use Fom\SetupFixtures\Model\Entity\InstallerContext;
use Hyva\CmsTailwindJit\Model\CmsEntityTailwindCssRepository;
use Hyva\CmsTailwindJit\Model\ScopedCssNormalizer;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

class TailwindCssPersister implements DataProcessorInterface
{
    private const STYLES_FIELD = 'tailwindcss';

    public function __construct(
        private readonly CmsEntityTailwindCssRepository $cmsEntityTailwindCssRepository,
        private readonly ScopedCssNormalizer $scopedCssNormalizer,
        private readonly LoggerInterface $logger,
        private readonly string $table,
        private readonly string $scopeType,
    ) {
    }

    /**
     * @param array<string, mixed> $fixtureData
     * @param array<string, mixed> $entityData
     *
     * @return array<string, mixed>
     */
    public function processBeforeSave(
        string $entityType,
        array $fixtureData,
        array $entityData,
        ?int $entityId,
        InstallerContext $context
    ): array {
        return $entityData;
    }

    /**
     * @param array<string, mixed> $fixtureData
     */
    public function processAfterSave(
        string $entityType,
        array $fixtureData,
        int $entityId,
        InstallerContext $context
    ): void {
        if (!array_key_exists(self::STYLES_FIELD, $fixtureData)) {
            return;
        }

        $styles = $fixtureData[self::STYLES_FIELD];

        if (!is_array($styles)) {
            throw new LocalizedException(__('The resolved "tailwindcss" value must be an array.'));
        }

        $css = $styles['css'] ?? null;
        $themes = $styles['themes'] ?? null;

        if (!is_string($css) || !is_array($themes)) {
            throw new LocalizedException(__('The resolved "tailwindcss" value is invalid.'));
        }

        foreach ($themes as $theme) {
            if (!is_string($theme) || $theme === '') {
                throw new LocalizedException(__('The resolved Tailwind CSS theme must be a non-empty string.'));
            }
        }

        if (trim($css) === '') {
            $this->cmsEntityTailwindCssRepository->saveStyles($this->table, $entityId, []);

            return;
        }

        $normalized = $this->scopedCssNormalizer->normalize($css, $this->scopeType, $entityId);

        $this->cmsEntityTailwindCssRepository->saveStyles(
            $this->table,
            $entityId,
            array_fill_keys($themes, $normalized)
        );

        if ($themes === []) {
            $this->logger->notice(
                sprintf(
                    '[setup-fixtures] %s %s: Tailwind CSS deferred, no Hyva theme is assigned to the fixture store scope',
                    $entityType,
                    $context->entityKey
                )
            );
        }
    }
}
