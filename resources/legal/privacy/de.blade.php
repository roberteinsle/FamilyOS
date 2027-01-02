@if ($v['privacy_intro'])
{!! $v['privacy_intro'] !!}

@endif
## Verantwortlicher

{!! $v['name'] !!}\
{!! $v['address'] !!}

- E-Mail: {!! $v['email_link'] !!}
@if ($v['phone_link'])
- Telefon: {!! $v['phone_link'] !!}
@endif
@if ($v['dpo'])

## Datenschutzbeauftragte(r)

{!! $v['dpo'] !!}
@endif

## Das Wichtigste in Kürze

{!! $app !!} ist eine Familien-App: Familien verteilen darin Aufgaben und behalten den Überblick. Wir verarbeiten nur die Daten, die dafür nötig sind. Es gibt kein Tracking, keine Werbung, keine Analyse-Tools und keine Weitergabe zu Werbezwecken. Schriften und Skripte liefert die App selbst aus, nicht Dritte. Die Inhalte einer Familie sehen nur ihre Mitglieder.

## Hosting und Server-Logs

@if ($v['hosting_provider'])
Die App läuft auf Servern von:\
{!! $v['hosting_provider'] !!}

Mit dem Anbieter besteht ein Vertrag zur Auftragsverarbeitung (Art. 28 DSGVO).
@else
Die App läuft auf Servern, die der Betreiber selbst verwaltet.
@endif

Bei jedem Aufruf speichert der Server kurzzeitig IP-Adresse, Datum und Uhrzeit, aufgerufene Adresse, Statuscode und die Kennung des Browsers. Wir brauchen diese Daten, um Angriffe zu erkennen und Fehler zu beheben (Art. 6 Abs. 1 lit. f DSGVO). Die Logs werden nach {{ $v['log_retention_days'] }} Tagen gelöscht.
@if ($v['cdn_provider'])

## Vorgeschalteter Dienst

Alle Anfragen laufen über:\
{!! $v['cdn_provider'] !!}

Der Dienst schützt die App vor Angriffen und Überlastung und sieht dafür jede Anfrage einschließlich deiner IP-Adresse (Art. 6 Abs. 1 lit. f DSGVO). Sitzt der Anbieter außerhalb der EU, erfolgt die Übermittlung auf Grundlage eines Angemessenheitsbeschlusses (z. B. EU-US Data Privacy Framework) oder von Standardvertragsklauseln.
@endif

## Cookies und Speicher auf deinem Gerät

Die App setzt nur technisch notwendige Cookies: ein Sitzungs-Cookie, das dich angemeldet hält, und ein Cookie zum Schutz vor gefälschten Anfragen (§ 25 Abs. 2 Nr. 2 TDDDG). Damit die App auch offline funktioniert, speichert dein Browser die zuletzt geöffneten Seiten und noch nicht gesendete Änderungen auf deinem Gerät. Beim Abmelden wird dieser Speicher geleert.@if ($webPush) Schaltest du Push-Benachrichtigungen ein oder aus, merkt sich dein Browser außerdem diese Auswahl für das Gerät; sie bleibt nach dem Abmelden erhalten, damit du nicht erneut gefragt wirst.@endif

@if ($accessRequests)
## Anfrage nach einer Einladung

Wenn du eine Einladung anfragst, speichern wir Vorname, Nachname, E-Mail-Adresse, deine Antwort auf die Frage, woher du uns kennst, die Sprache und, wenn du sie angibst, deine Telefonnummer. Die Telefonnummer ist freiwillig. Danach bestätigst du deine E-Mail-Adresse über einen Link; erst dann erfahren wir von der Anfrage und schicken dir eine Eingangsbestätigung. Wir nutzen diese Angaben nur, um über die Anfrage zu entscheiden und dir die Einladung zu schicken (Art. 6 Abs. 1 lit. b DSGVO). Sehen kann sie nur, wer diese Instanz verwaltet.

@endif
## Konto und Anmeldung

