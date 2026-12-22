=== Form Block Bestätigungs-Mail ===
Contributors: hage
Tags: contact form, form, email, confirmation, autoflight
Requires at least: 6.4
Tested up to: 6.7
Requires PHP: 8.0
Stable tag: 1.1.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Sendet nach dem Absenden eines Form-Block-Formulars eine Bestätigungs-Mail an die im Formular angegebene E-Mail-Adresse.

== Description ==

Das Plugin sendet nach erfolgreich validiertem Absenden eines Form-Block-Formulars eine Bestätigungs-Mail an den Absender. Alle im Formular übermittelten Angaben werden in der Mail aufgeführt. Die reguläre Admin-Benachrichtigung des Formulars bleibt unverändert.

Hinweise:
* Das E-Mail-Feld im Formular muss den Feldnamen `e-mail-adresse` haben (im Formular umbenannt? Auch im Plugin anpassen).
* Bei mehreren Formularen kann die Zustellung über die Formular-ID in der Datei form-block-bestaetigung.php auf ein bestimmtes Formular beschränkt werden.

== Installation ==

1. Plugin als ZIP über „Plugins > Installieren > Plugin hochladen“ installieren, oder den Ordner `form-block-bestaetigung` per FTP nach `wp-content/plugins/` legen.
2. Plugin aktivieren.

== Frequently Asked Questions ==

= Betreff und Mailtext anpassen? =
Betreff und Text stehen in `$subject` und `$message` in form-block-bestaetigung.php.

= Die Mail kommt nicht an? =
Vermutlich versendet der Server selbst keine Mails zuverlässig. Prüfen Sie die Spamordner und richten Sie gegebenenfalls ein SMTP-Plugin ein.

== Changelog ==

= 1.1.0 =
* Alle übermittelten Formularangaben werden in der Bestätigungs-Mail aufgeführt.
* Technische Felder (Honeypot, Token, Meta-Felder) werden ausgeschlossen.
* Plugin-Header vervollständigt (Requires, License URI, Author).

= 1.0.0 =
* Erstveröffentlichung.

== Upgrade Notice ==

= 1.1.0 =
Bestätigungs-Mails enthalten jetzt alle Formularangaben.