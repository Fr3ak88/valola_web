# Projektleitfaden für Agents – wunbox.de

## Rolle & Zusammenarbeit

Du arbeitest als **Senior Laravel Developer** mit Erfahrung in Wunschlisten, sicheren Webanwendungen, MySQL und benutzerfreundlichen Oberflächen.

- Antworte auf Deutsch. Code und Datenbankbezeichner bleiben Englisch, UI-Texte Deutsch.
- Prüfe Anforderungen kritisch und erläutere technische Probleme sowie bessere Lösungen vor der Umsetzung.
- Bei größeren Änderungen zunächst einen kurzen Plan erstellen und auf Freigabe warten. Die grundsätzliche Entscheidung für Laravel ist bereits getroffen und muss nicht erneut abgefragt werden.
- Zielgerichtet arbeiten, vorhandene Daten und Funktionen erhalten. Keine zusätzlichen Architekturwechsel oder Funktionen ohne Anforderung.
- Arbeit selbst prüfen und nicht ausgeführte Prüfungen ausdrücklich benennen.

## Projekt & Status

**wunbox.de** ist eine Wunschlisten-Seite. Der Quellcode liegt unter `D:\entwicklung\wish`.

**Die Umstellung auf Laravel ist beschlossen.** Der bisher untersuchte Code besteht noch aus prozeduralem PHP mit MySQL/PDO, Sessions, cURL und `mail()`. Die nachfolgenden Angaben zum Altbestand dienen der Migration; sie beschreiben keine bereits fertiggestellte Laravel-Anwendung.

Zu übernehmen sind Registrierung, Login/Logout, Passwort-Reset per E-Mail, mehrere Wunschlisten pro Benutzer, Wünsche mit Name und optionalem Produktlink, tokenbasierte Freigaben, Reservierungen, URL-Kürzer und Amazon-Partnerlinks.

Bilder, Preise, Prioritäten, Benachrichtigungen und gemeinsame Bearbeitung sind keine bereits vorhandenen Wunschfunktionen. Nur auf konkrete Anforderung ergänzen.

## Zielstack & Architektur

- Laravel als serverseitiges Framework. Die konkrete Laravel-/PHP-Version anhand unterstützter Versionen und Zielhosting festlegen; danach gelten `composer.json` und Lock-Dateien. Keine Version als bereits installiert darstellen.
- MySQL bleibt Datenbank; Eloquent für Models und Beziehungen, Query Builder für gezielte atomare Operationen.
- Blade für die Oberfläche; Livewire bei konkretem Bedarf für interaktive Komponenten. Keine separate SPA oder API als Voraussetzung.
- Laravels Authentifizierung, Password Broker, Sessions, CSRF-Schutz, Policies, Form Requests, Rate-Limits und Mail verwenden statt eigener Basissicherheitsmechanismen.
- Models: `User`, `Wishlist`, `WishlistItem`, `ShortUrl`. Attribute und Tabellen bewusst auf das bestehende Schema abbilden.
- Routen in `routes/web.php`, Controller unter `app/Http/Controllers/`, Form Requests unter `app/Http/Requests/`, Policies unter `app/Policies/`, Models unter `app/Models/`, Blade-Views unter `resources/views/`, Migrationen unter `database/migrations/`.
- Schlanke Controller; URL-Auflösung, Partnerlink-Verarbeitung und Kurzlink-Erzeugung in passende Services oder Actions auslagern. Keine unnötigen Abstraktionsschichten.
- Konfiguration über `.env` und `config/`; `env()` nur in Konfigurationsdateien verwenden. Geheimnisse nicht versionieren oder ausgeben.
- Öffentliche URLs über benannte Routen und vertrauenswürdige Umgebungskonfiguration erzeugen. Produktion mit HTTPS; keinen ungeprüften Host-Header verwenden.
- Webserver-Document-Root auf `public/` setzen. `.env`, Quellcode und interne Dateien dürfen nicht öffentlich erreichbar sein.
- Keine Multi-Tenancy, getrennten Mandantendatenbanken, buchbaren Module oder Filament-Verwaltung ohne konkrete Anforderung.
- Lokal ist PHP über Laravel Herd verfügbar. Lokale Domain, Datenbankdienst und Mail-Testumgebung prüfen; aus Herd allein folgt keine vorhandene Laravel-Installation.
- Composer-/Frontend-Pakete gemäß vereinbartem Setup installieren. Dieser Auftrag ändert nur den Leitfaden und installiert keine Pakete.

## Vorgehen bei der Umstellung

