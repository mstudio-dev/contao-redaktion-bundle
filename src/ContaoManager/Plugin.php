<?php

declare(strict_types=1);

namespace Mstudio\ContaoRedaktion\ContaoManager;

use Contao\CoreBundle\ContaoCoreBundle;
use Contao\ManagerPlugin\Bundle\BundlePluginInterface;
use Contao\ManagerPlugin\Bundle\Config\BundleConfig;
use Contao\ManagerPlugin\Bundle\Parser\ParserInterface;
use Mstudio\ContaoRedaktion\MstudioContaoRedaktionBundle;

final class Plugin implements BundlePluginInterface
{
    public function getBundles(ParserInterface $parser): array
    {
        return [
            BundleConfig::create(MstudioContaoRedaktionBundle::class)
                ->setLoadAfter([ContaoCoreBundle::class]),
        ];
    }
}
