@extends('admin_panel.layout.app')

@section('content')
<style>
    .sm-page { padding: 20px 15px; }
    .sm-header-actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .sm-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 14px;
        font-size: 13px;
        font-weight: 600;
        border-radius: 8px;
    }
    .sm-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 15px;
        text-align: center;
        box-shadow: 0 2px 5px rgba(0,0,0,0.03);
        height: 100%;
    }
    .sm-filter-card {
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        border-radius: 12px;
        padding: 18px 20px;
        margin-bottom: 20px;
    }
    .sm-filter-card .form-control {
        height: 38px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        font-size: 13px;
        padding: 6px 12px;
    }
    .sm-table-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.04);
    }
    .sm-action-btns { display: inline-flex; gap: 6px; }
    .sm-action-btns .btn { padding: 5px 10px; font-size: 12px; border-radius: 6px; }
    .modal-body .form-control { border-radius: 8px; border: 1px solid #cbd5e1; padding: 8px 12px; font-size: 13.5px; }
    .modal-body select.form-control { height: 40px; }
    .modal-footer { padding: 14px 20px; gap: 8px; }
    @media print {
        .no-print, nav, .rt_nav_header, .footer { display: none !important; }
        .main-content { margin: 0 !important; padding: 0 !important; }
        .sm-table-card, .sm-stat-card { box-shadow: none !important; border: 1px solid #ddd !important; }
    }
</style>

<div class="main-content">
    <div class="main-content-inner">
        <div class="container-fluid sm-page">

            <!-- Header -->
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
                <div class="mb-2 mb-md-0">
                    <h3 class="mb-1 font-weight-bold text-dark">
                        <i class="fas fa-book text-primary mr-2"></i>Salesman Ledger: {{ $salesman->name }}
                    </h3>
                    <div class="small text-muted">
                        <span class="badge badge-primary mr-1 px-2 py-1">{{ ucfirst($salesman->salary_type) }}</span>
                        Salary Rate: <strong>Rs. {{ number_format($salesman->salary_amount, 2) }}</strong>
                        @if($salesman->kharcha_pani_amount > 0)
                            | Kharcha Rate: <strong>Rs. {{ number_format($salesman->kharcha_pani_amount, 2) }}</strong>
                        @endif
                        @if($salesman->phone) | <i class="fas fa-phone-alt ml-1"></i> {{ $salesman->phone }} @endif
                    </div>
                </div>
                <div class="sm-header-actions no-print">
                    <a href="{{ route('salesmen.index') }}" class="btn btn-outline-secondary sm-btn">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                    <button type="button" class="btn btn-warning text-dark sm-btn btn-ledger-tx" data-type="kharcha_pani">
                        <i class="fas fa-coffee"></i> + Kharcha Pani
                    </button>
                    <button type="button" class="btn btn-danger sm-btn btn-ledger-tx" data-type="advance">
                        <i class="fas fa-hand-holding-usd"></i> + Give Advance
                    </button>
                    <button type="button" class="btn btn-success sm-btn btn-ledger-tx" data-type="salary_paid">
                        <i class="fas fa-money-check-alt"></i> + Pay Salary
                    </button>
                    <button type="button" class="btn btn-primary sm-btn btn-ledger-tx" data-type="salary_due">
                        <i class="fas fa-plus-circle"></i> + Post Salary Due
                    </button>
                    <button type="button" class="btn btn-dark sm-btn" onclick="window.print()">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="row mb-4">
                <div class="col-md-2 col-sm-4 col-6 mb-3">
                    <div class="sm-stat-card">
                        <div class="small text-muted font-weight-bold">Total Earned</div>
                        <div class="h5 font-weight-bold text-primary mt-2 mb-0">Rs. {{ number_format($summary['total_earned'], 2) }}</div>
                    </div>
                </div>
                <div class="col-md-2 col-sm-4 col-6 mb-3">
                    <div class="sm-stat-card">
                        <div class="small text-muted font-weight-bold">Salary Paid</div>
                        <div class="h5 font-weight-bold text-success mt-2 mb-0">Rs. {{ number_format($summary['total_salary_paid'], 2) }}</div>
                    </div>
                </div>
                <div class="col-md-2 col-sm-4 col-6 mb-3">
                    <div class="sm-stat-card">
                        <div class="small text-muted font-weight-bold">Kharcha Pani</div>
                        <div class="h5 font-weight-bold text-warning mt-2 mb-0">Rs. {{ number_format($summary['total_kharcha_pani'], 2) }}</div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 col-6 mb-3">
                    <div class="sm-stat-card">
                        <div class="small text-muted font-weight-bold">Net Advance Taken</div>
                        <div class="h5 font-weight-bold text-danger mt-2 mb-0">Rs. {{ number_format($summary['total_advance'], 2) }}</div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 col-12 mb-3">
                    @php $nb = $summary['net_balance']; @endphp
                    <div class="sm-stat-card" style="background: {{ $nb > 0 ? '#ecfdf5' : ($nb < 0 ? '#fef2f2' : '#f8fafc') }};">
                        <div class="small font-weight-bold text-uppercase {{ $nb > 0 ? 'text-success' : ($nb < 0 ? 'text-danger' : 'text-secondary') }}">
                            {{ $nb > 0 ? 'Payable (Dena Hai)' : ($nb < 0 ? 'Advance (Lena Hai)' : 'Settled') }}
                        </div>
                        <div class="h4 font-weight-bold mt-2 mb-0 {{ $nb > 0 ? 'text-success' : ($nb < 0 ? 'text-danger' : 'text-dark') }}">
                            Rs. {{ number_format(abs($nb), 2) }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filter Bar -->
            <div class="sm-filter-card no-print">
                <form method="GET" action="{{ route('salesmen.ledger', $salesman->id) }}" class="row align-items-end">
                    <div class="col-md-3 mb-2 mb-md-0">
                        <label class="small font-weight-bold text-muted mb-1">From Date</label>
                        <input type="date" name="from_date" value="{{ $fromDate }}" class="form-control">
                    </div>
                    <div class="col-md-3 mb-2 mb-md-0">
                        <label class="small font-weight-bold text-muted mb-1">To Date</label>
                        <input type="date" name="to_date" value="{{ $toDate }}" class="form-control">
                    </div>
                    <div class="col-md-3 mb-2 mb-md-0">
                        <label class="small font-weight-bold text-muted mb-1">Transaction Type</label>
                        <select name="transaction_type" class="form-control">
                            <option value="all">All Types</option>
                            @foreach(\App\Models\SalesmanLedger::TYPE_LABELS as $k => $lbl)
                                <option value="{{ $k }}" {{ $typeFilter == $k ? 'selected' : '' }}>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 d-flex" style="gap: 8px;">
                        <button type="submit" class="btn btn-primary sm-btn"><i class="fas fa-filter"></i> Filter</button>
                        <a href="{{ route('salesmen.ledger', $salesman->id) }}" class="btn btn-light sm-btn border">Reset</a>
                    </div>
                </form>
            </div>

            <!-- Ledger Table -->
            <div class="sm-table-card">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Date</th>
                                <th>Voucher #</th>
                                <th>Type</th>
                                <th>Period / Description</th>
                                <th>Account</th>
                                <th class="text-right">Credit (+)</th>
                                <th class="text-right">Debit (-)</th>
                                <th class="text-right">Running Balance</th>
                                <th class="text-center no-print">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if($fromDate)
                                <tr class="table-secondary font-weight-bold">
                                    <td colspan="7">Opening / Brought Forward Balance (before {{ \Carbon\Carbon::parse($fromDate)->format('d-M-Y') }})</td>
                                    <td class="text-right">
                                        Rs. {{ number_format(abs($broughtForward), 2) }}
                                        <small class="text-muted">{{ $broughtForward > 0 ? '(Payable)' : ($broughtForward < 0 ? '(Advance)' : '') }}</small>
                                    </td>
                                    <td class="no-print"></td>
                                </tr>
                            @endif

                            @forelse($entries as $entry)
                                <tr>
                                    <td>{{ $entry->entry_date ? $entry->entry_date->format('d-M-Y') : '-' }}</td>
                                    <td><span class="badge badge-light border px-2 py-1">{{ $entry->voucher_no }}</span></td>
                                    <td>
                                        @php
                                            $tBadge = match($entry->transaction_type) {
                                                'opening' => 'badge-secondary',
                                                'salary_due' => 'badge-primary',
                                                'salary_paid' => 'badge-success',
                                                'kharcha_pani' => 'badge-warning',
                                                'advance' => 'badge-danger',
                                                'bonus' => 'badge-info',
                                                'deduction' => 'badge-dark',
                                                'advance_return' => 'badge-secondary',
                                                default => 'badge-light',
                                            };
                                        @endphp
                                        <span class="badge {{ $tBadge }} px-2 py-1">{{ $entry->type_label }}</span>
                                    </td>
                                    <td>
                                        @if($entry->period_label)<span class="badge badge-light border mr-1">{{ $entry->period_label }}</span>@endif
                                        {{ $entry->description }}
                                    </td>
                                    <td class="small">{{ $entry->account ? $entry->account->title : ($entry->payment_method ?: '-') }}</td>
                                    <td class="text-right text-success font-weight-bold">
                                        {{ $entry->credit > 0 ? number_format($entry->credit, 2) : '-' }}
                                    </td>
                                    <td class="text-right text-danger font-weight-bold">
                                        {{ $entry->debit > 0 ? number_format($entry->debit, 2) : '-' }}
                                    </td>
                                    <td class="text-right font-weight-bold {{ $entry->running_balance > 0 ? 'text-success' : ($entry->running_balance < 0 ? 'text-danger' : 'text-dark') }}">
                                        Rs. {{ number_format(abs($entry->running_balance), 2) }}
                                        <small class="font-weight-normal">{{ $entry->running_balance > 0 ? 'Cr (Pay)' : ($entry->running_balance < 0 ? 'Dr (Adv)' : '') }}</small>
                                    </td>
                                    <td class="text-center no-print">
                                        <div class="sm-action-btns">
                                            <a href="{{ route('salesmen.transaction.print', $entry->id) }}" target="_blank" class="btn btn-outline-dark" title="Print Receipt">
                                                <i class="fas fa-print"></i>
                                            </a>
                                            @if($entry->transaction_type !== 'opening')
                                                <button type="button" class="btn btn-outline-danger btn-del-entry" data-id="{{ $entry->id }}" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center py-5 text-muted">No ledger entries found for this period.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if($entries->count() > 0)
                            <tfoot class="thead-light font-weight-bold">
                                <tr>
                                    <td colspan="5" class="text-right">Period Totals:</td>
                                    <td class="text-right text-success">Rs. {{ number_format($entries->sum('credit'), 2) }}</td>
                                    <td class="text-right text-danger">Rs. {{ number_format($entries->sum('debit'), 2) }}</td>
                                    <td class="text-right">
                                        @php $lastBal = $entries->last()->running_balance; @endphp
                                        Rs. {{ number_format(abs($lastBal), 2) }} {{ $lastBal > 0 ? '(Payable)' : ($lastBal < 0 ? '(Advance)' : '') }}
                                    </td>
                                    <td class="no-print"></td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Ledger Quick Transaction Modal -->
<div class="modal fade no-print" id="ledgerTxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="ledgerTxForm">
            @csrf
            <input type="hidden" name="salesman_id" value="{{ $salesman->id }}">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title font-weight-bold">New Entry for {{ $salesman->name }}</h5>
                    <button type="button" class="close text-white" data-bs-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="font-weight-bold small">Transaction Type <span class="text-danger">*</span></label>
                            <select name="transaction_type" id="lt_type" class="form-control" required>
                                <option value="kharcha_pani">Kharcha Pani (Given)</option>
                                <option value="advance">Advance / Peshgi (Given)</option>
                                <option value="salary_paid">Salary Paid</option>
                                <option value="salary_due">Post Salary Due (Earned)</option>
                                <option value="bonus">Bonus / Commission</option>
                                <option value="deduction">Deduction / Fine</option>
                                <option value="advance_return">Advance Returned (Cash In)</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="font-weight-bold small">Date <span class="text-danger">*</span></label>
                            <input type="date" name="entry_date" value="{{ date('Y-m-d') }}" class="form-control" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="font-weight-bold small">Amount (Rs.) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="amount" id="lt_amount" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="font-weight-bold small">Payment Account</label>
                            <select name="account_id" class="form-control">
                                <option value="">-- None / Direct --</option>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->title }} (Rs. {{ number_format($acc->current_balance, 0) }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="font-weight-bold small">Period / Reference</label>
                        <input type="text" name="period_label" class="form-control" placeholder="e.g. Week 1 Dec, Dec 2026">
                    </div>
                    <div class="mb-2">
                        <label class="font-weight-bold small">Description / Remarks</label>
                        <textarea name="description" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary sm-btn" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary sm-btn">Save Entry</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
$(function() {
    const ledgerTxModal = new bootstrap.Modal(document.getElementById('ledgerTxModal'));
    const defaultSalary = {{ (float) $salesman->salary_amount }};
    const defaultKharcha = {{ (float) $salesman->kharcha_pani_amount }};

    function fillDefaultAmount(type) {
        if (type === 'salary_due' || type === 'salary_paid') {
            $('#lt_amount').val(defaultSalary > 0 ? defaultSalary : '');
        } else if (type === 'kharcha_pani') {
            $('#lt_amount').val(defaultKharcha > 0 ? defaultKharcha : '');
        } else {
            $('#lt_amount').val('');
        }
    }

    $('.btn-ledger-tx').on('click', function() {
        const type = $(this).data('type');
        $('#lt_type').val(type);
        fillDefaultAmount(type);
        ledgerTxModal.show();
    });

    $('#lt_type').on('change', function() {
        fillDefaultAmount($(this).val());
    });

    $('#ledgerTxForm').on('submit', function(e) {
        e.preventDefault();
        $.post("{{ route('salesmen.transaction.store') }}", $(this).serialize())
            .done(function(res) {
                ledgerTxModal.hide();
                Swal.fire('Success', res.message, 'success').then(() => location.reload());
            })
            .fail(function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Failed to save entry.', 'error');
            });
    });

    $(document).on('click', '.btn-del-entry', function() {
        const id = $(this).data('id');
        Swal.fire({
            title: 'Delete Entry?',
            text: 'This will remove the entry and reverse any linked account posting.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            confirmButtonText: 'Yes, Delete'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('salesmen/transaction') }}/" + id,
                    type: "DELETE",
                    data: { _token: "{{ csrf_token() }}" },
                    success: function(res) {
                        Swal.fire('Deleted', res.message, 'success').then(() => location.reload());
                    },
                    error: function(xhr) {
                        Swal.fire('Error', xhr.responseJSON?.message || 'Failed to delete.', 'error');
                    }
                });
            }
        });
    });
});
</script>
@endsection
