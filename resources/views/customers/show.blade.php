@extends('admin.layouts.app')

@section('title', $customer->name)

@section('content')
<div class="container-fluid">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">{{ $customer->name }}</h5>
            <div>
                <a href="{{ route('admin.finance.payment-in.create', ['customer_id' => $customer->id]) }}" class="btn btn-success btn-sm"><i class="bi bi-arrow-down-left-circle me-1"></i> Receive Payment</a>
                <a href="{{ route('admin.reports.customer-ledger', ['customer_id' => $customer->id]) }}" class="btn btn-primary btn-sm"><i class="bi bi-journal-text"></i> View Statement</a>
                <a href="{{ route('admin.customers.edit', $customer) }}" class="btn btn-warning btn-sm"><i class="bi bi-pencil"></i> Edit</a>
                <a href="{{ route('admin.customers.index') }}" class="btn btn-secondary btn-sm">Back</a>
            </div>
        </div>
        <div class="card-body">
            <table class="table table-sm">
                <tr><th>Phone</th><td>{{ $customer->phone ?? '-' }}</td></tr>
                <tr><th>Address</th><td>{{ $customer->address ?? '-' }}</td></tr>
                <tr><th>Balance</th><td>{{ number_format($customer->balance, 2) }}</td></tr>
                <tr><th>Registered</th><td>{{ $customer->created_at->format('d M Y h:i A') }}</td></tr>
            </table>

            @if($customer->sales->count() > 0)
            <h6 class="mt-4">Sales History</h6>
            <table class="table table-hover">
                <thead><tr><th>#</th><th>Date</th><th>Total</th><th>Paid</th><th>Due</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach($customer->sales as $sale)
                    <tr>
                        <td>{{ $sale->id }}</td>
                        <td>{{ $sale->created_at->format('d M Y') }}</td>
                        <td>{{ number_format($sale->total_amount, 2) }}</td>
                        <td>{{ number_format($sale->paid_amount, 2) }}</td>
                        <td>{{ number_format($sale->due_amount, 2) }}</td>
                        <td>
                            @if($sale->due_amount <= 0)
                                <span class="badge bg-success">Paid</span>
                            @elseif($sale->paid_amount > 0)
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

            @if($customer->payments->count() > 0)
            <h6 class="mt-4">Payment History</h6>
            <table class="table table-hover">
                <thead><tr><th>Date</th><th>Amount</th><th>Method</th><th>Notes</th></tr></thead>
                <tbody>
                    @foreach($customer->payments as $payment)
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
