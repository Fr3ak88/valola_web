# Umstellung auf eine Datenbank

Diese Anwendung verwendet nach der Codeumstellung eine MySQL-Datenbank pro selbst gehosteter oder Cloud-Installation. `tenant_id` bleibt die fachliche und sicherheitsrelevante Zuordnung von Benutzer- und Unternehmensdaten. Die Umstellung dieses Repositories hat keine Datenbankmigration ausgefuehrt und keine Daten geloescht.

## Wiederholbarer Importablauf

1. Produktionsdatenbanken und Dateispeicher sichern; einen Restore unabhaengig pruefen.
2. Zielschema in einer isolierten Testkopie vorbereiten. Tenant-Migrationen nicht blind gegen die Produktion ausfuehren: jede Tabelle muss in das Installationsschema ueberfuehrt werden, bevor Daten kopiert werden.
3. Mit `php artisan single-db:import-plan` die betroffenen `tenants` dokumentieren. Der Befehl schreibt keine Daten. Optional begrenzen: `--tenant=<id>`.
4. Pro ehemaliger Tenant-Datenbank alle fachlichen Datensaetze in einer Transaktion importieren. Bei Tabellen ohne `tenant_id` muss die Zuordnung ueber den importierten Elternschluessel erfolgen; fuer isoliert abfragbare Tabellen ist vor dem Import eine additive `tenant_id`-Migration erforderlich.
5. IDs, Beziehungen, verschluesselte Werte, OneTimeLink-Token und gespeicherte Pfade erhalten. Neue eindeutige Indizes muessen tenant-lokal sein, beispielsweise `(tenant_id, external_id)`.
6. Je Tenant Quell- und Zielanzahlen, Fremdschluessel, Login, Kundenportal, OTL, Dokumente, E-Mail-Accounts und Rechnungen pruefen. Importprotokoll und erfolgreiche Tenant-IDs persistent speichern, damit Wiederholungen idempotent bleiben.
7. Erst nach einem Schreibstopp, finalem Delta-Import und Backup auf die einzelne Datenbank umschalten. Alte Datenbanken erst nach dem vereinbarten Aufbewahrungszeitraum ausser Betrieb nehmen.

## Betrieb

Setze `DB_CONNECTION=mysql` und `DB_DATABASE` auf die Installationsdatenbank. Die Verbindungen `central` und `tenant` sind nur voruebergehende Aliase auf dieselbe Datenbank, damit noch nicht bereinigte explizite Modellabfragen keine zweite Datenbank oeffnen. Sie duerfen nicht auf abweichende Zugangsdaten oder Datenbanken zeigen.
