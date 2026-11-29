#!/bin/sh
# Sourced by the official PostgreSQL entrypoint for a NEW empty data volume.
# Never automatically modify an existing database or reset a volume.
(
    set -eu
    if [ "$APP_DB_USER" = "$POSTGRES_USER" ] || [ "$APP_DB_PASSWORD" = "$POSTGRES_PASSWORD" ]; then
        echo 'Production database requires distinct administrator and application credentials.' >&2
        exit 1
    fi
    psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" \
        -v app_user="$APP_DB_USER" -v db_name="$POSTGRES_DB" <<'SQL'
\getenv app_password APP_DB_PASSWORD
CREATE ROLE :"app_user" LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS PASSWORD :'app_password';
REVOKE CONNECT ON DATABASE :"db_name" FROM PUBLIC;
GRANT CONNECT ON DATABASE :"db_name" TO :"app_user";
REVOKE CREATE ON SCHEMA public FROM PUBLIC;
GRANT USAGE, CREATE ON SCHEMA public TO :"app_user";
SQL
)