Für dein Konto speichern wir deine E-Mail-Adresse, deine Sprache, den Zeitpunkt deiner letzten Anmeldung und, wenn du dich selbst registriert hast, wann du das Mindestalter bestätigt hast. Nach deinem Geburtsdatum fragen wir nicht. Die Anmeldung funktioniert ohne Passwort:

- **Anmeldelink per E-Mail:** Der Link gilt 15 Minuten und nur einmal. Wir speichern nur einen nicht umkehrbaren Hash davon.
- **Passkey:** Wir speichern nur den öffentlichen Schlüssel und den Namen des Passkeys. Fingerabdruck, Gesichtserkennung oder PIN verlassen dein Gerät nie.
- **App auf dem Handy:** Wir speichern den Namen des Geräts, wann die App zuletzt benutzt wurde und eine Prüfsumme des Anmeldeschlüssels. Die Anmeldung endet nach {{ $appDays }} Tagen ohne Nutzung oder sobald du dich abmeldest. Der Schlüssel selbst liegt nur auf deinem Gerät.

Rechtsgrundlage ist die Bereitstellung der App (Art. 6 Abs. 1 lit. b DSGVO).

## Familie und Inhalte

Wir speichern den Namen eurer Familie, Namen und Rollen der Mitglieder (Eltern oder Kind), Einladungen mit der E-Mail-Adresse der eingeladenen Person und alles, was ihr in der App eintragt, zum Beispiel Aufgaben mit Notizen, Fälligkeit, Zuständigen und Unteraufgaben. Fotos, die ihr an Aufgaben hängt oder als Profilbild hochladet, werden beim Hochladen neu gespeichert: Metadaten wie Kamera und Aufnahmeort werden dabei entfernt. Fotos liegen nicht öffentlich und sind nur für eure Familie abrufbar (Art. 6 Abs. 1 lit. b DSGVO).

## Rezepte einlesen und KI

Wenn du ein Rezept aus einem Link einliest, ruft unser Server diese Seite auf; deren Betreiber sieht die Adresse unseres Servers, nicht deine. KI wird nur genutzt, wenn ein Elternteil den eigenen Schlüssel der Familie für einen KI-Anbieter hinterlegt, den er auswählt (USA; zur Wahl: {{ $aiProviders }}). Der Text, das Foto oder der Seiteninhalt, der gelesen werden soll, geht dann im Rahmen des eigenen Vertrags der Familie an diesen Anbieter; Namen, Konten und andere Familiendaten werden nicht gesendet.@if ($openRouter) Bei OpenRouter geht er weiter an den Betreiber des genutzten KI-Modells.@endif Hat ein Rezept kein Bild, kann der Anbieter aus Titel und Zutaten eines erzeugen; es ist als KI-Bild gekennzeichnet. Den Schlüssel speichern wir verschlüsselt, zum Einlesen gesendete Fotos bewahren wir nicht auf. Eingelesene Rezepte, die niemand speichert, werden nach {{ $importDays }} Tagen gelöscht. Die iPhone-App fragt dich vorher, ob der genannte Anbieter lesen darf, was du teilst; deine Antwort speichern wir mit deinem Konto, ändern kannst du sie jederzeit in der App. Ohne Schlüssel gehen keine Daten an einen KI-Anbieter (Art. 6 Abs. 1 lit. b DSGVO). Bitte lies keine Fotos oder Texte ein, die personenbezogene Daten anderer enthalten.

## Kinder

Eltern legen ihre Kinder in der Familie an und sind für deren Daten verantwortlich. Kinder unter 16 Jahren bekommen ein eigenes Konto nur mit Einwilligung der Eltern: Ein Elternteil lädt sie ein und bestätigt dabei die Einwilligung, den Zeitpunkt speichern wir. Alle anderen bestätigen beim Anlegen des Kontos, mindestens {{ $minimumAge }} Jahre alt zu sein.
@if ($webPush || $appPush)

## Push-Benachrichtigungen
@if ($webPush)

