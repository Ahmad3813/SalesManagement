@extends('layouts.app')

@section('title', 'Tech Services')
@section('page_title', 'Tech Services')

@section('content')
    <div class="dashboard-content">
        <div class="dashboard-banner">
            <div class="banner-text">
                <h1 class="banner-title">Tech Services</h1>
                <p class="banner-subtitle">Manage websites, systems, applications, and technology solutions.</p>
            </div>
            <div class="banner-actions">
                <a href="{{ route('service-catalog.index') }}" class="btn btn-secondary">← Categories</a>
                <a href="{{ route('tech-services.create') }}" class="btn btn-primary">+ New Tech Service</a>
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif

        <div class="service-card-grid">
            @forelse ($techServices as $techService)
                <article class="service-card service-card-tech">
                    <div class="service-card-icon">T</div>
                    <div class="service-card-body">
                        <span class="service-card-label">Tech Service</span>
                        <h2>{{ $techService->name }}</h2>
                        <p>{{ $techService->description ?: 'No description provided.' }}</p>
                    </div>
                    <div class="service-card-price">{{ number_format((float) $techService->price, 2) }}</div>
                    <div class="service-card-actions">
                        <a href="{{ route('tech-services.edit', $techService->id) }}" class="btn btn-secondary">Edit</a>
                        <form action="{{ route('tech-services.destroy', $techService->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete {{ $techService->name }}?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-danger">Delete</button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="company-empty-state"><h2>No tech services found</h2><p>Create the first tech service to get started.</p><a href="{{ route('tech-services.create') }}" class="btn btn-primary">Create Tech Service</a></div>
            @endforelse
        </div>

        @if ($techServices->hasPages())
            <div class="pagination-wrapper">{{ $techServices->links() }}</div>
        @endif
    </div>
@endsection
