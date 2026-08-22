<?php

declare(strict_types=1);

namespace Fom\SetupFixturesCmsHyvaTailwindJit\Model\Fixture\Step;

use Fom\SetupFixtures\Model\Fixture\FixtureDraft;
use Fom\SetupFixtures\Model\Fixture\LoadStepInterface;
use Fom\SetupFixtures\Model\Fixture\Reader\RawReaderInterface;
use Fom\SetupFixtures\Model\Store\StoreScope;
use Fom\SetupFixturesCmsHyvaTailwindJit\Model\Theme\StoreThemeResolver;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Filesystem\Driver\File as Filesystem;
use Magento\Framework\Filesystem\Io\File;
use Magento\Framework\Setup\SampleData\FixtureManager;

class TailwindCssFileStep implements LoadStepInterface
{
    private const STYLES_FIELD = 'tailwindcss';

    private const STYLES_FILE_KEY = 'tailwindcss_file';

    private const STYLES_FILE_EXTENSION = '.css';

    public function __construct(
        private readonly RawReaderInterface $rawReader,
        private readonly File $file,
        private readonly FixtureManager $fixtureManager,
        private readonly Filesystem $filesystem,
        private readonly StoreThemeResolver $storeThemeResolver,
    ) {
    }

    /**
     * @throws FileSystemException
     * @throws LocalizedException
     */
    public function apply(FixtureDraft $draft): void
    {
        if (!$draft->hasField(self::STYLES_FIELD)) {
            return;
        }

        $stylesFileId = $this->resolveStylesFileId($draft);

        if ($this->filesystem->isExists($this->fixtureManager->getFixture($stylesFileId))) {
            $draft->setDataValue(self::STYLES_FIELD, $this->rawReader->read($stylesFileId));
        } elseif (array_key_exists(self::STYLES_FILE_KEY, $draft->getData())) {
            throw new LocalizedException(__('Tailwind CSS fixture "%1" does not exist.', $stylesFileId));
        }

        $data = $draft->getData();

        if (!array_key_exists(self::STYLES_FIELD, $data)) {
            return;
        }

        $css = $data[self::STYLES_FIELD];

        if (!is_string($css)) {
            throw new LocalizedException(__('The "tailwindcss" value must be a string.'));
        }

        $scope = $draft->getAttributes()[StoreScope::ATTRIBUTE] ?? null;

        if (!$scope instanceof StoreScope) {
            throw new LocalizedException(__('The store scope is required to resolve Tailwind CSS themes.'));
        }

        $draft->setDataValue(
            self::STYLES_FIELD,
            [
                'css' => $css,
                'themes' => $this->storeThemeResolver->resolve($scope),
            ]
        );
    }

    private function resolveStylesFileId(FixtureDraft $draft): string
    {
        ['dirname' => $dirname, 'filename' => $filename] = $this->file->getPathInfo($draft->fileId);
        $data = $draft->getData();

        if (!array_key_exists(self::STYLES_FILE_KEY, $data)) {
            return $dirname . '/' . $filename . self::STYLES_FILE_EXTENSION;
        }

        $stylesFile = $data[self::STYLES_FILE_KEY];

        if (!is_string($stylesFile) || trim($stylesFile) === '') {
            throw new LocalizedException(__('The "tailwindcss_file" value must be a non-empty string.'));
        }

        return $dirname . '/' . $stylesFile;
    }
}
