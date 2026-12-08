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
        transition: all 0.2s ease;
    }
    .sm-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 18px 20px;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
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
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
    }
    .sm-action-btns {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        flex-wrap: nowrap;
    }
    .sm-action-btns .btn {
        padding: 5px 10px;
        font-size: 12px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .badge-payable {
        background: #dcfce7;
        color: #15803d;
        border: 1px solid #86efac;
        padding: 5px 10px;
        border-radius: 6px;
        font-weight: 600;
        font-size: 12px;
    }
    .badge-advance {
        background: #fee2e2;
        color: #b91c1c;
        border: 1px solid #fca5a5;
        padding: 5px 10px;
        border-radius: 6px;
        font-weight: 600;
        font-size: 12px;
    }
    .badge-settled {
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #cbd5e1;
        padding: 5px 10px;
        border-radius: 6px;
        font-weight: 600;
        font-size: 12px;
    }
    .modal-body .form-control {
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        padding: 8px 12px;
        font-size: 13.5px;
    }
    .modal-body select.form-control {
        height: 40px;
    }
    .modal-footer {
        padding: 14px 20px;
        gap: 8px;
    }
</style>

<div class="main-content">
    <div class="main-content-inner">
        <div class="container-fluid sm-page">

            <!-- Header -->
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
                <div class="mb-2 mb-md-0">
                    <h3 class="mb-1 font-weight-bold text-dark">
                        <i class="fas fa-users-cog text-primary mr-2"></i>Salesmen Management
                    </h3>
                    <p class="text-muted mb-0 small">Manage shop salesmen, Daily / Weekly / Monthly salary, Kharcha Pani, Advances &amp; Ledgers</p>
                </div>
                <div class="sm-header-actions">
                    <a href="{{ route('salesmen.payments') }}" class="btn btn-outline-primary sm-btn">
                        <i class="fas fa-money-bill-wave"></i> Payments &amp; Advances
                    </a>
                    <a href="{{ route('salesmen.report') }}" class="btn btn-outline-dark sm-btn">
                        <i class="fas fa-chart-bar"></i> Salesman Report
                    </a>
                    @can('salesmen.create')
                        <button type="button" class="btn btn-primary sm-btn" id="btnAddSalesman">
                            <i class="fas fa-plus"></i> Add Salesman
                        </button>
                    @endcan
                </div>
            </div>

            <!-- KPI Cards -->
            <div class="row mb-4">
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="sm-stat-card" style="border-left: 4px solid #2563eb;">
                        <div class="text-muted small font-weight-bold text-uppercase">Total Salesmen</div>
                        <div class="h4 font-weight-bold text-dark mt-2 mb-1">
                            {{ $stats['total_count'] }}
                            <span class="small font-weight-normal text-success ml-1">({{ $stats['active_count'] }} Active)</span>
                        </div>
                        <div class="small text-muted">
                            Daily: {{ $stats['daily_count'] }} | Weekly: {{ $stats['weekly_count'] }} | Monthly: {{ $stats['monthly_count'] }}
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="sm-stat-card" style="border-left: 4px solid #16a34a;">
                        <div class="text-muted small font-weight-bold text-uppercase">Total Payable (Dena Hai)</div>
                        <div class="h4 font-weight-bold text-success mt-2 mb-1">Rs. {{ number_format($stats['total_payable'], 2) }}</div>
                        <div class="small text-muted">Pending salary / balance to pay</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="sm-stat-card" style="border-left: 4px solid #dc2626;">
                        <div class="text-muted small font-weight-bold text-uppercase">Total Advance (Lena Hai)</div>
                        <div class="h4 font-weight-bold text-danger mt-2 mb-1">Rs. {{ number_format($stats['total_advance_receivable'], 2) }}</div>
                        <div class="small text-muted">Extra advance taken by salesmen</div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 mb-3">
                    <div class="sm-stat-card" style="border-left: 4px solid #f59e0b;">
                        <div class="text-muted small font-weight-bold text-uppercase">Quick Action</div>
                        <div class="mt-3">
                            <button type="button" class="btn btn-warning text-dark sm-btn w-100 justify-content-center" id="btnQuickTxGlobal">
                                <i class="fas fa-hand-holding-usd"></i> Give Payment / Advance
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filter Bar -->
            <div class="sm-filter-card">
                <form method="GET" action="{{ route('salesmen.index') }}" class="row align-items-end">
                    <div class="col-md-4 mb-2 mb-md-0">
                        <label class="small font-weight-bold text-muted mb-1">Search</label>
                        <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Name, Phone or CNIC...">
                    </div>
                    <div class="col-md-3 mb-2 mb-md-0">
                        <label class="small font-weight-bold text-muted mb-1">Salary Cycle</label>
                        <select name="salary_type" class="form-control">
                            <option value="all">All Cycles</option>
                            <option value="daily" {{ request('salary_type') == 'daily' ? 'selected' : '' }}>Daily</option>
                            <option value="weekly" {{ request('salary_type') == 'weekly' ? 'selected' : '' }}>Weekly</option>
                            <option value="monthly" {{ request('salary_type') == 'monthly' ? 'selected' : '' }}>Monthly</option>
                        </select>
                    </div>
                    <div class="col-md-2 mb-2 mb-md-0">
                        <label class="small font-weight-bold text-muted mb-1">Status</label>
                        <select name="status" class="form-control">
                            <option value="all">All</option>
                            <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex" style="gap: 8px;">
                        <button type="submit" class="btn btn-primary sm-btn"><i class="fas fa-filter"></i> Filter</button>
                        <a href="{{ route('salesmen.index') }}" class="btn btn-light sm-btn border">Reset</a>
                    </div>
                </form>
            </div>

            <!-- Salesmen Table -->
            <div class="sm-table-card">
                <div class="table-responsive">
                    <table id="salesmenTable" class="table table-hover align-middle mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>#</th>
                                <th>Salesman</th>
                                <th>Cycle &amp; Rate</th>
                                <th class="text-right">Kharcha Pani</th>
                                <th class="text-right">Salary Paid</th>
                                <th class="text-right">Advance Given</th>
                                <th class="text-right">Current Balance</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($salesmen as $idx => $sm)
                                <tr>
                                    <td>{{ $idx + 1 }}</td>
                                    <td>
                                        <div class="font-weight-bold text-dark">{{ $sm->name }}</div>
                                        <div class="small text-muted">
                                            @if($sm->phone)<i class="fas fa-phone-alt mr-1"></i>{{ $sm->phone }}@endif
                                            @if($sm->cnic)<span class="ml-2">CNIC: {{ $sm->cnic }}</span>@endif
                                        </div>
                                    </td>
                                    <td>
                                        @php
                                            $cycleBadge = match($sm->salary_type) {
                                                'daily' => 'badge-info',
                                                'weekly' => 'badge-warning',
                                                default => 'badge-primary',
                                            };
                                        @endphp
                                        <span class="badge {{ $cycleBadge }} px-2 py-1">{{ ucfirst($sm->salary_type) }}</span>
                                        <div class="font-weight-bold mt-1">Rs. {{ number_format($sm->salary_amount, 2) }}</div>
                                        @if($sm->kharcha_pani_amount > 0)
                                            <div class="small text-muted">Kharcha Rate: Rs. {{ number_format($sm->kharcha_pani_amount, 2) }}</div>
                                        @endif
                                    </td>
                                    <td class="text-right">Rs. {{ number_format($sm->total_kharcha ?? 0, 2) }}</td>
                                    <td class="text-right">Rs. {{ number_format($sm->total_salary_paid ?? 0, 2) }}</td>
                                    <td class="text-right text-danger font-weight-bold">Rs. {{ number_format($sm->net_advance, 2) }}</td>
                                    <td class="text-right">
                                        @if($sm->net_balance > 0)
                                            <span class="badge-payable">Payable: Rs. {{ number_format($sm->net_balance, 2) }}</span>
                                        @elseif($sm->net_balance < 0)
                                            <span class="badge-advance">Advance: Rs. {{ number_format(abs($sm->net_balance), 2) }}</span>
                                        @else
                                            <span class="badge-settled">Settled (0.00)</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <span class="badge {{ $sm->status === 'active' ? 'badge-success' : 'badge-secondary' }} px-2 py-1">
                                            {{ ucfirst($sm->status) }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="sm-action-btns">
                                            <a href="{{ route('salesmen.ledger', $sm->id) }}" class="btn btn-outline-primary" title="View Ledger">
                                                <i class="fas fa-book"></i> Ledger
                                            </a>
                                            @can('salesmen.payments')
                                                <button type="button" class="btn btn-outline-success btn-quick-tx"
                                                    data-id="{{ $sm->id }}"
                                                    data-name="{{ $sm->name }}"
                                                    data-salary="{{ $sm->salary_amount }}"
                                                    data-kharcha="{{ $sm->kharcha_pani_amount }}"
                                                    title="Pay / Advance / Kharcha">
                                                    <i class="fas fa-hand-holding-usd"></i> Pay
                                                </button>
                                            @endcan
                                            @can('salesmen.edit')
                                                <button type="button" class="btn btn-outline-secondary btn-edit-salesman" data-id="{{ $sm->id }}" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            @endcan
                                            @can('salesmen.delete')
                                                <button type="button" class="btn btn-outline-danger btn-delete-salesman" data-id="{{ $sm->id }}" data-name="{{ $sm->name }}" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center py-5 text-muted">
                                        No salesmen found. Click <strong>Add Salesman</strong> to create one.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Add / Edit Salesman Modal -->
<div class="modal fade" id="salesmanModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="salesmanForm">
            @csrf
            <input type="hidden" name="edit_id" id="sm_edit_id">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title font-weight-bold" id="salesmanModalTitle">Add Salesman</h5>
                    <button type="button" class="close text-white" data-bs-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="font-weight-bold small">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="sm_name" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="font-weight-bold small">Phone / Mobile</label>
                            <input type="text" name="phone" id="sm_phone" class="form-control" placeholder="03XX-XXXXXXX">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="font-weight-bold small">CNIC</label>
                            <input type="text" name="cnic" id="sm_cnic" class="form-control" placeholder="XXXXX-XXXXXXX-X">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="font-weight-bold small">Joining Date</label>
                            <input type="date" name="joining_date" id="sm_joining_date" class="form-control" value="{{ date('Y-m-d') }}">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="font-weight-bold small">Salary Cycle <span class="text-danger">*</span></label>
                            <select name="salary_type" id="sm_salary_type" class="form-control" required>
                                <option value="daily">Daily</option>
                                <option value="weekly">Weekly</option>
                                <option value="monthly" selected>Monthly</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="font-weight-bold small">Salary Amount (Rs.) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" name="salary_amount" id="sm_salary_amount" class="form-control" value="0" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="font-weight-bold small">Kharcha Pani Rate (Rs.)</label>
                            <input type="number" step="0.01" min="0" name="kharcha_pani_amount" id="sm_kharcha_pani_amount" class="form-control" value="0">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="font-weight-bold small">Opening Balance (Rs.)</label>
                            <input type="number" step="0.01" min="0" name="opening_balance" id="sm_opening_balance" class="form-control" value="0">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="font-weight-bold small">Opening Type</label>
                            <select name="opening_balance_type" id="sm_opening_balance_type" class="form-control">
                                <option value="payable">Payable (Dena Hai)</option>
                                <option value="advance">Advance (Lena Hai)</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="font-weight-bold small">Status</label>
                            <select name="status" id="sm_status" class="form-control">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="font-weight-bold small">Address</label>
                            <input type="text" name="address" id="sm_address" class="form-control">
                        </div>
                        <div class="col-md-12">
                            <label class="font-weight-bold small">Notes</label>
                            <textarea name="notes" id="sm_notes" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary sm-btn" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary sm-btn">Save Salesman</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Quick Payment / Advance / Kharcha Pani Modal -->
<div class="modal fade" id="quickTxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="quickTxForm">
            @csrf
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title font-weight-bold">Record Payment / Advance</h5>
                    <button type="button" class="close text-white" data-bs-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="font-weight-bold small">Salesman <span class="text-danger">*</span></label>
                        <select name="salesman_id" id="tx_salesman_id" class="form-control" required>
                            <option value="">-- Select Salesman --</option>
                            @foreach($salesmen->where('status', 'active') as $sm)
                                <option value="{{ $sm->id }}" data-salary="{{ $sm->salary_amount }}" data-kharcha="{{ $sm->kharcha_pani_amount }}">
                                    {{ $sm->name }} ({{ ucfirst($sm->salary_type) }} - Rs. {{ number_format($sm->salary_amount, 0) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="font-weight-bold small">Transaction Type <span class="text-danger">*</span></label>
                            <select name="transaction_type" id="tx_type" class="form-control" required>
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
                            <input type="date" name="entry_date" id="tx_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="font-weight-bold small">Amount (Rs.) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="amount" id="tx_amount" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="font-weight-bold small">Payment Account</label>
                            <select name="account_id" id="tx_account_id" class="form-control">
                                <option value="">-- None / Direct --</option>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->title }} (Rs. {{ number_format($acc->current_balance, 0) }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="font-weight-bold small">Period / Reference</label>
                        <input type="text" name="period_label" id="tx_period" class="form-control" placeholder="e.g. Week 1 Dec, Dec 2026, Today">
                    </div>
                    <div class="mb-2">
                        <label class="font-weight-bold small">Description / Remarks</label>
                        <textarea name="description" id="tx_desc" class="form-control" rows="2"></textarea>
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
@endsection

@section('scripts')
<script>
$(function() {
    if ($.fn.DataTable && $('#salesmenTable tbody tr td').length > 1) {
        $('#salesmenTable').DataTable({
            pageLength: 25,
            order: [[1, 'asc']]
        });
    }

    const salesmanModal = new bootstrap.Modal(document.getElementById('salesmanModal'));
    const quickTxModal = new bootstrap.Modal(document.getElementById('quickTxModal'));

    $('#btnAddSalesman').on('click', function() {
        $('#salesmanForm')[0].reset();
        $('#sm_edit_id').val('');
        $('#sm_joining_date').val('{{ date("Y-m-d") }}');
        $('#salesmanModalTitle').text('Add Salesman');
        salesmanModal.show();
    });

    $(document).on('click', '.btn-edit-salesman', function() {
        const id = $(this).data('id');
        $.get("{{ url('salesmen/edit') }}/" + id, function(data) {
            $('#sm_edit_id').val(data.id);
            $('#sm_name').val(data.name);
            $('#sm_phone').val(data.phone);
            $('#sm_cnic').val(data.cnic);
            $('#sm_address').val(data.address);
            $('#sm_salary_type').val(data.salary_type);
            $('#sm_salary_amount').val(data.salary_amount);
            $('#sm_kharcha_pani_amount').val(data.kharcha_pani_amount);
            $('#sm_opening_balance').val(data.opening_balance);
            $('#sm_opening_balance_type').val(data.opening_balance_type);
            $('#sm_joining_date').val(data.joining_date);
            $('#sm_status').val(data.status);
            $('#sm_notes').val(data.notes);
            $('#salesmanModalTitle').text('Edit Salesman');
            salesmanModal.show();
        });
    });

    $('#salesmanForm').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            url: "{{ route('salesmen.store') }}",
            type: "POST",
            data: $(this).serialize(),
            success: function(res) {
                salesmanModal.hide();
                Swal.fire('Success', res.message, 'success').then(() => location.reload());
            },
            error: function(xhr) {
                const msg = xhr.responseJSON?.message || 'Failed to save salesman.';
                Swal.fire('Error', msg, 'error');
            }
        });
    });

    $(document).on('click', '.btn-delete-salesman', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');
        Swal.fire({
            title: 'Delete Salesman?',
            text: 'Are you sure you want to delete ' + name + '?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            confirmButtonText: 'Yes, Delete'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "{{ url('salesmen') }}/" + id,
                    type: "DELETE",
                    data: { _token: "{{ csrf_token() }}" },
                    success: function(res) {
                        Swal.fire('Deleted!', res.message, 'success').then(() => location.reload());
                    },
                    error: function() {
                        Swal.fire('Error', 'Could not delete salesman.', 'error');
                    }
                });
            }
        });
    });

    function autoFillRate() {
        const opt = $('#tx_salesman_id option:selected');
        const type = $('#tx_type').val();
        if (type === 'salary_due' || type === 'salary_paid') {
            const sal = parseFloat(opt.data('salary') || 0);
            if (sal > 0) $('#tx_amount').val(sal);
        } else if (type === 'kharcha_pani') {
            const kh = parseFloat(opt.data('kharcha') || 0);
            if (kh > 0) $('#tx_amount').val(kh);
        }
    }

    $('#btnQuickTxGlobal').on('click', function() {
        $('#quickTxForm')[0].reset();
        $('#tx_date').val('{{ date("Y-m-d") }}');
        quickTxModal.show();
    });

    $(document).on('click', '.btn-quick-tx', function() {
        $('#quickTxForm')[0].reset();
        $('#tx_date').val('{{ date("Y-m-d") }}');
        $('#tx_salesman_id').val($(this).data('id'));
        autoFillRate();
        quickTxModal.show();
    });

    $('#tx_salesman_id, #tx_type').on('change', autoFillRate);

    $('#quickTxForm').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            url: "{{ route('salesmen.transaction.store') }}",
            type: "POST",
            data: $(this).serialize(),
            success: function(res) {
                quickTxModal.hide();
                Swal.fire('Recorded', res.message, 'success').then(() => location.reload());
            },
            error: function(xhr) {
                const msg = xhr.responseJSON?.message || 'Failed to record transaction.';
                Swal.fire('Error', msg, 'error');
            }
        });
    });
});
</script>
@endsection
