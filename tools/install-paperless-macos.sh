#!/usr/bin/env bash
# paperless-ngx ohne Docker auf macOS (Apple Silicon) installieren
# SPDX-License-Identifier: AGPL-3.0-or-later
#
# Aufruf:
#   bash install-paperless-macos.sh              # installieren oder aktualisieren
#   bash install-paperless-macos.sh --status     # Dienste anzeigen
#   bash install-paperless-macos.sh --stop       # Dienste stoppen
#   bash install-paperless-macos.sh --start      # Dienste starten
#   bash install-paperless-macos.sh --uninstall  # Programm + Dienste entfernen, Daten bleiben
#
# Anpassbar: PAPERLESS_VERSION=3.5.1  PAPERLESS_HOME=~/Paperless  PAPERLESS_PORT=8000
#
# Hinweis: Ohne Docker ist paperless-ngx auf macOS nicht offiziell unterstützt.
# Getestet wurde der Ablauf (uv.lock, Konfiguration, Dienste) unter Linux;
# die macOS-Teile (Homebrew, launchd) sind ungetestet.
set -euo pipefail

VERSION="${PAPERLESS_VERSION:-3.5.1}"
PL_HOME="${PAPERLESS_HOME:-$HOME/Paperless}"
PORT="${PAPERLESS_PORT:-8000}"
APP="$PL_HOME/app"
CONF="$PL_HOME/paperless.conf"
LOGS="$PL_HOME/logs"
AGENTS="$HOME/Library/LaunchAgents"
PREFIX="de.betreuung.paperless"
SERVICES=(web consumer worker scheduler)
GUI="gui/$(id -u)"

log()  { printf '\n\033[1;34m==> %s\033[0m\n' "$*"; }
warn() { printf '\033[1;33mWarnung: %s\033[0m\n' "$*"; }
die()  { printf '\033[1;31mFehler: %s\033[0m\n' "$*" >&2; exit 1; }

stop_services() {
  for s in "${SERVICES[@]}"; do
    launchctl bootout "$GUI/$PREFIX.$s" >/dev/null 2>&1 || true
  done
}

start_services() {
  for s in "${SERVICES[@]}"; do
    launchctl bootout "$GUI/$PREFIX.$s" >/dev/null 2>&1 || true
    launchctl bootstrap "$GUI" "$AGENTS/$PREFIX.$s.plist"
  done
}

status_services() {
  for s in "${SERVICES[@]}"; do
    if launchctl print "$GUI/$PREFIX.$s" >/dev/null 2>&1; then
      state="$(launchctl print "$GUI/$PREFIX.$s" | awk -F'= ' '/^\tstate/{print $2; exit}')"
      printf '  %-10s %s\n' "$s" "${state:-geladen}"
    else
      printf '  %-10s nicht geladen\n' "$s"
    fi
  done
  printf '  Web:       '
  curl -s -o /dev/null -w '%{http_code}\n' "http://localhost:$PORT/accounts/login/" || echo "nicht erreichbar"
}

case "${1:-}" in
  --status) status_services; exit 0 ;;
  --stop)   stop_services; echo "Gestoppt."; exit 0 ;;
  --start)  start_services; echo "Gestartet."; exit 0 ;;
  --uninstall)
    log "Entferne paperless-ngx (Programm und Dienste)"
    stop_services
    for s in "${SERVICES[@]}"; do rm -f "$AGENTS/$PREFIX.$s.plist"; done
    rm -rf "$APP"
    echo
    echo "Erhalten geblieben (bewusst): $PL_HOME/{data,media,consume,logs} und $CONF"
    echo "Komplett löschen inklusive aller Dokumente:  rm -rf \"$PL_HOME\""
    echo "Redis stoppen, falls sonst nicht gebraucht:   brew services stop redis"
    exit 0 ;;
  "") ;;
  *) die "Unbekannte Option: $1" ;;
esac

# ---------------------------------------------------------------- Voraussetzungen
log "Prüfe Voraussetzungen"
[[ "$(uname -s)" == "Darwin" ]] || die "Dieses Skript ist für macOS."
[[ "$(uname -m)" == "arm64" ]] || die "Nur Apple Silicon (M1 oder neuer): paperless liefert für Intel-Macs keine passenden Pakete."
MACOS_MAJOR="$(sw_vers -productVersion | cut -d. -f1)"
(( MACOS_MAJOR >= 14 )) || die "macOS 14 (Sonoma) oder neuer nötig, gefunden: $(sw_vers -productVersion)."
command -v brew >/dev/null || die "Homebrew nicht gefunden."
FREE_GB="$(df -g "$HOME" | awk 'NR==2{print $4}')"
(( FREE_GB >= 8 )) || warn "Nur ${FREE_GB} GB frei. paperless braucht mit allen Bibliotheken rund 4 GB, dazu Platz für Dokumente."
echo "  macOS $(sw_vers -productVersion), Apple Silicon, ${FREE_GB} GB frei"

