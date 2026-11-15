@extends('admin.layouts.app')

@section('title', $supplier->name)

@section('content')
<div class="container-fluid">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">{{ $supplier->name }}</h5>
            <div>
                <a href="{{ route('admin.finance.payment-out.create', ['supplier_id' => $supplier->id]) }}" class="btn btn-danger btn-sm"><i class="bi bi-arrow-up-right-circle me-1"></i> Pay Supplier</a>
                <a href="{{ route('admin.reports.vendor-ledger', ['supplier_id' => $supplier->id]) }}" class="btn btn-primary btn-sm"><i class="bi bi-journal-text"></i> View Statement</a>
                <a href="{{ route('admin.suppliers.edit', $supplier) }}" class="btn btn-warning btn-sm"><i class="bi bi-pencil"></i> Edit</a>
                <a href="{{ route('admin.suppliers.index') }}" class="btn btn-secondary btn-sm">Back</a>
            </div>
        </div>
        <div class="card-body">
            <table class="table table-sm">
                <tr><th>Phone</th><td>{{ $supplier->phone ?? '-' }}</td></tr>
                <tr><th>Address</th><td>{{ $supplier->address ?? '-' }}</td></tr>
                <tr><th>Balance</th><td>{{ number_format($supplier->balance, 2) }}</td></tr>
                <tr><th>Registered</th><td>{{ $supplier->created_at->format('d M Y h:i A') }}</td></tr>
            </table>

            @if($supplier->purchases->count() > 0)
            <h6 class="mt-4">Purchase History</h6>
            <table class="table table-hover">
                <thead><tr><th>#</th><th>Date</th><th>Total</th><th>Paid</th><th>Due</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach($supplier->purchases as $purchase)
                    <tr>
                        <td>{{ $purchase->id }}</td>
                        <td>{{ $purchase->created_at->format('d M Y') }}</td>
                        <td>{{ number_format($purchase->total_amount, 2) }}</td>
                        <td>{{ number_format($purchase->paid_amount, 2) }}</td>
                        <td>{{ number_format($purchase->due_amount, 2) }}</td>
                        <td>
                            @if($purchase->due_amount <= 0)
                                <span class="badge bg-success">Paid</span>
                            @elseif($purchase->paid_amount > 0)
                                <span class="badge bg-warning">Partial</span>
                            @else
                                <span class="badge bg-danger">Unpaid</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @endif

            @if($supplier->payments->count() > 0)
            <h6 class="mt-4">Payment History</h6>
            <table class="table table-hover">
                <thead><tr><th>Date</th><th>Amount</th><th>Method</th><th>Notes</th></tr></thead>
                <tbody>
                    @foreach($supplier->payments as $payment)
                    <tr>
                        <td>{{ $payment->created_at->format('d M Y h:i A') }}</td>
                        <td>{{ number_format($payment->amount, 2) }}</td>
                        <td>{{ $payment->payment_method ?? '-' }}</td>
                        <td>{{ $payment->notes ?? '-' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @endif
        </div>
    </div>
</div>
@endsection
