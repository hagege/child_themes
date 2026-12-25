=== Form Block Bestätigungs-Mail ===
Contributors: hage
Tags: contact form, form, email, confirmation
Requires at least: 6.7
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.4.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Sendet Absendern eines Form-Block-Formulars auf Wunsch eine Kopie ihrer Angaben per E-Mail.

== Description ==

Absender entscheiden über eine Checkbox im Formular, ob sie eine Bestätigungs-Mail mit ihren Angaben erhalten. Die Admin-Benachrichtigung bleibt unverändert.

Unter „Einstellungen > Allgemein“ lässt sich der Versand für alle Formulare abschalten. Die Checkbox bleibt dabei im Formular sichtbar.

Voraussetzungen im Formular:

* Ein E-Mail-Feld mit dem Feldnamen `e-mail-adresse`.
* Eine optionale, nicht vorausgewählte Checkbox mit der Beschriftung „Kopie anfordern“ (Feldname `kopie-anfordern`).

Schutzmaßnahmen:

* Höchstens 3 Mails je Empfängeradresse und 50 insgesamt pro Stunde.
* Feldwerte werden bereinigt und gekürzt, Links mit http://, https://, ftp:// oder www. entfernt.
* Technische Felder und Passwortfelder werden nicht mitgeschickt.

Die Schutzmaßnahmen ersetzen keinen Spam-Schutz. Domains ohne www. werden nicht entfernt, und gleichzeitige Anfragen können die Limits überschreiten.

== Installation ==

1. Plugin installieren und aktivieren.
2. Im Formular die Checkbox „Kopie anfordern“ einfügen.
3. Unter „Einstellungen > Allgemein“ die Option „Bestätigungs-Mail“ prüfen.

== Changelog ==

= 1.4.0 =
* Neu: Absender fordern die Kopie über eine Checkbox an.
* Entfernt: Schalter je Formular in der Editor-Seitenleiste.

= 1.3.0 =
* Schalter je Formular im Block-Editor.

= 1.2.0 =
* Allgemeiner Schalter, Versandlimits und weitere Schutzmaßnahmen.

= 1.1.0 =
* Formularangaben in der Bestätigungs-Mail.

= 1.0.0 =
* Erstveröffentlichung.

== Upgrade Notice ==

= 1.4.0 =
Bestätigungen werden nur noch verschickt, wenn das Formular die Checkbox „Kopie anfordern“ enthält und diese angehakt ist.