# ---------------------------------------------------------------- 1. Homebrew-Pakete
log "Installiere Systempakete (Texterkennung, PDF-Werkzeuge, Redis)"
PKGS=(uv redis tesseract tesseract-lang ghostscript qpdf unpaper pngquant poppler libmagic)
for p in "${PKGS[@]}"; do
  brew list --formula "$p" >/dev/null 2>&1 || brew install "$p"
done
brew services start redis >/dev/null 2>&1 || brew services restart redis
tesseract --list-langs 2>/dev/null | grep -qx deu || die "Deutsches Sprachpaket für Tesseract fehlt (brew install tesseract-lang)."

# ---------------------------------------------------------------- 2. Programm herunterladen
log "Lade paperless-ngx $VERSION"
mkdir -p "$PL_HOME"/{data,media,consume,logs}
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
URL="https://github.com/paperless-ngx/paperless-ngx/releases/download/v$VERSION/paperless-ngx-v$VERSION.tar.xz"
curl -fL --progress-bar -o "$TMP/paperless.tar.xz" "$URL" || die "Download fehlgeschlagen: $URL"
tar -xf "$TMP/paperless.tar.xz" -C "$TMP"
[[ -f "$TMP/paperless-ngx/uv.lock" ]] || die "Unerwarteter Aufbau des Archivs."

if [[ -d "$APP" ]]; then
  log "Vorhandene Installation gefunden – Update"
  stop_services
  # Laut Anleitung: alten Programmordner nicht überschreiben, sondern ersetzen.
  OLD="$PL_HOME/app.alt-$(date +%Y%m%d-%H%M%S)"
  mv "$APP" "$OLD"
  echo "  Alte Version liegt in $OLD (nach erfolgreichem Test löschbar)."
fi
mv "$TMP/paperless-ngx" "$APP"
rm -f "$APP/paperless.conf"   # Beispielkonfiguration; benutzt wird $CONF

# ---------------------------------------------------------------- 3. Python-Umgebung
log "Installiere Python-Bibliotheken (dauert einige Minuten, ca. 3–4 GB)"
(cd "$APP" && uv sync --frozen --no-dev --extra webserver --python 3.13)
PY="$APP/.venv/bin/python"

# ---------------------------------------------------------------- 4. Konfiguration
if [[ -f "$CONF" ]]; then
  log "Konfiguration $CONF bleibt unverändert"
else
  log "Schreibe Konfiguration $CONF"
  cat > "$CONF" <<EOF
# paperless-ngx – Konfiguration (Doku: https://docs.paperless-ngx.com/configuration/)
PAPERLESS_REDIS=redis://localhost:6379
PAPERLESS_DBENGINE=sqlite
PAPERLESS_DATA_DIR=$PL_HOME/data
PAPERLESS_MEDIA_ROOT=$PL_HOME/media
PAPERLESS_CONSUMPTION_DIR=$PL_HOME/consume
PAPERLESS_SECRET_KEY=$(openssl rand -hex 32)
PAPERLESS_URL=http://localhost:$PORT
PAPERLESS_ALLOWED_HOSTS=localhost,127.0.0.1
PAPERLESS_BIND_ADDR=127.0.0.1
PAPERLESS_PORT=$PORT
PAPERLESS_TIME_ZONE=Europe/Berlin
PAPERLESS_OCR_LANGUAGE=deu+eng
# Massenscans: Unterordner mit einlesen, Trennblätter mit Barcode "PATCHT" teilen den Stapel
PAPERLESS_CONSUMER_RECURSIVE=true
PAPERLESS_CONSUMER_ENABLE_BARCODES=true
EOF
  chmod 600 "$CONF"
fi

