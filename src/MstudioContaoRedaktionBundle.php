<?php

declare(strict_types=1);

namespace Mstudio\ContaoRedaktion;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class MstudioContaoRedaktionBundle extends AbstractBundle
{
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->booleanNode('dashboard_tiles')
                    ->defaultTrue()
                    ->info('Zeigt Backend-Favoriten als Kacheln auf der Contao-Startseite an.')
                ->end()
                ->booleanNode('clean_whitespace')
                    ->defaultTrue()
                    ->info('Entfernt beim Speichern Mehrfach-Leerzeichen (&nbsp;), leere Absätze und Word-Kommentare.')
                ->end()
                ->booleanNode('whitespace_hint')
                    ->defaultTrue()
                    ->info('Zeigt nach automatischer Bereinigung einen Hinweis im Backend an.')
                ->end()
                ->booleanNode('whitespace_guide_note')
                    ->defaultTrue()
                    ->info('Hängt den Verweis auf die Redaktionsanleitung an den Hinweis an.')
                ->end()
                ->booleanNode('youtube_consent')
                    ->defaultTrue()
                    ->info('Schaltet das DSGVO-Overlay für YouTube-Inhaltselemente aktiv.')
                ->end()
                ->scalarNode('youtube_privacy_url')
                    ->defaultValue('/datenschutz')
                    ->cannotBeEmpty()
                    ->info('Standard-Link zur Datenschutzerklärung im YouTube-Overlay.')
                ->end()
            ->end();
    }

    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $configs = $builder->getExtensionConfig($this->extensionAlias);
        $youtubeConsent = true;
        $privacyUrl = '/datenschutz';

        foreach ($configs as $cfg) {
            if (array_key_exists('youtube_consent', $cfg)) {
                $youtubeConsent = (bool) $cfg['youtube_consent'];
            }
            if (isset($cfg['youtube_privacy_url']) && is_string($cfg['youtube_privacy_url']) && '' !== trim($cfg['youtube_privacy_url'])) {
                $privacyUrl = trim($cfg['youtube_privacy_url']);
            }
        }

        if ($builder->hasExtension('twig')) {
            $container->extension('twig', [
                'globals' => [
                    'mstudio_redaktion' => [
                        'youtube_consent' => $youtubeConsent,
                        'youtube_privacy_url' => $privacyUrl,
                    ],
                ],
            ]);
        }
    }

    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->parameters()
            ->set('mstudio_contao_redaktion.dashboard_tiles', $config['dashboard_tiles'])
            ->set('mstudio_contao_redaktion.clean_whitespace', $config['clean_whitespace'])
            ->set('mstudio_contao_redaktion.whitespace_hint', $config['whitespace_hint'])
            ->set('mstudio_contao_redaktion.whitespace_guide_note', $config['whitespace_guide_note']);

        $container->import('../config/services.yaml');
    }
}