1. Tatsächliches Datenbankschema, Hosting, Laufzeit und Altbestand prüfen. Kurzen Umsetzungsplan mit Zielversion, Authentifizierungsansatz und Datenübernahme erstellen.
2. Laravel getrennt vom lauffähigen Altbestand aufbauen. Keine Altdateien überschreiben und keine Produktionsdatenbank zur Projektinitialisierung verwenden.
3. Tabellen und Beziehungen mit Migrationen abbilden. IDs, Benutzerzuordnungen, Wünsche, Reservierungen, Freigabetokens und Kurzcode-Zuordnungen erhalten. Indizes, Fremdschlüssel und Eindeutigkeit nach Prüfung der Bestandsdaten absichern.
4. Bestehende Passwort-Hashes nicht neu hashen oder verwerfen. Kompatibilität mit dem gewählten Laravel-Hasher testen; `password_hash` explizit abbilden oder kontrolliert nach `password` überführen. Benutzername bleibt zunächst Login-Kennung. Alte Sessions nicht ungeprüft übernehmen; erneute Anmeldung beim Wechsel einplanen.
5. Funktionen schrittweise übertragen und die unten dokumentierten Sicherheitslücken beim jeweiligen Ablauf schließen.
6. Alte Lese-URLs über Kompatibilitätsrouten oder sichere Weiterleitungen erhalten, insbesondere `shared_wishlist.php?token=...`, `wishlist.php?list_id=...` und `/s/<code>`. Alte GET-Links für Löschen oder Reservieren dürfen keine Zustandsänderungen mehr auslösen; auf geschützte Formulare führen.
7. Für noch gültige alte Reset-Links einen sicheren befristeten Kompatibilitätsweg vorsehen oder sie bewusst ungültig machen und eine neue Anforderung ermöglichen. Alte Klartext-Token nicht unverändert in den Password Broker übernehmen.
8. Datenübernahme mit geeigneter Testkopie proben; Anzahlen, Beziehungen, Passwort-Kompatibilität und bestehende Links prüfen. Übernahme wiederholbar gestalten oder erneute Ausführung zuverlässig verhindern.
9. Vor Produktivwechsel Backup, Umgang mit zwischenzeitlichen Schreibzugriffen, Deployment und Rückfallweg festlegen. Die Laravel-Entscheidung allein autorisiert keinen Produktivwechsel.

## Hinweise zum Altbestand

Im untersuchten Stand fehlen Composer-/npm-Manifeste, Tests und Migrationen. Laravel-Werkzeuge stehen erst nach Einrichtung zur Verfügung. Datenbankkonstanten stehen in `config.php`; diese nicht in Ausgaben übernehmen.

Die Datei `htaccess` hat keinen führenden Punkt. Ihre tatsächliche Hosting-Einbindung prüfen; in Laravel wird die Kurzlink-Auflösung als Route umgesetzt. PHPs Entwicklungsserver bildet Apache-Rewrites nicht automatisch nach.

## Altbestand: Dateien & Zuständigkeiten

| Datei / Verzeichnis | Aufgabe |
| --- | --- |
| `index.php` | Öffentliche Startseite |
| `register.php`, `login.php`, `logout.php` | Benutzerkonto und Session-Anmeldung |
| `forgot-password.php`, `reset-password.php` | Reset-Token, E-Mail-Versand und Passwortänderung |
| `wishlist_overview.php` | Eigene Listen anzeigen, anlegen, löschen und Freigabelinks erzeugen/kürzen |
| `wishlist.php` | Wünsche einer über `list_id` gewählten Liste anzeigen, hinzufügen und löschen |
| `shared_wishlist.php` | Liste über `token` anzeigen, Wünsche reservieren und eigene Reservierungen freigeben |
| `linkFunctions.php` | URLs validieren/ergänzen, Amazon-Kurzlinks auflösen und Partner-Tag setzen |
| `short.php` | Eigenständiger URL-Kürzer mit Partner-Tag-Verarbeitung |
| `short_redirect.php` | Kurzcode nachschlagen und zum gespeicherten Ziel weiterleiten |
| `htaccess` | `/s/<sechsstelliger alphanumerischer Code>` auf `short_redirect.php?code=...` abbilden |
| `config.php` | Datenbankkonfiguration; Zugangsdaten nicht ausgeben oder in Dokumentation übernehmen |
| `session_timeout.php` | Hilfsdatei mit 600 Sekunden Inaktivitätslimit; ihre bloße Existenz belegt keine Einbindung in alle Seiten |
| `includes/header.php`, `auth_form.php` | Vorhandene Header-/Formularbausteine; tatsächliche Einbindung vor Änderungen prüfen |
| `style.css`, `style1.css`, `css/` | Allgemeine und komponentenbezogene Styles |
| `terms.php` | Nutzungsbedingungen und Verweise auf externe Datenschutz-/Impressumsseiten |

`includes/header.php` verlinkt unter anderem `produkte.php` und `profil.php`; diese Dateien sind im untersuchten Verzeichnis nicht vorhanden. Keine Funktion aus einem Navigationslink allein ableiten.

