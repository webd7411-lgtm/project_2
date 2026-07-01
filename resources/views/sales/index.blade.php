@extends('admin.layouts.app')

@section('title', 'Sales')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold">Sales</h4>
        <a href="{{ route('admin.sales.pos') }}" class="btn btn-primary"><i class="bi bi-cart-fill"></i> New POS Sale</a>
    </div>
    <div class="card">
        <div class="card-body">
            <table class="table table-hover datatable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Invoice</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Paid</th>
                        <th>Method</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sales as $sale)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td><a href="{{ route('admin.sales.show', $sale) }}">{{ $sale->invoice_number }}</a></td>
                        <td>{{ $sale->customer->name ?? 'Walk-in' }}</td>
                        <td>{{ $sale->sale_date }}</td>
                        <td>${{ number_format($sale->total, 2) }}</td>
                        <td>${{ number_format($sale->paid_amount, 2) }}</td>
                        <td>{{ $sale->payment_method }}</td>
                        <td>
                            @if($sale->payment_status == 'Paid')
                                <span class="badge bg-success">Paid</span>
                            @elseif($sale->payment_status == 'Partial')
                                <span class="badge bg-warning">Partial</span>
                            @else
                                <span class="badge bg-danger">Due</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('admin.sales.show', $sale) }}" class="btn btn-sm btn-info"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('admin.sales.invoice', $sale) }}" class="btn btn-sm btn-secondary" target="_blank"><i class="bi bi-printer"></i></a>
                            <form action="{{ route('admin.sales.destroy', $sale) }}" method="POST" class="d-inline">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Delete this sale? Stock will be restored.')"><i class="bi bi-trash"></i></button>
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
