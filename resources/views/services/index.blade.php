@extends('layouts.app')

@section('title', 'Services')
@section('page_title', 'Services')

@section('content')
    <div class="dashboard-content">
        <div class="dashboard-banner">
            <div class="banner-text">
                <h1 class="banner-title">Services</h1>
                <p class="banner-subtitle">Manage EV chargers, installation, maintenance, and charging services.</p>
            </div>
            <div class="banner-actions">
                <a href="{{ route('service-catalog.index') }}" class="btn btn-secondary">← Categories</a>
                <a href="{{ route('services.create') }}" class="btn btn-primary">+ New Service</a>
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif

        <div class="service-card-grid">
            @forelse ($services as $service)
                <article class="service-card">
                    <div class="service-card-icon">S</div>
                    <div class="service-card-body">
                        <span class="service-card-label">Service</span>
                        <h2>{{ $service->name }}</h2>
                        <p>{{ $service->description ?: 'No description provided.' }}</p>
                    </div>
                    <div class="service-card-price">{{ number_format((float) $service->price, 2) }}</div>
                    <div class="service-card-actions">
                        <a href="{{ route('services.edit', $service->id) }}" class="btn btn-secondary">Edit</a>
                        <form action="{{ route('services.destroy', $service->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete {{ $service->name }}?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-danger">Delete</button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="company-empty-state"><h2>No services found</h2><p>Create the first service to get started.</p><a href="{{ route('services.create') }}" class="btn btn-primary">Create Service</a></div>
            @endforelse
        </div>

        @if ($services->hasPages())
            <div class="pagination-wrapper">{{ $services->links() }}</div>
        @endif
    </div>
@endsection