# ---------------------------------------------------------------- 5. Datenbank
log "Richte Datenbank ein"
export PAPERLESS_CONFIGURATION_PATH="$CONF"
(cd "$APP/src" && "$PY" manage.py migrate --no-input >/dev/null)
(cd "$APP/src" && "$PY" manage.py shell -c "
from documents.models import Tag
t, neu = Tag.objects.get_or_create(name='Posteingang', defaults={'is_inbox_tag': True, 'color': '#e5534b'})
print('  Tag Posteingang:', 'angelegt' if neu else 'vorhanden')
")

# ---------------------------------------------------------------- 6. Dienste (launchd)
log "Richte Hintergrunddienste ein"
mkdir -p "$AGENTS"
BIN="$APP/.venv/bin"

write_plist() {  # name, extra-env-xml, args...
  local name="$1" env_extra="$2"; shift 2
  local args=""
  for a in "$@"; do args+="        <string>$a</string>"$'\n'; done
  cat > "$AGENTS/$PREFIX.$name.plist" <<EOF
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0">
<dict>
    <key>Label</key><string>$PREFIX.$name</string>
    <key>ProgramArguments</key>
    <array>
$args    </array>
    <key>WorkingDirectory</key><string>$APP/src</string>
    <key>EnvironmentVariables</key>
    <dict>
        <key>PATH</key><string>$BIN:/opt/homebrew/bin:/opt/homebrew/sbin:/usr/bin:/bin:/usr/sbin:/sbin</string>
        <key>PAPERLESS_CONFIGURATION_PATH</key><string>$CONF</string>
        <key>OBJC_DISABLE_INITIALIZE_FORK_SAFETY</key><string>YES</string>
$env_extra    </dict>
    <key>RunAtLoad</key><true/>
    <key>KeepAlive</key><true/>
    <key>ThrottleInterval</key><integer>60</integer>
    <key>StandardOutPath</key><string>$LOGS/$name.log</string>
    <key>StandardErrorPath</key><string>$LOGS/$name.log</string>
</dict>
</plist>
EOF
}

WEB_ENV="        <key>GRANIAN_HOST</key><string>127.0.0.1</string>
        <key>GRANIAN_PORT</key><string>$PORT</string>
        <key>GRANIAN_WORKERS</key><string>1</string>
"
write_plist web       "$WEB_ENV" "$BIN/granian" --interface asginl --ws --loop uvloop paperless.asgi:application
write_plist consumer  ""         "$PY" manage.py document_consumer
# --pool solo: kein fork() – Celerys Standard-Pool forkt nach dem Laden von torch/numpy,
# was auf macOS zu Abstürzen („Python wurde unerwartet beendet“) führen kann.
write_plist worker    ""         "$BIN/celery" --app paperless worker --loglevel INFO --pool solo
write_plist scheduler ""         "$BIN/celery" --app paperless beat --loglevel INFO
for s in "${SERVICES[@]}"; do plutil -lint -s "$AGENTS/$PREFIX.$s.plist" || die "plist $s fehlerhaft"; done
start_services

# ---------------------------------------------------------------- 7. Prüfen
log "Warte auf den Start (bis zu 2 Minuten)"
CODE=000
for _ in $(seq 1 60); do
  CODE="$(curl -s -o /dev/null -w '%{http_code}' "http://localhost:$PORT/accounts/login/" || true)"
  [[ "$CODE" == "200" ]] && break
  sleep 2
done
status_services
[[ "$CODE" == "200" ]] || warn "Weboberfläche antwortet nicht (HTTP $CODE). Logs: $LOGS/web.log"

cat <<EOF

$( [[ "$CODE" == "200" ]] && printf '\033[1;32mpaperless-ngx %s läuft.\033[0m' "$VERSION" )

  Öffnen:          http://localhost:$PORT
                   Beim ersten Aufruf legst du das Admin-Konto an.
  Eingangsordner:  $PL_HOME/consume
                   Dateien hier ablegen → werden eingelesen, Texterkennung,
                   Tag „Posteingang“. Der Ordner leert sich danach von selbst.
  Daten:           $PL_HOME/media (Dokumente), $PL_HOME/data (Datenbank, Index)
  Logs:            $LOGS
  Status:          bash $0 --status

  Scanner direkt in den Ordner scannen lassen:
    Systemeinstellungen → Allgemein → Teilen → Dateifreigabe → Ordner
    „$PL_HOME/consume“ hinzufügen, im Scanner als SMB-Ziel eintragen.

  Stapel trennen: Ein Trennblatt mit dem Barcode „PATCHT“ zwischen die
  Schreiben legen; paperless teilt dort und verwirft das Trennblatt.

  BACKUP: $PL_HOME regelmäßig sichern (Time Machine reicht), solange die
  Dienste gestoppt sind oder per: cd "$APP/src" && "$PY" manage.py document_exporter <Zielordner>
EOF
open "http://localhost:$PORT" 2>/dev/null || true
