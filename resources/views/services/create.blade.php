@extends('layouts.app')

@section('title', 'Create Service')
@section('page_title', 'Create Service')

@section('content')
    <div class="dashboard-content">
        <div class="dashboard-banner">
            <div class="banner-text">
                <h1 class="banner-title">Create Service</h1>
                <p class="banner-subtitle">Add a new operational service and its standard price.</p>
            </div>
            <a href="{{ route('services.index') }}" class="btn btn-secondary">← Back to Services</a>
        </div>

        <div class="form-card">
            <div class="form-card-header"><div><h2>Service Details</h2><p>Enter the information customers will see in contracts.</p></div></div>
            <form action="{{ route('services.store') }}" method="POST">
                @csrf
                <div class="form-grid">
                    <div class="form-group">
                        <label for="name" class="form-label">Name</label>
                        <input type="text" id="name" name="name" class="form-input @error('name') is-invalid @enderror" value="{{ old('name') }}" autofocus>
                        @error('name')<span class="form-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-group">
                        <label for="price" class="form-label">Price</label>
                        <input type="number" id="price" name="price" class="form-input @error('price') is-invalid @enderror" value="{{ old('price') }}" min="0" max="9999999999.99" step="0.01">
                        @error('price')<span class="form-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="form-group form-group-full">
                        <label for="description" class="form-label">Description <span class="optional-label">(optional)</span></label>
                        <textarea id="description" name="description" rows="5" class="form-input form-textarea @error('description') is-invalid @enderror">{{ old('description') }}</textarea>
                        @error('description')<span class="form-error">{{ $message }}</span>@enderror
                    </div>
                </div>
                <div class="form-actions">
                    <a href="{{ route('services.index') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Create Service</button>
                </div>
            </form>
        </div>
    </div>
@endsection
