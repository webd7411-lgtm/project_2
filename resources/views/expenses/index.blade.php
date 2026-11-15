@extends('admin.layouts.app')

@section('title', 'Expenses')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0"><i class="bi bi-wallet2 me-2 text-danger"></i>Expenses (Dukan ke Rozmarra Kharche)</h4>
        @if(auth()->user()->hasPermission('expenses.create'))
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createExpenseModal">
            <i class="bi bi-plus-lg me-1"></i> Add Expense
        </button>
        @endif
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row mb-3">
        <div class="col-md-12">
            <div class="card shadow-sm border-0">
                <div class="card-body p-2.5">
                    <form method="GET" class="row g-2 align-items-center">
                        <div class="col-auto">
                            <select name="category" class="form-select form-select-sm">
                                <option value="">All Categories</option>
                                @foreach($categories as $cat)
                                <option value="{{ $cat }}" {{ request('category') == $cat ? 'selected' : '' }}>{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-auto">
                            <select name="account_id" class="form-select form-select-sm">
                                <option value="">All Accounts</option>
                                @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}" {{ request('account_id') == $acc->id ? 'selected' : '' }}>{{ $acc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-auto">
                            <input type="date" name="from" class="form-control form-control-sm" value="{{ request('from') }}" placeholder="From">
                        </div>
                        <div class="col-auto">
                            <input type="date" name="to" class="form-control form-control-sm" value="{{ request('to') }}" placeholder="To">
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                            <a href="{{ route('admin.expenses.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                        </div>
                        <div class="col-auto ms-auto pe-3">
                            <span class="text-muted">Kul Kharche:</span> <strong class="fs-6 text-danger">Rs. {{ number_format($totalExpenses, 2) }}</strong>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <table class="table table-hover align-middle datatable">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Category</th>
                        <th>Payment Account</th>
                        <th>Amount</th>
                        <th>Description / Detail</th>
                        <th>Date</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($expenses as $expense)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td><span class="badge bg-secondary px-2 py-1">{{ $expense->category }}</span></td>
                        <td><span class="badge bg-light text-dark border">{{ $expense->account->name ?? 'Cash Account' }}</span></td>
                        <td class="fw-bold text-danger">Rs. {{ number_format($expense->amount, 2) }}</td>
                        <td>{{ Str::limit($expense->description, 40) ?: '-' }}</td>
                        <td>{{ \Carbon\Carbon::parse($expense->expense_date)->format('d M Y') }}</td>
                        <td class="text-end">
                            @if(auth()->user()->hasPermission('expenses.edit'))
                            <button type="button" class="btn btn-sm btn-warning" 
                                    onclick="editExpense({{ $expense->id }}, '{{ addslashes($expense->category) }}', {{ (float)$expense->amount }}, '{{ addslashes($expense->description ?? '') }}', '{{ $expense->expense_date }}', {{ $expense->account_id ?? 'null' }})" 
                                    title="Edit Expense">
                                <i class="bi bi-pencil"></i>
                            </button>
                            @endif
                            @if(auth()->user()->hasPermission('expenses.delete'))
                            <form action="{{ route('admin.expenses.destroy', $expense) }}" method="POST" class="d-inline" onsubmit="return confirm('Kya aap is kharche ko delete karna chahte hain?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger" title="Delete"><i class="bi bi-trash"></i></button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Expense Modal -->
<div class="modal fade" id="createExpenseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-primary text-white py-2.5 px-3">
                <h6 class="modal-title mb-0 fw-bold"><i class="bi bi-wallet2 me-1"></i> Add New Expense (Kharcha)</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.expenses.store') }}" method="POST">
                @csrf
                <div class="modal-body p-3">
                    <div class="row g-2 mb-2.5">
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Expense Category <span class="text-danger">*</span></label>
                            <input type="text" name="category" list="expenseCategoryList" class="form-control form-control-sm" placeholder="Rent, Electricity, Tea..." required autofocus>
                            <datalist id="expenseCategoryList">
                                <option value="Rent">
                                <option value="Electricity Bill">
                                <option value="Staff Salary">
                                <option value="Tea & Refreshment">
                                <option value="Internet Bill">
                                <option value="Transport / Fare">
                                <option value="Shop Maintenance">
                                <option value="Miscellaneous">
                            </datalist>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Amount (Rs) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" name="amount" class="form-control form-control-sm" placeholder="0.00" required>
                        </div>
                    </div>

                    <div class="row g-2 mb-2.5">
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1"><i class="bi bi-bank me-1 text-primary"></i> Payment Account <span class="text-danger">*</span></label>
                            <select name="account_id" class="form-select form-select-sm" required>
                                <option value="">-- Select Account --</option>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}" {{ $loop->first ? 'selected' : '' }}>
                                        {{ $acc->name }} (Rs. {{ number_format($acc->current_balance, 2) }})
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text mt-0.5" style="font-size: 10.5px; color: #6c757d;">Is account se raqam minus hogi.</div>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Expense Date <span class="text-danger">*</span></label>
                            <input type="date" name="expense_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Description / Tafseel</label>
                        <textarea name="description" class="form-control form-control-sm" rows="2" placeholder="Detail regarding this expense..."></textarea>
                    </div>
                </div>
                <div class="modal-footer py-2 px-3 bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3 fw-bold">Save Expense</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Expense Modal -->
<div class="modal fade" id="editExpenseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-warning text-dark py-2.5 px-3">
                <h6 class="modal-title mb-0 fw-bold"><i class="bi bi-pencil-square me-1"></i> Edit Expense</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editExpenseForm" method="POST">
                @csrf @method('PUT')
                <div class="modal-body p-3">
                    <div class="row g-2 mb-2.5">
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Category <span class="text-danger">*</span></label>
                            <input type="text" name="category" id="edit_expense_category" list="expenseCategoryList" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Amount (Rs) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" name="amount" id="edit_expense_amount" class="form-control form-control-sm" required>
                        </div>
                    </div>

                    <div class="row g-2 mb-2.5">
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1"><i class="bi bi-bank me-1 text-primary"></i> Payment Account <span class="text-danger">*</span></label>
                            <select name="account_id" id="edit_expense_account_id" class="form-select form-select-sm" required>
                                <option value="">-- Select Account --</option>
                                @foreach($accounts as $acc)
                                    <option value="{{ $acc->id }}">
                                        {{ $acc->name }} (Rs. {{ number_format($acc->current_balance, 2) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Expense Date <span class="text-danger">*</span></label>
                            <input type="date" name="expense_date" id="edit_expense_date" class="form-control form-control-sm" required>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Description / Tafseel</label>
                        <textarea name="description" id="edit_expense_description" class="form-control form-control-sm" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer py-2 px-3 bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning btn-sm px-3 fw-bold">Update Expense</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() { 
    $('.datatable').DataTable(); 
});

function editExpense(id, category, amount, description, date, accountId) {
    document.getElementById('editExpenseForm').action = '/admin/expenses/' + id;
    document.getElementById('edit_expense_category').value = category;
    document.getElementById('edit_expense_amount').value = amount;
    document.getElementById('edit_expense_description').value = description;
    document.getElementById('edit_expense_date').value = date;
    if (accountId && document.getElementById('edit_expense_account_id')) {
        document.getElementById('edit_expense_account_id').value = accountId;
    }

    var modal = new bootstrap.Modal(document.getElementById('editExpenseModal'));
    modal.show();
}
</script>
@endpush
