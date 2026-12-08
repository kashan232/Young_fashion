<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salesman Voucher - {{ $entry->voucher_no }}</title>
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <style>
        body { background: #f8fafc; font-family: Arial, sans-serif; }
        .voucher-box {
            max-width: 650px;
            margin: 30px auto;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 28px;
        }
        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .voucher-box { margin: 0; border: none; max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="voucher-box">
        <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
            <div>
                <h4 class="fw-bold mb-1">SALESMAN PAYMENT / LEDGER VOUCHER</h4>
                <div class="text-muted small">Voucher #: <strong>{{ $entry->voucher_no }}</strong></div>
            </div>
            <div class="text-end">
                <div class="fw-semibold">Date: {{ $entry->entry_date ? $entry->entry_date->format('d-M-Y') : '-' }}</div>
                <span class="badge bg-primary">{{ $entry->type_label }}</span>
            </div>
        </div>

        <table class="table table-bordered mb-4">
            <tr>
                <th style="width: 35%;" class="bg-light">Salesman Name</th>
                <td class="fw-bold">{{ $entry->salesman->name ?? '-' }}</td>
            </tr>
            <tr>
                <th class="bg-light">Phone</th>
                <td>{{ $entry->salesman->phone ?? '-' }}</td>
            </tr>
            <tr>
                <th class="bg-light">Salary Cycle</th>
                <td>{{ ucfirst($entry->salesman->salary_type ?? '-') }}</td>
            </tr>
            <tr>
                <th class="bg-light">Period / Reference</th>
                <td>{{ $entry->period_label ?: '-' }}</td>
            </tr>
            <tr>
                <th class="bg-light">Payment Account</th>
                <td>{{ $entry->account ? $entry->account->title : ($entry->payment_method ?: 'Direct') }}</td>
            </tr>
            <tr>
                <th class="bg-light">Amount</th>
                <td class="fs-5 fw-bold text-dark">
                    Rs. {{ number_format($entry->credit > 0 ? $entry->credit : $entry->debit, 2) }}
                </td>
            </tr>
            <tr>
                <th class="bg-light">Description / Remarks</th>
                <td>{{ $entry->description ?: '-' }}</td>
            </tr>
        </table>

        <div class="row mt-5 pt-3 text-center small text-muted">
            <div class="col-6">
                <div class="border-top pt-2 mx-3">Prepared By ({{ $entry->creator->name ?? 'Admin' }})</div>
            </div>
            <div class="col-6">
                <div class="border-top pt-2 mx-3">Salesman Signature</div>
            </div>
        </div>

        <div class="text-center mt-4 no-print">
            <button onclick="window.print()" class="btn btn-dark btn-sm px-4">Print Voucher</button>
            <button onclick="window.close()" class="btn btn-light btn-sm border px-3">Close</button>
        </div>
    </div>
</body>
</html>
