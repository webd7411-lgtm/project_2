@extends('admin.layouts.app')

@section('title', 'Edit Bilty')

@section('content')
<div class="container-fluid">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-warning d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-pencil-square me-2"></i>Edit Bilty {{ $bilty->bilty_number }}</h5>
            <a href="{{ route('admin.bilties.index') }}" class="btn btn-light btn-sm"><i class="bi bi-arrow-left me-1"></i> Back</a>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.bilties.update', $bilty) }}" method="POST" enctype="multipart/form-data">
                @csrf @method('PUT')
                @include('bilties._form')
                <button type="submit" class="btn btn-warning px-4"><i class="bi bi-save me-1"></i> Update Bilty</button>
                <a href="{{ route('admin.bilties.index') }}" class="btn btn-outline-secondary ms-2">Cancel</a>
            </form>
        </div>
    </div>
</div>
@endsection
