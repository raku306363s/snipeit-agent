# Hardware Inventory tab for Snipe-IT

Adds a **Hardware Inventory** item to Snipe-IT's left sidebar (just above Licenses).
It opens a normal asset list (same columns, search, export and bulk actions as Assets)
showing only assets whose model is in the configured category. **Create New** opens the
standard Assets form.

Only these people see the tab and can open the page:

- Super users and admins
- Members of the Snipe-IT permission group **Hardware Inventory**

Tested against Snipe-IT v8.2.2-pre.

## What it changes

New files (nothing upstream is replaced):

- `config/hwinventory.php`
- `app/Helpers/HardwareInventory.php`
- `routes/web/hardware-inventory.php`
- `resources/views/hardware-inventory/index.blade.php`

Edited upstream files (backed up to `/root/hwinv-backup-<date>/` first):

- `routes/web.php`: one `require` line at the end
- `resources/views/layouts/default.blade.php`: sidebar block between `HWINV-START` and `HWINV-END`

## Install (dev first: snipeitdev, 192.168.1.35)

1. Copy this folder to the server, for example from your PC:
   `scp -r C:\snipeit-agent\snipeit-patches\hardware-inventory wisilica@192.168.1.35:/tmp/`
2. On the server: `sudo bash /tmp/hardware-inventory/install.sh`
3. Optional shortcut for steps 4-5 plus the custom fields (Tool Type, Interface, Supported Chips / Product,
   Project, Operating Voltage, Firmware Version, Condition, Last Checked):
   `cd /var/www/snipe-it && sudo -u wisilica php /tmp/hardware-inventory/setup-fieldset.php`
   Safe to re-run; existing items with the same name are reused.
4. In Snipe-IT, **Settings > Categories > Create New**: name `Hardware Inventory`, type **Asset**.
   Create models in that category (or move existing models into it).
5. **Settings > Permission Groups > Create New**: name `Hardware Inventory`.
   Grant **Assets: View, Create, Edit** (plus Checkout/Checkin if needed). The list loads
   through the assets API, so View is required.
6. **People**: edit Roopak, Nofaul, Jayesh and add them to the `Hardware Inventory` group.

## Settings (optional, in `.env`)

| Variable | Default | Meaning |
|---|---|---|
| `HWINV_CATEGORIES` | `Hardware Inventory` | Comma-separated category names shown in the tab |
| `HWINV_GROUP` | `Hardware Inventory` | Permission group allowed to open the tab |
| `HWINV_LABEL` | `Hardware Inventory` | Sidebar and page title |

After editing `.env`, run `php artisan config:clear` (as the web owner).

## Limits

- Snipe-IT permissions are per module. Anyone with Assets View can still find these
  assets in the main **Assets** list; the tab only restricts who sees the tab itself.
- Snipe-IT upgrades overwrite `default.blade.php` and `web.php`. Before upgrading run
  `sudo bash uninstall.sh`, upgrade, then run `install.sh` again.

## Remove

`sudo bash /tmp/hardware-inventory/uninstall.sh`
