<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Expense;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ExpenseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Expense::query();
        if ($request->filled('month')) {
            $query->whereYear('expense_date', substr($request->month, 0, 4))
                  ->whereMonth('expense_date', substr($request->month, 5, 2));
        }
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        $expenses = $query->orderByDesc('expense_date')->paginate(20);

        // Monthly total summary
        $monthlyTotal = $query->sum('amount');

        return response()->json([
            'expenses'      => $expenses,
            'monthly_total' => $monthlyTotal,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'category'     => 'required|string|max:100',
            'amount'       => 'required|numeric|min:0.01',
            'description'  => 'nullable|string',
            'expense_date' => 'required|date',
        ]);
        $expense = Expense::create($data);
        AuditLog::record('Expense Added', "Category: {$expense->category}, Amount: {$expense->amount}");
        return response()->json($expense, 201);
    }

    public function update(Request $request, Expense $expense): JsonResponse
    {
        $data = $request->validate([
            'category'     => 'required|string|max:100',
            'amount'       => 'required|numeric|min:0.01',
            'description'  => 'nullable|string',
            'expense_date' => 'required|date',
        ]);
        $expense->update($data);
        AuditLog::record('Expense Updated', "ID: {$expense->id}");
        return response()->json($expense);
    }

    public function destroy(Expense $expense): JsonResponse
    {
        AuditLog::record('Expense Deleted', "ID: {$expense->id}, Amount: {$expense->amount}");
        $expense->delete();
        return response()->json(['message' => 'Deleted']);
    }

    public function report(): JsonResponse
    {
        $report = Expense::groupBy('category')
            ->select('category', DB::raw('SUM(amount) as total'))
            ->orderByDesc('total')
            ->get();
        return response()->json($report);
    }
}
