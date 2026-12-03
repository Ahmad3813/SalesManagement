@extends('layouts.app')

@section('title', 'Services Management')
@section('page_title', 'Services')

@section('content')
    <div class="dashboard-content">
        <div class="dashboard-banner">
            <div class="banner-text">
                <h1 class="banner-title">Services Management</h1>
                <p class="banner-subtitle">Choose a service category to view and manage its records.</p>
            </div>
        </div>

        <div class="service-category-grid">
            <a href="{{ route('services.index') }}" class="service-category-card">
                <span class="service-category-icon service-category-icon-blue" aria-hidden="true">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.1-3.1a6 6 0 0 1-7.9 7.9l-5.7 5.7a2.1 2.1 0 0 1-3-3l5.7-5.7a6 6 0 0 1 7.9-7.9l-3.1 3.1Z"></path>
                    </svg>
                </span>
                <span class="service-category-content">
                    <span class="service-category-heading">Services</span>
                    <span class="service-category-description">EV chargers, installation, maintenance, and charging services.</span>
                    <span class="service-category-meta">{{ $servicesCount }} {{ str('service')->plural($servicesCount) }}</span>
                </span>
                <span class="service-category-arrow" aria-hidden="true">→</span>
            </a>

            <a href="{{ route('tech-services.index') }}" class="service-category-card">
                <span class="service-category-icon service-category-icon-purple" aria-hidden="true">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="16 18 22 12 16 6"></polyline>
                        <polyline points="8 6 2 12 8 18"></polyline>
                    </svg>
                </span>
                <span class="service-category-content">
                    <span class="service-category-heading">Tech Services</span>
                    <span class="service-category-description">Websites, systems, mobile applications, and technology solutions.</span>
                    <span class="service-category-meta">{{ $techServicesCount }} tech {{ str('service')->plural($techServicesCount) }}</span>
                </span>
                <span class="service-category-arrow" aria-hidden="true">→</span>
            </a>
        </div>
    </div>
@endsection
