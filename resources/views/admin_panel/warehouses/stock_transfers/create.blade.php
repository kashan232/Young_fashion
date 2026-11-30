@extends('admin_panel.layout.app')

@section('content')
    <style>
        .transfer-card {
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04);
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .transfer-header {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            color: white;
            padding: 20px 25px;
            border-radius: 16px 16px 0 0;
        }

        .transfer-table th {
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #475569;
            background: #f1f5f9;
            padding: 12px 14px;
        }

        .transfer-table td {
            padding: 10px 14px;
            vertical-align: middle;
        }

        .size-badge {
            font-size: 0.85rem;
            font-weight: 700;
            padding: 4px 8px;
            border-radius: 6px;
        }

        .pill-size {
            transition: all 0.2s ease;
            user-select: none;
        }

        .pill-size:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .modal-header-variants {
            background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%);
            color: white;
            padding: 18px 25px;
        }

        .btn-xs {
            padding: 3px 9px;
            font-size: 0.74rem;
            line-height: 1.2;
            border-radius: 20px;
        }

        .multi-size-panel {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 6px 10px;
        }

        .vmodal-chip {
            cursor: pointer;
            transition: all 0.15s ease-in-out;
            user-select: none;
        }
        .vmodal-chip.active {
            background-color: #3b82f6 !important;
            color: #fff !important;
            border-color: #2563eb !important;
        }

        @media (min-width: 992px) {
            .modal-xl-custom {
                max-width: 1100px !important;
                width: 92% !important;
            }
        }
    </style>

    <div class="container-fluid px-3 px-md-4 py-2">
        <div class="card transfer-card border-0 mb-4">
            <div class="transfer-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="mb-0 fw-bold text-white"><i class="fas fa-exchange-alt me-2 text-primary"></i> Transfer Warehouse Stock</h5>
                    <p class="text-white-50 mb-0 small">Transfer inventory between warehouses or to retail shop with live variant & size-level stock tracking</p>
                </div>
                <a href="{{ route('stock_transfers.index') }}" class="btn btn-outline-light rounded-pill btn-sm px-3">
                    <i class="fas fa-arrow-left me-1"></i> Back to Transfer List
                </a>
            </div>

            <div class="card-body p-4">
                <form action="{{ route('stock_transfers.store') }}" method="POST" id="transferForm">
                    @csrf

                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show rounded-3" role="alert">
                            <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show rounded-3" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif
                    @if (isset($errors) && $errors->any())
                        <div class="alert alert-danger rounded-3">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- Warehouse Selection Section -->
                    <div class="row g-3 mb-4 p-3 bg-light rounded-3 border align-items-center">
                        <div class="col-md-5">
                            <label class="form-label fw-bold text-dark small text-uppercase">
                                <i class="fas fa-warehouse text-danger me-1"></i> From Warehouse (Source)
                            </label>
                            <select name="from_warehouse_id" id="from_warehouse_id" class="form-select form-control" required>
                                <option value="">-- Select Source Warehouse --</option>
                                @foreach ($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}" {{ (isset($selectedWarehouseId) && $selectedWarehouseId == $warehouse->id) ? 'selected' : '' }}>
                                        {{ $warehouse->warehouse_name }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted d-block mt-1">Stock will be deducted from this warehouse.</small>
                        </div>

                        <div class="col-md-2 text-center d-flex flex-column justify-content-center align-items-center">
                            <div class="rounded-circle bg-white border shadow-sm p-2 my-2 text-muted">
                                <i class="fas fa-arrow-right fa-lg text-primary d-none d-md-inline"></i>
                                <i class="fas fa-arrow-down fa-lg text-primary d-inline d-md-none"></i>
                            </div>
                        </div>

                        <div class="col-md-5">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label fw-bold text-dark small text-uppercase mb-0">
                                    <i class="fas fa-store text-success me-1"></i> Destination
                                </label>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" name="to_shop" value="1" id="toShop" {{ !empty($toShop) ? 'checked' : '' }}>
                                    <label class="form-check-label small fw-semibold text-primary" for="toShop">Transfer to Shop</label>
                                </div>
                            </div>
                            <div id="toWarehouseWrapper">
                                <select name="to_warehouse_id" id="to_warehouse_id" class="form-select form-control" {{ !empty($toShop) ? 'disabled' : '' }}>
                                    <option value="">-- Select Destination Warehouse --</option>
                                    @foreach ($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}">{{ $warehouse->warehouse_name }}</option>
                                    @endforeach
                                </select>
                                <small class="text-muted d-block mt-1" id="toWhHelp">
                                    @if (!empty($toShop))
                                        <i class="fas fa-check-circle text-success me-1"></i> Stock will be transferred directly to <strong>Main Shop</strong> (POS retail showroom stock).
                                    @else
                                        Stock will be credited to this warehouse.
                                    @endif
                                </small>
                            </div>
                        </div>
                    </div>

                    <!-- Products & Variants Table -->
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold text-dark mb-0">
                            <i class="fas fa-boxes me-1 text-primary"></i> Transfer Items & Variant Sizes
                        </h6>
                        <span class="badge bg-light text-muted border" id="rowCounter">1 Item</span>
                    </div>

                    <div class="table-responsive rounded-3 border mb-3">
                        <table class="table table-hover align-middle transfer-table mb-0" id="product_table">
                            <thead>
                                <tr>
                                    <th style="width: 33%;">Product</th>
                                    <th style="width: 35%;">Size / Variant</th>
                                    <th style="width: 12%;" class="text-center">Avail. Stock</th>
                                    <th style="width: 15%;" class="text-center">Transfer Qty</th>
                                    <th style="width: 5%;" class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody id="product_body">
                                <tr class="product_row">
                                    <td>
                                        <select name="product_id[]" class="form-control form-select product-select" required>
                                            <option value="">-- Select Product --</option>
                                            @php
                                                $inStock = $products->filter(fn($p) => $p->warehouse_pieces > 0);
                                                $outStock = $products->filter(fn($p) => $p->warehouse_pieces <= 0);
                                            @endphp
                                            @if ($inStock->isNotEmpty())
                                                <optgroup label="Available in this Warehouse">
                                                    @foreach ($inStock as $p)
                                                        <option value="{{ $p->id }}" {{ (isset($selectedProductId) && $selectedProductId == $p->id) ? 'selected' : '' }}>
                                                            {{ $p->item_name }} ({{ $p->item_code }}){{ $p->has_variants ? ' (Sizes Available)' : '' }} — [{{ $p->warehouse_pieces }} Pcs in WH]
                                                        </option>
                                                    @endforeach
                                                </optgroup>
                                            @endif
                                            @if ($outStock->isNotEmpty())
                                                <optgroup label="Other Products (0 Stock in this WH)">
                                                    @foreach ($outStock as $p)
                                                        <option value="{{ $p->id }}" {{ (isset($selectedProductId) && $selectedProductId == $p->id) ? 'selected' : '' }} disabled style="color: #94a3b8;">
                                                            {{ $p->item_name }} ({{ $p->item_code }}){{ $p->has_variants ? ' (Sizes Available)' : '' }} — [0 Pcs in WH]
                                                        </option>
                                                    @endforeach
                                                </optgroup>
                                            @endif
                                        </select>
                                    </td>
                                    <td>
                                        <div class="variant-container">
                                            <div class="d-flex align-items-center gap-2">
                                                <select class="form-control form-select variant-select" {{ !empty($initialVariants) ? '' : 'disabled' }}>
                                                    @if (!empty($initialVariants))
                                                        <option value="">-- Choose Size / Variant --</option>
                                                        @foreach ($initialVariants as $v)
                                                            <option value="{{ $v['variant_key'] }}" data-stock="{{ $v['current_stock'] }}" data-size="{{ $v['size'] }}" data-color="{{ $v['color'] }}" {{ $v['current_stock'] <= 0 ? 'disabled style="color: #94a3b8;"' : '' }}>
                                                                Size: {{ $v['size'] }} | Color: {{ $v['color'] }} ({{ $v['current_stock'] }} Pcs in WH)
                                                            </option>
                                                        @endforeach
                                                    @else
                                                        <option value="">Select Product First</option>
                                                    @endif
                                                </select>
                                                <button type="button" class="btn btn-sm btn-outline-primary text-nowrap rounded-pill px-2 py-1 btn-view-variants" style="{{ !empty($initialVariants) ? '' : 'display:none;' }} font-size: 0.78rem;" title="View all size stocks for this product in this warehouse">
                                                    <i class="fas fa-layer-group"></i> Breakdown
                                                </button>
                                            </div>
                                            @if (!empty($initialVariants))
                                                @php
                                                    $availVars = collect($initialVariants)->filter(fn($v) => ($v['current_stock'] ?? 0) > 0);
                                                    $totalAvailPcs = $availVars->sum('current_stock');
                                                    $colorGroups = $availVars->groupBy('color');
                                                @endphp
                                                <div class="variant-pills-wrap mt-1 d-flex flex-wrap gap-1">
                                                    @foreach ($initialVariants as $v)
                                                        @if ($v['current_stock'] > 0)
                                                            <span class="badge badge-light border text-dark pill-size cursor-pointer me-1 mb-1 p-1" style="cursor:pointer; font-size: 0.76rem;" data-key="{{ $v['variant_key'] }}" title="Click to select Size {{ $v['size'] }}">
                                                                Size <b>{{ $v['size'] }}</b> ({{ $v['color'] }}): <span class="text-success fw-bold">{{ $v['current_stock'] }}</span>
                                                            </span>
                                                        @endif
                                                    @endforeach
                                                </div>
                                                @if ($availVars->count() > 1)
                                                    <div class="multi-size-panel mt-2">
                                                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-1 mb-1">
                                                            <span class="small fw-bold text-primary">
                                                                <i class="fas fa-layer-group me-1"></i> Quick Multi-Transfer:
                                                            </span>
                                                            <button type="button" class="btn btn-xs btn-outline-primary btn-view-variants" title="Open multi-size selection matrix">
                                                                <i class="fas fa-tasks me-1"></i> Multi-Select Matrix
                                                            </button>
                                                        </div>
                                                        <div class="d-flex flex-wrap gap-1 align-items-center">
                                                            <button type="button" class="btn btn-xs btn-primary btn-transfer-all-sizes text-nowrap fw-bold shadow-sm" title="Transfer all available sizes at once">
                                                                <i class="fas fa-check-double me-1"></i> + Complete Article ({{ $totalAvailPcs }} Pcs / {{ $availVars->count() }} Sizes)
                                                            </button>
                                                            @foreach ($colorGroups as $col => $cVars)
                                                                <button type="button" class="btn btn-xs btn-outline-dark btn-transfer-color-sizes text-nowrap" data-color="{{ $col }}" title="Transfer all sizes of {{ $col }}">
                                                                    + All {{ $col }} ({{ $cVars->sum('current_stock') }} Pcs / {{ $cVars->count() }} Sizes)
                                                                </button>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                @endif
                                            @endif
                                        </div>
                                        <input type="hidden" name="variant_key[]" class="input-variant-key">
                                        <input type="hidden" name="size[]" class="input-size">
                                        <input type="hidden" name="color[]" class="input-color">
                                    </td>
                                    <td class="text-center">
                                        <input type="text" class="form-control text-center fw-bold text-success stock-display" placeholder="--" readonly>
                                    </td>
                                    <td class="text-center">
                                        <input type="number" name="quantity[]" class="form-control text-center fw-bold quantity-input" min="1" placeholder="0" required disabled>
                                        <div class="invalid-feedback text-danger small mt-1 error-msg" style="display:none;"></div>
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-icon btn-outline-danger rounded-circle remove-row" title="Remove Item">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" id="add_row_btn">
                            <i class="fas fa-plus me-1"></i> Add Another Product / Size
                        </button>
                        <div class="fs-6 fw-bold text-dark">
                            Total Transfer Quantity: <span class="text-primary fs-5" id="totalTransferQty">0</span> Pcs
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold text-dark small text-uppercase">Remarks / Reason</label>
                        <textarea name="remarks" class="form-control" rows="2" placeholder="Optional notes, dispatch invoice number, or reasons..."></textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('stock_transfers.index') }}" class="btn btn-light rounded-pill px-4">Cancel</a>
                        <button type="submit" class="btn btn-success rounded-pill px-5 fw-bold shadow-sm" id="submitTransferBtn">
                            <i class="fas fa-check-circle me-1"></i> Transfer Stock
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Variant Breakdown & Multi-Size Modal -->
    <div class="modal fade" id="variantsModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-xl-custom modal-dialog-centered modal-dialog-scrollable" role="document">
            <div class="modal-content shadow-lg border-0" style="border-radius: 16px;">
                <div class="modal-header modal-header-variants d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="modal-title mb-0 text-white" id="vModalTitle">
                            <i class="fas fa-layer-group me-2"></i> Multiple Sizes & Variant Transfer
                        </h5>
                        <small class="opacity-75 text-white" id="vModalSubtitle">Select multiple sizes or complete article to transfer at once</small>
                    </div>
                    <button type="button" class="close text-white" data-dismiss="modal" data-bs-dismiss="modal" aria-label="Close" style="opacity: 0.9; font-size: 1.5rem; background: transparent; border: none;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <div id="vModalLoader" class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="sr-only">Loading...</span>
                        </div>
                        <p class="text-muted mt-2 small">Loading live variant stock breakdown...</p>
                    </div>

                    <div id="vModalContent" style="display: none;">
                        <!-- Product Banner -->
                        <div class="d-flex align-items-center justify-content-between p-3 bg-white rounded-3 border mb-3 flex-wrap gap-2">
                            <div class="d-flex align-items-center">
                                <img id="vModalImg" src="" class="rounded me-3 border mr-3" style="width: 52px; height: 52px; object-fit: cover; display: none;">
                                <div>
                                    <h6 class="fw-bold mb-0 text-dark fs-5" id="vModalProductName">--</h6>
                                    <span class="text-muted small" id="vModalWhName">--</span>
                                </div>
                            </div>
                            <div class="text-end">
                                <div class="small text-muted text-uppercase fw-semibold">Total Warehouse Stock</div>
                                <div class="fs-4 fw-bold text-primary" id="vModalTotalPieces">0 Pcs</div>
                            </div>
                        </div>

                        <!-- Multi-Selection & Quick Filters Toolbar -->
                        <div class="p-3 bg-light rounded-3 border mb-3">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                <div class="d-flex align-items-center flex-wrap gap-1" id="vModalColorChips">
                                    <span class="small fw-bold text-dark me-1"><i class="fas fa-filter text-primary me-1"></i> Filter Color:</span>
                                    <span class="badge bg-primary text-white vmodal-chip active px-2 py-1" data-filter="all">All Sizes</span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-xs btn-outline-primary" id="btnModalSelectAll">
                                        <i class="fas fa-check-square me-1"></i> Select All
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-secondary" id="btnModalDeselectAll">
                                        <i class="fas fa-square me-1"></i> Deselect All
                                    </button>
                                </div>
                            </div>

                            <div class="d-flex align-items-center flex-wrap gap-2 pt-2 border-top">
                                <span class="small text-muted fw-semibold">Quick Set Transfer Qty for Selected:</span>
                                <div class="input-group input-group-sm" style="width: 140px;">
                                    <input type="number" class="form-control text-center" id="vModalBatchQtyInput" min="1" placeholder="Qty">
                                    <button class="btn btn-primary" type="button" id="btnApplyBatchQty">Set</button>
                                </div>
                                <button type="button" class="btn btn-xs btn-outline-success" id="btnBatchMaxStock">
                                    <i class="fas fa-layer-group me-1"></i> Fill Max Available Stock
                                </button>
                            </div>
                        </div>

                        <!-- Sizes Table -->
                        <div class="table-responsive variant-table-container" style="max-height: 400px;">
                            <table class="table table-hover table-striped align-middle mb-0">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th style="width: 45px;" class="text-center">
                                            <input type="checkbox" id="vModalMasterCheck" class="form-check-input" checked title="Select All">
                                        </th>
                                        <th class="small fw-bold">Size</th>
                                        <th class="small fw-bold">Color</th>
                                        <th class="small fw-bold">Barcode</th>
                                        <th class="small fw-bold text-center">Available Stock</th>
                                        <th class="small fw-bold text-center" style="width: 130px;">Transfer Qty</th>
                                        <th class="small fw-bold text-end">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="vModalTableBody">
                                    <!-- Populated via AJAX -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <span class="fw-bold text-dark me-2 small text-uppercase">Transfer Selection:</span>
                        <span class="badge bg-primary fs-6 px-3 py-2 text-white" id="vModalSelectionSummary">
                            0 Sizes | 0 Pcs
                        </span>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <button type="button" class="btn btn-secondary rounded-pill px-4" data-dismiss="modal" data-bs-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-outline-primary rounded-pill px-3" id="btnFillAllSizes">
                            <i class="fas fa-check-double me-1"></i> Add All Available Sizes
                        </button>
                        <button type="button" class="btn btn-success rounded-pill px-4 fw-bold shadow-sm" id="btnAddSelectedSizes">
                            <i class="fas fa-plus-circle me-1"></i> Add Selected Sizes to Transfer
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    let availableProducts = @json($products);
    let activeRowForModal = null;
    let currentModalVariants = [];
    let currentModalProductId = null;
    let initialVariantsData = @json($initialVariants ?? []);

    $(document).ready(function() {
        // Toggle Transfer to Shop
        $('#toShop').on('change', function() {
            if ($(this).is(':checked')) {
                $('#to_warehouse_id').val('').prop('disabled', true);
                $('#toWhHelp').html('<i class="fas fa-check-circle text-success me-1"></i> Stock will be transferred directly to <strong>Main Shop</strong> (POS retail showroom stock).').addClass('text-primary');
            } else {
                $('#to_warehouse_id').prop('disabled', false);
                $('#toWhHelp').text('Stock will be credited to this warehouse.').removeClass('text-primary');
            }
        });

        // Source Warehouse Change
        $('#from_warehouse_id').on('change', function() {
            let whId = $(this).val();
            if (!whId) {
                availableProducts = [];
                resetAllRows();
                return;
            }

            $.ajax({
                url: "{{ route('get.products.by.warehouse') }}",
                data: { warehouse_id: whId },
                success: function(products) {
                    availableProducts = products || [];
                    populateProductDropdowns();
                },
                error: function() {
                    Swal.fire('Error', 'Could not load products for the selected warehouse.', 'error');
                }
            });
        });

        // Initialize first row if initial variants exist
        if (initialVariantsData && initialVariantsData.length > 0) {
            let firstRow = $('#product_body tr:first');
            let pId = firstRow.find('.product-select').val();
            if (pId) {
                let initObj = {
                    product_id: pId,
                    has_variants: true,
                    variants: initialVariantsData,
                    total_pieces: initialVariantsData.reduce((sum, v) => sum + (parseFloat(v.current_stock) || 0), 0)
                };
                firstRow.data('variantsData', initObj);
                populateVariantDropdownAndPills(firstRow, initObj, '');
            }
        }

        // Add New Row
        $('#add_row_btn').on('click', function() {
            addNewRow();
        });

        // Remove Row
        $(document).on('click', '.remove-row', function() {
            if ($('#product_body tr').length > 1) {
                $(this).closest('tr').remove();
                updateRowCounter();
                calculateTotalQuantity();
            } else {
                let tr = $(this).closest('tr');
                tr.find('.product-select').val('');
                tr.find('.variant-select').html('<option value="">Select Product First</option>').prop('disabled', true);
                tr.find('.variant-pills-wrap, .multi-size-panel').remove();
                tr.find('.btn-view-variants').hide();
                tr.find('.stock-display').val('');
                tr.find('.quantity-input').val('').prop('disabled', true);
                tr.find('.input-variant-key, .input-size, .input-color').val('');
                calculateTotalQuantity();
            }
        });

        // Product Selection Change
        $(document).on('change', '.product-select', function() {
            let row = $(this).closest('tr');
            let productId = $(this).val();
            let whId = $('#from_warehouse_id').val();

            if (!productId) {
                row.find('.variant-select').html('<option value="">Select Product First</option>').prop('disabled', true);
                row.find('.variant-pills-wrap, .multi-size-panel').remove();
                row.find('.btn-view-variants').hide();
                row.find('.stock-display').val('');
                row.find('.quantity-input').val('').prop('disabled', true);
                row.find('.input-variant-key, .input-size, .input-color').val('');
                calculateTotalQuantity();
                return;
            }

            if (!whId) {
                if ($('#from_warehouse_id option').length > 1) {
                    $('#from_warehouse_id').prop('selectedIndex', 1);
                    whId = $('#from_warehouse_id').val();
                } else {
                    Swal.fire('Select Warehouse', 'Please select a source warehouse first.', 'warning');
                    return;
                }
            }

            let vSelect = row.find('.variant-select');
            vSelect.html('<option value="">Loading sizes & stock...</option>').prop('disabled', true);
            row.find('.variant-pills-wrap, .multi-size-panel').remove();

            $.ajax({
                url: "{{ route('stock_transfers.product-variants') }}",
                data: { warehouse_id: whId, product_id: productId },
                success: function(res) {
                    row.data('variantsData', res);
                    populateVariantDropdownAndPills(row, res, '');
                },
                error: function(xhr) {
                    vSelect.html('<option value="">Error loading variants</option>');
                    Swal.fire('Error', 'Could not load variants for this product.', 'error');
                }
            });
        });

        // Click Size Pill to Select
        $(document).on('click', '.pill-size', function() {
            let row = $(this).closest('tr');
            let key = $(this).data('key');
            if (key) {
                row.find('.variant-select').val(key).trigger('change');
            }
        });

        // Variant Selection Change
        $(document).on('change', '.variant-select', function() {
            let row = $(this).closest('tr');
            let selectedOpt = $(this).find('option:selected');
            let stock = parseFloat(selectedOpt.data('stock') !== undefined ? selectedOpt.data('stock') : selectedOpt.attr('data-stock')) || 0;
            let size = selectedOpt.data('size') || selectedOpt.attr('data-size');
            let color = selectedOpt.data('color') || selectedOpt.attr('data-color');
            let vKey = $(this).val();

            if (vKey !== '') {
                row.find('.input-variant-key').val(vKey);
                row.find('.input-size').val(size || '-');
                row.find('.input-color').val(color || '-');
                row.find('.stock-display').val(stock + ' Pcs');
                row.find('.quantity-input').prop('disabled', false).attr('max', stock);
                if (!row.find('.quantity-input').val() || parseFloat(row.find('.quantity-input').val()) <= 0) {
                    row.find('.quantity-input').val(stock > 0 ? stock : 1);
                }

                // Highlight active pill
                row.find('.pill-size').removeClass('badge-primary text-white').addClass('badge-light text-dark');
                row.find(`.pill-size[data-key="${vKey}"]`).removeClass('badge-light text-dark').addClass('badge-primary text-white');

                if (stock <= 0) {
                    row.find('.quantity-input').prop('disabled', true);
                    row.find('.error-msg').text('Selected variant is out of stock in this warehouse.').show();
                } else {
                    row.find('.error-msg').hide();
                }
            } else {
                row.find('.input-variant-key, .input-size, .input-color').val('');
                row.find('.stock-display').val('');
                row.find('.quantity-input').val('').prop('disabled', true);
                row.find('.error-msg').hide();
                row.find('.pill-size').removeClass('badge-primary text-white').addClass('badge-light text-dark');
            }
            calculateTotalQuantity();
        });

        // Quantity Input Change
        $(document).on('input', '.quantity-input', function() {
            let val = parseFloat($(this).val()) || 0;
            let max = parseFloat($(this).attr('max')) || 0;
            let errorDiv = $(this).siblings('.error-msg');

            if (val > max) {
                $(this).addClass('is-invalid');
                errorDiv.text(`Only ${max} available!`).show();
            } else if (val <= 0 && $(this).val() !== '') {
                $(this).addClass('is-invalid');
                errorDiv.text('Min 1 piece.').show();
            } else {
                $(this).removeClass('is-invalid');
                errorDiv.hide();
            }

            calculateTotalQuantity();
        });

        // Open Breakdown Modal from Row button
        $(document).on('click', '.btn-view-variants', function() {
            activeRowForModal = $(this).closest('tr');
            let productId = activeRowForModal.find('.product-select').val();
            let whId = $('#from_warehouse_id').val();
            let whName = $('#from_warehouse_id option:selected').text();
            let prodName = activeRowForModal.find('.product-select option:selected').text();

            if (!productId || !whId) {
                Swal.fire('Notice', 'Please select a warehouse and product first.', 'info');
                return;
            }

            openBreakdownModal(productId, whId, prodName, whName);
        });

        // Quick Transfer: Complete Article (All Sizes & Colors) from row panel
        $(document).on('click', '.btn-transfer-all-sizes', function() {
            let row = $(this).closest('tr');
            let pId = row.find('.product-select').val();
            let variantsData = row.data('variantsData');

            if (!variantsData || !variantsData.variants) return;

            let inStockVars = variantsData.variants.filter(v => parseFloat(v.current_stock) > 0);
            if (inStockVars.length === 0) {
                Swal.fire('No Stock', 'No sizes have available stock for this article in this warehouse.', 'warning');
                return;
            }

            let items = inStockVars.map(v => ({
                variant_key: v.variant_key,
                size: v.size,
                color: v.color,
                current_stock: parseFloat(v.current_stock),
                transferQty: parseFloat(v.current_stock)
            }));

            insertVariantsToTable(pId, items, row);
        });

        // Quick Transfer: All Sizes of a Specific Color from row panel
        $(document).on('click', '.btn-transfer-color-sizes', function() {
            let row = $(this).closest('tr');
            let pId = row.find('.product-select').val();
            let color = $(this).data('color');
            let variantsData = row.data('variantsData');

            if (!variantsData || !variantsData.variants) return;

            let colorVars = variantsData.variants.filter(v => (v.color == color || (!v.color && color == 'Standard')) && parseFloat(v.current_stock) > 0);
            if (colorVars.length === 0) {
                Swal.fire('No Stock', `No sizes in color "${color}" have available stock.`, 'warning');
                return;
            }

            let items = colorVars.map(v => ({
                variant_key: v.variant_key,
                size: v.size,
                color: v.color,
                current_stock: parseFloat(v.current_stock),
                transferQty: parseFloat(v.current_stock)
            }));

            insertVariantsToTable(pId, items, row);
        });

        // Modal: Add All Available Sizes button
        $('#btnFillAllSizes').on('click', function() {
            if (!currentModalVariants || currentModalVariants.length === 0 || !currentModalProductId) return;

            let availableVariants = currentModalVariants.filter(v => parseFloat(v.current_stock) > 0);
            if (availableVariants.length === 0) {
                Swal.fire('No Stock', 'None of the sizes for this product have available stock.', 'warning');
                return;
            }

            let items = availableVariants.map(v => ({
                variant_key: v.variant_key,
                size: v.size,
                color: v.color,
                current_stock: parseFloat(v.current_stock),
                transferQty: parseFloat(v.current_stock)
            }));

            insertVariantsToTable(currentModalProductId, items, activeRowForModal);
            $('#variantsModal').modal('hide');
        });

        // Modal: Add Selected Sizes button
        $('#btnAddSelectedSizes').on('click', function() {
            if (!currentModalProductId) return;

            let selectedItems = [];
            $('#vModalTableBody tr').each(function() {
                let chk = $(this).find('.vmodal-row-check');
                if (chk.is(':checked') && !chk.is(':disabled')) {
                    let vKey = chk.data('key');
                    let size = chk.data('size');
                    let color = chk.data('color');
                    let stock = parseFloat(chk.data('stock')) || 0;
                    let qtyInput = $(this).find('.vmodal-row-qty');
                    let qty = parseFloat(qtyInput.val()) || stock;
                    if (qty > stock) qty = stock;
                    if (qty <= 0) qty = 1;

                    selectedItems.push({
                        variant_key: vKey,
                        size: size,
                        color: color,
                        current_stock: stock,
                        transferQty: qty
                    });
                }
            });

            if (selectedItems.length === 0) {
                Swal.fire('Select Sizes', 'Please check at least one size variant to transfer.', 'warning');
                return;
            }

            insertVariantsToTable(currentModalProductId, selectedItems, activeRowForModal);
            $('#variantsModal').modal('hide');
        });

        // Modal: Filter by Color Chips
        $(document).on('click', '.vmodal-chip', function() {
            $('.vmodal-chip').removeClass('active bg-primary text-white').addClass('bg-white text-dark');
            $(this).addClass('active bg-primary text-white').removeClass('bg-white text-dark');

            let filterColor = $(this).data('filter');
            if (filterColor === 'all') {
                $('#vModalTableBody tr').show();
            } else {
                $('#vModalTableBody tr').each(function() {
                    let rowColor = $(this).data('color');
                    if (rowColor == filterColor) {
                        $(this).show();
                    } else {
                        $(this).hide();
                    }
                });
            }
            updateModalSelectionSummary();
        });

        // Modal: Master Checkbox Toggle
        $('#vModalMasterCheck').on('change', function() {
            let isChecked = $(this).is(':checked');
            $('#vModalTableBody tr:visible').each(function() {
                let chk = $(this).find('.vmodal-row-check');
                if (!chk.is(':disabled')) {
                    chk.prop('checked', isChecked);
                }
            });
            updateModalSelectionSummary();
        });

        // Modal: Select All button
        $('#btnModalSelectAll').on('click', function() {
            $('#vModalTableBody tr:visible').each(function() {
                let chk = $(this).find('.vmodal-row-check');
                if (!chk.is(':disabled')) {
                    chk.prop('checked', true);
                }
            });
            $('#vModalMasterCheck').prop('checked', true);
            updateModalSelectionSummary();
        });

        // Modal: Deselect All button
        $('#btnModalDeselectAll').on('click', function() {
            $('#vModalTableBody tr:visible').each(function() {
                let chk = $(this).find('.vmodal-row-check');
                if (!chk.is(':disabled')) {
                    chk.prop('checked', false);
                }
            });
            $('#vModalMasterCheck').prop('checked', false);
            updateModalSelectionSummary();
        });

        // Modal: Batch Apply Quantity
        $('#btnApplyBatchQty').on('click', function() {
            let batchVal = parseFloat($('#vModalBatchQtyInput').val());
            if (!batchVal || batchVal <= 0) {
                Swal.fire('Invalid Quantity', 'Please enter a valid quantity greater than 0.', 'warning');
                return;
            }

            $('#vModalTableBody tr').each(function() {
                let chk = $(this).find('.vmodal-row-check');
                if (chk.is(':checked') && !chk.is(':disabled')) {
                    let stock = parseFloat(chk.data('stock')) || 0;
                    let targetQty = Math.min(batchVal, stock);
                    $(this).find('.vmodal-row-qty').val(targetQty);
                }
            });
            updateModalSelectionSummary();
        });

        // Modal: Batch Fill Max Available Stock
        $('#btnBatchMaxStock').on('click', function() {
            $('#vModalTableBody tr').each(function() {
                let chk = $(this).find('.vmodal-row-check');
                if (chk.is(':checked') && !chk.is(':disabled')) {
                    let stock = parseFloat(chk.data('stock')) || 0;
                    $(this).find('.vmodal-row-qty').val(stock);
                }
            });
            updateModalSelectionSummary();
        });

        // Modal: Individual row checkbox or qty change
        $(document).on('change', '.vmodal-row-check, .vmodal-row-qty', function() {
            updateModalSelectionSummary();
        });

        // Form Submission Validation
        $('#transferForm').on('submit', function(e) {
            let fromWh = $('#from_warehouse_id').val();
            let toWh = $('#to_warehouse_id').val();
            let toShop = $('#toShop').is(':checked');

            if (!fromWh) {
                e.preventDefault();
                Swal.fire('Source Warehouse Required', 'Please select a source warehouse.', 'warning');
                return false;
            }

            if (!toShop && !toWh) {
                e.preventDefault();
                Swal.fire('Destination Required', 'Please select a destination warehouse or choose "Transfer to Shop".', 'warning');
                return false;
            }

            if (!toShop && fromWh && toWh && fromWh === toWh) {
                e.preventDefault();
                Swal.fire('Invalid Destination', 'Source and destination warehouses cannot be the same.', 'warning');
                return false;
            }

            let hasInvalid = false;
            let rowCount = 0;

            $('#product_body tr').each(function() {
                let pId = $(this).find('.product-select').val();
                if (!pId) return;

                rowCount++;
                let qtyInput = $(this).find('.quantity-input');
                let val = parseFloat(qtyInput.val()) || 0;
                let max = parseFloat(qtyInput.attr('max')) || 0;

                if (val <= 0 || (max > 0 && val > max)) {
                    hasInvalid = true;
                    qtyInput.addClass('is-invalid');
                }
            });

            if (rowCount === 0) {
                e.preventDefault();
                Swal.fire('No Products', 'Please add at least one product to transfer.', 'warning');
                return false;
            }

            if (hasInvalid) {
                e.preventDefault();
                Swal.fire('Check Quantities', 'Please enter valid transfer quantities for all selected items within available stock.', 'warning');
                return false;
            }
        });
    });

    // Populate variant select, size pills, and multi-size action buttons
    function populateVariantDropdownAndPills(row, res, selectedKey) {
        let vSelect = row.find('.variant-select');
        vSelect.empty();
        row.find('.variant-pills-wrap, .multi-size-panel').remove();

        if (res.has_variants && res.variants && res.variants.length > 0) {
            vSelect.prop('disabled', false);
            vSelect.append('<option value="">-- Choose Size / Variant --</option>');

            let pillsHtml = '<div class="variant-pills-wrap mt-1 d-flex flex-wrap gap-1">';
            let availableVariants = [];
            let colorMap = {};

            res.variants.forEach(function(v) {
                let stock = parseFloat(v.current_stock) || 0;
                let label = `Size: ${v.size} | Color: ${v.color} (${stock} Pcs in WH)`;
                let opt = $(`<option value="${v.variant_key}">${label}</option>`);
                opt.data('stock', stock);
                opt.data('size', v.size);
                opt.data('color', v.color);

                if (stock <= 0) {
                    opt.attr('disabled', true).css('color', '#94a3b8');
                } else {
                    availableVariants.push(v);
                    let col = v.color || 'Standard';
                    if (!colorMap[col]) colorMap[col] = [];
                    colorMap[col].push(v);
                }

                if (selectedKey && v.variant_key === selectedKey) {
                    opt.prop('selected', true);
                }

                vSelect.append(opt);

                if (stock > 0) {
                    let isSelected = (selectedKey && v.variant_key === selectedKey);
                    let badgeClass = isSelected ? 'badge-primary text-white' : 'badge-light text-dark';
                    let textClass = isSelected ? 'text-white' : 'text-success';
                    pillsHtml += `<span class="badge ${badgeClass} border pill-size me-1 mb-1 p-1" style="cursor:pointer; font-size: 0.76rem;" data-key="${v.variant_key}" title="Click to select Size ${v.size}">Size <b>${v.size}</b> (${v.color}): <span class="${textClass} fw-bold">${stock}</span></span>`;
                }
            });
            pillsHtml += '</div>';

            // Multi-Size Action Bar for Quick Bulk Transfers
            if (availableVariants.length > 1) {
                let totalAvailPieces = availableVariants.reduce((sum, v) => sum + (parseFloat(v.current_stock) || 0), 0);
                let multiActionsHtml = `
                    <div class="multi-size-panel mt-2">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-1 mb-1">
                            <span class="small fw-bold text-primary">
                                <i class="fas fa-layer-group me-1"></i> Quick Multi-Transfer:
                            </span>
                            <button type="button" class="btn btn-xs btn-outline-primary btn-view-variants" title="Open multi-size selection matrix">
                                <i class="fas fa-tasks me-1"></i> Multi-Select Matrix
                            </button>
                        </div>
                        <div class="d-flex flex-wrap gap-1 align-items-center">
                            <button type="button" class="btn btn-xs btn-primary btn-transfer-all-sizes text-nowrap fw-bold shadow-sm" title="Transfer all available sizes at once">
                                <i class="fas fa-check-double me-1"></i> + Complete Article (${totalAvailPieces} Pcs / ${availableVariants.length} Sizes)
                            </button>`;

                let colors = Object.keys(colorMap);
                colors.forEach(function(col) {
                    let colVars = colorMap[col];
                    let colPieces = colVars.reduce((sum, v) => sum + (parseFloat(v.current_stock) || 0), 0);
                    multiActionsHtml += `
                        <button type="button" class="btn btn-xs btn-outline-dark btn-transfer-color-sizes text-nowrap" data-color="${col}" title="Transfer all sizes of ${col}">
                            + All ${col} (${colPieces} Pcs / ${colVars.length} Sizes)
                        </button>
                    `;
                });

                multiActionsHtml += `</div></div>`;
                pillsHtml += multiActionsHtml;
            }

            row.find('.variant-container').append(pillsHtml);
            row.find('.btn-view-variants').show();

            if (selectedKey) {
                let matched = res.variants.find(v => v.variant_key === selectedKey);
                if (matched) {
                    let s = parseFloat(matched.current_stock) || 0;
                    row.find('.input-variant-key').val(matched.variant_key);
                    row.find('.input-size').val(matched.size || '-');
                    row.find('.input-color').val(matched.color || '-');
                    row.find('.stock-display').val(s + ' Pcs');
                    row.find('.quantity-input').prop('disabled', false).attr('max', s);
                    if (!row.find('.quantity-input').val() || parseFloat(row.find('.quantity-input').val()) <= 0) {
                        row.find('.quantity-input').val(s > 0 ? s : 1);
                    }
                }
            } else {
                row.find('.stock-display').val('');
                row.find('.quantity-input').val('').prop('disabled', true);
            }
        } else {
            // Standard product without variants
            vSelect.append('<option value="" data-stock="' + res.total_pieces + '" data-size="-" data-color="-">Standard Product (No Size/Variant)</option>');
            vSelect.prop('disabled', true);
            row.find('.btn-view-variants').hide();

            row.find('.input-variant-key').val('');
            row.find('.input-size').val('-');
            row.find('.input-color').val('-');
            row.find('.stock-display').val((res.total_pieces || 0) + ' Pcs');
            row.find('.quantity-input').prop('disabled', false).attr('max', res.total_pieces || 0);
            if (!row.find('.quantity-input').val()) {
                row.find('.quantity-input').val(Math.min(1, res.total_pieces || 1));
            }
        }
    }

    // Insert multiple variant rows into table smoothly without redundant AJAX calls
    function insertVariantsToTable(productId, variantsWithQty, sourceRow) {
        if (!variantsWithQty || variantsWithQty.length === 0) return;

        let variantsData = (sourceRow && sourceRow.data('variantsData')) ? sourceRow.data('variantsData') : null;
        if (!variantsData && currentModalVariants && currentModalVariants.length > 0) {
            variantsData = {
                product_id: productId,
                has_variants: true,
                variants: currentModalVariants,
                total_pieces: currentModalVariants.reduce((s, v) => s + (parseFloat(v.current_stock) || 0), 0)
            };
        }

        // Check which variants already exist in the table for this product
        let existingRowsMap = {};
        $('#product_body tr').each(function() {
            let row = $(this);
            let p = row.find('.product-select').val();
            let k = row.find('.input-variant-key').val();
            if (p == productId && k) {
                existingRowsMap[k] = row;
            }
        });

        // Determine if sourceRow can be reused
        let canReuseSourceRow = false;
        if (sourceRow && sourceRow.length > 0) {
            let currentPId = sourceRow.find('.product-select').val();
            let currentVKey = sourceRow.find('.variant-select').val();
            let currentQty = sourceRow.find('.quantity-input').val();
            if (!currentPId || (currentPId == productId && (!currentVKey || !currentQty))) {
                canReuseSourceRow = true;
            }
        }

        let addedCount = 0;
        let updatedCount = 0;

        variantsWithQty.forEach(function(item) {
            let vKey = item.variant_key;
            let qty = item.transferQty !== undefined ? item.transferQty : item.current_stock;

            if (existingRowsMap[vKey]) {
                // Update existing row
                let existingRow = existingRowsMap[vKey];
                existingRow.find('.quantity-input').val(qty);
                existingRow.addClass('table-info');
                setTimeout(() => existingRow.removeClass('table-info'), 1500);
                updatedCount++;
            } else if (canReuseSourceRow) {
                // Populate source row with this variant
                sourceRow.find('.product-select').val(productId);
                if (variantsData) {
                    sourceRow.data('variantsData', variantsData);
                    populateVariantDropdownAndPills(sourceRow, variantsData, vKey);
                }
                sourceRow.find('.quantity-input').val(qty);
                canReuseSourceRow = false; // Used once
                addedCount++;
            } else {
                // Create brand new row
                let newRow = createRowWithVariant(productId, item, qty, variantsData);
                $('#product_body').append(newRow);
                addedCount++;
            }
        });

        updateRowCounter();
        calculateTotalQuantity();

        if (window.Swal) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: `Transferred: ${addedCount} sizes added` + (updatedCount > 0 ? `, ${updatedCount} updated` : '') + '!',
                showConfirmButton: false,
                timer: 2200
            });
        }
    }

    function createRowWithVariant(productId, variant, transferQty, variantsData) {
        let optionsHtml = buildProductOptionsHtml(productId);
        let stock = parseFloat(variant.current_stock) || 0;
        let qty = transferQty !== undefined ? transferQty : stock;

        let newRow = $(`
            <tr class="product_row">
                <td>
                    <select name="product_id[]" class="form-control form-select product-select" required>
                        ${optionsHtml}
                    </select>
                </td>
                <td>
                    <div class="variant-container">
                        <div class="d-flex align-items-center gap-2">
                            <select class="form-control form-select variant-select">
                                <option value="">Loading sizes...</option>
                            </select>
                            <button type="button" class="btn btn-sm btn-outline-primary text-nowrap rounded-pill px-2 py-1 btn-view-variants" style="font-size: 0.78rem;" title="View all size stocks for this product in this warehouse">
                                <i class="fas fa-layer-group"></i> Breakdown
                            </button>
                        </div>
                    </div>
                    <input type="hidden" name="variant_key[]" class="input-variant-key" value="${variant.variant_key || ''}">
                    <input type="hidden" name="size[]" class="input-size" value="${variant.size || ''}">
                    <input type="hidden" name="color[]" class="input-color" value="${variant.color || ''}">
                </td>
                <td class="text-center">
                    <input type="text" class="form-control text-center fw-bold text-success stock-display" value="${stock} Pcs" readonly>
                </td>
                <td class="text-center">
                    <input type="number" name="quantity[]" class="form-control text-center fw-bold quantity-input" min="1" max="${stock}" value="${qty}" required>
                    <div class="invalid-feedback text-danger small mt-1 error-msg" style="display:none;"></div>
                </td>
                <td class="text-end">
                    <button type="button" class="btn btn-sm btn-icon btn-outline-danger rounded-circle remove-row" title="Remove Item">
                        <i class="fas fa-times"></i>
                    </button>
                </td>
            </tr>
        `);

        if (variantsData) {
            newRow.data('variantsData', variantsData);
            populateVariantDropdownAndPills(newRow, variantsData, variant.variant_key);
        }

        return newRow;
    }

    function buildProductOptionsHtml(currentVal) {
        if (!availableProducts || availableProducts.length === 0) {
            return '<option value="">No stock in this warehouse</option>';
        }

        let inStockOptions = '';
        let outStockOptions = '';

        availableProducts.forEach(function(p) {
            let selected = (p.id == currentVal) ? 'selected' : '';
            let badge = p.has_variants ? ' (Sizes Available)' : '';
            let stockPieces = p.warehouse_pieces !== undefined ? p.warehouse_pieces : (p.total_pieces || 0);

            if (stockPieces > 0) {
                inStockOptions += `<option value="${p.id}" ${selected}>${p.item_name} (${p.item_code})${badge} — [${stockPieces} Pcs in WH]</option>`;
            } else {
                outStockOptions += `<option value="${p.id}" ${selected} disabled style="color: #94a3b8;">${p.item_name} (${p.item_code})${badge} — [0 Pcs in WH]</option>`;
            }
        });

        let html = '<option value="">-- Select Product --</option>';
        if (inStockOptions !== '') {
            html += `<optgroup label="Available in this Warehouse">${inStockOptions}</optgroup>`;
        }
        if (outStockOptions !== '') {
            html += `<optgroup label="Other Products (0 Stock in this WH)">${outStockOptions}</optgroup>`;
        }

        return html;
    }

    function populateProductDropdowns() {
        $('.product-select').each(function() {
            let currentVal = $(this).val();
            $(this).html(buildProductOptionsHtml(currentVal));
        });
    }

    function addNewRow() {
        let optionsHtml = buildProductOptionsHtml('');

        let newRow = $(`
            <tr class="product_row">
                <td>
                    <select name="product_id[]" class="form-control form-select product-select" required>
                        ${optionsHtml}
                    </select>
                </td>
                <td>
                    <div class="variant-container">
                        <div class="d-flex align-items-center gap-2">
                            <select class="form-control form-select variant-select" disabled>
                                <option value="">Select Product First</option>
                            </select>
                            <button type="button" class="btn btn-sm btn-outline-primary text-nowrap rounded-pill px-2 py-1 btn-view-variants" style="display:none; font-size: 0.78rem;" title="View all size stocks for this product in this warehouse">
                                <i class="fas fa-layer-group"></i> Breakdown
                            </button>
                        </div>
                    </div>
                    <input type="hidden" name="variant_key[]" class="input-variant-key">
                    <input type="hidden" name="size[]" class="input-size">
                    <input type="hidden" name="color[]" class="input-color">
                </td>
                <td class="text-center">
                    <input type="text" class="form-control text-center fw-bold text-success stock-display" placeholder="--" readonly>
                </td>
                <td class="text-center">
                    <input type="number" name="quantity[]" class="form-control text-center fw-bold quantity-input" min="1" placeholder="0" required disabled>
                    <div class="invalid-feedback text-danger small mt-1 error-msg" style="display:none;"></div>
                </td>
                <td class="text-end">
                    <button type="button" class="btn btn-sm btn-icon btn-outline-danger rounded-circle remove-row" title="Remove Item">
                        <i class="fas fa-times"></i>
                    </button>
                </td>
            </tr>
        `);

        $('#product_body').append(newRow);
        updateRowCounter();
        return newRow;
    }

    function resetAllRows() {
        $('#product_body tr:not(:first)').remove();
        let firstRow = $('#product_body tr:first');
        firstRow.find('.product-select').html('<option value="">Select Source Warehouse First</option>');
        firstRow.find('.variant-select').html('<option value="">Select Product First</option>').prop('disabled', true);
        firstRow.find('.variant-pills-wrap, .multi-size-panel').remove();
        firstRow.find('.btn-view-variants').hide();
        firstRow.find('.stock-display').val('');
        firstRow.find('.quantity-input').val('').prop('disabled', true);
        firstRow.find('.input-variant-key, .input-size, .input-color').val('');
        updateRowCounter();
        calculateTotalQuantity();
    }

    function updateRowCounter() {
        let count = $('#product_body tr').length;
        $('#rowCounter').text(count + (count === 1 ? ' Item' : ' Items'));
    }

    function calculateTotalQuantity() {
        let total = 0;
        $('.quantity-input').each(function() {
            let val = parseFloat($(this).val()) || 0;
            total += val;
        });
        $('#totalTransferQty').text(total.toLocaleString());
    }

    function openBreakdownModal(productId, warehouseId, productName, warehouseName) {
        currentModalProductId = productId;
        $('#vModalProductName').text(productName);
        $('#vModalWhName').text('Source Warehouse: ' + warehouseName);
        $('#vModalTitle').html(`<i class="fas fa-layer-group me-2"></i> ${productName} - Size Breakdown & Multi-Transfer`);
        $('#vModalSubtitle').text(`Available stock in ${warehouseName}`);

        $('#vModalLoader').show();
        $('#vModalContent').hide();
        $('#variantsModal').modal('show');

        $.ajax({
            url: "{{ route('stock_transfers.product-variants') }}",
            data: { warehouse_id: warehouseId, product_id: productId },
            success: function(res) {
                $('#vModalLoader').hide();
                $('#vModalContent').show();

                if (res.image) {
                    $('#vModalImg').attr('src', res.image).show();
                } else {
                    $('#vModalImg').hide();
                }

                $('#vModalTotalPieces').text((res.total_pieces || 0) + ' Pcs');
                currentModalVariants = res.variants || [];

                let tbody = $('#vModalTableBody');
                tbody.empty();

                // Setup Color filter chips
                let colorChipsWrap = $('#vModalColorChips');
                colorChipsWrap.html('<span class="small fw-bold text-dark me-1"><i class="fas fa-filter text-primary me-1"></i> Filter Color:</span><span class="badge bg-primary text-white vmodal-chip active px-2 py-1" data-filter="all">All Sizes</span>');

                let colorsFound = {};

                if (res.variants && res.variants.length > 0) {
                    res.variants.forEach(function(v) {
                        let stock = parseFloat(v.current_stock) || 0;
                        let col = v.color || 'Standard';
                        colorsFound[col] = (colorsFound[col] || 0) + stock;

                        let isAvailable = stock > 0;
                        let stockBadge = isAvailable
                            ? `<span class="badge badge-success px-3 py-1 fs-6">${stock} Pcs</span>`
                            : `<span class="badge badge-danger px-3 py-1">0 Pcs (Out of Stock)</span>`;

                        let actionBtn = isAvailable
                            ? `<button type="button" class="btn btn-sm btn-primary rounded-pill px-3 fw-bold btn-select-variant-from-modal" data-variant-key="${v.variant_key}">Select</button>`
                            : `<button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" disabled>Out of Stock</button>`;

                        let tr = `
                            <tr data-color="${col}">
                                <td class="text-center">
                                    <input type="checkbox" class="form-check-input vmodal-row-check" data-key="${v.variant_key}" data-size="${v.size}" data-color="${v.color}" data-stock="${stock}" ${isAvailable ? 'checked' : 'disabled'}>
                                </td>
                                <td><span class="badge badge-dark size-badge">Size ${v.size}</span></td>
                                <td><span class="badge badge-secondary border">${v.color}</span></td>
                                <td><code>${v.barcode || '--'}</code></td>
                                <td class="text-center">${stockBadge}</td>
                                <td class="text-center">
                                    <input type="number" class="form-control form-control-sm text-center fw-bold vmodal-row-qty" style="width: 85px; margin: 0 auto;" min="1" max="${stock}" value="${stock > 0 ? stock : 0}" ${isAvailable ? '' : 'disabled'}>
                                </td>
                                <td class="text-end">${actionBtn}</td>
                            </tr>
                        `;
                        tbody.append(tr);
                    });

                    // Add color chips
                    Object.keys(colorsFound).forEach(function(c) {
                        let totalColPcs = colorsFound[c];
                        colorChipsWrap.append(`<span class="badge bg-white text-dark border vmodal-chip px-2 py-1 ms-1" data-filter="${c}">${c} (${totalColPcs} Pcs)</span>`);
                    });

                    updateModalSelectionSummary();
                } else {
                    tbody.html('<tr><td colspan="7" class="text-center py-4 text-muted">No variants found for this product.</td></tr>');
                    $('#vModalSelectionSummary').text('0 Sizes | 0 Pcs');
                }
            },
            error: function() {
                $('#vModalLoader').html('<p class="text-danger py-4">Failed to load variant details.</p>');
            }
        });
    }

    function updateModalSelectionSummary() {
        let count = 0;
        let pieces = 0;

        $('#vModalTableBody tr').each(function() {
            let chk = $(this).find('.vmodal-row-check');
            if (chk.is(':checked') && !chk.is(':disabled')) {
                count++;
                let qty = parseFloat($(this).find('.vmodal-row-qty').val()) || 0;
                pieces += qty;
            }
        });

        $('#vModalSelectionSummary').text(`${count} Sizes | ${pieces} Pcs`);
        $('#btnAddSelectedSizes').html(`<i class="fas fa-plus-circle me-1"></i> Add Selected Sizes (${count})`);
    }

    // Select single size from modal
    $(document).on('click', '.btn-select-variant-from-modal', function() {
        let vKey = $(this).data('variant-key');
        let row = $(this).closest('tr');
        let qty = parseFloat(row.find('.vmodal-row-qty').val()) || 1;
        let matched = currentModalVariants.find(v => v.variant_key === vKey);

        if (matched) {
            insertVariantsToTable(currentModalProductId, [{
                variant_key: matched.variant_key,
                size: matched.size,
                color: matched.color,
                current_stock: parseFloat(matched.current_stock) || 0,
                transferQty: qty
            }], activeRowForModal);
            $('#variantsModal').modal('hide');
        }
    });
</script>
@endpush
