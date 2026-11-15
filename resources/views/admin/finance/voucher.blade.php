@extends('admin.layouts.app')

@section('title', 'Voucher #' . $transaction->voucher_number)

@section('content')
<div class="container py-3">
    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <div>
            <h5 class="fw-bold mb-0">Transaction Voucher</h5>
            <small class="text-muted">Voucher #{{ $transaction->voucher_number }}</small>
        </div>
        <div class="d-flex gap-2">
            @if($transaction->type === 'payment_in')
                <a href="{{ route('admin.finance.payment-in.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left"></i> Back to Payment In
                </a>
            @elseif($transaction->type === 'payment_out')
                <a href="{{ route('admin.finance.payment-out.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left"></i> Back to Payment Out
                </a>
            @else
                <a href="{{ route('admin.finance.transfers.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left"></i> Back to Transfers
                </a>
            @endif

            <button onclick="window.print()" class="btn btn-primary btn-sm">
                <i class="bi bi-printer-fill me-1"></i> Print Voucher
            </button>
        </div>
    </div>

    <!-- Voucher Printable Card -->
    <div class="row justify-content-center">
        <div class="col-lg-7 col-md-9">
            <div class="card border border-2 shadow-sm p-4 bg-white" id="printable_voucher">
                <!-- Shop Header -->
                <div class="text-center border-bottom pb-3 mb-3">
                    <h3 class="fw-bold mb-0 text-dark">{{ \App\Models\Setting::getValue('shop_name', 'Ali Cut Peace') }}</h3>
                    <p class="text-muted small mb-1">{{ \App\Models\Setting::getValue('shop_tagline', 'Premium Cloth Shop & Fabric Specialist') }}</p>
                    @if(\App\Models\Setting::getValue('shop_phone'))
                        <small class="text-muted d-block"><i class="bi bi-telephone me-1"></i>{{ \App\Models\Setting::getValue('shop_phone') }}</small>
                    @endif
                    @if(\App\Models\Setting::getValue('shop_address'))
                        <small class="text-muted d-block"><i class="bi bi-geo-alt me-1"></i>{{ \App\Models\Setting::getValue('shop_address') }}</small>
                    @endif

                    <!-- Voucher Badge Title -->
                    <div class="mt-2">
                        @if($transaction->type === 'payment_in')
                            <span class="badge bg-success fs-6 px-3 py-1">PAYMENT IN RECEIPT (RECOVERY)</span>
                        @elseif($transaction->type === 'payment_out')
                            <span class="badge bg-danger fs-6 px-3 py-1">PAYMENT OUT VOUCHER (ADAIGI)</span>
                        @else
                            <span class="badge bg-info text-white fs-6 px-3 py-1">FUND TRANSFER SLIP</span>
                        @endif
                    </div>
                </div>

                <!-- Meta Details -->
                <div class="row g-2 mb-3 pb-2 border-bottom small">
                    <div class="col-6">
                        <span class="text-muted">Voucher #:</span> <strong class="font-monospace">{{ $transaction->voucher_number }}</strong>
                    </div>
                    <div class="col-6 text-end">
                        <span class="text-muted">Date:</span> <strong>{{ $transaction->payment_date->format('d M, Y') }}</strong>
                    </div>
                    <div class="col-6">
                        <span class="text-muted">Created By:</span> <strong>{{ $transaction->user->name ?? 'Admin' }}</strong>
                    </div>
                    <div class="col-6 text-end">
                        <span class="text-muted">Payment Method:</span> <span class="badge bg-light text-dark border">{{ $transaction->payment_method }}</span>
                    </div>
                </div>

                <!-- Party Details -->
                <div class="p-3 bg-light rounded border mb-3">
                    <div class="row g-2">
                        @if($transaction->customer)
                            <div class="col-sm-6">
                                <small class="text-muted text-uppercase d-block">Received From Customer:</small>
                                <strong class="fs-6 text-dark">{{ $transaction->customer->name }}</strong>
                                @if($transaction->customer->phone)
                                    <small class="text-muted d-block"><i class="bi bi-phone"></i> {{ $transaction->customer->phone }}</small>
                                @endif
                                @if($transaction->customer->address)
                                    <small class="text-muted d-block">{{ $transaction->customer->address }}</small>
                                @endif
                            </div>
                            <div class="col-sm-6 text-sm-end">
                                <small class="text-muted text-uppercase d-block">Customer Remaining Due:</small>
                                <strong class="fs-5 text-danger">Rs. {{ number_format($transaction->customer->balance, 2) }}</strong>
                            </div>
                        @elseif($transaction->supplier)
                            <div class="col-sm-6">
                                <small class="text-muted text-uppercase d-block">Paid To Supplier:</small>
                                <strong class="fs-6 text-dark">{{ $transaction->supplier->name }}</strong>
                                @if($transaction->supplier->phone)
                                    <small class="text-muted d-block"><i class="bi bi-phone"></i> {{ $transaction->supplier->phone }}</small>
                                @endif
                                @if($transaction->supplier->address)
                                    <small class="text-muted d-block">{{ $transaction->supplier->address }}</small>
                                @endif
                            </div>
                            <div class="col-sm-6 text-sm-end">
                                <small class="text-muted text-uppercase d-block">Supplier Remaining Payable:</small>
                                <strong class="fs-5 text-danger">Rs. {{ number_format($transaction->supplier->balance, 2) }}</strong>
                            </div>
                        @elseif($transaction->type === 'transfer')
                            <div class="col-6">
                                <small class="text-muted text-uppercase d-block">Transfer From Account:</small>
                                <strong class="text-danger fs-6">{{ $transaction->account->name ?? '-' }}</strong>
                            </div>
                            <div class="col-6 text-end">
                                <small class="text-muted text-uppercase d-block">Transfer To Account:</small>
                                <strong class="text-success fs-6">{{ $transaction->toAccount->name ?? '-' }}</strong>
                            </div>
                        @else
                            <div class="col-12">
                                <small class="text-muted text-uppercase d-block">Description / Category:</small>
                                <strong class="fs-6 text-dark">{{ ucfirst(str_replace('_', ' ', $transaction->category)) }}</strong>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Account & Ref Details -->
                <div class="table-responsive mb-3">
                    <table class="table table-bordered mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th>Account Channel</th>
                                <th>Reference / Cheque #</th>
                                <th class="text-end">Transaction Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>{{ $transaction->account->name ?? 'Cash Account' }}</td>
                                <td>{{ $transaction->reference_number ?: '-' }}</td>
                                <td class="text-end fw-bold fs-5 {{ $transaction->type === 'payment_in' ? 'text-success' : 'text-danger' }}">
                                    Rs. {{ number_format($transaction->amount, 2) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                @if($transaction->notes)
                <div class="mb-3 small">
                    <strong class="text-muted">Remarks / Note:</strong>
                    <p class="mb-0 text-dark">{{ $transaction->notes }}</p>
                </div>
                @endif

                <!-- Signature Section -->
                <div class="row pt-5 mt-4 text-center border-top">
                    <div class="col-6">
                        <div class="border-top border-secondary border-opacity-50 pt-2 w-75 mx-auto">
                            <small class="text-muted fw-semibold">Customer / Receiver Signature</small>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="border-top border-secondary border-opacity-50 pt-2 w-75 mx-auto">
                            <small class="text-muted fw-semibold">Authorized Signature & Stamp</small>
                        </div>
                    </div>
                </div>

                <!-- Footer Note -->
                <div class="text-center mt-4 pt-2 border-top">
                    <small class="text-muted" style="font-size: 0.72rem;">
                        This is an official computer-generated receipt from {{ \App\Models\Setting::getValue('shop_name', 'Ali Cut Peace') }}. Thank you!
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    .no-print, header, nav, #sidebar, .navbar {
        display: none !important;
    }
    body {
        background: #fff !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    #printable_voucher {
        border: none !important;
        box-shadow: none !important;
        width: 100% !important;
        max-width: 100% !important;
    }
}
</style>
@endsection