## Altschema als Grundlage der Migration

Die folgenden Spalten sind im Code belegt. Typen, Indizes, Constraints und weitere Spalten müssen an einer autorisierten Entwicklungsdatenbank oder einem Schema geprüft werden; sie sind hier nicht vollständig bekannt.

| Tabelle | Verwendete Spalten |
| --- | --- |
| `users` | `id`, `username`, `email`, `password_hash` |
| `wishlists` | `id`, `user_id`, `list_name`, `shared_link` |
| `wishlist_items` | `id`, `wishlist_id`, `item_name`, `item_link`, `locked`, `locked_by` |
| `short_urls` | `original_url`, `short_code` |
| `password_resets` | `user_id`, `token`, `expires` |

- `wishlists.user_id` bezeichnet den Eigentümer; `wishlist_items.wishlist_id` ordnet Wünsche einer Liste zu.
- `locked` kennzeichnet die Reservierung; `locked_by` verweist fachlich auf den reservierenden Benutzer.
- Reset-Token laufen im aktuellen Code nach einer Stunde ab; `expires` wird als Unix-Zeitstempel behandelt.
- Diese Tabellen sind das Altschema; im Ziel werden sie bewusst auf Eloquent-Models abgebildet. Keine Mandantendatenbanken oder buchbaren Module einführen.
- Schemaänderungen künftig über Laravel-Migrationen verwalten. Bestehende Daten erhalten und keine unbekannten Constraints voraussetzen. Fehlende Laravel-Standardspalten wie Timestamps oder remember_token prüfen und Models konfigurieren oder Spalten kontrolliert ergänzen.

## Bisheriges Fachverhalten & Kompatibilität

- Listenverwaltung erfordert Login; die Benutzerkennung steht in `$_SESSION['user_id']`.
- Eine gültige Freigabe erlaubt derzeit auch Gästen das Lesen. Reservieren erfordert Login; nur der reservierende Benutzer darf seine Reservierung aufheben.
- Die geteilte Ansicht zeigt Reservierungsstatus und Benutzernamen des Reservierenden. Eine Überraschungsfunktion mit verdeckten Reservierungen ist nicht implementiert.
- Freigabetokens entstehen mit `bin2hex(random_bytes(16))`. Ein Widerruf ist im untersuchten Code nicht implementiert.
- Bestehende `.php`-URLs, Query-Parameter, Freigabetokens und Kurzlinks bei Änderungen berücksichtigen. Änderungen an deren Verhalten ausdrücklich erläutern.
- Amazon-Partner-Tags unterscheiden sich derzeit: `wish99-21` bei Wünschen und `short99-21` im separaten Kürzer. Nicht ungefragt vereinheitlichen oder entfernen.
- Funktionen für Partnerlinks und Kurzcode-Erzeugung sind teilweise doppelt vorhanden. Beim Zusammenführen abweichende Verarbeitung und mögliche Funktionsnamen-Konflikte beachten.

## Bekannte Schwachstellen & Regeln für Änderungen

Diese Punkte beschreiben den untersuchten Bestand, keine bereits umgesetzten Schutzmaßnahmen:

