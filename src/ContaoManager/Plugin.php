<?php

declare(strict_types=1);

namespace Crew\EventShiftManager\ContaoManager;

use Contao\CoreBundle\ContaoCoreBundle;
use Contao\ManagerPlugin\Bundle\BundlePluginInterface;
use Contao\ManagerPlugin\Bundle\Config\BundleConfig;
use Contao\ManagerPlugin\Bundle\Parser\ParserInterface;
use Crew\EventShiftManager\CrewEventShiftManagerBundle;

class Plugin implements BundlePluginInterface
{
    public function getBundles(ParserInterface $parser): array
    {
        return [
            BundleConfig::create(CrewEventShiftManagerBundle::class)
                ->setLoadAfter([ContaoCoreBundle::class]),
        ];
    }
}
