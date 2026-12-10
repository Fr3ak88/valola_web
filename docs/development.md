# Entwicklung mit Docker

Die Compose-Konfiguration stellt PHP-FPM, nginx, MySQL, Redis, einen Queue-Worker, den Scheduler und mit dem Entwicklungsprofil Mailpit bereit. Sie verwendet eine Installationsdatenbank; Unternehmensdaten bleiben ueber `tenant_id` zugeordnet.

## Start

Lege in der nicht versionierten `.env` mindestens lokale, eigene Werte fuer `MYSQL_PASSWORD` und `MYSQL_ROOT_PASSWORD` fest. Setze ausserdem einen gueltigen Laravel-`APP_KEY`; Zugangsdaten gehoeren nicht in diese Dokumentation oder in versionierte Dateien.

Starte die Entwicklungsdienste inklusive Mailpit:

```sh
docker compose --profile development up --build
```

Die Anwendung ist unter `http://localhost:8080` und Mailpit unter `http://localhost:8025` erreichbar. Abweichende Ports sind mit `APP_PORT` und `MAILPIT_PORT` moeglich.

## Migrationen

Containerstart, Queue-Worker, Scheduler und Webrequests fuehren keine Migrationen aus. Das ist absichtlich so.

Migrationen werden einmal fuer die Installationsdatenbank ausgefuehrt:

```sh
docker compose exec app php artisan migrate
```

Diese Befehle nur nach Backup, Review und gegen die beabsichtigte Umgebung ausfuehren. Insbesondere niemals `migrate:fresh` oder vergleichbare loeschende Befehle verwenden.

## Nuetzliche Befehle

```sh
docker compose exec app php artisan test
docker compose exec app vendor/bin/pint --dirty
docker compose logs -f queue scheduler
docker compose down
```

`docker compose down -v` entfernt auch lokale Datenvolumes und ist deshalb nicht Teil des normalen Workflows.
