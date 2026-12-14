#!/usr/bin/env bash
#
# Baut einen deploy-fertigen dist/-Ordner für Hetzner Webhosting S (kein SSH)
# und lädt ihn optional per lftp (SFTP) hoch.
#   dist/laravel/     -> ~/laravel/      (App, nicht über Web erreichbar)
#   dist/public_html/ -> ~/public_html/  (DocumentRoot)
#
# Verwendung:
#   bash deploy/deploy.sh           # nur dist/ bauen (für FileZilla o. ä.)
#   bash deploy/deploy.sh --upload  # bauen und per lftp (SFTP) hochladen
#
# Rührt NICHT das lokale vendor/ an (composer install --no-dev läuft nur in
# der dist-Kopie), damit die lokale Dev-Umgebung mit Dev-Dependencies erhalten
# bleibt.

set -euo pipefail

DO_UPLOAD=false
for arg in "$@"; do
    case "$arg" in
        --upload)
            DO_UPLOAD=true
            ;;
        -h|--help)
            sed -n '3,12p' "${BASH_SOURCE[0]}"
            exit 0
            ;;
        *)
            echo "Unbekannte Option: $arg (erlaubt: --upload, --help)" >&2
            exit 1
            ;;
    esac
done

PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DIST="$PROJECT_ROOT/dist"

cd "$PROJECT_ROOT"

echo "==> npm ci && npm run build"
npm ci
npm run build

echo "==> dist/ zurücksetzen"
rm -rf "$DIST"
mkdir -p "$DIST/laravel" "$DIST/public_html"

echo "==> App-Verzeichnisse kopieren"
for dir in app config database lang resources routes; do
    cp -r "$PROJECT_ROOT/$dir" "$DIST/laravel/$dir"
done
cp "$PROJECT_ROOT/artisan" "$DIST/laravel/artisan"

# Nur die Quelldateien, nicht bootstrap/cache/* — die dort gecachten
# packages.php/services.php werden gleich frisch vom composer install unten
# erzeugt. So landet nie ein lokal gecachtes config.php/routes-*.php
# versehentlich im Deploy-Artefakt.
mkdir -p "$DIST/laravel/bootstrap/cache"
cp "$PROJECT_ROOT/bootstrap/app.php" "$DIST/laravel/bootstrap/app.php"
cp "$PROJECT_ROOT/bootstrap/providers.php" "$DIST/laravel/bootstrap/providers.php"

echo "==> storage/ anlegen (ohne Logs/Caches aus der lokalen Entwicklung)"
mkdir -p "$DIST/laravel/storage/app/public" \
         "$DIST/laravel/storage/app/private" \
         "$DIST/laravel/storage/framework/cache/data" \
         "$DIST/laravel/storage/framework/sessions" \
         "$DIST/laravel/storage/framework/testing" \
         "$DIST/laravel/storage/framework/views" \
         "$DIST/laravel/storage/logs"

echo "==> composer install --no-dev (nur in dist/laravel)"
# composer.json bleibt liegen — Laravel liest es zur Laufzeit (u.a.
# Application::getNamespace()), nicht nur beim Build.
cp "$PROJECT_ROOT/composer.json" "$PROJECT_ROOT/composer.lock" "$DIST/laravel/"
(cd "$DIST/laravel" && composer install --no-dev --optimize-autoloader --no-interaction)

echo "==> public/ nach public_html/ aufteilen"
cp -r "$PROJECT_ROOT/public/." "$DIST/public_html/"

echo "==> public_html/index.php patchen (/usr/www/users/<user> -> /usr/home/<user>/laravel/)"
# Auf Hetzner ist /usr/home/<user>/ das SFTP-Home (mit laravel/ und public_html/),
# während /usr/www/users/<user> direkt auf public_html/ gemountet ist.
# Deshalb zeigt __DIR__.'/../' auf /usr/www/users/ statt /usr/home/<user>/.
sed -i \
    -e "s#__DIR__\.'/\.\./storage/framework/maintenance\.php'#str_replace('/www/users/', '/home/', __DIR__).'/laravel/storage/framework/maintenance.php'#" \
    -e "s#__DIR__\.'/\.\./vendor/autoload\.php'#str_replace('/www/users/', '/home/', __DIR__).'/laravel/vendor/autoload.php'#" \
    -e "s#__DIR__\.'/\.\./bootstrap/app\.php'#str_replace('/www/users/', '/home/', __DIR__).'/laravel/bootstrap/app.php'#" \
    "$DIST/public_html/index.php"

