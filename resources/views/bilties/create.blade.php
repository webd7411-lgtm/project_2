@extends('admin.layouts.app')

@section('title', 'New Bilty')

@section('content')
<div class="container-fluid">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-truck me-2"></i>New Bilty / Dispatch</h5>
            <a href="{{ route('admin.bilties.index') }}" class="btn btn-light btn-sm"><i class="bi bi-arrow-left me-1"></i> Back</a>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.bilties.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="alert alert-info py-2 small">
                    <i class="bi bi-info-circle me-1"></i>
                    Bilty save karte hi linked purchases "In Transit" ho jayengi. Physical stock sirf GRN (goods receiving) par barhega.
                </div>
                @include('bilties._form')
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Save Bilty</button>
                <a href="{{ route('admin.bilties.index') }}" class="btn btn-outline-secondary ms-2">Cancel</a>
            </form>
        </div>
    </div>
</div>
@endsection
