<header class="app-navbar" aria-label="Top Navigation">
    {{-- Left: Mobile Toggle & Breadcrumbs / Page Title --}}
    <div class="navbar-left">
        <button 
            type="button" 
            id="mobileMenuToggle" 
            class="mobile-menu-btn" 
            aria-label="Toggle navigation menu"
            aria-expanded="false"
        >
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
        </button>

        <div class="navbar-breadcrumbs">
            <span class="crumb-root">Workspace</span>
            <span class="crumb-separator">/</span>
            <h1 class="page-title">@yield('page_title', 'Dashboard')</h1>
            <span class="live-status-pill">
                <span class="status-pulse-dot"></span>
                <span class="live-text">Live</span>
            </span>
        </div>
    </div>

    {{-- Right: Actions & User Chip --}}
    <div class="navbar-right">
        {{-- Quick Date Chip --}}
        <div class="navbar-date-chip">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                <line x1="16" y1="2" x2="16" y2="6"></line>
                <line x1="8" y1="2" x2="8" y2="6"></line>
                <line x1="3" y1="10" x2="21" y2="10"></line>
            </svg>
            <span>{{ date('M d, Y') }}</span>
        </div>

        {{-- Notifications Bell Button --}}
        <button type="button" class="navbar-icon-btn" aria-label="Notifications" title="Notifications">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
            </svg>
            <span class="notification-indicator"></span>
        </button>

        {{-- User Profile Pill --}}
        <div class="navbar-user-chip">
            <span class="navbar-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()?->name ?? 'U', 0, 1)) }}</span>
            <span class="navbar-user-name">{{ auth()->user()?->name }}</span>
            <svg class="chevron-icon" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="6 9 12 15 18 9"></polyline>
            </svg>
        </div>
    </div>
</header>
