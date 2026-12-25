=== Form Block Bestätigungs-Mail ===
Contributors: hage
Tags: contact form, form, email, confirmation
Requires at least: 6.7
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.3.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Sendet nach dem Absenden eines Form-Block-Formulars eine Bestätigungs-Mail an die im Formular angegebene E-Mail-Adresse.

== Description ==

Das Plugin sendet nach erfolgreich validiertem Absenden eines Form-Block-Formulars eine Bestätigungs-Mail an den Absender. Die Mail führt die übermittelten Formularangaben auf. Die reguläre Admin-Benachrichtigung des Formulars bleibt unverändert.

Die Bestätigungs-Mail lässt sich unter „Einstellungen > Allgemein“ ein- oder ausschalten. Sie ist standardmäßig eingeschaltet. 
Zusätzlich hat jedes Formular im Block-Editor den Schalter „Bestätigungs-Mail senden“. Die Mail wird nur versendet, wenn beide Schalter eingeschaltet sind.

Schutzmaßnahmen:

* Höchstens 3 Bestätigungs-Mails je Empfängeradresse und 50 insgesamt pro Stunde. Das Zeitfenster wechselt zur vollen Stunde.
* Feldwerte werden bereinigt und auf 1000 Zeichen gekürzt, Vorname und Name in der Anrede auf 100 Zeichen.
* Links, die mit http://, https://, ftp:// oder www. beginnen, werden aus den Feldbezeichnungen und Feldwerten entfernt.
* Technische Felder (Honeypot, Token, Meta-Felder) und Felder, deren Name „passwor“ oder „kennwort“ enthält, werden nicht mitgeschickt.

Hinweise:

* Das E-Mail-Feld im Formular muss den Feldnamen `e-mail-adresse` haben. Bei Umbenennung im Formular auch im Plugin anpassen. Die Adresse selbst wird nicht in der Liste der Angaben wiederholt.
* Bei mehreren Formularen kann der Versand über die Formular-ID in der Datei form-block-bestaetigung.php auf ein bestimmtes Formular beschränkt werden.
* Die Schutzmaßnahmen verringern das Missbrauchsrisiko, ersetzen aber keinen Spam-Schutz für das Formular. Domains ohne www. werden nicht entfernt, und gleichzeitige Anfragen können die Versandlimits überschreiten.
* Prüfen Sie, ob Ihre Formulare sensible Daten abfragen (z. B. Bankverbindung oder Gesundheitsdaten). Diese werden sonst per E-Mail verschickt.

== Installation ==

1. Plugin als ZIP über „Plugins > Installieren > Plugin hochladen“ installieren, oder den Ordner `form-block-bestaetigung` per FTP nach `wp-content/plugins/` legen.
2. Plugin aktivieren.
3. Unter „Einstellungen > Allgemein“ prüfen, ob die Option „Bestätigungs-Mail“ wie gewünscht gesetzt ist.

== Frequently Asked Questions ==

= Wie schalte ich die Bestätigungs-Mail aus? =

Unter „Einstellungen > Allgemein“ den Haken bei „Bestätigungs-Mail“ entfernen und speichern. Die Admin-Benachrichtigung wird weiterhin versendet.

= Betreff und Mailtext anpassen? =

Beides steht in der Funktion `fbb_send_confirmation()` in form-block-bestaetigung.php: der Text in `$message`, der Betreff im Aufruf von `wp_mail()`.

= Kann ich die Versandlimits ändern? =

Ja, über die Konstanten `FBB_LIMIT_RECIPIENT` und `FBB_LIMIT_TOTAL` in form-block-bestaetigung.php.

= Die Mail kommt nicht an? =

Prüfen Sie zuerst, ob die Option eingeschaltet ist und ob ein Versandlimit erreicht wurde. Schauen Sie außerdem in den Spamordner. Versendet der Server Mails nicht zuverlässig, richten Sie gegebenenfalls ein SMTP-Plugin ein.

== Changelog ==

= 1.3.0 =

* Neu: Schalter je Formular im Block-Editor.
* Geändert: Benötigt Form Block und mindestens WordPress 6.7.

= 1.2.0 =

* Neu: Schalter unter „Einstellungen > Allgemein“ und Link „Einstellungen“ in der Plugin-Liste.
* Sicherheit: Versandlimits, Längenbegrenzung und Entfernen von Links.
* Sicherheit: Passwortfelder werden nicht mitgeschickt.
* Fehlerbehebung: Unerwartete Datentypen werden abgefangen.
* Fehlerbehebung: Sonderzeichen im Website-Namen werden korrekt dargestellt.

= 1.1.0 =

* Alle übermittelten Formularangaben werden in der Bestätigungs-Mail aufgeführt.
* Technische Felder (Honeypot, Token, Meta-Felder) werden ausgeschlossen.
* Plugin-Header vervollständigt (Requires, License URI, Author).

= 1.0.0 =

* Erstveröffentlichung.

== Upgrade Notice ==

= 1.2.0 =

Bestätigungs-Mail abschaltbar und besser gegen Missbrauch geschützt. Neu sind Versandlimits und das Entfernen von Links.