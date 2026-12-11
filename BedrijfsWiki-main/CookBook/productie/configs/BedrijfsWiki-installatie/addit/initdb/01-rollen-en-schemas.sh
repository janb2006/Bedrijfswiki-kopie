#!/bin/bash
# Draait alleen bij de allereerste start van PostgreSQL (lege database).
# Maakt de rollen en de schema's aan; de tabellen komen later (handboek, stap 5.6).
#
#   wiki_owner  : eigenaar van de tabellen, kan niet inloggen; alleen voor schemawijzigingen
#   web_app     : de website, alleen schema beheer (rechten, reviews, logboek)
#   backend_app : de backend, alleen schema inhoud (pagina's, bestanden)
#   backup      : alleen lezen, voor de nachtelijke back-up
#
# De wachtwoorden komen uit de secrets (alleen hexadecimale tekens, dus geen aanhalingstekens).
set -euo pipefail

WEB=$(cat /run/secrets/pg_web_app)
BACKEND=$(cat /run/secrets/pg_backend_app)
BACKUP=$(cat /run/secrets/pg_backup)

psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" <<EOSQL
CREATE ROLE wiki_owner NOLOGIN;
CREATE ROLE web_app LOGIN PASSWORD '$WEB';
CREATE ROLE backend_app LOGIN PASSWORD '$BACKEND';
CREATE ROLE backup LOGIN PASSWORD '$BACKUP';
GRANT pg_read_all_data TO backup;

REVOKE ALL ON SCHEMA public FROM PUBLIC;
REVOKE ALL ON DATABASE wiki FROM PUBLIC;
GRANT CONNECT ON DATABASE wiki TO web_app, backend_app, backup;

CREATE SCHEMA inhoud AUTHORIZATION wiki_owner;
CREATE SCHEMA beheer AUTHORIZATION wiki_owner;
GRANT USAGE ON SCHEMA inhoud TO backend_app;
GRANT USAGE ON SCHEMA beheer TO web_app;

ALTER DEFAULT PRIVILEGES FOR ROLE wiki_owner IN SCHEMA inhoud GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO backend_app;
ALTER DEFAULT PRIVILEGES FOR ROLE wiki_owner IN SCHEMA inhoud GRANT USAGE, SELECT ON SEQUENCES TO backend_app;
ALTER DEFAULT PRIVILEGES FOR ROLE wiki_owner IN SCHEMA beheer GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO web_app;
ALTER DEFAULT PRIVILEGES FOR ROLE wiki_owner IN SCHEMA beheer GRANT USAGE, SELECT ON SEQUENCES TO web_app;

ALTER ROLE web_app SET search_path = beheer;
ALTER ROLE backend_app SET search_path = inhoud;
EOSQL
