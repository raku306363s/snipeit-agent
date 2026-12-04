#!/usr/bin/env bash
# Removes the Hardware Inventory tab. Usage (as root): bash uninstall.sh [/var/www/snipe-it]
set -euo pipefail
SNIPE="${1:-/var/www/snipe-it}"
LAYOUT="$SNIPE/resources/views/layouts/default.blade.php"
OWNER="$(stat -c '%U' "$SNIPE/artisan")"

sed -i '/HWINV-START/,/HWINV-END/d' "$LAYOUT"
sed -i '/routes\/web\/hardware-inventory.php/d' "$SNIPE/routes/web.php"
rm -rf "$SNIPE/resources/views/hardware-inventory" "$SNIPE/routes/web/hardware-inventory.php" \
  "$SNIPE/app/Helpers/HardwareInventory.php" "$SNIPE/config/hwinventory.php"
cd "$SNIPE"
sudo -u "$OWNER" php artisan view:clear
sudo -u "$OWNER" php artisan route:clear
sudo -u "$OWNER" php artisan config:clear
echo "Hardware Inventory tab removed. (Category and group in Snipe-IT are left as they are.)"
