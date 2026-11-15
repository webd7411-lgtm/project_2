@extends('admin.layouts.app')

@section('title', 'Brands')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="fw-bold mb-0"><i class="bi bi-award me-2 text-primary"></i>Brands</h4>
                @if(auth()->user()->hasPermission('brands.create'))
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createBrandModal">
                    <i class="bi bi-plus-lg me-1"></i> Add Brand
                </button>
                @endif
            </div>

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle me-1"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <table class="table table-hover align-middle datatable">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Brand Name</th>
                                <th>Products</th>
                                <th>Created</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($brands as $brand)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>
                                    <span class="fw-bold text-dark">{{ $brand->name }}</span>
                                </td>
                                <td><span class="badge bg-info px-2 py-1">{{ $brand->products_count }} Products</span></td>
                                <td>{{ $brand->created_at->format('d M Y') }}</td>
                                <td class="text-end">
                                    @if(auth()->user()->hasPermission('brands.edit'))
                                    <button type="button" class="btn btn-sm btn-warning" 
                                            onclick="editBrand({{ $brand->id }}, '{{ addslashes($brand->name) }}')" 
                                            title="Edit Brand">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    @endif
                                    @if(auth()->user()->hasPermission('brands.delete'))
                                    <form action="{{ route('admin.brands.destroy', $brand) }}" method="POST" class="d-inline" onsubmit="return confirm('Kya aap is brand ko delete karna chahte hain?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" title="Delete Brand"><i class="bi bi-trash"></i></button>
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
    </div>
</div>

<!-- Add Brand Modal -->
<div class="modal fade" id="createBrandModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-primary text-white py-2.5 px-3">
                <h6 class="modal-title mb-0 fw-bold"><i class="bi bi-plus-circle me-1"></i> Add New Brand</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.brands.store') }}" method="POST">
                @csrf
                <div class="modal-body p-3">
                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Brand Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Gul Ahmed, Khaadi, Sapphire, Al-Karam" required autofocus>
                    </div>
                </div>
                <div class="modal-footer py-2 px-3 bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3 fw-bold">Save Brand</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Brand Modal -->
<div class="modal fade" id="editBrandModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-warning text-dark py-2.5 px-3">
                <h6 class="modal-title mb-0 fw-bold"><i class="bi bi-pencil-square me-1"></i> Edit Brand</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editBrandForm" method="POST">
                @csrf @method('PUT')
                <div class="modal-body p-3">
                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Brand Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="edit_brand_name" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer py-2 px-3 bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning btn-sm px-3 fw-bold">Update Brand</button>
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

function editBrand(id, name) {
    document.getElementById('edit_brand_name').value = name;
    document.getElementById('editBrandForm').action = '/admin/brands/' + id;
    var modal = new bootstrap.Modal(document.getElementById('editBrandModal'));
    modal.show();
}
</script>
@endpush
