<?php

declare(strict_types=1);

namespace Fom\SetupFixturesCmsHyvaTailwindJit\Model\Theme;

use Fom\SetupFixtures\Model\Store\StoreScope;
use Hyva\CmsTailwindJit\ViewModel\TailwindThemes;

class StoreThemeResolver
{
    public function __construct(
        private readonly TailwindThemes $tailwindThemes,
    ) {
    }

    /**
     * @return string[]
     */
    public function resolve(StoreScope $scope): array
    {
        $storeThemes = $this->tailwindThemes->getStoreIdToTailwindThemeMap();

        if ($scope->mode === StoreScope::MODE_SPECIFIC) {
            $storeThemes = array_intersect_key($storeThemes, array_fill_keys($scope->ids, true));
        }

        $themes = array_values(array_unique($storeThemes));
        sort($themes);

        return $themes;
    }
}
