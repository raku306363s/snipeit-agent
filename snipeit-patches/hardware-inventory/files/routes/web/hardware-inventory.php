<?php
// Hardware Inventory tab (custom WiSilica patch, see snipeit-agent repo: snipeit-patches/hardware-inventory)

use App\Helpers\HardwareInventory;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->get('hardware-inventory', function () {
    abort_unless(HardwareInventory::canView(), 403);

    return view('hardware-inventory.index', [
        'categoryIds' => HardwareInventory::categoryIds(),
    ]);
})->name('hardware-inventory.index');
