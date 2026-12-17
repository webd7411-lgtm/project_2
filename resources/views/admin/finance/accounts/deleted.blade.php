@extends('admin.layouts.app')

@section('title', 'Deleted Accounts')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0"><i class="bi bi-trash text-danger me-2"></i>Deleted Accounts</h4>
        <a href="{{ route('admin.finance.accounts.index') }}" class="btn btn-primary btn-sm">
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
                            <th>Account Name</th>
                            <th>Bank Name</th>
                            <th>Deleted At</th>
                            <th class="text-end">Current Balance</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($accounts as $acc)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>
                                <span class="fw-bold text-dark">{{ $acc->name }}</span>
                                @if($acc->notes)
                                    <small class="text-muted d-block">{{ Str::limit($acc->notes, 30) }}</small>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">{{ $acc->bank_name ?: 'Cash Account' }}</span>
                            </td>
                            <td>{{ $acc->deleted_at ? $acc->deleted_at->format('d M Y H:i') : '-' }}</td>
                            <td class="text-end fw-bold fs-6 {{ $acc->current_balance >= 0 ? 'text-success' : 'text-danger' }}">
                                Rs. {{ number_format($acc->current_balance, 2) }}
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <form action="{{ route('admin.finance.accounts.restore', $acc->id) }}" method="POST" class="d-inline" onsubmit="return confirmRestoreAccount(event, '{{ addslashes($acc->name) }}');">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-success btn-sm" title="Restore Account">
                                            <i class="bi bi-arrow-counterclockwise"></i> Restore
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                No deleted accounts found.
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
function confirmRestoreAccount(event, name) {
    return confirm("Kya aap is account '" + name + "' ko restore karna chahte hain? Ye dobara active ho jayega.");
}
</script>
@endpush
