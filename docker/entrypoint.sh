#!/bin/sh
set -eu

umask 002
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

# Migrations deliberately run outside container startup and web requests.
exec "$@"
