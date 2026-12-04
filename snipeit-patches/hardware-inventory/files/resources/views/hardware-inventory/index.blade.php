{{-- Hardware Inventory tab (custom WiSilica patch, see snipeit-agent repo: snipeit-patches/hardware-inventory) --}}
@extends('layouts/default')

@section('title')
{{ config('hwinventory.label') }}
@parent
@stop

@section('header_right')
  @can('create', \App\Models\Asset::class)
    <a href="{{ route('hardware.create') }}" class="btn btn-primary pull-right">
      {{ trans('general.create') }}
    </a>
  @endcan
@stop

@section('content')
<div class="row">
  <div class="col-md-12">
    <div class="box">
      <div class="box-body">
        @if (count($categoryIds) == 0)
          <div class="alert alert-warning">
            No category named "{{ config('hwinventory.categories') }}" was found.
            Create it under Settings &gt; Categories (type: Asset), or set HWINV_CATEGORIES in .env.
          </div>
        @else
          <div class="row">
            <div class="col-md-12">
              @include('partials.asset-bulk-actions', ['status' => null])

              <table
                data-columns="{{ \App\Presenters\AssetPresenter::dataTableLayout() }}"
                data-cookie-id-table="hardwareInventoryListingTable"
                data-id-table="hardwareInventoryListingTable"
                data-side-pagination="server"
                data-show-footer="true"
                data-sort-order="asc"
                data-sort-name="name"
                data-toolbar="#assetsBulkEditToolbar"
                data-bulk-button-id="#bulkAssetEditButton"
                data-bulk-form-id="#assetsBulkForm"
                data-buttons="assetButtons"
                id="hardwareInventoryListingTable"
                class="table table-striped snipe-table"
                data-url="{{ route('api.assets.index', ['category_id' => implode(',', $categoryIds)]) }}"
                data-export-options='{
                "fileName": "export-hardware-inventory-{{ date('Y-m-d') }}",
                "ignoreColumn": ["actions","image","change","checkbox","checkincheckout","icon"]
                }'>
              </table>
            </div>
          </div>
        @endif
      </div>
    </div>
  </div>
</div>
@stop

@section('moar_scripts')
@include('partials.bootstrap-table')
@stop
