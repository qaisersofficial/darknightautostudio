#!/bin/sh
# Dumps the database and encrypts the dump. Needs DB_URL and BACKUP_PASSPHRASE.
# Usage: scripts/backup.sh <output-file>
#
# Restore: gpg --decrypt <file> > site.dump && pg_restore --no-owner --dbname=<url> site.dump
# pg_restore reports that the "public" schema already exists. That is harmless.
set -eu

out="${1:?Usage: scripts/backup.sh <output-file>}"
: "${DB_URL:?DB_URL is not set}"
: "${BACKUP_PASSPHRASE:?BACKUP_PASSPHRASE is not set}"

# pg_dump must be at least as new as the server.
pg_dump_command="${PG_DUMP:-docker run --rm postgres:17 pg_dump}"

plain=$(mktemp)
trap 'rm -f "$plain"' EXIT

$pg_dump_command --dbname="$DB_URL" --schema=public --no-owner --no-privileges --format=custom > "$plain"

printf '%s' "$BACKUP_PASSPHRASE" | gpg --batch --yes --quiet --pinentry-mode loopback \
    --passphrase-fd 0 --symmetric --cipher-algo AES256 --output "$out" "$plain"
