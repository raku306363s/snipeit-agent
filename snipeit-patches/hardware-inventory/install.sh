#!/usr/bin/env bash
# Adds a "Hardware Inventory" sidebar tab to Snipe-IT (tested against v8.2.2-pre).
# Re-run after every Snipe-IT upgrade (upgrades overwrite the sidebar file).
# Usage (as root):  bash install.sh [/var/www/snipe-it]
set -euo pipefail

SNIPE="${1:-/var/www/snipe-it}"
HERE="$(cd "$(dirname "$0")" && pwd)"
LAYOUT="$SNIPE/resources/views/layouts/default.blade.php"
WEBROUTES="$SNIPE/routes/web.php"
REQUIRE_LINE="require base_path('routes/web/hardware-inventory.php'); // HWINV custom patch"
ANCHOR="                        @can('view', \\App\\Models\\License::class)"
BACKUP="/root/hwinv-backup-$(date +%Y%m%d-%H%M%S)"

[ -f "$SNIPE/artisan" ] || { echo "No Snipe-IT found at $SNIPE"; exit 1; }
OWNER="$(stat -c '%U:%G' "$SNIPE/artisan")"
echo "Snipe-IT: $SNIPE ($(grep -oP "'full_app_version' => '\K[^']+" "$SNIPE/config/version.php" || echo unknown))"

mkdir -p "$BACKUP"
cp -a "$LAYOUT" "$WEBROUTES" "$BACKUP/"
echo "Backed up default.blade.php and web.php to $BACKUP"

# 1. Our own files (new files only, nothing upstream is replaced)
cp -r "$HERE/files/." "$SNIPE/"
chown "$OWNER" "$SNIPE/config/hwinventory.php" "$SNIPE/app/Helpers/HardwareInventory.php" \
  "$SNIPE/routes/web/hardware-inventory.php"
chown -R "$OWNER" "$SNIPE/resources/views/hardware-inventory"

# 2. Route file
if ! grep -qF "routes/web/hardware-inventory.php" "$WEBROUTES"; then
  printf '\n%s\n' "$REQUIRE_LINE" >> "$WEBROUTES"
  echo "Added route include to routes/web.php"
fi

# 3. Sidebar entry, inserted just above Licenses in the left sidebar
if grep -q "HWINV-START" "$LAYOUT"; then
  echo "Sidebar entry already present"
else
  n=$(grep -cxF "$ANCHOR" "$LAYOUT" || true)
  if [ "$n" != "1" ]; then
    echo "Could not find a unique sidebar anchor (found $n). Nothing changed in the sidebar."
    echo "Restore with: cp $BACKUP/* to their places, or send this output to Claude."
    exit 1
  fi
  # Pass values through ENVIRON: awk -v would eat the backslashes in \App\Models\...
  SNIP="$HERE/sidebar-snippet.blade.php" ANCHOR="$ANCHOR" awk '
    $0 == ENVIRON["ANCHOR"] { while ((getline line < ENVIRON["SNIP"]) > 0) print line }
    { print }' "$LAYOUT" > "$LAYOUT.new"
  if ! grep -q "HWINV-START" "$LAYOUT.new"; then
    rm -f "$LAYOUT.new"
    echo "Sidebar insert failed; default.blade.php left unchanged."
    exit 1
  fi
  cat "$LAYOUT.new" > "$LAYOUT" && rm -f "$LAYOUT.new"
  echo "Added Hardware Inventory to the sidebar"
fi

# 4. Clear caches (re-cache config/routes only if they were cached before)
cd "$SNIPE"
HAD_CONFIG_CACHE=0; [ -f bootstrap/cache/config.php ] && HAD_CONFIG_CACHE=1
HAD_ROUTE_CACHE=0; ls bootstrap/cache/routes*.php >/dev/null 2>&1 && HAD_ROUTE_CACHE=1
sudo -u "${OWNER%%:*}" php artisan view:clear
sudo -u "${OWNER%%:*}" php artisan route:clear
sudo -u "${OWNER%%:*}" php artisan config:clear
if [ $HAD_CONFIG_CACHE = 1 ]; then sudo -u "${OWNER%%:*}" php artisan config:cache; fi
if [ $HAD_ROUTE_CACHE = 1 ]; then sudo -u "${OWNER%%:*}" php artisan route:cache; fi
sudo -u "${OWNER%%:*}" php artisan route:list --name=hardware-inventory

echo
echo "Done. Backup: $BACKUP"
echo "Next: create the category and group described in README.md, then reload Snipe-IT."
