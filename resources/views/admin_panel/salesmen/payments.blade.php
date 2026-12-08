@extends('admin_panel.layout.app')

@section('content')
<style>
    .sm-page { padding: 20px 15px; }
    .sm-header-actions { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
    .sm-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 16px;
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
</style>

<div class="main-content">
    <div class="main-content-inner">
        <div class="container-fluid sm-page">

            <!-- Header -->
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
                <div class="mb-2 mb-md-0">
                    <h3 class="mb-1 font-weight-bold text-dark">
                        <i class="fas fa-money-bill-wave text-success mr-2"></i>Salesman Payments, Advances &amp; Kharcha Pani
                    </h3>
                    <p class="text-muted mb-0 small">Record daily/weekly/monthly salaries, kharcha pani, advances, bonuses and deductions</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('salesmen.index') }}" class="btn btn-outline-secondary sm-btn">
                        <i class="fas fa-users"></i> Salesmen List
                    </a>
                    <a href="{{ route('salesmen.report') }}" class="btn btn-outline-dark sm-btn">
                        <i class="fas fa-chart-bar"></i> Report
                    </a>
                    <button type="button" class="btn btn-warning text-dark sm-btn" data-bs-toggle="modal" data-bs-target="#bulkSalaryModal">
                        <i class="fas fa-calendar-check"></i> Bulk Post Salary Due
                    </button>
                    <button type="button" class="btn btn-success sm-btn" data-bs-toggle="modal" data-bs-target="#newTxModal">
                        <i class="fas fa-plus"></i> New Payment / Advance
                    </button>
                </div>
            </div>

            <!-- Summary Totals -->
            <div class="row mb-4">
                <div class="col-md-2 col-sm-4 col-6 mb-3">
                    <div class="sm-stat-card">
                        <div class="small text-muted font-weight-bold">Salary Due</div>
                        <div class="h5 font-weight-bold text-primary mt-2 mb-0">Rs. {{ number_format($totals['salary_due'], 0) }}</div>
                    </div>
                </div>
                <div class="col-md-2 col-sm-4 col-6 mb-3">
                    <div class="sm-stat-card">
                        <div class="small text-muted font-weight-bold">Salary Paid</div>
                        <div class="h5 font-weight-bold text-success mt-2 mb-0">Rs. {{ number_format($totals['salary_paid'], 0) }}</div>
                    </div>
                </div>
                <div class="col-md-2 col-sm-4 col-6 mb-3">
                    <div class="sm-stat-card">
                        <div class="small text-muted font-weight-bold">Kharcha Pani</div>
                        <div class="h5 font-weight-bold text-warning mt-2 mb-0">Rs. {{ number_format($totals['kharcha_pani'], 0) }}</div>
                    </div>
                </div>
                <div class="col-md-2 col-sm-4 col-6 mb-3">
                    <div class="sm-stat-card">
                        <div class="small text-muted font-weight-bold">Advance Given</div>
                        <div class="h5 font-weight-bold text-danger mt-2 mb-0">Rs. {{ number_format($totals['advance'], 0) }}</div>
                    </div>
                </div>
                <div class="col-md-2 col-sm-4 col-6 mb-3">
                    <div class="sm-stat-card">
                        <div class="small text-muted font-weight-bold">Bonus</div>
                        <div class="h5 font-weight-bold text-info mt-2 mb-0">Rs. {{ number_format($totals['bonus'], 0) }}</div>
                    </div>
                </div>
                <div class="col-md-2 col-sm-4 col-6 mb-3">
                    <div class="sm-stat-card">
                        <div class="small text-muted font-weight-bold">Deductions</div>
                        <div class="h5 font-weight-bold text-secondary mt-2 mb-0">Rs. {{ number_format($totals['deduction'], 0) }}</div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="sm-filter-card">
                <form method="GET" action="{{ route('salesmen.payments') }}" class="row align-items-end">
                    <div class="col-md-3 mb-2 mb-md-0">
                        <label class="small font-weight-bold text-muted mb-1">Salesman</label>
                        <select name="salesman_id" class="form-control">
                            <option value="all">All Salesmen</option>
                            @foreach($allSalesmen as $sm)
                                <option value="{{ $sm->id }}" {{ request('salesman_id') == $sm->id ? 'selected' : '' }}>
                                    {{ $sm->name }} ({{ ucfirst($sm->salary_type) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-2 mb-md-0">
                        <label class="small font-weight-bold text-muted mb-1">Transaction Type</label>
                        <select name="transaction_type" class="form-control">
                            <option value="all">All Types</option>
                            @foreach(\App\Models\SalesmanLedger::TYPE_LABELS as $k => $lbl)
                                @if($k !== 'opening')
                                    <option value="{{ $k }}" {{ request('transaction_type') == $k ? 'selected' : '' }}>{{ $lbl }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mb-2 mb-md-0">
                        <label class="small font-weight-bold text-muted mb-1">From Date</label>
                        <input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control">
                    </div>
                    <div class="col-md-2 mb-2 mb-md-0">
                        <label class="small font-weight-bold text-muted mb-1">To Date</label>
                        <input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control">
                    </div>
                    <div class="col-md-2 d-flex" style="gap: 8px;">
                        <button type="submit" class="btn btn-primary sm-btn"><i class="fas fa-filter"></i> Filter</button>
                        <a href="{{ route('salesmen.payments') }}" class="btn btn-light sm-btn border">Reset</a>
                    </div>
                </form>
            </div>

            <!-- Transactions Table -->
            <div class="sm-table-card">
                <div class="table-responsive">
                    <table id="paymentsTable" class="table table-hover align-middle mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Date</th>
                                <th>Voucher #</th>
                                <th>Salesman</th>
                                <th>Type</th>
                                <th>Period / Description</th>
                                <th>Account</th>
                                <th class="text-right">Credit (Earned)</th>
                                <th class="text-right">Debit (Paid / Adv)</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($transactions as $tx)
                                <tr>
                                    <td>{{ $tx->entry_date ? $tx->entry_date->format('d-M-Y') : '-' }}</td>
                                    <td><span class="badge badge-light border px-2 py-1">{{ $tx->voucher_no }}</span></td>
                                    <td>
                                        @if($tx->salesman)
                                            <a href="{{ route('salesmen.ledger', $tx->salesman_id) }}" class="font-weight-bold text-primary">
                                                {{ $tx->salesman->name }}
                                            </a>
                                        @else
                                            <span class="text-muted">Deleted Salesman</span>
                                        @endif
                                    </td>
                                    <td>
                                        @php
                                            $tBadge = match($tx->transaction_type) {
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
                                        <span class="badge {{ $tBadge }} px-2 py-1">{{ $tx->type_label }}</span>
                                    </td>
                                    <td>
                                        @if($tx->period_label)<span class="badge badge-light border mr-1">{{ $tx->period_label }}</span>@endif
                                        <span class="small text-muted">{{ $tx->description }}</span>
                                    </td>
                                    <td class="small">{{ $tx->account ? $tx->account->title : ($tx->payment_method ?: '-') }}</td>
                                    <td class="text-right text-success font-weight-bold">
                                        {{ $tx->credit > 0 ? 'Rs. ' . number_format($tx->credit, 2) : '-' }}
                                    </td>
                                    <td class="text-right text-danger font-weight-bold">
                                        {{ $tx->debit > 0 ? 'Rs. ' . number_format($tx->debit, 2) : '-' }}
                                    </td>
                                    <td class="text-center">
                                        <div class="sm-action-btns">
                                            <a href="{{ route('salesmen.transaction.print', $tx->id) }}" target="_blank" class="btn btn-outline-dark" title="Print Receipt">
                                                <i class="fas fa-print"></i>
                                            </a>
                                            <button type="button" class="btn btn-outline-danger btn-del-tx" data-id="{{ $tx->id }}" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center py-5 text-muted">No transactions found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- New Transaction Modal -->
<div class="modal fade" id="newTxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="newTxForm">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title font-weight-bold">Record Payment / Advance / Kharcha Pani</h5>
                    <button type="button" class="close text-white" data-bs-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="font-weight-bold small">Salesman <span class="text-danger">*</span></label>
                        <select name="salesman_id" id="nt_salesman_id" class="form-control" required>
                            <option value="">-- Select Salesman --</option>
                            @foreach($salesmen as $sm)
                                <option value="{{ $sm->id }}" data-salary="{{ $sm->salary_amount }}" data-kharcha="{{ $sm->kharcha_pani_amount }}">
                                    {{ $sm->name }} ({{ ucfirst($sm->salary_type) }} - Rs. {{ number_format($sm->salary_amount, 0) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="font-weight-bold small">Type <span class="text-danger">*</span></label>
                            <select name="transaction_type" id="nt_type" class="form-control" required>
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
                            <input type="number" step="0.01" min="0.01" name="amount" id="nt_amount" class="form-control" required>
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
                        <input type="text" name="period_label" class="form-control" placeholder="e.g. Dec 2026, Week 1, Today">
                    </div>
                    <div class="mb-2">
                        <label class="font-weight-bold small">Description / Remarks</label>
                        <textarea name="description" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary sm-btn" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-success sm-btn">Save Transaction</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Bulk Post Salary Due Modal -->
<div class="modal fade" id="bulkSalaryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="bulkSalaryForm">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title font-weight-bold">Bulk Post Salary Due (Earned)</h5>
                    <button type="button" class="close text-dark" data-bs-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <p class="small text-muted">This will post each active salesman's configured salary amount as <strong>Salary Due (Credit)</strong> in their ledger for the selected cycle.</p>
                    <div class="mb-3">
                        <label class="font-weight-bold small">Salary Cycle <span class="text-danger">*</span></label>
                        <select name="salary_type" class="form-control" required>
                            <option value="daily">Daily Salesmen</option>
                            <option value="weekly">Weekly Salesmen</option>
                            <option value="monthly" selected>Monthly Salesmen</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="font-weight-bold small">Posting Date <span class="text-danger">*</span></label>
                        <input type="date" name="entry_date" value="{{ date('Y-m-d') }}" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label class="font-weight-bold small">Period Label <span class="text-danger">*</span></label>
                        <input type="text" name="period_label" class="form-control" placeholder="e.g. Dec 2026 / Week 2 Dec / 08 Dec 2026" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary sm-btn" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-warning text-dark sm-btn">Post Salary</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
$(function() {
    if ($.fn.DataTable && $('#paymentsTable tbody tr td').length > 1) {
        $('#paymentsTable').DataTable({
            pageLength: 25,
            order: [[0, 'desc']]
        });
    }

    function autoFillNt() {
        const opt = $('#nt_salesman_id option:selected');
        const type = $('#nt_type').val();
        if (type === 'salary_due' || type === 'salary_paid') {
            const sal = parseFloat(opt.data('salary') || 0);
            if (sal > 0) $('#nt_amount').val(sal);
        } else if (type === 'kharcha_pani') {
            const kh = parseFloat(opt.data('kharcha') || 0);
            if (kh > 0) $('#nt_amount').val(kh);
        }
    }
    $('#nt_salesman_id, #nt_type').on('change', autoFillNt);

    $('#newTxForm').on('submit', function(e) {
        e.preventDefault();
        $.post("{{ route('salesmen.transaction.store') }}", $(this).serialize())
            .done(function(res) {
                Swal.fire('Success', res.message, 'success').then(() => location.reload());
            })
            .fail(function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Failed to save transaction.', 'error');
            });
    });

    $('#bulkSalaryForm').on('submit', function(e) {
        e.preventDefault();
        $.post("{{ route('salesmen.bulk_post_salary') }}", $(this).serialize())
            .done(function(res) {
                Swal.fire('Success', res.message, 'success').then(() => location.reload());
            })
            .fail(function(xhr) {
                Swal.fire('Error', xhr.responseJSON?.message || 'Failed to post salaries.', 'error');
            });
    });

    $(document).on('click', '.btn-del-tx', function() {
        const id = $(this).data('id');
        Swal.fire({
            title: 'Delete Transaction?',
            text: 'This will reverse the entry from the salesman ledger and linked account.',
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
