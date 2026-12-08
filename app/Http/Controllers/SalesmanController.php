<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Salesman;
use App\Models\SalesmanLedger;
use App\Services\JournalEntryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SalesmanController extends Controller
{
    public function index(Request $request)
    {
        $query = Salesman::query()
            ->withSum('ledgers as total_credit', 'credit')
            ->withSum('ledgers as total_debit', 'debit')
            ->withSum(['ledgers as total_advance' => function ($q) {
                $q->where('transaction_type', 'advance');
            }], 'debit')
            ->withSum(['ledgers as total_advance_return' => function ($q) {
                $q->where('transaction_type', 'advance_return');
            }], 'credit')
            ->withSum(['ledgers as total_kharcha' => function ($q) {
                $q->where('transaction_type', 'kharcha_pani');
            }], 'debit')
            ->withSum(['ledgers as total_salary_paid' => function ($q) {
                $q->where('transaction_type', 'salary_paid');
            }], 'debit');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%")
                    ->orWhere('cnic', 'like', "%{$s}%");
            });
        }

        if ($request->filled('salary_type') && $request->salary_type !== 'all') {
            $query->where('salary_type', $request->salary_type);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $salesmen = $query->orderBy('name')->get();

        $totalPayable = 0;
        $totalAdvanceReceivable = 0;
        foreach ($salesmen as $sm) {
            $net = (float) ($sm->total_credit ?? 0) - (float) ($sm->total_debit ?? 0);
            $sm->net_balance = $net;
            $sm->net_advance = max(0, (float) ($sm->total_advance ?? 0) - (float) ($sm->total_advance_return ?? 0));
            if ($net > 0) {
                $totalPayable += $net;
            } elseif ($net < 0) {
                $totalAdvanceReceivable += abs($net);
            }
        }

        $stats = [
            'total_count' => $salesmen->count(),
            'active_count' => $salesmen->where('status', 'active')->count(),
            'daily_count' => $salesmen->where('salary_type', 'daily')->count(),
            'weekly_count' => $salesmen->where('salary_type', 'weekly')->count(),
            'monthly_count' => $salesmen->where('salary_type', 'monthly')->count(),
            'total_payable' => $totalPayable,
            'total_advance_receivable' => $totalAdvanceReceivable,
        ];

        $accounts = Account::where('status', 1)->orderBy('title')->get();

        return view('admin_panel.salesmen.index', compact('salesmen', 'stats', 'accounts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'cnic' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'salary_type' => 'required|in:daily,weekly,monthly',
            'salary_amount' => 'required|numeric|min:0',
            'kharcha_pani_amount' => 'nullable|numeric|min:0',
            'opening_balance' => 'nullable|numeric|min:0',
            'opening_balance_type' => 'nullable|in:payable,advance',
            'joining_date' => 'nullable|date',
            'status' => 'nullable|in:active,inactive',
            'notes' => 'nullable|string|max:1000',
        ]);

        $validated['kharcha_pani_amount'] = (float) ($validated['kharcha_pani_amount'] ?? 0);
        $validated['opening_balance'] = (float) ($validated['opening_balance'] ?? 0);
        $validated['opening_balance_type'] = $validated['opening_balance_type'] ?? 'payable';
        $validated['status'] = $validated['status'] ?? 'active';

        DB::transaction(function () use ($request, $validated) {
            if ($request->filled('edit_id')) {
                $salesman = Salesman::findOrFail($request->edit_id);
                $salesman->update($validated);
                $this->syncOpeningEntry($salesman);
            } else {
                $salesman = Salesman::create($validated);
                $this->syncOpeningEntry($salesman);
            }
        });

        return response()->json([
            'ok' => true,
            'message' => $request->filled('edit_id') ? 'Salesman updated successfully.' : 'Salesman added successfully.',
        ]);
    }

    private function syncOpeningEntry(Salesman $salesman): void
    {
        $existing = SalesmanLedger::where('salesman_id', $salesman->id)
            ->where('transaction_type', 'opening')
            ->first();

        $amount = (float) $salesman->opening_balance;
        if ($amount <= 0) {
            if ($existing) {
                $existing->delete();
            }

            return;
        }

        $credit = $salesman->opening_balance_type === 'payable' ? $amount : 0;
        $debit = $salesman->opening_balance_type === 'advance' ? $amount : 0;
        $entryDate = $salesman->joining_date ? $salesman->joining_date->format('Y-m-d') : now()->format('Y-m-d');

        if ($existing) {
            $existing->update([
                'credit' => $credit,
                'debit' => $debit,
                'entry_date' => $entryDate,
                'description' => 'Opening Balance (' . ucfirst($salesman->opening_balance_type) . ')',
            ]);
        } else {
            SalesmanLedger::create([
                'salesman_id' => $salesman->id,
                'entry_date' => $entryDate,
                'voucher_no' => SalesmanLedger::generateVoucherNo(),
                'transaction_type' => 'opening',
                'credit' => $credit,
                'debit' => $debit,
                'description' => 'Opening Balance (' . ucfirst($salesman->opening_balance_type) . ')',
                'created_by' => Auth::id(),
            ]);
        }
    }

    public function edit($id)
    {
        $salesman = Salesman::findOrFail($id);

        return response()->json([
            'id' => $salesman->id,
            'name' => $salesman->name,
            'phone' => $salesman->phone,
            'cnic' => $salesman->cnic,
            'address' => $salesman->address,
            'salary_type' => $salesman->salary_type,
            'salary_amount' => $salesman->salary_amount,
            'kharcha_pani_amount' => $salesman->kharcha_pani_amount,
            'opening_balance' => $salesman->opening_balance,
            'opening_balance_type' => $salesman->opening_balance_type,
            'joining_date' => $salesman->joining_date ? $salesman->joining_date->format('Y-m-d') : '',
            'status' => $salesman->status,
            'notes' => $salesman->notes,
        ]);
    }

    public function destroy($id)
    {
        $salesman = Salesman::findOrFail($id);
        $salesman->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Salesman deleted successfully.',
        ]);
    }

    public function payments(Request $request)
    {
        $query = SalesmanLedger::with(['salesman', 'account', 'creator'])
            ->where('transaction_type', '!=', 'opening');

        if ($request->filled('salesman_id') && $request->salesman_id !== 'all') {
            $query->where('salesman_id', $request->salesman_id);
        }

        if ($request->filled('transaction_type') && $request->transaction_type !== 'all') {
            $query->where('transaction_type', $request->transaction_type);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('entry_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('entry_date', '<=', $request->to_date);
        }

        $transactions = $query->orderByDesc('entry_date')->orderByDesc('id')->get();

        $totals = [
            'salary_due' => (float) $transactions->where('transaction_type', 'salary_due')->sum('credit'),
            'salary_paid' => (float) $transactions->where('transaction_type', 'salary_paid')->sum('debit'),
            'kharcha_pani' => (float) $transactions->where('transaction_type', 'kharcha_pani')->sum('debit'),
            'advance' => (float) $transactions->where('transaction_type', 'advance')->sum('debit'),
            'bonus' => (float) $transactions->where('transaction_type', 'bonus')->sum('credit'),
            'deduction' => (float) $transactions->where('transaction_type', 'deduction')->sum('debit'),
        ];

        $salesmen = Salesman::where('status', 'active')->orderBy('name')->get();
        $allSalesmen = Salesman::orderBy('name')->get();
        $accounts = Account::where('status', 1)->orderBy('title')->get();

        return view('admin_panel.salesmen.payments', compact(
            'transactions',
            'totals',
            'salesmen',
            'allSalesmen',
            'accounts'
        ));
    }

    public function storeTransaction(Request $request, JournalEntryService $journalService)
    {
        $validated = $request->validate([
            'salesman_id' => 'required|exists:salesmen,id',
            'entry_date' => 'required|date',
            'transaction_type' => 'required|in:salary_due,salary_paid,kharcha_pani,advance,bonus,deduction,advance_return',
            'amount' => 'required|numeric|min:0.01',
            'account_id' => 'nullable|exists:accounts,id',
            'payment_method' => 'nullable|string|max:50',
            'period_label' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:1000',
        ]);

        $entry = DB::transaction(function () use ($validated, $journalService) {
            $salesman = Salesman::findOrFail($validated['salesman_id']);
            $type = $validated['transaction_type'];
            $amount = (float) $validated['amount'];

            $isCredit = in_array($type, SalesmanLedger::CREDIT_TYPES, true);
            $credit = $isCredit ? $amount : 0;
            $debit = $isCredit ? 0 : $amount;

            $entry = SalesmanLedger::create([
                'salesman_id' => $salesman->id,
                'entry_date' => $validated['entry_date'],
                'voucher_no' => SalesmanLedger::generateVoucherNo(),
                'transaction_type' => $type,
                'credit' => $credit,
                'debit' => $debit,
                'account_id' => $validated['account_id'] ?? null,
                'payment_method' => $validated['payment_method'] ?? 'Cash',
                'period_label' => $validated['period_label'] ?? null,
                'description' => $validated['description'] ?? (SalesmanLedger::TYPE_LABELS[$type] ?? ucfirst($type)),
                'created_by' => Auth::id(),
            ]);

            if (! empty($validated['account_id'])) {
                $accountId = (int) $validated['account_id'];
                $desc = "Salesman ({$salesman->name}) - " . ($entry->type_label) . ($entry->period_label ? " [{$entry->period_label}]" : '');

                if (in_array($type, ['salary_paid', 'kharcha_pani', 'advance'], true)) {
                    $journalService->recordEntry($entry, $accountId, 0, $amount, $desc, $validated['entry_date'], $salesman);
                } elseif ($type === 'advance_return') {
                    $journalService->recordEntry($entry, $accountId, $amount, 0, $desc, $validated['entry_date'], $salesman);
                }
            }

            return $entry;
        });

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Transaction recorded successfully (' . $entry->voucher_no . ').',
                'entry_id' => $entry->id,
            ]);
        }

        return redirect()->back()->with('success', 'Transaction recorded successfully (' . $entry->voucher_no . ').');
    }

    public function bulkPostSalary(Request $request)
    {
        $validated = $request->validate([
            'salary_type' => 'required|in:daily,weekly,monthly',
            'entry_date' => 'required|date',
            'period_label' => 'required|string|max:100',
            'salesman_ids' => 'nullable|array',
            'salesman_ids.*' => 'exists:salesmen,id',
        ]);

        $query = Salesman::where('status', 'active')
            ->where('salary_type', $validated['salary_type'])
            ->where('salary_amount', '>', 0);

        if (! empty($validated['salesman_ids'])) {
            $query->whereIn('id', $validated['salesman_ids']);
        }

        $salesmen = $query->get();

        if ($salesmen->isEmpty()) {
            return response()->json([
                'ok' => false,
                'message' => 'No active salesmen found with a configured salary amount for this cycle.',
            ], 422);
        }

        $count = 0;
        DB::transaction(function () use ($salesmen, $validated, &$count) {
            foreach ($salesmen as $sm) {
                SalesmanLedger::create([
                    'salesman_id' => $sm->id,
                    'entry_date' => $validated['entry_date'],
                    'voucher_no' => SalesmanLedger::generateVoucherNo(),
                    'transaction_type' => 'salary_due',
                    'credit' => (float) $sm->salary_amount,
                    'debit' => 0,
                    'period_label' => $validated['period_label'],
                    'description' => ucfirst($validated['salary_type']) . ' Salary Posted (' . $validated['period_label'] . ')',
                    'created_by' => Auth::id(),
                ]);
                $count++;
            }
        });

        return response()->json([
            'ok' => true,
            'message' => "Salary posted for {$count} salesman(men).",
        ]);
    }

    public function deleteTransaction($id, JournalEntryService $journalService)
    {
        $entry = SalesmanLedger::findOrFail($id);

        if ($entry->transaction_type === 'opening') {
            return response()->json([
                'ok' => false,
                'message' => 'Opening balance entry cannot be deleted directly. Edit the salesman profile instead.',
            ], 422);
        }

        DB::transaction(function () use ($entry, $journalService) {
            $journalService->reverseEntriesForSource($entry);
            $entry->delete();
        });

        return response()->json([
            'ok' => true,
            'message' => 'Transaction deleted and balance updated.',
        ]);
    }

    public function ledger(Request $request, $id)
    {
        $salesman = Salesman::findOrFail($id);

        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');
        $typeFilter = $request->input('transaction_type', 'all');

        // Opening balance before from_date (when date filter is applied)
        $broughtForward = 0.0;
        if ($fromDate) {
            $bfQuery = SalesmanLedger::where('salesman_id', $salesman->id)
                ->whereDate('entry_date', '<', $fromDate);
            if ($typeFilter !== 'all') {
                $bfQuery->where('transaction_type', $typeFilter);
            }
            $bfTotals = $bfQuery->selectRaw('COALESCE(SUM(credit), 0) as cr, COALESCE(SUM(debit), 0) as dr')->first();
            $broughtForward = (float) (($bfTotals->cr ?? 0) - ($bfTotals->dr ?? 0));
        }

        $query = SalesmanLedger::with(['account', 'creator'])
            ->where('salesman_id', $salesman->id);

        if ($fromDate) {
            $query->whereDate('entry_date', '>=', $fromDate);
        }
        if ($toDate) {
            $query->whereDate('entry_date', '<=', $toDate);
        }
        if ($typeFilter !== 'all') {
            $query->where('transaction_type', $typeFilter);
        }

        $entries = $query->orderBy('entry_date')->orderBy('id')->get();

        $running = $broughtForward;
        foreach ($entries as $entry) {
            $running += ((float) $entry->credit - (float) $entry->debit);
            $entry->running_balance = $running;
        }

        // Lifetime summary for this salesman
        $allLedgers = SalesmanLedger::where('salesman_id', $salesman->id)->get();
        $summary = [
            'total_earned' => (float) $allLedgers->whereIn('transaction_type', ['salary_due', 'bonus'])->sum('credit'),
            'total_salary_paid' => (float) $allLedgers->where('transaction_type', 'salary_paid')->sum('debit'),
            'total_kharcha_pani' => (float) $allLedgers->where('transaction_type', 'kharcha_pani')->sum('debit'),
            'total_advance' => max(0, (float) $allLedgers->where('transaction_type', 'advance')->sum('debit') - (float) $allLedgers->where('transaction_type', 'advance_return')->sum('credit')),
            'total_deduction' => (float) $allLedgers->where('transaction_type', 'deduction')->sum('debit'),
            'net_balance' => (float) ($allLedgers->sum('credit') - $allLedgers->sum('debit')),
        ];

        $accounts = Account::where('status', 1)->orderBy('title')->get();

        return view('admin_panel.salesmen.ledger', compact(
            'salesman',
            'entries',
            'broughtForward',
            'summary',
            'accounts',
            'fromDate',
            'toDate',
            'typeFilter'
        ));
    }

    public function printReceipt($id)
    {
        $entry = SalesmanLedger::with(['salesman', 'account', 'creator'])->findOrFail($id);

        return view('admin_panel.salesmen.print_receipt', compact('entry'));
    }

    public function report(Request $request)
    {
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');
        $salaryType = $request->input('salary_type', 'all');
        $status = $request->input('status', 'all');
        $salesmanId = $request->input('salesman_id', 'all');

        $salesmenQuery = Salesman::query();
        if ($salaryType !== 'all') {
            $salesmenQuery->where('salary_type', $salaryType);
        }
        if ($status !== 'all') {
            $salesmenQuery->where('status', $status);
        }
        if ($salesmanId !== 'all') {
            $salesmenQuery->where('id', $salesmanId);
        }

        $salesmen = $salesmenQuery->orderBy('name')->get();

        $reportRows = [];
        $grandTotals = [
            'opening' => 0,
            'salary_due' => 0,
            'bonus' => 0,
            'salary_paid' => 0,
            'kharcha_pani' => 0,
            'advance' => 0,
            'deduction' => 0,
            'closing' => 0,
        ];

        foreach ($salesmen as $sm) {
            // Opening before fromDate (if fromDate set), else 'opening' entries
            $opening = 0.0;
            if ($fromDate) {
                $bf = SalesmanLedger::where('salesman_id', $sm->id)
                    ->whereDate('entry_date', '<', $fromDate)
                    ->selectRaw('COALESCE(SUM(credit), 0) as cr, COALESCE(SUM(debit), 0) as dr')
                    ->first();
                $opening = (float) (($bf->cr ?? 0) - ($bf->dr ?? 0));
            } else {
                $op = SalesmanLedger::where('salesman_id', $sm->id)
                    ->where('transaction_type', 'opening')
                    ->selectRaw('COALESCE(SUM(credit), 0) as cr, COALESCE(SUM(debit), 0) as dr')
                    ->first();
                $opening = (float) (($op->cr ?? 0) - ($op->dr ?? 0));
            }

            $periodQuery = SalesmanLedger::where('salesman_id', $sm->id)
                ->where('transaction_type', '!=', 'opening');
            if ($fromDate) {
                $periodQuery->whereDate('entry_date', '>=', $fromDate);
            }
            if ($toDate) {
                $periodQuery->whereDate('entry_date', '<=', $toDate);
            }
            $periodEntries = $periodQuery->get();

            $salaryDue = (float) $periodEntries->where('transaction_type', 'salary_due')->sum('credit');
            $bonus = (float) $periodEntries->where('transaction_type', 'bonus')->sum('credit');
            $salaryPaid = (float) $periodEntries->where('transaction_type', 'salary_paid')->sum('debit');
            $kharchaPani = (float) $periodEntries->where('transaction_type', 'kharcha_pani')->sum('debit');
            $advance = (float) $periodEntries->where('transaction_type', 'advance')->sum('debit')
                     - (float) $periodEntries->where('transaction_type', 'advance_return')->sum('credit');
            $deduction = (float) $periodEntries->where('transaction_type', 'deduction')->sum('debit');

            $closing = $opening + $salaryDue + $bonus - $salaryPaid - $kharchaPani - $advance - $deduction;

            $reportRows[] = (object) [
                'salesman' => $sm,
                'opening' => $opening,
                'salary_due' => $salaryDue,
                'bonus' => $bonus,
                'salary_paid' => $salaryPaid,
                'kharcha_pani' => $kharchaPani,
                'advance' => $advance,
                'deduction' => $deduction,
                'closing' => $closing,
            ];

            $grandTotals['opening'] += $opening;
            $grandTotals['salary_due'] += $salaryDue;
            $grandTotals['bonus'] += $bonus;
            $grandTotals['salary_paid'] += $salaryPaid;
            $grandTotals['kharcha_pani'] += $kharchaPani;
            $grandTotals['advance'] += $advance;
            $grandTotals['deduction'] += $deduction;
            $grandTotals['closing'] += $closing;
        }

        $allSalesmen = Salesman::orderBy('name')->get();

        return view('admin_panel.salesmen.report', compact(
            'reportRows',
            'grandTotals',
            'allSalesmen',
            'fromDate',
            'toDate',
            'salaryType',
            'status',
            'salesmanId'
        ));
    }
}
