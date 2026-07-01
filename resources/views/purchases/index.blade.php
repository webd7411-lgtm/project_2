@extends('admin.layouts.app')

@section('title', 'Purchases')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold">Purchases</h4>
        <a href="{{ route('admin.purchases.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New Purchase</a>
    </div>
    <div class="card">
        <div class="card-body">
            <table class="table table-hover datatable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Purchase #</th>
                        <th>Supplier</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Paid</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($purchases as $purchase)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td><a href="{{ route('admin.purchases.show', $purchase) }}">{{ $purchase->purchase_number }}</a></td>
                        <td>{{ $purchase->supplier->name ?? 'N/A' }}</td>
                        <td>{{ $purchase->purchase_date }}</td>
                        <td>${{ number_format($purchase->total_cost, 2) }}</td>
                        <td>${{ number_format($purchase->paid_amount, 2) }}</td>
                        <td>
                            @if($purchase->payment_status == 'Paid')
                                <span class="badge bg-success">Paid</span>
                            @elseif($purchase->payment_status == 'Partial')
                                <span class="badge bg-warning">Partial</span>
                            @else
                                <span class="badge bg-danger">Due</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('admin.purchases.show', $purchase) }}" class="btn btn-sm btn-info"><i class="bi bi-eye"></i></a>
                            <form action="{{ route('admin.purchases.destroy', $purchase) }}" method="POST" class="d-inline">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Delete this purchase? This will adjust stock.')"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>$(document).ready(function() { $('.datatable').DataTable(); });</script>
@endpush
