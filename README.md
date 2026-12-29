# MSTUDiO Contao Redaktion Bundle

Gebündeltes Redaktions-Kit für **Contao 5.7 LTS und Contao 6.x** (`^5.6 || ^6.0`) – ersetzt die einzelnen Kleinst-Repos `contao-dashboard`, `contao-youtube-compliant`, `contao-news-notification` und die kopierten `Leerzeichen`-Vorlagen durch **ein** zentral wartbares Paket.

## Enthaltene Bausteine

1. **Backend-Favoriten-Kacheln** (`BackendFavoritesListener`)
   - Zeigt persönliche Contao-Favoriten (`tl_favorites`) als Kacheln auf der Backend-Startseite.
   - Nutzt den `getSystemMessages`-Hook statt eines `be_welcome.html5`-Overrides → zukunftssicher für **Contao 6.1** (Twig-Backend), inkl. Dark-Mode-Unterstützung und Inline-SVGs.
2. **Automatische Textbereinigung („Das Web ist nicht aus Papier“)** (`LeerzeichenListener`)
   - Entfernt beim Speichern (`tl_content.text`, `tl_news.teaser`, `tl_calendar_events.teaser`) mehrfache Leerzeichen (`&nbsp;`), leere Absätze und Word-Kommentare.
   - Zeigt der Redaktion bei echten Schreibmaschinen-Fehlern einen verständlichen Hinweis (`Message::addInfo`). Gedichte (`gedicht` in CSS-Klasse/Template) bleiben unangetastet.
3. **DSGVO-YouTube-Overlay** (`contao/templates/content_element/youtube.html.twig`)
   - Blockiert YouTube-Iframes über das inerte HTML5-`<template>`-Element bis zur aktiven Zustimmung (ohne Cookies vor Klick, CSP-freundlich, Widerruf per `[data-yt-revoke]`).
   - Assets werden direkt über das Bundle ausgeliefert (`bundles/mstudiocontaoredaktion/...`) – kein manuelles Kopieren mehr nötig.
4. **News-Benachrichtigung zum Korrekturlesen** (`NewsNotificationListener`)
   - Standardmäßig **aus** (`enabled: false`), pro Kunde in wenigen Zeilen aktivierbar.
   - Schickt bei News-Speicherungen durch Kunden-Redakteure eine E-Mail mit Domain im Betreff, Status (veröffentlicht/Entwurf) und **Direktlinks ins Backend** (Inhaltselemente + Teaser).
   - Eigene Korrekturen (`ignore_users`, Standard `mschnagl`, `m.engl`, `englm`) lösen keine Mail aus.

## Installation

Per VCS-Repository in `composer.json`:

```json
"repositories": [
    {
        "type": "vcs",
        "url": "https://github.com/mstudio-dev/contao-redaktion-bundle"
    }
]
```

```bash
composer require mstudio/contao-redaktion-bundle
php vendor/bin/contao-console cache:clear
```

## Konfiguration

Alle Bausteine lassen sich in `config/config.yaml` einzeln steuern:

```yaml
mstudio_contao_redaktion:
  dashboard_tiles: true           # Favoriten-Kacheln im Backend
  clean_whitespace: true          # Automatische Leerzeichen-/Word-Bereinigung
  whitespace_hint: true           # Backend-Hinweis nach Bereinigung
  whitespace_guide_note: true     # Verweis auf Redaktionsanleitung im Hinweis
  youtube_consent: true           # DSGVO-YouTube-Overlay
  youtube_privacy_url: '/datenschutz'

  news_notification:
    enabled: false                # pro Kunde auf true setzen
    recipient: 'mail@mstudio.de'  # mehrere kommagetrennt möglich
    sender: ''                    # leer = no-reply@<domain>
    require_teaser: true
    ignore_users: ['mschnagl', 'm.engl', 'englm']
```

## Lizenz

MIT – © Markus Schnagl, [mstudio.de](https://mstudio.de)
