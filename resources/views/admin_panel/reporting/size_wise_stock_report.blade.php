@extends('admin_panel.layout.app')

@section('content')
<style>
    :root {
        --sw-primary: #4f46e5;
        --sw-border: #e2e8f0;
        --sw-bg: #f8fafc;
        --sw-text: #1e293b;
        --sw-muted: #64748b;
    }

    .sw-page {
        background: var(--sw-bg);
        min-height: calc(100vh - 80px);
        padding: 18px 0 32px;
    }

    /* 5 KPI Cards Grid */
    .sw-kpi-grid {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 14px;
        margin-bottom: 18px;
    }
    .sw-kpi-card {
        background: #ffffff;
        border: 1px solid var(--sw-border);
        border-radius: 12px;
        padding: 14px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
        transition: transform .15s ease;
    }
    .sw-kpi-card:hover { transform: translateY(-2px); }
    .sw-kpi-lbl {
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: var(--sw-muted);
    }
    .sw-kpi-val {
        font-size: 1.45rem;
        font-weight: 800;
        color: var(--sw-text);
        margin-top: 2px;
        line-height: 1.15;
    }
    .sw-kpi-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
        flex-shrink: 0;
    }

    /* Filter Card */
    .sw-filter-card {
        background: #ffffff;
        border: 1px solid var(--sw-border);
        border-radius: 12px;
        padding: 16px 20px;
        margin-bottom: 18px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }
    .sw-flabel {
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: var(--sw-muted);
        margin-bottom: 4px;
        display: block;
    }
    .sw-finput {
        width: 100%;
        height: 38px;
        border: 1.5px solid #cbd5e1;
        border-radius: 8px;
        font-size: 0.84rem;
        padding: 0 10px;
        color: var(--sw-text);
        background: #fff;
        outline: none;
    }
    .sw-finput:focus {
        border-color: var(--sw-primary);
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.12);
    }

    /* Select2 alignment */
    .sw-filter-card .select2-container .select2-selection--single {
        height: 38px !important;
        border: 1.5px solid #cbd5e1 !important;
        border-radius: 8px !important;
        display: flex;
        align-items: center;
    }
    .sw-filter-card .select2-container .select2-selection--single .select2-selection__rendered {
        line-height: 36px !important;
        font-size: 0.84rem !important;
        color: var(--sw-text) !important;
    }
    .sw-filter-card .select2-container .select2-selection--single .select2-selection__arrow {
        height: 36px !important;
    }

    /* Size Matrix Table */
    .sw-table-card {
        background: #ffffff;
        border: 1px solid var(--sw-border);
        border-radius: 12px;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .sw-table-wrap {
        overflow-x: auto;
        max-height: 62vh;
    }
    #sizeMatrixTable {
        margin-bottom: 0;
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
    }
    #sizeMatrixTable thead th {
        position: sticky;
        top: 0;
        z-index: 10;
        background: #1e293b;
        color: #ffffff;
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        padding: 11px 12px;
        white-space: nowrap;
        border-bottom: 2px solid #334155;
    }
    #sizeMatrixTable tbody td {
        padding: 10px 12px;
        font-size: 0.84rem;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
        white-space: nowrap;
    }
    #sizeMatrixTable tbody tr:hover {
        background-color: #f8fafc;
    }
    #sizeMatrixTable tfoot td {
        position: sticky;
        bottom: 0;
        z-index: 10;
        background: #eef2ff;
        color: #1e1b4b;
        font-weight: 800;
        font-size: 0.85rem;
        padding: 11px 12px;
        border-top: 2px solid #c7d2fe;
        white-space: nowrap;
    }

    .size-qty-pill {
        display: inline-block;
        min-width: 34px;
        padding: 3px 8px;
        border-radius: 6px;
        font-weight: 700;
        font-size: 0.8rem;
        text-align: center;
    }
    .qty-healthy { background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }
    .qty-low     { background: #fffbeb; color: #d97706; border: 1px solid #fde68a; }
    .qty-out     { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
    .qty-na      { color: #cbd5e1; font-weight: 500; }

    @media (max-width: 991px) {
        .sw-kpi-grid { grid-template-columns: repeat(3, 1fr); }
    }
    @media (max-width: 575px) {
        .sw-kpi-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media print {
        .no-print, header, .sidebar, .navbar, footer, .sw-filter-card { display: none !important; }
        .sw-page { padding: 0; background: #fff; }
        .sw-table-wrap { max-height: none !important; overflow: visible !important; }
    }
</style>

<div class="sw-page">
    <div class="container-fluid px-3">

        {{-- Header --}}
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
            <div>
                <h4 class="fw-bold text-dark mb-0 text-uppercase" style="letter-spacing: 0.3px;">
                    <i class="fas fa-ruler-combined text-primary mr-2"></i>Size Wise Stock Report
                </h4>
                <small class="text-muted">Size-by-size footwear inventory breakdown across products &amp; colors</small>
            </div>
            <div class="d-flex align-items-center gap-2 no-print">
                <button type="button" id="btnExportSizeCsv" class="btn btn-outline-success btn-sm px-3 fw-bold" style="border-radius: 8px; height: 36px;">
                    <i class="fas fa-file-excel mr-1"></i> Export CSV
                </button>
                <button type="button" onclick="window.print()" class="btn btn-outline-secondary btn-sm px-3 fw-bold" style="border-radius: 8px; height: 36px;">
                    <i class="fas fa-print mr-1"></i> Print
                </button>
            </div>
        </div>

        {{-- 5 KPI Blocks --}}
        <div class="sw-kpi-grid">
            <div class="sw-kpi-card" style="border-left: 4px solid #4f46e5;">
                <div>
                    <div class="sw-kpi-lbl">Total Pairs</div>
                    <div class="sw-kpi-val text-primary" id="kpiTotalPairs">0</div>
                </div>
                <div class="sw-kpi-icon" style="background: #eef2ff; color: #4f46e5;"><i class="fas fa-shoe-prints"></i></div>
            </div>

            <div class="sw-kpi-card" style="border-left: 4px solid #0284c7;">
                <div>
                    <div class="sw-kpi-lbl">Total Sizes</div>
                    <div class="sw-kpi-val text-info" id="kpiTotalSizes">0</div>
                </div>
                <div class="sw-kpi-icon" style="background: #e0f2fe; color: #0284c7;"><i class="fas fa-ruler"></i></div>
            </div>

            <div class="sw-kpi-card" style="border-left: 4px solid #10b981;">
                <div>
                    <div class="sw-kpi-lbl">Total Color</div>
                    <div class="sw-kpi-val text-success" id="kpiTotalColors">0</div>
                </div>
                <div class="sw-kpi-icon" style="background: #ecfdf5; color: #059669;"><i class="fas fa-palette"></i></div>
            </div>

            <div class="sw-kpi-card" style="border-left: 4px solid #ef4444;">
                <div>
                    <div class="sw-kpi-lbl">Out of Stock Size</div>
                    <div class="sw-kpi-val text-danger" id="kpiOutOfStockSizes">0</div>
                </div>
                <div class="sw-kpi-icon" style="background: #fee2e2; color: #dc2626;"><i class="fas fa-times-circle"></i></div>
            </div>

            <div class="sw-kpi-card" style="border-left: 4px solid #f59e0b;">
                <div>
                    <div class="sw-kpi-lbl">Low Stock Sizes</div>
                    <div class="sw-kpi-val text-warning" id="kpiLowStockSizes">0</div>
                </div>
                <div class="sw-kpi-icon" style="background: #fef3c7; color: #d97706;"><i class="fas fa-exclamation-triangle"></i></div>
            </div>
        </div>

        {{-- 4 Filters Card --}}
        <div class="sw-filter-card no-print">
            <form id="sizeWiseFilterForm" class="row g-2 align-items-end">
                <div class="col-12 col-sm-6 col-lg-2">
                    <label class="sw-flabel">Category</label>
                    <select name="category_id" id="sw_category_id" class="sw-finput">
                        <option value="all">-- All Categories --</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                    <label class="sw-flabel">Product</label>
                    <select name="product_id" id="sw_product_id" class="sw-finput select2">
                        <option value="all">-- All Products --</option>
                        @foreach($products as $prod)
                            <option value="{{ $prod->id }}">{{ $prod->item_name }} ({{ $prod->item_code }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-lg-2">
                    <label class="sw-flabel">Color</label>
                    <select name="color" id="sw_color" class="sw-finput">
                        <option value="all">-- All Colors --</option>
                        @foreach($colors as $col)
                            <option value="{{ $col }}">{{ $col }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-sm-6 col-lg-2">
                    <label class="sw-flabel">Stock Status</label>
                    <select name="stock_status" id="sw_stock_status" class="sw-finput">
                        <option value="all">-- All Status --</option>
                        <option value="in_stock">In Stock</option>
                        <option value="low_stock">Low Stock</option>
                        <option value="out_of_stock">Out of Stock</option>
                    </select>
                </div>

                <div class="col-12 col-lg-3 d-flex align-items-center justify-content-end" style="gap: 8px;">
                    <button type="button" id="btnSwFilter" class="btn btn-primary btn-sm px-3 fw-bold flex-fill" style="height: 38px; border-radius: 8px;">
                        <i class="fas fa-filter mr-1"></i> Apply Filter
                    </button>
                    <button type="button" id="btnSwReset" class="btn btn-light border btn-sm px-3 fw-bold text-secondary" style="height: 38px; border-radius: 8px;">
                        <i class="fas fa-undo mr-1"></i> Reset
                    </button>
                </div>
            </form>
        </div>

        {{-- Size Matrix Table --}}
        <div class="sw-table-card">
            <div id="swLoader" style="display:none; text-align:center; padding:40px;">
                <div class="spinner-border text-primary" role="status"></div>
                <p class="mt-2 text-muted small mb-0">Loading size-wise stock matrix...</p>
            </div>

            <div class="sw-table-wrap" id="swTableWrap">
                <table class="table table-hover" id="sizeMatrixTable">
                    <thead id="swThead"></thead>
                    <tbody id="swTbody"></tbody>
                    <tfoot id="swTfoot"></tfoot>
                </table>
            </div>
        </div>

    </div>
</div>
@endsection

@section('js')
<script>
$(document).ready(function() {
    let lastMatrixResponse = null;

    if ($.fn.select2) {
        $('#sw_product_id').select2({
            placeholder: '-- All Products --',
            allowClear: true,
            width: '100%'
        });
    }

    function loadSizeWiseStock() {
        $('#swLoader').show();
        $('#swTableWrap').hide();

        $.ajax({
            url: "{{ route('report.size_wise_stock.fetch') }}",
            type: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                category_id:  $('#sw_category_id').val(),
                product_id:   $('#sw_product_id').val() || 'all',
                color:        $('#sw_color').val(),
                stock_status: $('#sw_stock_status').val()
            },
            success: function(res) {
                $('#swLoader').hide();
                $('#swTableWrap').show();
                lastMatrixResponse = res;

                // Update 5 KPI Cards
                const k = res.kpis || {};
                $('#kpiTotalPairs').text(Number(k.total_pairs || 0).toLocaleString());
                $('#kpiTotalSizes').text(Number(k.total_sizes || 0).toLocaleString());
                $('#kpiTotalColors').text(Number(k.total_colors || 0).toLocaleString());
                $('#kpiOutOfStockSizes').text(Number(k.out_of_stock_sizes || 0).toLocaleString());
                $('#kpiLowStockSizes').text(Number(k.low_stock_sizes || 0).toLocaleString());

                renderSizeMatrix(res);
            },
            error: function() {
                $('#swLoader').hide();
                $('#swTableWrap').show();
                alert('Error loading Size Wise Stock Report.');
            }
        });
    }

    function renderSizeMatrix(res) {
        const sizes = res.sizes || [];
        const rows  = res.rows || [];
        const sizeTotals = res.size_totals || {};

        // 1. Header
        let headHtml = `<tr>
            <th class="text-center" style="width: 45px;">#</th>
            <th>Product</th>
            <th>Category</th>
            <th>Color</th>`;
        sizes.forEach(function(sz) {
            headHtml += `<th class="text-center">Size ${sz}</th>`;
        });
        headHtml += `<th class="text-center" style="background: #312e81 !important;">Total Quantity</th></tr>`;
        $('#swThead').html(headHtml);

        // 2. Body
        let bodyHtml = '';
        if (rows.length === 0) {
            bodyHtml = `<tr><td colspan="${sizes.length + 5}" class="text-center text-muted py-5">No stock records found for the selected filters.</td></tr>`;
            $('#swTbody').html(bodyHtml);
            $('#swTfoot').empty();
            return;
        }

        rows.forEach(function(row, idx) {
            bodyHtml += `<tr>
                <td class="text-center text-muted fw-bold">${idx + 1}</td>
                <td>
                    <div class="fw-bold text-dark">${row.product_name}</div>
                    <small class="text-muted">${row.item_code || ''}</small>
                </td>
                <td><span class="badge badge-light border text-secondary">${row.category_name}</span></td>
                <td>
                    <span class="badge badge-light border text-dark d-inline-flex align-items-center" style="gap:5px;">
                        <span style="width:8px; height:8px; border-radius:50%; display:inline-block; background-color:${(row.color || '').toLowerCase()}; border:1px solid #cbd5e1;"></span>
                        ${row.color}
                    </span>
                </td>`;

            sizes.forEach(function(sz) {
                const cell = row.sizes && row.sizes[sz] ? row.sizes[sz] : null;
                if (!cell) {
                    bodyHtml += `<td class="text-center"><span class="qty-na">—</span></td>`;
                } else {
                    let cls = 'qty-healthy';
                    if (cell.status === 'out_of_stock' || cell.qty <= 0) cls = 'qty-out';
                    else if (cell.status === 'low_stock') cls = 'qty-low';
                    bodyHtml += `<td class="text-center"><span class="size-qty-pill ${cls}">${Number(cell.qty).toLocaleString()}</span></td>`;
                }
            });

            bodyHtml += `<td class="text-center fw-bold text-primary" style="background: #f5f3ff; font-size: 0.92rem;">${Number(row.total_qty).toLocaleString()}</td></tr>`;
        });
        $('#swTbody').html(bodyHtml);

        // 3. Footer Totals
        let footHtml = `<tr>
            <td colspan="4" class="text-end text-uppercase">Total Quantity (Size Wise):</td>`;
        sizes.forEach(function(sz) {
            footHtml += `<td class="text-center">${Number(sizeTotals[sz] || 0).toLocaleString()}</td>`;
        });
        footHtml += `<td class="text-center" style="background: #4f46e5; color: #ffffff; font-size: 0.95rem;">${Number(res.grand_total || 0).toLocaleString()}</td></tr>`;
        $('#swTfoot').html(footHtml);
    }

    // Filter events
    $('#btnSwFilter').on('click', loadSizeWiseStock);
    $('#sw_category_id, #sw_product_id, #sw_color, #sw_stock_status').on('change', loadSizeWiseStock);

    $('#btnSwReset').on('click', function() {
        $('#sw_category_id').val('all');
        $('#sw_color').val('all');
        $('#sw_stock_status').val('all');
        $('#sw_product_id').val('all').trigger('change.select2');
        loadSizeWiseStock();
    });

    // Export CSV
    $('#btnExportSizeCsv').on('click', function() {
        if (!lastMatrixResponse || !lastMatrixResponse.rows || lastMatrixResponse.rows.length === 0) {
            alert('No data to export.');
            return;
        }
        const sizes = lastMatrixResponse.sizes || [];
        const rows  = lastMatrixResponse.rows || [];
        let headers = ['#', 'Item Code', 'Product', 'Category', 'Color'];
        sizes.forEach(sz => headers.push('Size ' + sz));
        headers.push('Total Quantity');

        let csv = headers.map(h => `"${h}"`).join(',') + '\n';
        rows.forEach((r, idx) => {
            let line = [idx + 1, r.item_code || '', r.product_name, r.category_name, r.color];
            sizes.forEach(sz => {
                const cell = r.sizes && r.sizes[sz] ? r.sizes[sz] : null;
                line.push(cell ? cell.qty : 0);
            });
            line.push(r.total_qty);
            csv += line.map(v => `"${v}"`).join(',') + '\n';
        });

        let blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        let link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = 'Size_Wise_Stock_Report_' + new Date().toISOString().slice(0, 10) + '.csv';
        link.click();
    });

    // Initial load
    loadSizeWiseStock();
});
</script>
@endsection
