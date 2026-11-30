@extends('admin_panel.layout.app')

@section('content')
<style>
    /* Standardized Report Pattern Styling */
    .sale-report-container {
        padding: 10px 14px;
        background: #f1f5f9;
        min-height: calc(100vh - 75px);
    }
    .sale-filter-label {
        margin-right: 4px !important;
        margin-bottom: 0 !important;
        white-space: nowrap;
        font-weight: 700;
        font-size: .78rem;
        color: #475569;
    }
    .summary-pill-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        overflow-x: auto;
        white-space: nowrap;
    }
    .stat-pill {
        flex: 1 1 0px;
        padding: 6px 10px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        text-align: center;
        box-shadow: 0 1px 2px rgba(0,0,0,0.03);
    }
    .stat-pill .stat-label {
        font-size: .60rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin-bottom: 1px;
    }
    .stat-pill .stat-val {
        font-size: .88rem;
        font-weight: 800;
        line-height: 1.2;
    }

    /* POS-STYLE QUICK FILTERS BAR */
    .pos-filters-bar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 8px 12px;
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        box-shadow: 0 1px 3px rgba(0,0,0,0.03);
        margin-bottom: 8px;
    }
    .pos-filter-group {
        display: inline-flex;
        align-items: center;
        position: relative;
    }
    .pos-filter-select {
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        font-weight: 600;
        font-size: 12px;
        padding: 6px 10px;
        background-color: #f8fafc;
        color: #334155;
        height: 34px;
        min-width: 120px;
        cursor: pointer;
        outline: none;
        transition: all 0.15s ease;
    }
    .pos-filter-select:hover {
        border-color: #94a3b8;
        background-color: #ffffff;
    }
    .pos-filter-select:focus {
        border-color: #4f46e5;
        box-shadow: 0 0 0 2px rgba(79, 70, 229, 0.15);
        background-color: #ffffff;
    }
    .pos-filter-select.active-filter {
        background-color: #eef2ff !important;
        border-color: #4f46e5 !important;
        color: #4338ca !important;
        font-weight: 700 !important;
    }
    .btn-reset-filters {
        padding: 5px 12px;
        font-size: 12px;
        font-weight: 600;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #475569;
        height: 34px;
        cursor: pointer;
        transition: all 0.15s;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .btn-reset-filters:hover {
        background: #f1f5f9;
        color: #0f172a;
    }
    .filter-count-badge {
        font-size: 12px;
        font-weight: 600;
        color: #64748b;
        margin-left: auto;
        white-space: nowrap;
    }

    /* Mobile Cards Styling */
    .mob-card {
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
    }
    .mob-metric-card {
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        padding: 10px 6px;
        text-align: center;
        height: 100%;
    }
    .mob-metric-label {
        font-size: 11px;
        color: #64748b;
        font-weight: 600;
    }
    .mob-metric-val {
        font-size: 14px;
        font-weight: 800;
    }

    /* Table Styling with Sticky Header */
    .sale-table-wrap {
        height: calc(100vh - 270px);
        max-height: calc(100vh - 270px);
        min-height: 380px;
        overflow-y: auto;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #ffffff;
    }
    .report-table {
        font-size: .78rem;
        margin-bottom: 0;
    }
    .report-table thead th {
        position: sticky;
        top: 0;
        z-index: 10;
        background-color: #1e293b !important;
        color: #ffffff !important;
        font-size: .75rem;
        font-weight: 700;
        padding: 9px 10px;
        border-bottom: 2px solid #334155;
        white-space: nowrap;
    }

    @media print {
        body { background: #ffffff !important; font-size: 11px; }
        .no-print, header, .sidebar, .navbar, footer { display: none !important; }
        .sale-report-container { padding: 0 !important; background: #fff !important; }
        .card { border: 1px solid #dee2e6 !important; box-shadow: none !important; margin-bottom: 10px !important; }
        .sale-table-wrap {
            height: auto !important;
            max-height: none !important;
            overflow: visible !important;
            border: none !important;
        }
        .report-table thead th {
            background-color: #1e293b !important;
            color: #ffffff !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }
</style>

<div class="sale-report-container">

    @php
        $totalProducts = count($rows);
        $totalOnhandQty = $rows->sum('onhand_qty');
        $inStockCount = $rows->where('onhand_qty', '>', 0)->count();
        $outOfStockCount = $rows->where('onhand_qty', '<=', 0)->count();
    @endphp

    {{-- TOP ACTION HEADER CARD (Desktop) --}}
    <div class="card border-0 shadow-sm mb-2 no-print d-none d-md-block" style="border-radius: 10px;">
        <div class="card-body py-2 px-3">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                {{-- Left Title --}}
                <div class="d-flex align-items-center">
                    <span class="fw-bold text-dark fs-6 text-nowrap" style="letter-spacing: -0.2px;">
                        <i class="fas fa-warehouse text-primary me-2"></i>Inventory On-Hand Report
                    </span>
                </div>

                {{-- Action Buttons --}}
                <div class="d-flex align-items-center ms-auto" style="gap: 8px !important;">
                    <button type="button" class="btn btn-outline-success btn-sm px-3 fw-bold d-inline-flex align-items-center btnExportExcel" style="height: 32px; border-radius: 6px; font-size: .78rem;">
                        <i class="fas fa-file-excel me-1"></i> Excel
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3 fw-bold d-inline-flex align-items-center btnPrintReport" style="height: 32px; border-radius: 6px; font-size: .78rem;">
                        <i class="fas fa-print me-1"></i> Print
                    </button>
                    <a href="{{ route('product') }}" class="btn btn-primary btn-sm px-3 fw-bold d-inline-flex align-items-center" style="height: 32px; border-radius: 6px; font-size: .78rem;">
                        <i class="fas fa-arrow-left me-1"></i> Products
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- POS-STYLE QUICK FILTERS BAR (Desktop) --}}
    <div class="pos-filters-bar no-print d-none d-md-flex">
        {{-- 1. Warehouse Filter (Server-side Form) --}}
        <form id="onhandWhFormDesk" method="GET" action="{{ route('reports.onhand') }}" class="m-0 p-0">
            <div class="pos-filter-group">
                <select name="warehouse_id" id="filterWarehouse" class="pos-filter-select {{ ($warehouseId && $warehouseId !== 'all') ? 'active-filter' : '' }}" onchange="document.getElementById('onhandWhFormDesk').submit();" title="Filter by Warehouse">
                    <option value="all">Warehouse (All)</option>
                    @foreach($warehouses as $wh)
                        <option value="{{ $wh->id }}" {{ $warehouseId == $wh->id ? 'selected' : '' }}>{{ $wh->warehouse_name }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        {{-- 2. Category Filter (Client-side Instant) --}}
        <div class="pos-filter-group">
            <select id="filterCategory" class="pos-filter-select" title="Filter by Category">
                <option value="">Category (All)</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>

        {{-- 3. Brand Filter (Client-side Instant) --}}
        <div class="pos-filter-group">
            <select id="filterBrand" class="pos-filter-select" title="Filter by Brand">
                <option value="">Brand (All)</option>
                @foreach($brands as $br)
                    <option value="{{ $br->id }}">{{ $br->name }}</option>
                @endforeach
            </select>
        </div>

        {{-- 4. Color Filter (Client-side Instant) --}}
        <div class="pos-filter-group">
            <select id="filterColor" class="pos-filter-select" title="Filter by Color">
                <option value="">Color (All)</option>
                @foreach($allColors as $col)
                    <option value="{{ $col }}">{{ $col }}</option>
                @endforeach
            </select>
        </div>

        {{-- 5. Size Filter (Client-side Instant) --}}
        <div class="pos-filter-group">
            <select id="filterSize" class="pos-filter-select" title="Filter by Size">
                <option value="">Size (All)</option>
                @foreach($allSizes as $sz)
                    <option value="{{ $sz }}">Size: {{ $sz }}</option>
                @endforeach
            </select>
        </div>

        {{-- 6. Stock Status Filter (Client-side Instant) --}}
        <div class="pos-filter-group">
            <select id="filterStatus" class="pos-filter-select" title="Filter by Stock Status">
                <option value="">Stock (All)</option>
                <option value="in">In Stock (> 0)</option>
                <option value="low">Low Stock (≤ Alert)</option>
                <option value="out">Out of Stock (0)</option>
            </select>
        </div>

        {{-- 7. Real-time Search Box --}}
        <div style="flex: 1; min-width: 180px; max-width: 280px;">
            <div class="position-relative">
                <i class="fas fa-search position-absolute text-muted" style="left: 10px; top: 50%; transform: translateY(-50%); font-size: 11px; pointer-events: none;"></i>
                <input type="text" id="filterSearch" class="form-control form-control-sm searchOnhandInput" placeholder="Search Code / Name / Brand…" style="height: 34px; font-size: 12px; border-radius: 8px; padding-left: 28px; border: 1px solid #cbd5e1; background: #f8fafc;">
            </div>
        </div>

        {{-- 8. Reset Button --}}
        <button type="button" class="btn-reset-filters" id="btnResetFilters" title="Reset all filters">
            <i class="fas fa-rotate-left"></i> Reset
        </button>

        {{-- 9. Live Item Count Badge --}}
        <div class="filter-count-badge">
            Showing <strong id="filteredCount" class="text-primary">{{ count($rows) }}</strong> / {{ count($rows) }} items
        </div>
    </div>

    {{-- MOBILE FILTER HEADER CARD (d-md-none) --}}
    <div class="card border-0 shadow-sm mb-3 no-print d-md-none mt-2" style="border-radius: 12px;">
        <div class="card-body p-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fw-bold text-dark fs-6">
                    <i class="fas fa-warehouse text-primary me-2"></i>Inventory On-Hand
                </span>
                <a href="{{ route('product') }}" class="btn btn-outline-secondary btn-sm" style="font-size: 11px;">
                    <i class="fas fa-arrow-left me-1"></i> Back
                </a>
            </div>

            {{-- Mobile Filters Form --}}
            <form id="onhandWhFormMob" method="GET" action="{{ route('reports.onhand') }}" class="mb-2">
                <label class="form-label mb-1 fw-bold text-secondary" style="font-size: 11px;">Warehouse</label>
                <select name="warehouse_id" class="form-select form-select-sm" onchange="document.getElementById('onhandWhFormMob').submit();" style="font-size: 11px; height: 34px; border-radius: 6px;">
                    <option value="all">Warehouse (All)</option>
                    @foreach($warehouses as $wh)
                        <option value="{{ $wh->id }}" {{ $warehouseId == $wh->id ? 'selected' : '' }}>{{ $wh->warehouse_name }}</option>
                    @endforeach
                </select>
            </form>

            <div class="row g-2 mb-2">
                <div class="col-6">
                    <label class="form-label mb-0 fw-bold text-secondary" style="font-size: 10px;">Category</label>
                    <select id="filterCategoryMob" class="form-select form-select-sm" style="font-size: 11px; height: 32px;">
                        <option value="">Category (All)</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label mb-0 fw-bold text-secondary" style="font-size: 10px;">Brand</label>
                    <select id="filterBrandMob" class="form-select form-select-sm" style="font-size: 11px; height: 32px;">
                        <option value="">Brand (All)</option>
                        @foreach($brands as $br)
                            <option value="{{ $br->id }}">{{ $br->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label mb-0 fw-bold text-secondary" style="font-size: 10px;">Color</label>
                    <select id="filterColorMob" class="form-select form-select-sm" style="font-size: 11px; height: 32px;">
                        <option value="">Color (All)</option>
                        @foreach($allColors as $col)
                            <option value="{{ $col }}">{{ $col }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label mb-0 fw-bold text-secondary" style="font-size: 10px;">Size</label>
                    <select id="filterSizeMob" class="form-select form-select-sm" style="font-size: 11px; height: 32px;">
                        <option value="">Size (All)</option>
                        @foreach($allSizes as $sz)
                            <option value="{{ $sz }}">{{ $sz }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label mb-0 fw-bold text-secondary" style="font-size: 10px;">Stock Status</label>
                    <select id="filterStatusMob" class="form-select form-select-sm" style="font-size: 11px; height: 32px;">
                        <option value="">Stock (All)</option>
                        <option value="in">In Stock (> 0)</option>
                        <option value="low">Low Stock (≤ Alert)</option>
                        <option value="out">Out of Stock (0)</option>
                    </select>
                </div>
                <div class="col-12">
                    <input type="text" id="filterSearchMob" class="form-control form-control-sm searchOnhandInput" placeholder="Search Code / Name / Brand…" style="font-size: 11px; height: 34px;">
                </div>
            </div>

            {{-- Action Buttons Row Mobile --}}
            <div class="d-flex align-items-center justify-content-center gap-2 pt-1">
                <button type="button" class="btn btn-light border btn-sm flex-fill fw-bold text-secondary btn-reset-filters" style="font-size: 11px; justify-content: center;">
                    <i class="fas fa-undo me-1"></i> Reset
                </button>
                <button type="button" class="btn btn-outline-success btn-sm flex-fill fw-bold btnExportExcel" style="font-size: 11px;">
                    <i class="fas fa-file-excel me-1"></i> Excel
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm flex-fill fw-bold btnPrintReport" style="font-size: 11px;">
                    <i class="fas fa-print me-1"></i> Print
                </button>
            </div>
        </div>
    </div>

    {{-- SUMMARY METRIC PILL BAR (Desktop) --}}
    <div class="card border-0 shadow-sm mb-2 d-none d-md-block" style="border-radius: 10px; background: #ffffff;">
        <div class="card-body p-2">
            <div class="summary-pill-bar">
                
                <div class="stat-pill" style="background: #f8fafc; border-color: #cbd5e1;">
                    <div class="stat-label text-muted">Total Products</div>
                    <div class="stat-val text-dark">{{ number_format($totalProducts) }}</div>
                </div>

                <div class="stat-pill" style="background: #f0f9ff; border-color: #bae6fd;">
                    <div class="stat-label text-info">Total On-Hand Qty</div>
                    <div class="stat-val text-primary">{{ rtrim(rtrim(number_format($totalOnhandQty, 3, '.', ''), '0'), '.') }}</div>
                </div>

                <div class="stat-pill" style="background: #f0fdf4; border-color: #86efac;">
                    <div class="stat-label text-success">In Stock Items</div>
                    <div class="stat-val text-success">{{ number_format($inStockCount) }}</div>
                </div>

                <div class="stat-pill" style="background: #fef2f2; border-color: #fca5a5;">
                    <div class="stat-label text-danger">Out Of Stock</div>
                    <div class="stat-val text-danger">{{ number_format($outOfStockCount) }}</div>
                </div>

            </div>
        </div>
    </div>

    {{-- MOBILE SUMMARY METRIC GRID (2 Columns col-6 d-md-none) --}}
    <div class="row g-2 mb-3 d-md-none no-print px-1">
        <div class="col-6 mb-1">
            <div class="mob-metric-card">
                <span class="mob-metric-label"><i class="fas fa-boxes text-muted me-1"></i>Total Products</span>
                <div class="mob-metric-val text-dark mt-1">{{ number_format($totalProducts) }}</div>
            </div>
        </div>
        <div class="col-6 mb-1">
            <div class="mob-metric-card">
                <span class="mob-metric-label"><i class="fas fa-cubes text-primary me-1"></i>On-Hand Qty</span>
                <div class="mob-metric-val text-primary mt-1">{{ rtrim(rtrim(number_format($totalOnhandQty, 3, '.', ''), '0'), '.') }}</div>
            </div>
        </div>
        <div class="col-6 mb-1">
            <div class="mob-metric-card">
                <span class="mob-metric-label"><i class="fas fa-check-circle text-success me-1"></i>In Stock</span>
                <div class="mob-metric-val text-success mt-1">{{ number_format($inStockCount) }}</div>
            </div>
        </div>
        <div class="col-6 mb-1">
            <div class="mob-metric-card">
                <span class="mob-metric-label"><i class="fas fa-times-circle text-danger me-1"></i>Out of Stock</span>
                <div class="mob-metric-val text-danger mt-1">{{ number_format($outOfStockCount) }}</div>
            </div>
        </div>
    </div>

    {{-- DESKTOP TABLE VIEW (d-none d-md-block) --}}
    <div class="card border-0 shadow-sm mb-3 rounded-3 bg-white d-none d-md-block">
        <div class="card-body p-0">
            <div class="sale-table-wrap">
                <table class="table table-bordered table-hover align-middle mb-0 report-table" id="onhandTable">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 40px;">#</th>
                            <th style="width: 120px;">CODE</th>
                            <th>ITEM NAME</th>
                            <th style="width: 140px;">CATEGORY</th>
                            <th style="width: 130px;">BRAND</th>
                            <th style="width: 80px;">UOM</th>
                            <th class="text-end" style="width: 120px;">ON-HAND QTY</th>
                            <th class="text-center" style="width: 110px;">STATUS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $i => $r)
                            @php
                                $qtyVal = rtrim(rtrim(number_format($r->onhand_qty, 3, '.', ''), '0'), '.');
                                $qtyNum = (float)$r->onhand_qty;
                                $alertLimit = (float)($r->alert_quantity ?? 10);
                                $statusKey = $qtyNum <= 0 ? 'out' : ($qtyNum <= $alertLimit ? 'low' : 'in');
                            @endphp
                            <tr class="onhand-item-row"
                                data-name="{{ strtolower($r->item_name) }}"
                                data-code="{{ strtolower($r->item_code) }}"
                                data-category-id="{{ $r->category_id }}"
                                data-brand-id="{{ $r->brand_id }}"
                                data-colors="{{ implode(',', $r->colors_list ?? []) }}"
                                data-sizes="{{ implode(',', $r->sizes_list ?? []) }}"
                                data-stock-status="{{ $statusKey }}"
                                data-search="{{ strtolower($r->item_code . ' ' . $r->item_name . ' ' . $r->brand_name . ' ' . $r->category_name . ' ' . $r->unit_name . ' ' . implode(' ', $r->colors_list ?? []) . ' ' . implode(' ', $r->sizes_list ?? [])) }}">
                                <td class="text-center text-muted fw-bold">{{ $i + 1 }}</td>
                                <td><span class="font-monospace text-primary fw-bold">{{ $r->item_code }}</span></td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $r->item_name }}</div>
                                    @if(!empty($r->colors_list) || !empty($r->sizes_list))
                                        <small class="text-muted" style="font-size: 10.5px;">
                                            @if(!empty($r->sizes_list)) Sizes: {{ implode(', ', $r->sizes_list) }} @endif
                                            @if(!empty($r->colors_list)) | Colors: {{ implode(', ', $r->colors_list) }} @endif
                                        </small>
                                    @endif
                                </td>
                                <td class="text-muted">{{ $r->category_name ?: '-' }}</td>
                                <td class="text-muted">{{ $r->brand_name ?: '-' }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $r->unit_name ?: '-' }}</span></td>
                                <td class="text-end fw-bold {{ $qtyNum > 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $qtyVal }}
                                </td>
                                <td class="text-center">
                                    @if($qtyNum <= 0)
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">Out of Stock</span>
                                    @elseif($qtyNum <= $alertLimit)
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1">Low Stock</span>
                                    @else
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">In Stock</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr id="emptyRow"><td colspan="8" class="text-center text-muted py-4">No Inventory Data Found</td></tr>
                        @endforelse
                        <tr id="noFilterMatchRow" style="display: none;">
                            <td colspan="8" class="text-center text-muted py-4">
                                <i class="fas fa-search me-1"></i> No products match the selected filters.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- MOBILE CARDS CONTAINER (d-md-none) --}}
    <div class="d-md-none" id="onhandMobileContainer">
        @forelse($rows as $i => $r)
            @php
                $qtyVal = rtrim(rtrim(number_format($r->onhand_qty, 3, '.', ''), '0'), '.');
                $qtyNum = (float)$r->onhand_qty;
                $alertLimit = (float)($r->alert_quantity ?? 10);
                $statusKey = $qtyNum <= 0 ? 'out' : ($qtyNum <= $alertLimit ? 'low' : 'in');
            @endphp
            <div class="mob-card p-2.5 p-2 mb-2 mob-onhand-card"
                 data-name="{{ strtolower($r->item_name) }}"
                 data-code="{{ strtolower($r->item_code) }}"
                 data-category-id="{{ $r->category_id }}"
                 data-brand-id="{{ $r->brand_id }}"
                 data-colors="{{ implode(',', $r->colors_list ?? []) }}"
                 data-sizes="{{ implode(',', $r->sizes_list ?? []) }}"
                 data-stock-status="{{ $statusKey }}"
                 data-search="{{ strtolower($r->item_code . ' ' . $r->item_name . ' ' . $r->brand_name . ' ' . $r->category_name . ' ' . $r->unit_name . ' ' . implode(' ', $r->colors_list ?? []) . ' ' . implode(' ', $r->sizes_list ?? [])) }}">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <div class="d-flex align-items-center gap-1">
                        <span class="badge bg-light text-muted border" style="font-size: 10px;">#{{ $i + 1 }}</span>
                        <span class="badge bg-light text-primary border font-monospace fw-bold" style="font-size: 11px;">{{ $r->item_code }}</span>
                    </div>
                    <div>
                        @if($qtyNum <= 0)
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-1.5 py-0.5" style="font-size: 10px;">Out of Stock</span>
                        @elseif($qtyNum <= $alertLimit)
                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-1.5 py-0.5" style="font-size: 10px;">Low Stock</span>
                        @else
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-1.5 py-0.5" style="font-size: 10px;">In Stock</span>
                        @endif
                    </div>
                </div>
                <div class="mb-1">
                    <strong class="text-dark d-block" style="font-size: 12.5px; line-height: 1.2;">{{ $r->item_name }}</strong>
                    <small class="text-muted" style="font-size: 11px;">
                        Cat: {{ $r->category_name ?: '-' }} | Brand: {{ $r->brand_name ?: '-' }} | UOM: {{ $r->unit_name ?: '-' }}
                    </small>
                </div>
                <div class="border-top pt-2 mt-1">
                    <div class="d-flex justify-content-between align-items-center" style="font-size: 11px;">
                        <span class="text-muted fw-bold">On-Hand Quantity:</span>
                        <strong class="fs-6 {{ $qtyNum > 0 ? 'text-success' : 'text-danger' }}">{{ $qtyVal }} {{ $r->unit_name }}</strong>
                    </div>
                </div>
            </div>
        @empty
            <div class="card border-0 shadow-sm rounded-3 text-center py-4 bg-white">
                <div class="card-body py-4 text-muted">
                    <i class="fas fa-folder-open fa-2x mb-2 text-secondary"></i>
                    <p class="small fw-bold mb-0">No Inventory Data Found</p>
                </div>
            </div>
        @endforelse
        <div id="mobNoFilterMatch" class="card border-0 shadow-sm rounded-3 text-center py-4 bg-white" style="display: none;">
            <div class="card-body py-4 text-muted">
                <i class="fas fa-search fa-2x mb-2 text-secondary"></i>
                <p class="small fw-bold mb-0">No products match the selected filters.</p>
            </div>
        </div>
    </div>

</div>
@endsection

@section('js')
<script>
    $(document).ready(function() {
        
        // Instant Live POS-Style Filtering Logic
        function applyFilters() {
            let term     = ($('#filterSearch').val() || $('#filterSearchMob').val() || '').toLowerCase().trim();
            let catId    = $('#filterCategory').val() || $('#filterCategoryMob').val() || '';
            let brandId  = $('#filterBrand').val() || $('#filterBrandMob').val() || '';
            let color    = ($('#filterColor').val() || $('#filterColorMob').val() || '').toUpperCase();
            let size     = ($('#filterSize').val() || $('#filterSizeMob').val() || '').toUpperCase();
            let status   = $('#filterStatus').val() || $('#filterStatusMob').val() || '';

            // Toggle active-filter class on desktop selects
            $('#filterCategory').toggleClass('active-filter', !!catId);
            $('#filterBrand').toggleClass('active-filter', !!brandId);
            $('#filterColor').toggleClass('active-filter', !!color);
            $('#filterSize').toggleClass('active-filter', !!size);
            $('#filterStatus').toggleClass('active-filter', !!status);

            let visibleCount = 0;

            // Filter Desktop Table Rows
            $('.onhand-item-row').each(function() {
                let row = $(this);
                let name = row.data('name') || '';
                let code = row.data('code') || '';
                let rowCatId = (row.data('category-id') || '').toString();
                let rowBrandId = (row.data('brand-id') || '').toString();
                let rowColors = (row.data('colors') || '').toString().toUpperCase().split(',').map(s => s.trim()).filter(Boolean);
                let rowSizes = (row.data('sizes') || '').toString().toUpperCase().split(',').map(s => s.trim()).filter(Boolean);
                let rowStatus = row.data('stock-status') || '';
                let searchStr = row.data('search') || (code + ' ' + name);

                let matchSearch = !term || searchStr.indexOf(term) > -1;
                let matchCat    = !catId || rowCatId === catId;
                let matchBrand  = !brandId || rowBrandId === brandId;
                let matchColor  = !color || rowColors.includes(color);
                let matchSize   = !size || rowSizes.includes(size);
                let matchStatus = !status || rowStatus === status;

                if (matchSearch && matchCat && matchBrand && matchColor && matchSize && matchStatus) {
                    row.show();
                    visibleCount++;
                } else {
                    row.hide();
                }
            });

            // Filter Mobile Cards
            $('.mob-onhand-card').each(function() {
                let card = $(this);
                let name = card.data('name') || '';
                let code = card.data('code') || '';
                let cardCatId = (card.data('category-id') || '').toString();
                let cardBrandId = (card.data('brand-id') || '').toString();
                let cardColors = (card.data('colors') || '').toString().toUpperCase().split(',').map(s => s.trim()).filter(Boolean);
                let cardSizes = (card.data('sizes') || '').toString().toUpperCase().split(',').map(s => s.trim()).filter(Boolean);
                let cardStatus = card.data('stock-status') || '';
                let searchStr = card.data('search') || (code + ' ' + name);

                let matchSearch = !term || searchStr.indexOf(term) > -1;
                let matchCat    = !catId || cardCatId === catId;
                let matchBrand  = !brandId || cardBrandId === brandId;
                let matchColor  = !color || cardColors.includes(color);
                let matchSize   = !size || cardSizes.includes(size);
                let matchStatus = !status || cardStatus === status;

                if (matchSearch && matchCat && matchBrand && matchColor && matchSize && matchStatus) {
                    card.show();
                } else {
                    card.hide();
                }
            });

            // Update visible count and empty state rows
            $('#filteredCount').text(visibleCount);
            if (visibleCount === 0 && $('.onhand-item-row').length > 0) {
                $('#noFilterMatchRow').show();
                $('#mobNoFilterMatch').show();
            } else {
                $('#noFilterMatchRow').hide();
                $('#mobNoFilterMatch').hide();
            }
        }

        // Event bindings for instant filtering
        $('#filterSearch, #filterSearchMob').on('input', function() {
            let val = $(this).val();
            $('#filterSearch, #filterSearchMob').val(val);
            applyFilters();
        });

        $('#filterCategory, #filterCategoryMob').on('change', function() {
            let val = $(this).val();
            $('#filterCategory, #filterCategoryMob').val(val);
            applyFilters();
        });

        $('#filterBrand, #filterBrandMob').on('change', function() {
            let val = $(this).val();
            $('#filterBrand, #filterBrandMob').val(val);
            applyFilters();
        });

        $('#filterColor, #filterColorMob').on('change', function() {
            let val = $(this).val();
            $('#filterColor, #filterColorMob').val(val);
            applyFilters();
        });

        $('#filterSize, #filterSizeMob').on('change', function() {
            let val = $(this).val();
            $('#filterSize, #filterSizeMob').val(val);
            applyFilters();
        });

        $('#filterStatus, #filterStatusMob').on('change', function() {
            let val = $(this).val();
            $('#filterStatus, #filterStatusMob').val(val);
            applyFilters();
        });

        // Reset Handler
        $('#btnResetFilters, .btn-reset-filters').on('click', function() {
            $('#filterSearch, #filterSearchMob').val('');
            $('#filterCategory, #filterCategoryMob').val('');
            $('#filterBrand, #filterBrandMob').val('');
            $('#filterColor, #filterColorMob').val('');
            $('#filterSize, #filterSizeMob').val('');
            $('#filterStatus, #filterStatusMob').val('');
            applyFilters();
        });

        // Print Handler
        $('.btnPrintReport').on('click', function() {
            window.print();
        });

        // Export Excel CSV Handler (Exports filtered rows)
        $('.btnExportExcel').on('click', function() {
            let csv = [];
            let whName = $('#filterWarehouse option:selected').text().trim() || 'All Warehouses';
            csv.push(['"Young Fashion - Inventory On-Hand Report"'].join(','));
            csv.push(['"Warehouse: ' + whName.replace(/"/g, '""') + '"'].join(','));
            csv.push([]);
            csv.push(['"#"','"Code"','"Item Name"','"Category"','"Brand"','"UOM"','"On-Hand Qty"','"Status"'].join(','));
            
            let exportIndex = 1;
            $('#onhandTable tbody tr.onhand-item-row').each(function() {
                if ($(this).is(':visible')) {
                    let row = [];
                    row.push('"' + exportIndex++ + '"');
                    row.push('"' + $(this).find('td:nth-child(2)').text().trim().replace(/"/g, '""') + '"');
                    row.push('"' + $(this).find('td:nth-child(3) .text-dark').text().trim().replace(/"/g, '""') + '"');
                    row.push('"' + $(this).find('td:nth-child(4)').text().trim().replace(/"/g, '""') + '"');
                    row.push('"' + $(this).find('td:nth-child(5)').text().trim().replace(/"/g, '""') + '"');
                    row.push('"' + $(this).find('td:nth-child(6)').text().trim().replace(/"/g, '""') + '"');
                    row.push('"' + $(this).find('td:nth-child(7)').text().trim().replace(/"/g, '""') + '"');
                    row.push('"' + $(this).find('td:nth-child(8)').text().trim().replace(/"/g, '""') + '"');
                    csv.push(row.join(','));
                }
            });

            let blob = new Blob([csv.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
            let link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = 'Inventory_Onhand_Report.csv';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        });

    });
</script>
@endsection
