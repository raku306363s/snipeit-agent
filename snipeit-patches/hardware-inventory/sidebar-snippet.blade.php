                        {{-- HWINV-START: Hardware Inventory tab (custom WiSilica patch) --}}
                        @if (\App\Helpers\HardwareInventory::canView())
                            <li id="hardware-inventory-sidenav-option"{!! (request()->is('hardware-inventory*') ? ' class="active"' : '') !!}>
                                <a href="{{ route('hardware-inventory.index') }}">
                                    <i class="fas fa-server fa-fw" aria-hidden="true"></i>
                                    <span>{{ config('hwinventory.label') }}</span>
                                </a>
                            </li>
                        @endif
                        {{-- HWINV-END --}}
