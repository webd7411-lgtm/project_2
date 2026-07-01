@extends('admin.layouts.app')

@section('title', 'Customers')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold">Customers</h4>
        <a href="{{ route('admin.customers.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add Customer</a>
    </div>
    <div class="card">
        <div class="card-body">
            <table class="table table-hover datatable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th>Balance</th>
                        <th>Sales</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($customers as $customer)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td><a href="{{ route('admin.customers.show', $customer) }}">{{ $customer->name }}</a></td>
                        <td>{{ $customer->phone ?? '-' }}</td>
                        <td>{{ Str::limit($customer->address, 30) ?? '-' }}</td>
                        <td>${{ number_format($customer->balance, 2) }}</td>
                        <td><span class="badge bg-info">{{ $customer->sales_count ?? $customer->sales->count() }}</span></td>
                        <td>
                            <a href="{{ route('admin.customers.edit', $customer) }}" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
                            <form action="{{ route('admin.customers.destroy', $customer) }}" method="POST" class="d-inline">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')"><i class="bi bi-trash"></i></button>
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