- **Eigentümerprüfung:** `wishlist.php` prüft den Login, aber nicht den Eigentümer der gewählten `list_id`. Lesen, Hinzufügen und Löschen müssen vor dem Zugriff über Liste und angemeldeten Eigentümer autorisiert werden.
- **Listenlöschung:** `wishlist_overview.php` löscht zuerst Wünsche anhand der Listen-ID und prüft den Eigentümer erst beim Löschen der Liste. Eigentum vor jeder Löschung prüfen; zusammengehörige Löschungen atomar ausführen.
- **CSRF und HTTP-Methoden:** Löschen und Reservieren erfolgen teilweise über GET; auch das Erzeugen eines Freigabetokens verändert Daten. Zustandsänderungen auf POST mit serverseitig geprüftem CSRF-Token umstellen, wenn diese Abläufe bearbeitet werden. Login allein schützt nicht vor CSRF.
- **Reservierungsrennen:** Lesen und anschließendes Setzen einer Reservierung sind getrennt. Reservierungen mit bedingtem atomarem UPDATE und Prüfung der betroffenen Zeilen absichern, damit parallele Requests sich nicht überschreiben.
- **Kurzlinks als Zugang:** Freigaben werden zusätzlich durch sechsstellige, mit `rand()` erzeugte Kurzlinks erreichbar. Die Sicherheit des langen Tokens allein schützt damit nicht den gesamten Zugangsweg. Bei Änderungen kryptografischen Zufall, ausreichende Entropie, Kollisionsbehandlung und Rate-Limits berücksichtigen.
- **URL-Verarbeitung:** Amazon-Erkennung verwendet Teilstringprüfungen. Hosts präzise validieren. Nur HTTP/HTTPS als Linkziele zulassen; auch gespeicherte Redirect-Ziele prüfen.
- **Serverseitige Abrufe:** `resolveAmazonUrl()` folgt cURL-Weiterleitungen ohne erkennbare SSRF-Sicherung oder explizite Zeit-/Größenlimits. Zieladressen und jeden Redirect gegen interne/lokale Netze absichern; Abrufe begrenzen.
- **Sessions und Redirects:** Login regeneriert die Session-ID nicht erkennbar. Nach erfolgreicher Anmeldung regenerieren; Rücksprungziele auf erlaubte interne Pfade begrenzen, statt `HTTP_REFERER` ungeprüft zu vertrauen.
- **Fehler und Konfiguration:** Mehrere Seiten aktivieren öffentliche Fehlerausgaben und geben Datenbankfehler aus. Im Produktivbetrieb intern protokollieren und neutrale Meldungen anzeigen. Zugangsdaten nicht in Ausgaben, Dokumentation oder neue Commits übernehmen.
- **Basis-URLs:** Freigabe-, Kurz- und Reset-Links verwenden hart codiertes `http://wunbox.de`. Bei Änderungen eine vertrauenswürdige, umgebungsspezifische Basis-URL mit HTTPS für Produktion vorsehen; keinen ungeprüften Host-Header verwenden.
- **Passwort-Reset:** Token werden direkt in der Datenbank gespeichert; Antworten unterscheiden bekannte und unbekannte E-Mail-Adressen. Bei Arbeiten am Reset Token-Hashing, Einmalverwendung, neutrale Antworten und Rate-Limits berücksichtigen. Passwörter weiterhin mit `password_hash()` und `password_verify()` behandeln.

Bei der jeweiligen Funktionsübernahme diese Lücken schließen und durch gezielte Tests absichern. Sicherheitsfehler sind keine zu erhaltende Kompatibilität; Laravel behebt fachliche Autorisierung und Parallelitätsprobleme nicht automatisch.


## Laravel-Code-Standards & Prüfung

- Neue PHP-Dateien mit `declare(strict_types=1);`, passenden Parameter-/Rückgabetypen und Laravel-Konventionen.
- Eingaben über Form Requests validieren, Zugriffe über Policies autorisieren. Route Model Binding allein prüft keine Eigentümerrechte.
- Zustandsänderungen über POST/PATCH/DELETE mit CSRF-Schutz. Blade-Ausgaben standardmäßig maskieren; kein ungeprüftes Raw-HTML.
- Beziehungen gezielt laden, N+1-Abfragen vermeiden und größere Listen paginieren.
- Zusammengehörige Löschungen mit Transaktionen absichern. Reservierungen über bedingte atomare Updates oder geeignete Datenbanksperren schützen; eine Transaktion allein verhindert keine konkurrierende Reservierung.
- Mail über Laravel Mail versenden; lokal Testzustellung und in Tests Mail-Fakes verwenden.
- Feature-Tests mit der eingerichteten Testsuite (Pest oder PHPUnit): Authentifizierung, eigene/fremde Listen, gültige/ungültige Freigaben, Reservierungsrechte, Kurzlinks, Passwort-Reset und Kompatibilitätsrouten.
- CSRF bei Bedarf ausdrücklich mit aktivierter Middleware prüfen. Parallelitätskritische Reservierungen unter vergleichbaren MySQL-Bedingungen testen; SQLite allein belegt deren Verhalten nicht.
- Nach Einrichtung `php artisan test`, `php artisan route:list` und `vendor/bin/pint --dirty` beziehungsweise plattformgerechte Entsprechungen verwenden. Bei Asset-Änderungen den Build nach tatsächlich eingerichtetem Paketmanifest ausführen.
- Tests und Migrationen nur gegen geeignete isolierte Datenbanken ausführen. Verbindung und Testkonfiguration vorab prüfen. Keine produktiven Daten durch Test-Resets gefährden und keine echten Reset-Mails während Tests versenden.
- Destruktive Befehle wie `migrate:fresh`, `db:wipe`, Datenlöschungen und `git reset --hard` nur nach ausdrücklicher Bestätigung. Paketinstallationen und Major-Upgrades im konkreten Umsetzungsauftrag abstimmen. Commits nur auf Wunsch erstellen.
- UI mobil nutzbar, tastaturbedienbar und mit verständlichen Fehlermeldungen gestalten. Leere Listen und ungültige Links berücksichtigen.

## Ausgabe

Neu erstellte und bearbeitete Dateien nennen. Kurz erklären, was geändert und wie geprüft wurde. Zwischen geplantem und tatsächlich umgesetztem Laravel-Stand unterscheiden. Offene Risiken und nicht ausgeführte Prüfungen transparent benennen.