echo "==> noindex ergänzen"
cat >> "$DIST/public_html/.htaccess" <<'HTACCESS'

# fail4free.de: bis auf Weiteres nicht indexieren
<IfModule mod_headers.c>
    Header set X-Robots-Tag "noindex, nofollow"
</IfModule>
HTACCESS
printf 'User-agent: *\nDisallow: /\n' > "$DIST/public_html/robots.txt"

echo "==> Schreibrechte setzen"
chmod -R 0775 "$DIST/laravel/storage" "$DIST/laravel/bootstrap/cache"

if [[ "$DO_UPLOAD" == true ]]; then
    echo "==> SFTP-Upload via lftp"

    if ! command -v lftp >/dev/null 2>&1; then
        echo "Fehler: lftp ist nicht installiert (z. B. sudo zypper install lftp)." >&2
        exit 1
    fi

    if [[ -f "$PROJECT_ROOT/deploy/.env" ]]; then
        set -a
        # shellcheck disable=SC1091
        source "$PROJECT_ROOT/deploy/.env"
        set +a
    fi

    if [[ -z "${SFTP_HOST:-}" && -t 0 ]]; then
        read -r -p "SFTP-Host: " SFTP_HOST
    fi
    if [[ -z "${SFTP_USER:-}" && -t 0 ]]; then
        read -r -p "SFTP-User: " SFTP_USER
    fi
    if [[ -z "${SFTP_PASSWORD:-}" && -t 0 ]]; then
        read -r -s -p "SFTP-Passwort: " SFTP_PASSWORD
        echo
    fi

    : "${SFTP_HOST:?SFTP_HOST ist nicht gesetzt}"
    : "${SFTP_USER:?SFTP_USER ist nicht gesetzt}"
    : "${SFTP_PASSWORD:?SFTP_PASSWORD ist nicht gesetzt}"
    SFTP_PORT="${SFTP_PORT:-22}"

    # .env und Laufzeit-Daten auf dem Server schützen; .well-known/ für Let's Encrypt behalten.
    lftp <<LFTP
set net:max-retries 2
set sftp:auto-confirm yes
open -u "$SFTP_USER,$SFTP_PASSWORD" "sftp://$SFTP_HOST:$SFTP_PORT"
mirror --reverse --delete --parallel=4 \
    --exclude-glob .env \
    --exclude ^storage/logs/ \
    --exclude ^storage/app/ \
    --exclude ^storage/framework/sessions/ \
    "$DIST/laravel" laravel
mirror --reverse --delete --parallel=4 \
    --exclude-glob .well-known/ \
    "$DIST/public_html" public_html
bye
LFTP

    cat <<EOF

Upload abgeschlossen.
Nächster Schritt:
  https://fail4free.de/__deploy/<DEPLOY_KEY> aufrufen (Migrationen + Caches).
EOF
else
    cat <<EOF

Fertig. Bereit zum Hochladen:
  dist/laravel/      -> ~/laravel/       (App, NICHT über Web erreichbar)
  dist/public_html/  -> ~/public_html/   (DocumentRoot)

Nächste Schritte:
  1. Entweder mit "bash deploy/deploy.sh --upload" per lftp hochladen
     oder beide Ordner per FileZilla ins Home-Verzeichnis übertragen.
  2. Falls noch nicht vorhanden: ~/laravel/.env auf dem Server anlegen
     (wird nie mit hochgeladen — siehe .env.example und deploy/README.md).
  3. Einmal aufrufen: https://fail4free.de/__deploy/<DEPLOY_KEY>
EOF
fi
