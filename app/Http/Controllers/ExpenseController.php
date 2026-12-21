<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate   = $request->input('end_date', Carbon::now()->endOfMonth()->toDateString());
        $search    = $request->input('search');
        $type      = $request->input('type');

        // 1. Pengeluaran Bahan Baku / Operasional
        $materialQuery = DB::table('raw_material_expenses')
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('item_name', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%");
                });
            })
            ->select('id', 'item_name', 'amount', 'expense_date', 'notes', 'created_at', DB::raw("'material' as type"));

        $materialExpenses = ($type === 'payroll') ? collect() : $materialQuery->get();

        // 2. Pengeluaran Gaji Karyawan
        $payrollQuery = DB::table('payrolls')
            ->join('employees', 'payrolls.employees_id', '=', 'employees.id')
            ->where('payrolls.status', 'Dibayar')
            ->whereBetween(DB::raw('DATE(payrolls.paid_at)'), [$startDate, $endDate])
            ->when($search, function ($q) use ($search) {
                $q->where('employees.name', 'like', "%{$search}%");
            })
            ->select(
                'payrolls.id',
                DB::raw("CONCAT('Gaji: ', employees.name) as item_name"),
                'payrolls.total_pay as amount',
                DB::raw("DATE(payrolls.paid_at) as expense_date"),
                DB::raw("CONCAT('Periode ', payrolls.period_start, ' s/d ', payrolls.period_end) as notes"),
                'payrolls.paid_at as created_at',
                DB::raw("'payroll' as type")
            );

        $payrollExpenses = ($type === 'material') ? collect() : $payrollQuery->get();

        $totalMaterial = (float) DB::table('raw_material_expenses')
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->sum('amount');

        $totalPayroll = (float) DB::table('payrolls')
            ->where('status', 'Dibayar')
            ->whereBetween(DB::raw('DATE(paid_at)'), [$startDate, $endDate])
            ->sum('total_pay');

        $totalExpense = $totalMaterial + $totalPayroll;

        // Urutkan tanggal terbaru, lalu waktu input (created_at) dan ID terbaru di paling atas
        $mergedExpenses = $materialExpenses
            ->merge($payrollExpenses)
            ->sortByDesc(fn ($item) => [$item->expense_date, (string) ($item->created_at ?? ''), $item->id])
            ->values();

        $perPage = in_array((int) $request->input('per_page'), [5, 10, 25, 50])
            ? (int) $request->input('per_page')
            : 10;

        $total       = $mergedExpenses->count();
        $lastPage    = max((int) ceil($total / $perPage), 1);
        $currentPage = min(max(LengthAwarePaginator::resolveCurrentPage(), 1), $lastPage);
        $currentData = $mergedExpenses->slice(($currentPage - 1) * $perPage, $perPage)->values();

        $expenses = new LengthAwarePaginator(
            $currentData,
            $total,
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->except('page')]
        );

        return view('owner.expenses.index', compact(
            'expenses',
            'totalMaterial',
            'totalPayroll',
            'totalExpense',
            'startDate',
            'endDate',
            'search',
            'type',
            'perPage'
        ));
    }

    public function store(Request $request)
    {
        $request->merge(['amount' => $this->cleanAmount($request->input('amount'))]);

        $validated = $request->validate([
            'item_name'    => 'required|string|max:150',
            'amount'       => 'required|integer|min:1|max:100000000',
            'expense_date' => 'required|date',
            'notes'        => 'nullable|string|max:500',
        ], [
            'item_name.required' => 'Nama item wajib diisi.',
            'item_name.max'      => 'Nama item maksimal 150 karakter.',
            'amount.required'    => 'Nominal wajib diisi.',
            'amount.integer'     => 'Nominal harus berupa bilangan bulat.',
            'amount.min'         => 'Nominal minimal Rp 1.',
            'amount.max'         => 'Nominal maksimal Rp 100.000.000.',
            'notes.max'          => 'Keterangan maksimal 500 karakter.',
        ]);

        DB::table('raw_material_expenses')->insert([
            'created_by'   => Auth::id(),
            'item_name'    => $validated['item_name'],
            'amount'       => $validated['amount'],
            'expense_date' => $validated['expense_date'],
            'notes'        => $validated['notes'] ?? null,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        return redirect()->route('owner.expenses.index')->with('success', 'Catatan pengeluaran berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $request->merge(['amount' => $this->cleanAmount($request->input('amount'))]);

        $validated = $request->validate([
            'item_name'    => 'required|string|max:150',
            'amount'       => 'required|integer|min:1|max:100000000',
            'expense_date' => 'required|date',
            'notes'        => 'nullable|string|max:500',
        ], [
            'item_name.required' => 'Nama item wajib diisi.',
            'item_name.max'      => 'Nama item maksimal 150 karakter.',
            'amount.required'    => 'Nominal wajib diisi.',
            'amount.integer'     => 'Nominal harus berupa bilangan bulat.',
            'amount.min'         => 'Nominal minimal Rp 1.',
            'amount.max'         => 'Nominal maksimal Rp 100.000.000.',
            'notes.max'          => 'Keterangan maksimal 500 karakter.',
        ]);

        DB::table('raw_material_expenses')->where('id', $id)->update([
            'item_name'    => $validated['item_name'],
            'amount'       => $validated['amount'],
            'expense_date' => $validated['expense_date'],
            'notes'        => $validated['notes'] ?? null,
            'updated_at'   => now(),
        ]);

        return redirect()->route('owner.expenses.index')->with('success', 'Catatan pengeluaran berhasil diubah.');
    }

    public function destroy($id)
    {
        DB::table('raw_material_expenses')->where('id', $id)->delete();
        return redirect()->route('owner.expenses.index')->with('success', 'Catatan pengeluaran berhasil dihapus.');
    }

    private function cleanAmount($rawAmount): string
    {
        $rawAmount    = (string) ($rawAmount ?? '');
        $withoutCents = preg_replace('/[.,]\d{2}$/', '', $rawAmount);

        return preg_replace('/\D/', '', $withoutCents);
    }
}