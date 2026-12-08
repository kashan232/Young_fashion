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
                        <i class="fas fa-chart-bar text-primary mr-2"></i>Salesman Hisab &amp; Salary Report
                    </h3>
                    <p class="text-muted mb-0 small">
                        Complete summary of Opening, Salary Earned, Bonus, Salary Paid, Kharcha Pani, Advances &amp; Closing Balances
                    </p>
                </div>
                <div class="sm-header-actions no-print">
                    <a href="{{ route('salesmen.index') }}" class="btn btn-outline-secondary sm-btn">
                        <i class="fas fa-users"></i> Salesmen List
                    </a>
                    <a href="{{ route('salesmen.payments') }}" class="btn btn-outline-success sm-btn">
                        <i class="fas fa-money-bill-wave"></i> Payments &amp; Advances
                    </a>
                    <button type="button" class="btn btn-dark sm-btn" onclick="window.print()">
                        <i class="fas fa-print"></i> Print Report
                    </button>
                </div>
            </div>

            <!-- Filters -->
            <div class="sm-filter-card no-print">
                <form method="GET" action="{{ route('salesmen.report') }}" class="row align-items-end">
                    <div class="col-md-2 mb-2 mb-md-0">
                        <label class="small font-weight-bold text-muted mb-1">From Date</label>
                        <input type="date" name="from_date" value="{{ $fromDate }}" class="form-control">
                    </div>
                    <div class="col-md-2 mb-2 mb-md-0">
                        <label class="small font-weight-bold text-muted mb-1">To Date</label>
                        <input type="date" name="to_date" value="{{ $toDate }}" class="form-control">
                    </div>
                    <div class="col-md-2 mb-2 mb-md-0">
                        <label class="small font-weight-bold text-muted mb-1">Salary Cycle</label>
                        <select name="salary_type" class="form-control">
                            <option value="all">All Cycles</option>
                            <option value="daily" {{ $salaryType == 'daily' ? 'selected' : '' }}>Daily</option>
                            <option value="weekly" {{ $salaryType == 'weekly' ? 'selected' : '' }}>Weekly</option>
                            <option value="monthly" {{ $salaryType == 'monthly' ? 'selected' : '' }}>Monthly</option>
                        </select>
                    </div>
                    <div class="col-md-2 mb-2 mb-md-0">
                        <label class="small font-weight-bold text-muted mb-1">Salesman</label>
                        <select name="salesman_id" class="form-control">
                            <option value="all">All Salesmen</option>
                            @foreach($allSalesmen as $sm)
                                <option value="{{ $sm->id }}" {{ $salesmanId == $sm->id ? 'selected' : '' }}>{{ $sm->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mb-2 mb-md-0">
                        <label class="small font-weight-bold text-muted mb-1">Status</label>
                        <select name="status" class="form-control">
                            <option value="all">All</option>
                            <option value="active" {{ $status == 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ $status == 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex" style="gap: 8px;">
                        <button type="submit" class="btn btn-primary sm-btn"><i class="fas fa-filter"></i> Apply</button>
                        <a href="{{ route('salesmen.report') }}" class="btn btn-light sm-btn border">Reset</a>
                    </div>
                </form>
            </div>

            <!-- Grand Totals KPI Row -->
            <div class="row mb-4">
                <div class="col-md-2 col-sm-4 col-6 mb-3">
                    <div class="sm-stat-card">
                        <div class="small text-muted font-weight-bold">Salary Due</div>
                        <div class="h6 font-weight-bold text-primary mt-2 mb-0">Rs. {{ number_format($grandTotals['salary_due'], 0) }}</div>
                    </div>
                </div>
                <div class="col-md-2 col-sm-4 col-6 mb-3">
                    <div class="sm-stat-card">
                        <div class="small text-muted font-weight-bold">Salary Paid</div>
                        <div class="h6 font-weight-bold text-success mt-2 mb-0">Rs. {{ number_format($grandTotals['salary_paid'], 0) }}</div>
                    </div>
                </div>
                <div class="col-md-2 col-sm-4 col-6 mb-3">
                    <div class="sm-stat-card">
                        <div class="small text-muted font-weight-bold">Kharcha Pani</div>
                        <div class="h6 font-weight-bold text-warning mt-2 mb-0">Rs. {{ number_format($grandTotals['kharcha_pani'], 0) }}</div>
                    </div>
                </div>
                <div class="col-md-2 col-sm-4 col-6 mb-3">
                    <div class="sm-stat-card">
                        <div class="small text-muted font-weight-bold">Advance Given</div>
                        <div class="h6 font-weight-bold text-danger mt-2 mb-0">Rs. {{ number_format($grandTotals['advance'], 0) }}</div>
                    </div>
                </div>
                <div class="col-md-2 col-sm-4 col-6 mb-3">
                    <div class="sm-stat-card">
                        <div class="small text-muted font-weight-bold">Bonus</div>
                        <div class="h6 font-weight-bold text-info mt-2 mb-0">Rs. {{ number_format($grandTotals['bonus'], 0) }}</div>
                    </div>
                </div>
                <div class="col-md-2 col-sm-4 col-6 mb-3">
                    @php $gc = $grandTotals['closing']; @endphp
                    <div class="sm-stat-card" style="background: {{ $gc >= 0 ? '#ecfdf5' : '#fef2f2' }};">
                        <div class="small font-weight-bold {{ $gc >= 0 ? 'text-success' : 'text-danger' }}">
                            Net {{ $gc >= 0 ? 'Payable' : 'Advance' }}
                        </div>
                        <div class="h6 font-weight-bold mt-2 mb-0 {{ $gc >= 0 ? 'text-success' : 'text-danger' }}">
                            Rs. {{ number_format(abs($gc), 0) }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Report Table -->
            <div class="sm-table-card">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>#</th>
                                <th>Salesman</th>
                                <th>Cycle &amp; Rate</th>
                                <th class="text-right">Opening</th>
                                <th class="text-right">Salary Due</th>
                                <th class="text-right">Bonus</th>
                                <th class="text-right">Salary Paid</th>
                                <th class="text-right">Kharcha Pani</th>
                                <th class="text-right">Advance</th>
                                <th class="text-right">Deduction</th>
                                <th class="text-right">Closing Balance</th>
                                <th class="text-center no-print">Ledger</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($reportRows as $i => $row)
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td>
                                        <div class="font-weight-bold">{{ $row->salesman->name }}</div>
                                        <div class="small text-muted">{{ $row->salesman->phone }}</div>
                                    </td>
                                    <td>
                                        <span class="badge badge-light border px-2 py-1">{{ ucfirst($row->salesman->salary_type) }}</span>
                                        <div class="small text-muted mt-1">Rs. {{ number_format($row->salesman->salary_amount, 0) }}</div>
                                    </td>
                                    <td class="text-right">{{ number_format($row->opening, 2) }}</td>
                                    <td class="text-right text-primary font-weight-bold">{{ number_format($row->salary_due, 2) }}</td>
                                    <td class="text-right text-info">{{ number_format($row->bonus, 2) }}</td>
                                    <td class="text-right text-success">{{ number_format($row->salary_paid, 2) }}</td>
                                    <td class="text-right text-warning font-weight-bold">{{ number_format($row->kharcha_pani, 2) }}</td>
                                    <td class="text-right text-danger font-weight-bold">{{ number_format($row->advance, 2) }}</td>
                                    <td class="text-right">{{ number_format($row->deduction, 2) }}</td>
                                    <td class="text-right font-weight-bold">
                                        @if($row->closing > 0)
                                            <span class="text-success">Rs. {{ number_format($row->closing, 2) }}</span>
                                            <div class="small text-success font-weight-normal">Payable</div>
                                        @elseif($row->closing < 0)
                                            <span class="text-danger">Rs. {{ number_format(abs($row->closing), 2) }}</span>
                                            <div class="small text-danger font-weight-normal">Advance</div>
                                        @else
                                            <span class="text-muted">0.00</span>
                                        @endif
                                    </td>
                                    <td class="text-center no-print">
                                        <a href="{{ route('salesmen.ledger', $row->salesman->id) }}" class="btn btn-sm btn-outline-primary px-2 py-1">
                                            <i class="fas fa-book mr-1"></i>View
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="12" class="text-center py-5 text-muted">No salesmen records found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if(count($reportRows) > 0)
                            <tfoot class="thead-light font-weight-bold">
                                <tr>
                                    <td colspan="3" class="text-right">Grand Totals:</td>
                                    <td class="text-right">{{ number_format($grandTotals['opening'], 2) }}</td>
                                    <td class="text-right text-primary">{{ number_format($grandTotals['salary_due'], 2) }}</td>
                                    <td class="text-right text-info">{{ number_format($grandTotals['bonus'], 2) }}</td>
                                    <td class="text-right text-success">{{ number_format($grandTotals['salary_paid'], 2) }}</td>
                                    <td class="text-right text-warning">{{ number_format($grandTotals['kharcha_pani'], 2) }}</td>
                                    <td class="text-right text-danger">{{ number_format($grandTotals['advance'], 2) }}</td>
                                    <td class="text-right">{{ number_format($grandTotals['deduction'], 2) }}</td>
                                    <td class="text-right {{ $grandTotals['closing'] >= 0 ? 'text-success' : 'text-danger' }}">
                                        Rs. {{ number_format(abs($grandTotals['closing']), 2) }}
                                        {{ $grandTotals['closing'] >= 0 ? '(Payable)' : '(Advance)' }}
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
@endsection
