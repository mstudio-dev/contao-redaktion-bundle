<?php

declare(strict_types=1);

namespace Mstudio\ContaoRedaktion\EventListener;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Contao\Message;
use Mstudio\ContaoRedaktion\Text\Leerzeichen;

/**
 * Entfernt beim Speichern im Backend Schreibmaschinen-Altlasten (&nbsp;-Läufe, leere Absätze,
 * Word-Kommentare) aus Editor-Texten und klärt die Redaktion per Hinweis auf.
 *
 * Gedichte (CSS-Klasse oder Template mit „gedicht“ im Namen) bleiben unangetastet.
 */
final class LeerzeichenListener
{
    private const HINWEIS_BASIS = 'Hinweis zum Text: Mehrere Leerzeichen hintereinander bzw. leere Zeilen wurden entfernt. '
        . 'Im Internet bricht der Text je nach Bildschirm (Handy, Tablet, Computer) an anderer Stelle um – '
        . 'mit Leerzeichen gebaute Abstände oder Spalten landen dann mitten in der Zeile. '
        . 'Für einen Abstand einfach einen neuen Absatz beginnen (Eingabetaste), für Aufzählungen die Liste im Editor verwenden.';

    private const HINWEIS_ANLEITUNG = ' Mehr dazu in der Anleitung unter „Keine Abstände mit Leerzeichen“.';

    public function __construct(
        private readonly bool $enabled = true,
        private readonly bool $showHint = true,
        private readonly bool $includeGuideNote = true,
    ) {
    }

    #[AsCallback(table: 'tl_content', target: 'fields.text.save')]
    #[AsCallback(table: 'tl_news', target: 'fields.teaser.save')]
    #[AsCallback(table: 'tl_calendar_events', target: 'fields.teaser.save')]
    public function __invoke(mixed $wert, DataContainer $dc): mixed
    {
        if (!$this->enabled || !\is_string($wert) || '' === $wert) {
            return $wert;
        }

        $datensatz = $dc->getCurrentRecord() ?? [];
        $klassen = (string) ($datensatz['cssID'] ?? '') . ' ' . (string) ($datensatz['customTpl'] ?? '');
        if (false !== stripos($klassen, 'gedicht')) {
            return $wert;
        }

        $neu = Leerzeichen::bereinige($wert);

        if ($this->showHint && $neu !== $wert) {
            $vorher = Leerzeichen::zaehle($wert);
            if ($vorher['laeufe'] > 0 || $vorher['leere_absaetze'] > 0) {
                $meldung = self::HINWEIS_BASIS . ($this->includeGuideNote ? self::HINWEIS_ANLEITUNG : '');
                Message::addInfo($meldung);
            }
        }

        return $neu;
    }
}