Wenn du Push-Benachrichtigungen einschaltest, speichern wir die Adresse, die dein Browser dafür vergibt, und die zugehörigen Schlüssel. Benachrichtigungen laufen über den Push-Dienst des Browser-Herstellers (z. B. Apple, Google, Mozilla oder Microsoft). Der Inhalt ist verschlüsselt; der Dienst sieht nur, dass eine Nachricht zugestellt wird. Grundlage ist deine Einwilligung (Art. 6 Abs. 1 lit. a DSGVO), die du jederzeit in der App oder im Browser widerrufen kannst.
@endif
@if ($appPush)

Wenn du in der iPhone-App Mitteilungen erlaubst, speichern wir die Kennung, die Apple der App auf deinem iPhone dafür gibt. Mitteilungen laufen über den Push-Dienst von Apple. Übertragen werden sie verschlüsselt, Apple kann ihren Inhalt technisch aber lesen, zum Beispiel den Titel einer Aufgabe oder eines Rezepts. Wir löschen die Kennung, wenn du dich in der App abmeldest. Grundlage ist deine Einwilligung (Art. 6 Abs. 1 lit. a DSGVO), die du jederzeit in den Einstellungen deines iPhones widerrufen kannst.
@endif
@endif

## E-Mails

@if ($v['mail_provider'])
Anmeldelinks, Einladungen und Benachrichtigungen versenden wir über:\
{!! $v['mail_provider'] !!}

Der Anbieter erhält die Empfängeradresse und den Inhalt der E-Mail und verarbeitet sie in unserem Auftrag (Art. 28 DSGVO).
@else
Anmeldelinks, Einladungen und Benachrichtigungen versenden wir über den Mailserver des Betreibers. Dabei werden Empfängeradresse und Inhalt der E-Mail übertragen.
@endif

Eltern können für ihre Familie optional ein eigenes E-Mail-Konto hinterlegen. Benachrichtigungen, die Mitglieder per E-Mail bekommen möchten, laufen dann über den Anbieter dieser Familie. Das Passwort dafür speichern wir verschlüsselt. Jedes Mitglied wählt selbst, ob es per Push, per E-Mail oder gar nicht benachrichtigt wird.

## Speicherdauer

- Konto- und Familiendaten: bis ihr sie in der App löscht. Eine gelöschte Familie wird nach {{ $graceDays }} Tagen endgültig entfernt, einschließlich aller Fotos.
- Anmeldelinks: 15 Minuten gültig, danach automatisch samt E-Mail-Adresse gelöscht.
@if ($accessRequests)
- Anfragen nach einer Einladung: ohne Bestätigung der E-Mail-Adresse {{ $confirmDays }} Tage, sonst bis zur Entscheidung, danach noch {{ $requestDays }} Tage. Löschst du dein Konto vorher, wird auch die Anfrage gelöscht.
@endif
- Nicht angenommene Einladungen: nach {{ $invitationDays }} Tagen automatisch gelöscht.
- Server-Logs: {{ $v['log_retention_days'] }} Tage.
@if ($v['backup_retention_days'])
- Sicherungen: {{ $v['backup_retention_days'] }} Tage.
@endif

## Export und Löschung

Eltern können alle Daten ihrer Familie in der App als Datei exportieren. Jedes Mitglied kann sein Konto in der App sofort löschen; Eltern können die ganze Familie löschen.

## Deine Rechte

Du hast das Recht auf Auskunft, Berichtigung, Löschung, Einschränkung der Verarbeitung, Datenübertragbarkeit und Widerspruch (Art. 15 bis 21 DSGVO). Eine Einwilligung kannst du jederzeit mit Wirkung für die Zukunft widerrufen (Art. 7 Abs. 3 DSGVO). Schreib uns dazu an {!! $v['email_link'] !!}.

@if ($v['privacy_authority'])
Außerdem kannst du dich bei einer Datenschutz-Aufsichtsbehörde beschweren. Für uns zuständig ist:\
{!! $v['privacy_authority'] !!}
@else
Außerdem kannst du dich bei einer Datenschutz-Aufsichtsbehörde beschweren, insbesondere in dem Land, in dem du wohnst.
@endif
@if ($v['privacy_outro'])

{!! $v['privacy_outro'] !!}
@endif
