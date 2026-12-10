# Roadmap

## Ziel

Das System soll vor dem weiteren Funktionsausbau eine belastbare Testbasis
erhalten. Schwerpunkt sind Mandantentrennung, Authentifizierung,
Geschäftsdaten und externe Integrationen.

## Ausgangslage

- Es gibt acht Unit-Testdateien und einen allgemeinen Feature-Test.
- Der Feature-Test scheitert derzeit, weil im Testkontext kein `APP_KEY`
  gesetzt ist.
- Die Testkonfiguration nutzt SQLite im Speicher. Multi-Database-Tenancy und
  MySQL-spezifische Migrationen müssen zusätzlich gegen eine isolierte
  MySQL-Testdatenbank geprüft werden.
- FBA, Storlogix und Beschaffung wurden entfernt und benötigen keine neuen
  Tests.

## Phase 1: Testbasis stabilisieren

1. Einen festen `APP_KEY` für Tests in `phpunit.xml` oder `.env.testing`
   konfigurieren.
2. Test-Factories für Tenant, Domain, Benutzer, Kunden, Produkte, Rechnungen
   und Angebote vervollständigen.
3. Wiederverwendbare Test-Helfer für das Initialisieren und Aufräumen eines
   Tenant-Kontexts erstellen.
4. Einen separaten MySQL-Testdatenbank-Workflow für Tenant-Migrationen
   einrichten. Dabei dürfen niemals Produktivdatenbanken verwendet werden.
5. CI-Workflow ergänzen: Pint, Unit-Tests, Feature-Tests und
   Tenant-Migrationstests.

Abnahme: `php artisan test` läuft ohne lokale Zugangsdaten und ohne Fehler
durch.

## Phase 2: Mandantentrennung und Zugriffsschutz

1. Tenant wird ausschließlich über die vollständige Domain aufgelöst.
2. Unbekannte Domains liefern 404 und initialisieren keine Tenant-Datenbank.
3. Benutzer eines Mandanten können keine Daten eines anderen Mandanten lesen
   oder verändern.
4. Superadmin-Zugriff unter `/verwaltung` bleibt von Tenant-Routen getrennt.
5. Modulrechte werden für Navigation, Routen und Schreiboperationen geprüft.
6. Deaktivierte Module bleiben nicht erreichbar und liefern 404.

Abnahme: Feature-Tests decken erlaubte und verweigerte Zugriffe für mindestens
zwei unterschiedliche Mandanten ab.

## Phase 3: Kundenportal und Einladungen

1. Eine Einladung erzeugt eine URL mit der vollständigen Tenant-Domain.
2. Der Einladungslink führt auf die Kundenportal-Seite und nicht auf eine
   zentrale oder fremde Tenant-Domain.
3. Gültige Tokens erlauben das Festlegen eines Passworts und aktivieren das
   Kundenkonto.
4. Abgelaufene, bereits eingelöste und manipulierte Tokens liefern eine
   verständliche 404-Seite.
5. Erneute Einladung ersetzt den vorherigen Token und verlängert die
   Gültigkeit.
6. Kunden können ausschließlich eigene Rechnungen, Angebote und Tickets sehen.

Abnahme: Der vollständige Einladungsfluss ist als Feature-Test inklusive
Mandanten-Domain abgedeckt.

## Phase 4: Stammdaten und ERP-Kernprozesse

1. Kunden anlegen, bearbeiten, löschen und eindeutig pro Mandant verwalten.
2. Produkte inklusive Einheiten, Bildern, Preisen und Lagerbezug verwalten.
3. Angebote erstellen, versenden, annehmen, ablehnen und widerrufen.
4. Rechnungen und Aufträge erstellen, nummerieren, stornieren und als PDF
   ausgeben.
5. Wiederkehrende Rechnungen sowie Servicejob-Rechnungen idempotent erzeugen.
6. Alle Form-Requests und Filament-Formulare gegen ungültige Eingaben testen.

Abnahme: Jeder schreibende Kernprozess besitzt Erfolgs-, Validierungs- und
Berechtigungstests.

## Phase 5: Mitarbeiter, Rechte und Module

1. Mitarbeiter einladen, Rollen vergeben, bearbeiten und deaktivieren.
2. Modulrechte erscheinen nur bei aktivem Modul und werden serverseitig
   erzwungen.
3. Firmenadmin darf nur Benutzer des eigenen Mandanten verwalten.
4. Superadmin kann Module zentral aktivieren und deaktivieren.
5. Beim Deaktivieren bleiben Daten erhalten; lediglich Zugriff und Navigation
   werden entzogen.

Abnahme: Für jede Rolle gibt es Positiv- und Negativtests für die relevanten
Aktionen.

## Phase 6:



## Phase 7: Qualität und Betrieb

1. N+1-Prüfungen für Tabellen und Dashboards ergänzen.
2. Fehler- und Audit-Logging für kritische Änderungen standardisieren.
3. Rate Limits für Login, Einladungen, Passwort-Reset und Webhooks testen.
4. Datenbank-Backups und Wiederherstellungsabläufe dokumentieren und testen.
5. Deployment-Checkliste erstellen: Migrationen, Tenant-Migrationen,
   Wartungsmodus, Queue-Restart und Smoke-Tests.

Abnahme: Jede Bereitstellung ist mit reproduzierbaren Prüfungen und einem
Rollback-Plan dokumentiert.

## Phase 8: Passkey-Authentifizierung

1. WebAuthn/Passkeys als alternative zweite Anmeldung einführen, mit
   biometrischer Bestätigung über Face ID, Touch ID oder die Gerätesperre.
2. Passkey-Credentials mandantensicher speichern und konsequent dem jeweiligen
   Benutzer zuordnen.
3. Passkeys nach einer erfolgreichen Passwort- und TOTP-Anmeldung registrieren
   lassen.
4. Im Zwei-Faktor-Dialog die biometrische Anmeldung bevorzugen; TOTP und
   Recovery-Codes bleiben als Fallback für Geräteverlust verfügbar.
5. Registrierung, erfolgreiche Anmeldung, abgelehnte Anmeldung, Fallback und
   Mandantentrennung mit Feature-Tests abdecken.

Abnahme: Ein Benutzer kann sich in einer installierten PWA per Passkey
anmelden, während TOTP und Recovery-Codes weiterhin einen sicheren Fallback
bilden.
