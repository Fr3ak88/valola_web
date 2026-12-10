# Deployment

Das Docker-Image verwendet PHP 8.3 FPM, baut Composer-Abhaengigkeiten und Vite-Assets im Build und laeuft als unprivilegierter `www-data`-Benutzer. nginx, Queue-Worker und Scheduler sind getrennte Prozesse. Das Entrypoint-Skript erstellt nur benoetigte Laufzeitverzeichnisse und startet keine Migrationen.

## Konfiguration

Produktionswerte werden ausschliesslich ueber das Secret-Management und die Umgebungsvariablen der Zielplattform bereitgestellt. Dazu gehoeren mindestens `APP_KEY`, Datenbankzugangsdaten, Mail-Zugangsdaten sowie externe API- und VAPID-Schluessel. `.env` wird nicht in das Image kopiert.

Setze mindestens `APP_ENV=production`, `APP_DEBUG=false`, eine HTTPS-`APP_URL` und produktionsgerechte Werte fuer Datenbank, Redis, Mail und Storage. Mailpit ist ausschliesslich ein lokaler Entwicklungsdienst und wird nicht bereitgestellt.

Der Webserver muss ausschliesslich `public/` ausliefern. TLS-Terminierung, Backups, Monitoring und Log-Aggregation sind Aufgaben der Zielplattform.

## Release-Ablauf

1. Image bauen und in die Container-Registry pushen: `docker build -t registry.example/fritzler:<version> .`
2. Web-, Queue- und Scheduler-Container mit demselben unveraenderlichen Image und den Produktionssecrets ausrollen.
3. Nach erfolgreichem Backup Migrationen als expliziten, einmaligen Release-Schritt ausfuehren.
4. Gesundheits- und Anwendungspruefungen durchfuehren; erst danach alte Container beenden.

Die Anwendung verwendet eine Installationsdatenbank. Der Migrationsschritt bleibt ein bewusster Release-Schritt:

```sh
php artisan migrate --force
```

Dieser Befehl laeuft weder beim Image-Build noch beim Containerstart oder in einer HTTP-Anfrage. Fuer die separate Datenkonsolidierung gilt `docs/single-database-migration.md`; sie ist kein normaler Deployment-Schritt.
