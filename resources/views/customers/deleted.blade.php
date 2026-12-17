@extends('admin.layouts.app')

@section('title', 'Deleted Customers')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0"><i class="bi bi-trash text-danger me-2"></i>Deleted Customers</h4>
        <a href="{{ route('admin.customers.index') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Back to Active
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Balance</th>
                            <th>Deleted At</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($customers as $customer)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td><span class="fw-bold text-dark">{{ $customer->name }}</span></td>
                            <td>{{ $customer->phone ?: '-' }}</td>
                            <td class="fw-bold {{ $customer->balance > 0 ? 'text-danger' : 'text-success' }}">
                                Rs. {{ number_format($customer->balance, 2) }}
                            </td>
                            <td>{{ $customer->deleted_at ? $customer->deleted_at->format('d M Y H:i') : '-' }}</td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <form action="{{ route('admin.customers.restore', $customer->id) }}" method="POST" class="d-inline" onsubmit="return confirmRestoreCustomer(event, '{{ addslashes($customer->name) }}');">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-success btn-sm" title="Restore Customer">
                                            <i class="bi bi-arrow-counterclockwise"></i> Restore
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                No deleted customers found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function confirmRestoreCustomer(event, name) {
    return confirm("Kya aap is customer '" + name + "' ko restore karna chahte hain? Ye dobara active ho jayega.");
}
</script>
@endpush
