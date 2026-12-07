#!/bin/sh
# Instala el esquema v4.3.2 del proyecto original en la primera inicializacion del volumen.
set -eu
psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" -f /opt/nexo-db/instalar.sql
