# Shared-Hosting-Deployment

Diese Variante laeuft als einzelne Valola-Installation auf klassischem Shared Hosting. Sie benoetigt keinen Docker-Dienst, Redis, WebSocket-Server oder dauerhaft laufenden Queue-Worker.

## Voraussetzungen

- PHP 8.3 oder neuer mit den fuer Laravel, MySQL, IMAP und GD benoetigten Extensions.
- MySQL oder MariaDB und eine eigene Datenbank fuer diese Installation.
- SSH mit Composer ist empfohlen. Ohne SSH muessen die Composer-Abhaengigkeiten lokal erzeugt und zusammen mit dem Projekt hochgeladen werden.
- Der Webroot der Domain muss direkt auf `public/` zeigen.
- Schreibrechte fuer `storage/` und `bootstrap/cache/`.
- HTTPS und ein Cronjob, der mindestens einmal pro Minute ausgefuehrt wird.

## Installation

1. Projektdateien hochladen. Niemals `.env` aus einer anderen Installation uebernehmen.
2. Auf dem Hosting aus `.env.example` eine `.env` erstellen und mindestens `APP_URL`, `PASSKEYS_RELYING_PARTY_ID`, Datenbank- und Mail-Zugangsdaten setzen.
3. Einmalig ausfuehren:

```sh
composer install --no-dev --optimize-autoloader
php artisan key:generate --force
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

4. Falls auf dem Hosting kein Node.js vorhanden ist, Assets vor dem Upload lokal bauen und `public/build/` mit hochladen:

```sh
npm ci
npm run build
```

## Cronjob

Den folgenden Cronjob einmal pro Minute anlegen. Den PHP-Pfad und den absoluten Projektpfad durch die Angaben des Hosters ersetzen:

```cron
* * * * * /usr/bin/php /home/ACCOUNT/valola/artisan schedule:run >> /dev/null 2>&1
```

Die Standardkonfiguration verwendet `QUEUE_CONNECTION=sync`; ein zweiter Prozess ist nicht erforderlich. Falls spaeter die Datenbank-Queue aktiviert wird, ist zusaetzlich dieser Cronjob erforderlich:

```cron
* * * * * /usr/bin/php /home/ACCOUNT/valola/artisan queue:work --stop-when-empty --tries=3 --max-time=50 >> /dev/null 2>&1
```

## Aktualisierung

Vor jeder Aktualisierung Datenbank und hochgeladene Dateien sichern. Danach Abhaengigkeiten und Assets aktualisieren, Migrationen bewusst ausfuehren und die Laravel-Caches neu aufbauen:

```sh
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

`APP_DEBUG` muss in Produktion `false` bleiben. `.env`, `storage/` und `bootstrap/` duerfen nicht ueber den Webserver erreichbar sein; der Domain-Webroot darf nur `public/` sein.
