<?php

declare(strict_types=1);

namespace Mstudio\ContaoRedaktion\EventListener;

use Contao\BackendUser;
use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\SecurityBundle\Security;
use Throwable;

/**
 * Zeigt persönliche Backend-Favoriten (tl_favorites) als Kacheln auf der Contao-Startseite an.
 *
 * Nutzt den Hook `getSystemMessages` statt eines Template-Overrides von `be_welcome.html5`,
 * sodass das Dashboard sowohl unter Contao 5.7 als auch unter Contao 6.x (Twig-Backend) stabil läuft.
 */
#[AsHook('getSystemMessages')]
final class BackendFavoritesListener
{
    private const ICON_MAP = [
        'article' => 'home',
        'page' => 'home',
        'tpl_editor' => 'code',
        'news' => 'news',
        'newsletter' => 'news',
        'faq' => 'news',
        'calendar' => 'calendar',
        'files' => 'download',
        'tl_files' => 'download',
        'download' => 'download',
        'downloads' => 'download',
        'form' => 'form',
        'comments' => 'mail',
        'opt_in' => 'mail',
        'user' => 'user',
        'user_group' => 'user',
        'member' => 'user',
        'member_group' => 'user',
        'login' => 'user',
        'security' => 'user',
        'themes' => 'layout',
        'page_layout' => 'layout',
        'image_sizes' => 'image',
        'style_sheets' => 'code',
        'settings' => 'settings',
        'maintenance' => 'settings',
        'log' => 'settings',
        'undo' => 'settings',
        'crawl' => 'settings',
    ];

    public function __construct(
        private readonly Connection $connection,
        private readonly Security $security,
        private readonly bool $enabled = true,
    ) {
    }

    public function __invoke(): string
    {
        if (!$this->enabled) {
            return '';
        }

        $user = $this->security->getUser();
        if (!$user instanceof BackendUser || !$user->id) {
            return '';
        }

        try {
            $rows = $this->connection->fetchAllAssociative(
                "SELECT title, url FROM tl_favorites WHERE user = :user AND url != '' ORDER BY sorting",
                ['user' => (int) $user->id]
            );
        } catch (Throwable) {
            return '';
        }

        $tiles = [];
        foreach ($rows as $row) {
            $url = (string) ($row['url'] ?? '');
            if (!preg_match('/do=([a-zA-Z0-9_]+)/', $url, $matches)) {
                continue;
            }

            $module = $matches[1];
            $label = trim((string) ($row['title'] ?? '')) ?: $module;
            $href = '/' . ltrim($url, '/');

            $tiles[] = [
                'label' => $label,
                'icon' => $this->resolveIcon($module),
                'href' => $href,
            ];
        }

        if ([] === $tiles) {
            return '';
        }

        $itemsHtml = '';
        foreach ($tiles as $tile) {
            $href = htmlspecialchars($tile['href'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $label = htmlspecialchars($tile['label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $svg = $this->renderIcon($tile['icon']);

            $itemsHtml .= sprintf(
                '<a href="%s" class="ms-dashboard-tile"><span class="ms-tile-icon" aria-hidden="true">%s</span><span class="ms-tile-label">%s</span></a>',
                $href,
                $svg,
                $label
            );
        }

        return '<link rel="stylesheet" href="/bundles/mstudiocontaoredaktion/css/dashboard.css">'
            . '<div class="ms-favorites-section">'
            . '<h3 class="ms-favorites-heading">Schnellzugriff (Favoriten)</h3>'
            . '<div class="ms-dashboard-tiles">' . $itemsHtml . '</div>'
            . '</div>';
    }

    private function resolveIcon(string $module): string
    {
        if (isset(self::ICON_MAP[$module])) {
            return self::ICON_MAP[$module];
        }

        $lower = strtolower($module);

        return match (true) {
            (bool) preg_match('/(content|article|page|text|element)/', $lower) => 'home',
            (bool) preg_match('/(news|blog|post|feed|rss)/', $lower) => 'news',
            (bool) preg_match('/(calendar|event|appointment|booking)/', $lower) => 'calendar',
            (bool) preg_match('/(file|media|download|upload|document|asset)/', $lower) => 'download',
            (bool) preg_match('/(form|survey|poll|contact|submission)/', $lower) => 'form',
            (bool) preg_match('/(user|member|profile|account|group|role)/', $lower) => 'user',
            (bool) preg_match('/(mail|email|message|newsletter|notification|comment)/', $lower) => 'mail',
            (bool) preg_match('/(theme|layout|template|design|style|css)/', $lower) => 'layout',
            (bool) preg_match('/(image|picture|photo|gallery|album)/', $lower) => 'image',
            (bool) preg_match('/(code|script|module|extension|plugin|bundle)/', $lower) => 'code',
            (bool) preg_match('/(setting|config|system|maintenance|log|security|crawl)/', $lower) => 'settings',
            default => 'dashboard',
        };
    }

    private function renderIcon(string $name): string
    {
        $paths = match ($name) {
            'home' => '<path d="M3 10.5L12 3l9 7.5"/><path d="M5 9.5V20h14V9.5"/>',
            'news' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h10M7 12h10M7 16h6"/>',
            'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
            'download' => '<path d="M12 3v12m0 0l-4-4m4 4l4-4"/><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/>',
            'form' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
            'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 20c0-3.5 3.6-6 8-6s8 2.5 8 6"/>',
            'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
            'layout' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 9v11"/>',
            'image' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9.5" r="1.5"/><path d="M21 16l-5-5-6 6-3-3-4 4"/>',
            'code' => '<path d="M8 8l-4 4 4 4M16 8l4 4-4 4M14 5l-4 14"/>',
            'settings' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3m0 14v3M4.9 4.9l2.1 2.1m10 10l2.1 2.1M2 12h3m14 0h3M4.9 19.1l2.1-2.1m10-10l2.1-2.1"/>',
            default => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        };

        return '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">' . $paths . '</svg>';
    }
}
