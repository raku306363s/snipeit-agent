<?php
/*
 * Hardware Inventory: creates the category, permission group, custom fields and fieldset.
 * Safe to re-run: anything that already exists (by name) is reused, not changed.
 *
 * Usage (as root, on the Snipe-IT server):
 *   cd /var/www/snipe-it && sudo -u wisilica php /tmp/hardware-inventory/setup-fieldset.php
 */

if (! file_exists('artisan')) {
    fwrite(STDERR, "Run this from the Snipe-IT folder (cd /var/www/snipe-it).\n");
    exit(1);
}
require getcwd().'/vendor/autoload.php';
$app = require getcwd().'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\AssetModel;
use App\Models\Category;
use App\Models\CustomField;
use App\Models\CustomFieldset;
use App\Models\Group;
use Illuminate\Support\Facades\DB;

$NAME = config('hwinventory.group', 'Hardware Inventory');
$CATEGORY = trim(explode(',', config('hwinventory.categories', 'Hardware Inventory'))[0]);

function fail($what, $model)
{
    fwrite(STDERR, "Could not save $what: ".json_encode($model->getErrors())."\n");
    exit(1);
}

// 1. Category
$cat = Category::where('name', $CATEGORY)->where('category_type', 'asset')->first();
if (! $cat) {
    $cat = new Category(['name' => $CATEGORY, 'category_type' => 'asset']);
    $cat->save() || fail('category', $cat);
    echo "Created category '$CATEGORY'\n";
} else {
    echo "Category '$CATEGORY' already exists\n";
}

// 2. Permission group
$group = Group::where('name', $NAME)->first();
if (! $group) {
    $group = new Group(['name' => $NAME, 'permissions' => json_encode([
        'assets.view' => '1', 'assets.create' => '1', 'assets.edit' => '1',
        'assets.checkout' => '1', 'assets.checkin' => '1', 'assets.audit' => '1',
    ])]);
    $group->save() || fail('group', $group);
    echo "Created permission group '$NAME' (Assets: view, create, edit, checkout, checkin, audit)\n";
} else {
    echo "Permission group '$NAME' already exists (permissions left as they are)\n";
}

// 3. Custom fields
$fields = [
    ['Tool Type', 'listbox', 'ANY', "Programmer\nTTL/USB-UART\nJig\nDebugger\nOther"],
    ['Interface', 'listbox', 'ANY', "SWD\nJTAG\nUART\nSPI\nI2C\nUSB\nOther"],
    ['Supported Chips / Product', 'text', 'ANY', null],
    ['Project', 'text', 'ANY', null],
    ['Operating Voltage', 'listbox', 'ANY', "1.8V\n3.3V\n5V\nAdjustable"],
    ['Firmware Version', 'text', 'ANY', null],
    ['Condition', 'listbox', 'ANY', "Working\nNeeds repair\nDamaged"],
    ['Last Checked', 'text', 'DATE', null],
];

$fieldset = CustomFieldset::where('name', $NAME)->first();
if (! $fieldset) {
    $fieldset = new CustomFieldset(['name' => $NAME]);
    $fieldset->save() || fail('fieldset', $fieldset);
    echo "Created fieldset '$NAME'\n";
} else {
    echo "Fieldset '$NAME' already exists\n";
}

$pivot = fn () => DB::table('custom_field_custom_fieldset')->where('custom_fieldset_id', $fieldset->id);
$order = (int) $pivot()->max('order');
foreach ($fields as [$fname, $element, $format, $values]) {
    $field = CustomField::where('name', $fname)->first();
    if (! $field) {
        $field = new CustomField();
        $field->name = $fname;
        $field->element = $element;
        $field->format = $format;
        $field->field_values = $values;
        $field->show_in_listview = 1;
        $field->save() || fail("field '$fname'", $field);
        echo "  Created field '$fname'\n";
    } else {
        echo "  Field '$fname' already exists, reusing it\n";
    }
    if (! $pivot()->where('custom_field_id', $field->id)->exists()) {
        $fieldset->fields()->attach($field->id, ['required' => 0, 'order' => ++$order]);
        echo "  Added '$fname' to fieldset\n";
    }
}

// 4. Point existing models in the category (without a fieldset) at this fieldset
$n = AssetModel::where('category_id', $cat->id)->whereNull('fieldset_id')->update(['fieldset_id' => $fieldset->id]);
echo "Linked $n existing model(s) in '$CATEGORY' to the fieldset\n";

echo "\nDone. When you create a model in '$CATEGORY', set its Fieldset to '$NAME'.\n";
