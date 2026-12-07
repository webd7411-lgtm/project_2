@extends('admin.layouts.app')

@section('title', 'Product Reviews')

@section('content')
@include('admin.ecommerce.partials.nav')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h5 class="fw-bold mb-1">Customer reviews</h5>
        <div class="text-muted small">Moderate reviews submitted from the storefront. Only approved reviews are visible to shoppers.</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.ecommerce.reviews') }}" class="btn btn-sm {{ !request('status') ? 'btn-dark' : 'btn-outline-secondary' }}">All</a>
        <a href="{{ route('admin.ecommerce.reviews', ['status' => 'pending']) }}" class="btn btn-sm {{ request('status') === 'pending' ? 'btn-dark' : 'btn-outline-secondary' }}">
            Pending @if($pending > 0)<span class="badge text-bg-warning ms-1">{{ $pending }}</span>@endif
        </a>
        <a href="{{ route('admin.ecommerce.reviews', ['status' => 'approved']) }}" class="btn btn-sm {{ request('status') === 'approved' ? 'btn-dark' : 'btn-outline-secondary' }}">Approved</a>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width:80px;">Rating</th>
                    <th>Review</th>
                    <th>Product</th>
                    <th>Reviewer</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reviews as $review)
                    <tr>
                        <td>
                            <div class="text-warning small">{{ str_repeat('★', (int) $review->rating) }}{{ str_repeat('☆', max(0, 5 - (int) $review->rating)) }}</div>
                            <div class="small text-muted">{{ $review->rating }}/5</div>
                        </td>
                        <td style="max-width:420px;">
                            @if($review->title)<div class="fw-semibold">{{ $review->title }}</div>@endif
                            <div class="small text-muted">{{ \Illuminate\Support\Str::limit($review->comment, 160) }}</div>
                            <div class="small text-muted mt-1">{{ $review->created_at->format('d M Y, h:i A') }}</div>
                        </td>
                        <td>
                            @if($review->product)
                                <div class="fw-semibold small">{{ $review->product->name }}</div>
                                @if($review->product->ecomProduct)
                                    <a href="{{ route('shop.product', $review->product->ecomProduct->slug) }}" target="_blank" rel="noopener" class="small">View on website <i class="bi bi-box-arrow-up-right"></i></a>
                                @endif
                            @else
                                <span class="text-muted small">Product removed</span>
                            @endif
                        </td>
                        <td>
                            <div class="small fw-semibold">{{ $review->name }}</div>
                            <div class="small text-muted">{{ $review->email }}</div>
                            @if($review->customer)
                                <span class="badge text-bg-light text-dark mt-1">Account</span>
                            @endif
                        </td>
                        <td>
                            @if($review->is_approved)
                                <span class="badge text-bg-success">Approved</span>
                            @else
                                <span class="badge text-bg-warning">Pending</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-flex justify-content-end gap-1">
                                <form action="{{ route('admin.ecommerce.reviews.approve', $review) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-sm {{ $review->is_approved ? 'btn-outline-secondary' : 'btn-outline-success' }}" title="{{ $review->is_approved ? 'Unapprove' : 'Approve' }}">
                                        <i class="bi bi-{{ $review->is_approved ? 'x-circle' : 'check2-circle' }}"></i>
                                    </button>
                                </form>
                                <form action="{{ route('admin.ecommerce.reviews.destroy', $review) }}" method="POST" onsubmit="return confirm('Delete this review permanently?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-5">No reviews found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($reviews->hasPages())
        <div class="card-footer bg-white">{{ $reviews->links() }}</div>
    @endif
</div>
@endsection
