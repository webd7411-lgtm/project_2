@extends('admin.layouts.app')

@section('title', 'Brands')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="fw-bold">Brands</h4>
                <a href="{{ route('admin.brands.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add Brand</a>
            </div>
            <div class="card">
                <div class="card-body">
                    <table class="table table-hover datatable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Products</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($brands as $brand)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><a href="{{ route('admin.brands.show', $brand) }}">{{ $brand->name }}</a></td>
                                <td><span class="badge bg-info">{{ $brand->products_count }}</span></td>
                                <td>{{ $brand->created_at->format('d M Y') }}</td>
                                <td>
                                    <a href="{{ route('admin.brands.edit', $brand) }}" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
                                    <form action="{{ route('admin.brands.destroy', $brand) }}" method="POST" class="d-inline">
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
    </div>
</div>
@endsection

@push('scripts')
<script>$(document).ready(function() { $('.datatable').DataTable(); });</script>
@endpush
