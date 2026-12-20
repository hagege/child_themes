=== Seitenschutz mit Abmelden ===
Author URI: https://haurand.com/
Plugin URI: https://haurand.com/plugin-shrinking-logo-sticky-header/
Donate link: 
Contributors: @hage
Tags: passwortschutz, seitenschutz, abmelden, login, geschützte seiten
Requires at least: 6.0
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html


Passwortschutz pro Seite mit eigenem Passwort, Anmeldeformular anstelle des Inhalts und Abmelden-Button per Shortcode.

== Description ==

Mit diesem Plugin lassen sich einzelne Seiten (Beitragstyp "Seite") mit einem individuellen Passwort schützen. Das Passwort wird beim Bearbeiten der Seite in der Seitenleiste vergeben. Jede Seite kann ein eigenes Passwort haben.

Solange keine gültige Freischaltung vorliegt, wird anstelle des Seiteninhalts ein Anmeldeformular angezeigt. Nach Eingabe des richtigen Passworts erscheint der Inhalt. Mit dem Shortcode `[seiten_abmelden]` lässt sich ein Abmelden-Button einfügen. Nach dem Abmelden erscheint wieder das Anmeldeformular.

**Funktionen**

* Eigenes Passwort pro Seite, gesetzt in der Box "Seitenschutz" der Seitenbearbeitung
* Das Passwort wird nur als Hash gespeichert, nicht im Klartext
* Mindestlänge des Passworts: 10 Zeichen
* Der Seiteninhalt wird ohne gültige Freischaltung nicht ausgegeben (Block `core/post-content`, Filter `the_content`, Auszüge und REST-API-Ausgabe)
* Funktioniert mit Block-Themes und klassischen Themes. Bei Block-Themes bleiben Header, Navigation und Footer sichtbar, das Formular ersetzt nur den Inhaltsbereich
* Formular mit Option "Passwort anzeigen" und Link "Zur Startseite"
* Fehlermeldung bei falschem Passwort: "Das Passwort war leider fehlerhaft"
* Sperre nach 5 Fehlversuchen pro IP-Adresse und Seite für 10 Minuten
* Die Freischaltung gilt nur für die aktuelle Browsersitzung (Session-Cookie)
* Wird das Passwort einer Seite geändert, werden bestehende Freischaltungen ungültig
* Abmelden-Button per Shortcode `[seiten_abmelden]`, mit Nonce-Prüfung
* Geschützte Seiten werden mit No-Cache-Headern ausgeliefert
* Benutzer, die die Seite bearbeiten dürfen, sehen den Inhalt ohne Passwort

**Wichtige Einschränkungen**

* Dateien in der Mediathek bleiben über ihre direkte URL erreichbar, wenn jemand sie kennt. Das Plugin schützt sie nicht.
* Ziele von Buttons und Links im Inhalt (andere Seiten oder Dateien) sind nicht automatisch geschützt.
* Der Seitentitel wird vom Theme ausgegeben und bleibt sichtbar. Menüeinträge und Suchtreffer sind nicht geschützt.
* Der Schutz gilt nur für den Beitragstyp "Seite", nicht für Beiträge oder andere Inhaltstypen.
* Seiten-Caches und CDNs können die Schranke umgehen. Geschützte Seiten sollten vom Cache ausgenommen werden.
* Die Sperre nach Fehlversuchen nutzt die Adresse `REMOTE_ADDR`. Hinter einem Proxy oder CDN können mehrere Besucher als dieselbe IP erscheinen und sich gegenseitig sperren.

== Installation ==

1. Den Ordner `seitenschutz` mit der Datei `seitenschutz.php` in `/wp-content/plugins/` hochladen oder die ZIP-Datei über "Plugins → Installieren → Plugin hochladen" einspielen.
2. Das Plugin unter "Plugins" aktivieren.
3. Eine Seite bearbeiten, die Box "Seitenschutz" in der Seitenleiste öffnen, ein Passwort mit mindestens 10 Zeichen eintragen und die Seite aktualisieren.
4. Optional: Den Shortcode `[seiten_abmelden]` in einen Shortcode-Block auf der geschützten Seite einfügen.

== Frequently Asked Questions ==

= Wie setze ich ein Passwort für eine Seite? =

Seite bearbeiten, in der Seitenleiste die Box "Seitenschutz" öffnen, unter "Neues Passwort setzen" ein Passwort eintragen und die Seite aktualisieren. Leer lassen behält das bestehende Passwort.

= Wie entferne ich den Schutz? =

In der Box "Seitenschutz" die Option "Schutz entfernen" aktivieren und die Seite aktualisieren.

= Wie füge ich den Abmelden-Button ein? =

Einen Shortcode-Block auf der geschützten Seite einfügen und `[seiten_abmelden]` eintragen. Der Text lässt sich ändern, zum Beispiel `[seiten_abmelden text="Jetzt abmelden"]`. Der Button erscheint nur auf geschützten Seiten und nur bei gültiger Freischaltung.

= Was passiert, wenn ich das Passwort ändere? =

Bereits freigeschaltete Besucher verlieren ihren Zugriff und müssen das neue Passwort eingeben.

= Wie lange bleibt eine Seite freigeschaltet? =

Bis der Browser geschlossen wird oder bis der Besucher auf "Abmelden" klickt.

= Sind Dateien aus der Mediathek geschützt? =

Nein. Sie sind über ihre direkte URL weiter erreichbar. Für vertrauliche Dateien wird ein zusätzlicher Schutz benötigt.

= Kann ich die Farben des Formulars ändern? =

Die Farben (Rosa und Rot) sind im Plugin-Code als CSS festgelegt. Eine Einstellung im Dashboard gibt es nicht.

== Changelog ==

= 1.2.0 =
* Anmeldeformular anstelle des Inhalts, auch für Block-Themes
* Option "Passwort anzeigen", Link "Zur Startseite", Fehlermeldung bei falschem Passwort
* Sperre nach 5 Fehlversuchen pro IP und Seite für 10 Minuten
* Mindestlänge des Passworts: 10 Zeichen

= 1.1.0 =
* Überarbeitung nach Code-Durchsicht

= 1.0.0 =
* Erste Version: Passwortschutz pro Seite, Shortcode `[seiten_abmelden]`

== Upgrade Notice ==

= 1.2.0 =
Neues Anmeldeformular mit Sperre nach Fehlversuchen. Geschützte Seiten nach dem Update einmal testen.