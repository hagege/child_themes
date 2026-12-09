# Ollie Child Theme – Ingenieurbüro Epe

Schlankes Child-Theme für Ollie 1.6.6. Parent-ZIP wurde als Referenz geprüft; Parent-Dateien und altes `ollie-child.zip` wurden nicht übernommen.

## Mapping

| Vorlage | WordPress-Abbildung |
|---|---|
| Startseite | `templates/front-page.html` setzt vier EPE-Patterns zusammen: Hero, Ansprechpartner, Drei Kacheln, Qualifikationen. |
| Über EPE (`ueber.html`, Slug `ueber-epe`) | Seiteninhalt manuell im Editor erstellen. |
| Leistungen (`leistungen.html`, Slug `leistungen`) | Seiteninhalt manuell im Editor erstellen. |
| Referenzen (`referenzen.html`, Slug `referenzen`) | Seiteninhalt manuell im Editor erstellen. |
| Kontakt (`kontakt.html`, Slug `kontakt`) | Seiteninhalt manuell im Editor erstellen; Formular nicht umgesetzt. |
| Impressum (`impressum.html`, Slug `impressum`) | Seiteninhalt manuell im Editor erstellen; Wortlaut und Entwurfshinweise aus dem Entwurf beachten. |
| Datenschutz (`datenschutz.html`, Slug `datenschutz`) | Seiteninhalt manuell im Editor erstellen; Wortlaut und Entwurfshinweis aus dem Entwurf beachten. |
| Gemeinsamer Kopf/Fuß | `parts/header.html`, `parts/footer.html`; Header mit Service-Kontaktlink und Hauptnavigation; Footer ohne FREY-PRINT-Vermerk. |

## Annahmen

- Unterseiten werden als Seiteninhalte bereitgestellt, nicht als Patterns. Nur Startseiten-Sections sind Patterns in der Kategorie **Epe**.
- Die statische Startseite ist „Startseite“ und wird als Homepage festgelegt.
- Hero- und weitere Entwurfsbilder bleiben externe URLs unter `www.ing-epe.de`; Verfügbarkeit, Rechte und externe Datenschutzfolgen sind vom Betreiber zu prüfen.
- Kein Kontaktformular. Kontaktseite enthält Telefon und E-Mail.
- Rechtstexte wurden unverändert aus dem Entwurf übernommen, mitsamt Lücken und Warnhinweisen. Vor Veröffentlichung müssen fehlende aktuelle Texte ergänzt und rechtlich geprüft werden.
- Angelehnt an die Vorlage: Blau/Weiß, Hellblau und technische Rasteroptik. Das technische Raster liegt in Hero und Seitenkopf; Content width 1120px. Kein Orange.
- Die Referenzanleitung bricht im Gestaltungsabschnitt ab; fehlender Text wurde nicht rekonstruiert.

## Installation und manuelle Schritte

1. Ollie 1.6.6 installieren, Child-ZIP über **Design → Themes → Theme hinzufügen → Theme hochladen** installieren und aktivieren.
2. Website-Titel auf „Ingenieurbüro Epe“ setzen.
3. Seiten mit den Slugs `startseite`, `ueber-epe`, `leistungen`, `referenzen`, `kontakt`, `impressum`, `datenschutz` erstellen.
4. Die Inhalte der sechs Unterseiten anhand der Zuordnung oben manuell im WordPress-Editor anlegen und visuell überprüfen. Startseite `startseite` unter **Einstellungen → Lesen** als statische Homepage wählen; Inhalt kommt aus `front-page.html`.
5. Header-Navigation und Links gegen tatsächliche Seiten-URLs im Zielsystem prüfen.

## Theme-Dateien und CSS

- `theme.json` Schema 3 definiert geforderte Palette, Text, Source Sans 3 / IBM Plex Mono mit System-Fallbacks sowie 1120px Inhaltsbreite; keine Fonts eingebettet oder geladen.
- `custom.css` enthält nur begründete Ausnahmen: technisches Raster in Hero/Seitenkopf (Layer/Repeat), Kachel-Hover `translateY(-2px)` `0.16s` (inkl. Reduced-Motion) und weiße Links in dunklen Kopf-/Fußbereichen für ausreichenden Kontrast. Native Theme-Styles decken diese Aspekte nicht vollständig/robust ab.
- Keine Datenbank- oder Editoränderungen durchgeführt.

## Prüfung und offene Punkte

- ZIP-Integrität, JSON und Block-Kommentar-Balance sind separat zu prüfen. Kontrastwerte siehe Ausführungsbericht.
- PHP/WordPress-Block-Parser war in der Arbeitsumgebung nicht verfügbar: echte WordPress-Editor-Validierung („unexpected or invalid content“), Frontend-Rendering, responsive/Keyboard-Prüfung und visueller Soll-Ist-Vergleich sind nicht erfolgt.
- Externe Bilder, Navigation, Slugs und Rechtstexte im Zielsystem prüfen. Keine Website installiert, aktiviert oder veröffentlicht; keine Live-Änderung.
