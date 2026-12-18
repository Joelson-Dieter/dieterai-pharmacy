<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>@yield('title', 'Dashboard') | Dieterai Pharmacy</title>

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles

    <style>
        [x-cloak] { display:none !important; }

        body {
            font-family:'Instrument Sans',sans-serif;
            background:#F3F6FA;
            color:#263449;
        }

        .pharmacy-app {
            display:flex;
            min-height:100vh;
            width:100%;
        }

        .pharmacy-sidebar {
            display:flex;
            flex-direction:column;
            width:230px;
            height:100vh;
            min-height:100vh;
            position:sticky;
            top:0;
            flex-shrink:0;
            overflow:hidden;
            background:#1034A6;
            color:#FFF;
            transition:width .25s ease,transform .25s ease;
            z-index:40;
        }

        .pharmacy-sidebar.is-collapsed { width:68px; }

        .pharmacy-brand {
            min-height:70px;
            display:flex;
            align-items:center;
            gap:10px;
            padding:13px 15px;
            border-bottom:1px solid rgba(255,255,255,.13);
            flex-shrink:0;
        }

        .pharmacy-brand-icon {
            width:36px;
            height:36px;
            flex-shrink:0;
            display:flex;
            align-items:center;
            justify-content:center;
            border-radius:9px;
            background:#FFF;
            color:#1034A6;
        }

        .pharmacy-brand-name {
            color:#FFF;
            font-size:15px;
            font-weight:800;
            letter-spacing:1px;
        }

        .pharmacy-brand-subtitle {
            color:#C8D5F2;
            font-size:8px;
            font-weight:700;
            letter-spacing:.8px;
            margin-top:2px;
            white-space:nowrap;
        }

        .pharmacy-sidebar.is-collapsed .pharmacy-brand {
            justify-content:center;
            padding-left:8px;
            padding-right:8px;
        }

        .sidebar-scroll {
            flex:1;
            overflow-y:auto;
            overflow-x:hidden;
            scrollbar-width:thin;
            scrollbar-color:rgba(255,255,255,.25) transparent;
        }

        .sidebar-scroll::-webkit-scrollbar { width:5px; }
        .sidebar-scroll::-webkit-scrollbar-thumb {
            background:rgba(255,255,255,.2);
            border-radius:10px;
        }

        .pharmacy-nav { padding:14px 9px; }

        .pharmacy-sidebar.is-collapsed .pharmacy-nav {
            padding-left:7px;
            padding-right:7px;
        }

        .pharmacy-nav-heading {
            padding:4px 10px 9px;
            color:#AFC1E8;
            font-size:9px;
            font-weight:800;
            letter-spacing:1px;
            text-transform:uppercase;
        }

        .pharmacy-nav-link {
            display:flex;
            align-items:center;
            gap:10px;
            min-height:38px;
            padding:9px 10px;
            margin:2px 0;
            border-radius:7px;
            color:#E0E8FA;
            font-size:11.5px;
            font-weight:500;
            transition:all .2s ease;
        }

        .pharmacy-nav-link:hover {
            background:rgba(255,255,255,.12);
            color:#FFF;
        }

        .pharmacy-nav-link.active {
            background:#FFF;
            color:#1034A6;
            font-weight:750;
        }

        .pharmacy-sidebar.is-collapsed .pharmacy-nav-link {
            justify-content:center;
            padding-left:7px;
            padding-right:7px;
        }

        .sidebar-nav-icon {
            width:18px;
            height:18px;
            flex-shrink:0;
        }

        .pharmacy-sidebar.is-collapsed .sidebar-nav-icon {
            width:21px;
            height:21px;
        }

        .sidebar-group-toggle {
            width:100%;
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:7px;
            padding:9px 10px;
            color:#BDCCE9;
            font-size:9.5px;
            font-weight:750;
            letter-spacing:.55px;
            text-transform:uppercase;
            cursor:pointer;
        }

        .sidebar-group-toggle:hover { color:#FFF; }

        .sidebar-sub-link {
            display:flex;
            align-items:center;
            gap:9px;
            padding:8px 9px 8px 36px;
            margin:2px 0;
            color:#D5E0F5;
            border-radius:7px;
            font-size:11.5px;
            transition:all .2s ease;
        }

        .sidebar-sub-link:hover {
            background:rgba(255,255,255,.11);
            color:#FFF;
        }

        .sidebar-sub-link.active {
            background:#FFF;
            color:#1034A6;
            font-weight:700;
        }

        .sidebar-bottom {
            flex-shrink:0;
            padding:12px 10px;
            border-top:1px solid rgba(255,255,255,.13);
            background:rgba(5,25,78,.18);
        }

        .pharmacy-sidebar.is-collapsed .sidebar-bottom {
            padding-left:7px;
            padding-right:7px;
        }

        .sidebar-profile {
            display:flex;
            align-items:center;
            gap:9px;
            padding:10px 4px 3px;
            border-top:1px solid rgba(255,255,255,.13);
            margin-top:8px;
        }

        .sidebar-avatar {
            width:32px;
            height:32px;
            flex-shrink:0;
            display:flex;
            align-items:center;
            justify-content:center;
            border-radius:50%;
            background:#DCE6FF;
            color:#1034A6;
            font-weight:800;
            font-size:11px;
        }

        .sidebar-profile-name {
            color:#FFF;
            font-size:10.5px;
            font-weight:700;
        }

        .sidebar-profile-role {
            color:#BDCCE9;
            font-size:9px;
            margin-top:2px;
        }

        .pharmacy-shell-main {
            min-width:0;
            flex:1;
            display:flex;
            flex-direction:column;
            min-height:100vh;
        }

        .pharmacy-topbar {
            position:sticky;
            top:0;
            z-index:30;
            flex-shrink:0;
            min-height:66px;
            padding:0 22px;
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:15px;
            background:#FFF;
            border-bottom:1px solid #E2E8F0;
        }

        .pharmacy-content {
            width:100%;
            flex:1;
            padding:22px 24px;
        }

        .topbar-search {
            display:flex;
            align-items:center;
            gap:9px;
            width:280px;
            padding:9px 12px;
            border:1px solid #E2E8F0;
            border-radius:7px;
            background:#F8FAFC;
        }

        .topbar-search:focus-within {
            border-color:#93A9E8;
            background:#FFF;
            box-shadow:0 0 0 3px rgba(16,52,166,.07);
        }

        .topbar-search input {
            width:100%;
            outline:none;
            background:transparent;
            border:0;
            font-size:12px;
            color:#263449;
        }

        .topbar-search-dropdown {
            position:absolute;
            top:calc(100% + 9px);
            left:0;
            width:360px;
            max-width:calc(100vw - 24px);
            background:#FFF;
            border:1px solid #E2E8F0;
            border-radius:9px;
            box-shadow:0 12px 30px rgba(20,35,60,.13);
            z-index:90;
            overflow:hidden;
        }

        .topbar-search-result {
            display:block;
            width:100%;
            padding:11px 13px;
            text-align:left;
            border-bottom:1px solid #F1F5F9;
        }

        .topbar-search-result:hover { background:#F8FAFC; }
        .topbar-search-result:last-child { border-bottom:0; }

        .topbar-icon-button {
            position:relative;
            width:37px;
            height:37px;
            display:flex;
            align-items:center;
            justify-content:center;
            border:1px solid #E2E8F0;
            border-radius:8px;
            background:#FFF;
            color:#526174;
            transition:all .2s ease;
        }

        .topbar-icon-button:hover {
            background:#F1F5F9;
            color:#1034A6;
        }

        .topbar-profile {
            display:flex;
            align-items:center;
            gap:9px;
            padding:5px 8px;
            border-radius:8px;
            cursor:pointer;
        }

        .topbar-profile:hover { background:#F3F6FA; }

        .topbar-avatar {
            width:33px;
            height:33px;
            display:flex;
            align-items:center;
            justify-content:center;
            background:#E9EEFF;
            color:#1034A6;
            border-radius:50%;
            font-size:12px;
            font-weight:800;
        }

        .topbar-dropdown {
            position:absolute;
            top:calc(100% + 10px);
            right:0;
            width:210px;
            background:#FFF;
            border:1px solid #E2E8F0;
            border-radius:9px;
            padding:7px;
            box-shadow:0 12px 30px rgba(20,35,60,.13);
            z-index:80;
        }

        .topbar-dropdown a,
        .topbar-dropdown button {
            width:100%;
            display:flex;
            align-items:center;
            gap:9px;
            padding:10px;
            color:#435166;
            font-size:12px;
            border-radius:6px;
            text-align:left;
        }

        .topbar-dropdown a:hover,
        .topbar-dropdown button:hover {
            background:#F3F6FA;
            color:#1034A6;
        }

        .topbar-notifications-dropdown {
            width:340px;
            max-width:calc(100vw - 24px);
            padding:0;
            overflow:hidden;
        }

        .topbar-notification-item {
            display:block;
            width:100%;
            padding:12px;
            text-align:left;
            border-bottom:1px solid #F1F5F9;
        }

        .topbar-notification-item:hover { background:#F8FAFC; }
        .topbar-notification-item:last-child { border-bottom:0; }

        .mobile-menu-button,
        .mobile-sidebar-overlay { display:none; }

        .pharmacy-footer {
            padding:14px 24px;
            border-top:1px solid #E2E8F0;
            background:#FFF;
            color:#8793A4;
            font-size:11px;
            display:flex;
            justify-content:space-between;
            gap:12px;
        }

        @media(max-width:768px) {
            .pharmacy-sidebar {
                display:none;
                position:fixed;
                top:0;
                left:0;
                bottom:0;
                width:280px;
                height:100dvh;
                min-height:100dvh;
                z-index:70;
            }

            .pharmacy-sidebar.mobile-open { display:flex; }
            .pharmacy-sidebar.is-collapsed { width:280px; }

            .pharmacy-sidebar.is-collapsed .pharmacy-brand {
                justify-content:flex-start;
                padding:13px 15px;
            }

            .pharmacy-sidebar.is-collapsed .pharmacy-nav {
                padding:14px 9px;
            }

            .pharmacy-sidebar.is-collapsed .pharmacy-nav-link {
                justify-content:flex-start;
                padding:9px 10px;
            }

            .pharmacy-sidebar.is-collapsed .sidebar-bottom {
                padding:12px 10px;
            }

            .mobile-sidebar-overlay {
                display:block;
                position:fixed;
                inset:0;
                background:rgba(15,23,42,.48);
                z-index:60;
            }

            .mobile-menu-button { display:flex; }
            .topbar-search { display:none; }

            .pharmacy-topbar { padding:0 14px; }
            .pharmacy-content { padding:16px; }

            .pharmacy-footer {
                padding:13px 16px;
                flex-direction:column;
                gap:4px;
            }
        }
    </style>

    @stack('styles')
</head>

<body>

@php
    use Illuminate\Support\Facades\Route;

    $currentUser = auth()->user();
    $userName = $currentUser?->name ?? 'Pharmacy Administrator';

    $userInitials = collect(explode(' ', $userName))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
        ->implode('');

    $userRole = 'User';

    if ($currentUser && method_exists($currentUser, 'getRoleNames')) {
        $userRole = $currentUser->getRoleNames()->first() ?? 'User';
    }

    $isAdministrator = $currentUser
        && method_exists($currentUser, 'hasRole')
        && $currentUser->hasRole('Administrator');

    $unreadNotificationCount = 0;

    if ($currentUser && method_exists($currentUser, 'unreadNotifications')) {
        $unreadNotificationCount = $currentUser->unreadNotifications()->count();
    }

    $isActive = fn ($patterns) => request()->routeIs(...(array) $patterns);
@endphp

<div
    class="pharmacy-app flex"
    x-data="{
        sidebarCollapsed: false,
        sidebarOpen: false,
        profileOpen: false,
        notificationsOpen: false,

        globalSearchQuery: '',
        globalSearchResults: [],
        globalSearchOpen: false,
        globalSearchLoading: false,
        globalSearchError: '',

        notificationItems: [],
        unreadCount: {{ (int) $unreadNotificationCount }},
        notificationLoading: false,
        notificationError: '',

        async searchGlobal() {
            const term = this.globalSearchQuery.trim();

            if (term.length < 2) {
                this.globalSearchResults = [];
                this.globalSearchOpen = false;
                this.globalSearchError = '';
                return;
            }

            this.globalSearchOpen = true;
            this.globalSearchLoading = true;
            this.globalSearchError = '';

            try {
                const response = await fetch(
                    '{{ Route::has('global-search') ? route('global-search') : url('/global-search') }}?q=' + encodeURIComponent(term),
                    {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    }
                );

                if (!response.ok) {
                    throw new Error('Search could not be completed. Please check your permissions.');
                }

                const data = await response.json();
                this.globalSearchResults = data.results || [];
            } catch (error) {
                this.globalSearchResults = [];
                this.globalSearchError = error.message || 'An error occurred while searching.';
            } finally {
                this.globalSearchLoading = false;
            }
        },

        async loadNotifications() {
            this.notificationLoading = true;
            this.notificationError = '';

            try {
                const response = await fetch(
                    '{{ Route::has('notifications.index') ? route('notifications.index') : url('/notifications') }}',
                    {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    }
                );

                if (!response.ok) {
                    throw new Error('Notifications could not be loaded.');
                }

                const data = await response.json();

                this.notificationItems = data.notifications || [];
                this.unreadCount = Number(data.unread_count || 0);
            } catch (error) {
                this.notificationError = error.message || 'An error occurred while loading notifications.';
            } finally {
                this.notificationLoading = false;
            }
        },

        async markNotificationRead(notification) {
            try {
                const response = await fetch(
                    '{{ url('/notifications') }}/' + encodeURIComponent(notification.id) + '/read',
                    {
                        method: 'PATCH',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    }
                );

                if (!response.ok) {
                    throw new Error('Could not update this notification.');
                }

                const data = await response.json();

                notification.read_at = new Date().toISOString();
                this.unreadCount = Number(data.unread_count || 0);

                if (notification.url) {
                    const destination = new URL(notification.url, window.location.origin);

                    if (destination.origin === window.location.origin) {
                        window.location.href = destination.href;
                    }
                }
            } catch (error) {
                this.notificationError = error.message || 'An error occurred while updating the notification.';
            }
        },

        async markAllNotificationsRead() {
            try {
                const response = await fetch(
                    '{{ Route::has('notifications.read-all') ? route('notifications.read-all') : url('/notifications/read-all') }}',
                    {
                        method: 'PATCH',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    }
                );

                if (!response.ok) {
                    throw new Error('Could not mark notifications as read.');
                }

                const data = await response.json();

                this.notificationItems = this.notificationItems.map(item => ({
                    ...item,
                    read_at: item.read_at || new Date().toISOString()
                }));

                this.unreadCount = Number(data.unread_count || 0);
            } catch (error) {
                this.notificationError = error.message || 'An error occurred while updating notifications.';
            }
        }
    }"
    @keydown.escape.window="
        sidebarOpen = false;
        profileOpen = false;
        notificationsOpen = false;
        globalSearchOpen = false
    "
>
    {{-- MOBILE OVERLAY --}}
    <div
        class="mobile-sidebar-overlay"
        x-show="sidebarOpen"
        x-cloak
        @click="sidebarOpen = false"
    ></div>

    {{-- SIDEBAR --}}
    <aside
        class="pharmacy-sidebar"
        :class="{
            'is-collapsed': sidebarCollapsed,
            'mobile-open': sidebarOpen
        }"
    >
        {{-- BRAND --}}
        <div class="pharmacy-brand">
            <div class="pharmacy-brand-icon">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none"
                    stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M10 3h4"/>
                    <path d="M12 3v18"/>
                    <path d="M3 12h18"/>
                </svg>
            </div>

            <div x-show="!sidebarCollapsed" x-transition.opacity class="min-w-0">
                <div class="pharmacy-brand-name">DIETERAI</div>
                <div class="pharmacy-brand-subtitle">PHARMACY MANAGEMENT</div>
            </div>

            <button
                type="button"
                class="ml-auto text-white/70 hover:text-white md:hidden"
                @click="sidebarOpen = false"
                aria-label="Close sidebar"
            >
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M18 6 6 18M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- NAVIGATION --}}
        <div class="sidebar-scroll pharmacy-nav">

            <div class="pharmacy-nav-heading" x-show="!sidebarCollapsed">
                Workspace
            </div>

            {{-- DASHBOARD --}}
            @if(Route::has('dashboard'))
                <a href="{{ route('dashboard') }}"
                    title="Dashboard"
                    class="pharmacy-nav-link {{ $isActive('dashboard') ? 'active' : '' }}">
                    <svg class="sidebar-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <rect x="3" y="3" width="8" height="8" rx="1"/>
                        <rect x="13" y="3" width="8" height="5" rx="1"/>
                        <rect x="13" y="10" width="8" height="11" rx="1"/>
                        <rect x="3" y="13" width="8" height="8" rx="1"/>
                    </svg>
                    <span x-show="!sidebarCollapsed">Dashboard</span>
                </a>
            @endif

            {{-- POINT OF SALE --}}
            @canany(['pos.sales.create', 'pos.sales.view'])
                <div class="mt-3" x-data="{ expanded: {{ $isActive(['pos.sales.*']) ? 'true' : 'false' }} }">
                    <button type="button" class="sidebar-group-toggle" @click="expanded = !expanded">
                        <span x-show="!sidebarCollapsed">Point of Sale</span>

                        <svg x-show="!sidebarCollapsed" class="w-3.5 h-3.5 transition-transform"
                            :class="{ 'rotate-180': expanded }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>

                        <svg x-show="sidebarCollapsed" class="sidebar-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M3 4h2l2.5 12h11L21 8H6"/>
                            <circle cx="9" cy="20" r="1"/>
                            <circle cx="18" cy="20" r="1"/>
                        </svg>
                    </button>

                    <div x-show="expanded && !sidebarCollapsed" x-collapse>
                        @can('pos.sales.create')
                            @if(Route::has('pos.sales.create'))
                                <a href="{{ route('pos.sales.create') }}"
                                    class="sidebar-sub-link {{ $isActive(['pos.sales.create', 'pos.sales.show']) ? 'active' : '' }}">
                                    New Sale
                                </a>
                            @endif
                        @endcan

                        @can('pos.sales.view')
                            @if(Route::has('pos.sales.index'))
                                <a href="{{ route('pos.sales.index') }}"
                                    class="sidebar-sub-link {{ $isActive('pos.sales.index') ? 'active' : '' }}">
                                    Sales History
                                </a>
                            @endif
                        @endcan
                    </div>
                </div>
            @endcanany

            {{-- MEDICINES --}}
            @canany(['medicines.view', 'medicine-categories.view', 'manufacturers.view'])
                <div class="mt-2" x-data="{ expanded: {{ $isActive(['medicines.*', 'medicine-categories.*', 'manufacturers.*']) ? 'true' : 'false' }} }">
                    <button type="button" class="sidebar-group-toggle" @click="expanded = !expanded">
                        <span x-show="!sidebarCollapsed">Medicines</span>

                        <svg x-show="!sidebarCollapsed" class="w-3.5 h-3.5 transition-transform"
                            :class="{ 'rotate-180': expanded }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>

                        <svg x-show="sidebarCollapsed" class="sidebar-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M10 3h4v18h-4z"/>
                            <path d="M3 10h18v4H3z"/>
                        </svg>
                    </button>

                    <div x-show="expanded && !sidebarCollapsed" x-collapse>
                        @can('medicines.view')
                            @if(Route::has('medicines.index'))
                                <a href="{{ route('medicines.index') }}"
                                    class="sidebar-sub-link {{ $isActive('medicines.*') ? 'active' : '' }}">
                                    Medicine Register
                                </a>
                            @endif
                        @endcan

                        @can('medicine-categories.view')
                            @if(Route::has('medicine-categories.index'))
                                <a href="{{ route('medicine-categories.index') }}"
                                    class="sidebar-sub-link {{ $isActive('medicine-categories.*') ? 'active' : '' }}">
                                    Medicine Categories
                                </a>
                            @endif
                        @endcan

                        @can('manufacturers.view')
                            @if(Route::has('manufacturers.index'))
                                <a href="{{ route('manufacturers.index') }}"
                                    class="sidebar-sub-link {{ $isActive('manufacturers.*') ? 'active' : '' }}">
                                    Manufacturers
                                </a>
                            @endif
                        @endcan
                    </div>
                </div>
            @endcanany

            {{-- PEOPLE AND SUPPLIERS --}}
            @canany(['patients-customers.view', 'suppliers.view'])
                <div class="mt-2" x-data="{ expanded: {{ $isActive(['patients-customers.*', 'suppliers.*']) ? 'true' : 'false' }} }">
                    <button type="button" class="sidebar-group-toggle" @click="expanded = !expanded">
                        <span x-show="!sidebarCollapsed">People & Suppliers</span>

                        <svg x-show="!sidebarCollapsed" class="w-3.5 h-3.5 transition-transform"
                            :class="{ 'rotate-180': expanded }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>

                        <svg x-show="sidebarCollapsed" class="sidebar-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <circle cx="9" cy="8" r="3"/>
                            <path d="M3 20a6 6 0 0 1 12 0"/>
                            <path d="M16 5a3 3 0 0 1 0 6M18 14a5 5 0 0 1 3 5"/>
                        </svg>
                    </button>

                    <div x-show="expanded && !sidebarCollapsed" x-collapse>
                        @can('patients-customers.view')
                            @if(Route::has('patients-customers.index'))
                                <a href="{{ route('patients-customers.index') }}"
                                    class="sidebar-sub-link {{ $isActive('patients-customers.*') ? 'active' : '' }}">
                                    Patients & Customers
                                </a>
                            @endif
                        @endcan

                        @can('suppliers.view')
                            @if(Route::has('suppliers.index'))
                                <a href="{{ route('suppliers.index') }}"
                                    class="sidebar-sub-link {{ $isActive('suppliers.*') ? 'active' : '' }}">
                                    Suppliers
                                </a>
                            @endif
                        @endcan
                    </div>
                </div>
            @endcanany

            {{-- CUSTOMER ACCOUNTS --}}
            @canany(['patients-customers.view', 'pos.sales.view', 'pos.sales.create'])
                <div class="mt-2"
                    x-data="{ expanded: {{ $isActive(['patients-customers.*', 'customer-account-payments.*']) ? 'true' : 'false' }} }">

                    <button type="button" class="sidebar-group-toggle" @click="expanded = !expanded">
                        <span x-show="!sidebarCollapsed">Customer Accounts</span>

                        <svg x-show="!sidebarCollapsed" class="w-3.5 h-3.5 transition-transform"
                            :class="{ 'rotate-180': expanded }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>

                        <svg x-show="sidebarCollapsed" class="sidebar-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="3" y="5" width="18" height="14" rx="2"/>
                            <path d="M7 10h10M7 14h5"/>
                            <circle cx="17" cy="14" r="1"/>
                        </svg>
                    </button>

                    <div x-show="expanded && !sidebarCollapsed" x-collapse>
                        @can('patients-customers.view')
                            @if(Route::has('patients-customers.index'))
                                <a href="{{ route('patients-customers.index') }}"
                                    class="sidebar-sub-link {{ $isActive('patients-customers.*') ? 'active' : '' }}">
                                    Customer Register
                                </a>
                            @endif
                        @endcan

                        @can('pos.sales.view')
                            @if(Route::has('customer-account-payments.index'))
                                <a href="{{ route('customer-account-payments.index') }}"
                                    class="sidebar-sub-link {{ $isActive(['customer-account-payments.index', 'customer-account-payments.show', 'customer-account-payments.customer']) ? 'active' : '' }}">
                                    Account Payments
                                </a>
                            @endif
                        @endcan

                        @can('pos.sales.create')
                            @if(Route::has('customer-account-payments.create'))
                                <a href="{{ route('customer-account-payments.create') }}"
                                    class="sidebar-sub-link {{ $isActive('customer-account-payments.create') ? 'active' : '' }}">
                                    Record Payment
                                </a>
                            @endif
                        @endcan
                    </div>
                </div>
            @endcanany

            {{-- PRESCRIPTIONS --}}
            @can('prescriptions.view')
                @if(Route::has('prescriptions.index'))
                    <div class="mt-2">
                        <a href="{{ route('prescriptions.index') }}"
                            class="pharmacy-nav-link {{ $isActive('prescriptions.*') ? 'active' : '' }}">
                            <svg class="sidebar-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <path d="M8 3h8l4 4v14H4V3z"/>
                                <path d="M8 3v5h8V3M8 13h8M8 17h5"/>
                            </svg>
                            <span x-show="!sidebarCollapsed">Prescriptions</span>
                        </a>
                    </div>
                @endif
            @endcan

            {{-- INVENTORY MANAGEMENT --}}
            @canany([
                'inventory.view',
                'inventory.create',
                'inventory.update',
                'stock-receipts.view',
                'stock-adjustments.view',
                'dispensings.view'
            ])
                <div class="mt-2"
                    x-data="{ expanded: {{ $isActive([
                        'inventory.*',
                        'inventory-batches.*',
                        'stock-receipts.*',
                        'stock-adjustments.*',
                        'stock-movements.*',
                        'expiry-management.*',
                        'dispensings.*',
                        'stock-reconciliations.*'
                    ]) ? 'true' : 'false' }} }">

                    <button type="button" class="sidebar-group-toggle" @click="expanded = !expanded">
                        <span x-show="!sidebarCollapsed">Inventory Management</span>

                        <svg x-show="!sidebarCollapsed" class="w-3.5 h-3.5 transition-transform"
                            :class="{ 'rotate-180': expanded }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>

                        <svg x-show="sidebarCollapsed" class="sidebar-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M3 7h18v13H3z"/>
                            <path d="M3 7l9-4 9 4M12 3v17"/>
                        </svg>
                    </button>

                    <div x-show="expanded && !sidebarCollapsed" x-collapse>
                        @can('inventory.view')
                            @if(Route::has('inventory.index'))
                                <a href="{{ route('inventory.index') }}"
                                    class="sidebar-sub-link {{ $isActive('inventory.index') ? 'active' : '' }}">
                                    Stock Overview
                                </a>
                            @endif

                            @if(Route::has('inventory-batches.index'))
                                <a href="{{ route('inventory-batches.index') }}"
                                    class="sidebar-sub-link {{ $isActive('inventory-batches.*') ? 'active' : '' }}">
                                    Batches & Expiry
                                </a>
                            @endif

                            @if(Route::has('stock-movements.index'))
                                <a href="{{ route('stock-movements.index') }}"
                                    class="sidebar-sub-link {{ $isActive('stock-movements.*') ? 'active' : '' }}">
                                    Stock Movements
                                </a>
                            @endif

                            @if(Route::has('expiry-management.index'))
                                <a href="{{ route('expiry-management.index') }}"
                                    class="sidebar-sub-link {{ $isActive('expiry-management.*') ? 'active' : '' }}">
                                    Expiry Management
                                </a>
                            @endif

                            @if(Route::has('stock-reconciliations.index'))
                                <a href="{{ route('stock-reconciliations.index') }}"
                                    class="sidebar-sub-link {{ $isActive('stock-reconciliations.*') ? 'active' : '' }}">
                                    Stock Reconciliation
                                </a>
                            @endif
                        @endcan

                        @can('stock-receipts.view')
                            @if(Route::has('stock-receipts.index'))
                                <a href="{{ route('stock-receipts.index') }}"
                                    class="sidebar-sub-link {{ $isActive('stock-receipts.*') ? 'active' : '' }}">
                                    Stock Receipts
                                </a>
                            @endif
                        @endcan

                        @can('stock-adjustments.view')
                            @if(Route::has('stock-adjustments.index'))
                                <a href="{{ route('stock-adjustments.index') }}"
                                    class="sidebar-sub-link {{ $isActive('stock-adjustments.*') ? 'active' : '' }}">
                                    Stock Adjustments
                                </a>
                            @endif
                        @endcan

                        @can('dispensings.view')
                            @if(Route::has('dispensings.index'))
                                <a href="{{ route('dispensings.index') }}"
                                    class="sidebar-sub-link {{ $isActive('dispensings.*') ? 'active' : '' }}">
                                    Dispensing
                                </a>
                            @endif
                        @endcan
                    </div>
                </div>
            @endcanany

            {{-- PURCHASING --}}
            @canany([
                'purchase-orders.view',
                'supplier-invoices.view',
                'supplier-payments.view',
                'supplier-returns.view'
            ])
                <div class="mt-2"
                    x-data="{ expanded: {{ $isActive([
                        'purchase-orders.*',
                        'supplier-invoices.*',
                        'supplier-payments.*',
                        'supplier-returns.*'
                    ]) ? 'true' : 'false' }} }">

                    <button type="button" class="sidebar-group-toggle" @click="expanded = !expanded">
                        <span x-show="!sidebarCollapsed">Purchasing</span>

                        <svg x-show="!sidebarCollapsed" class="w-3.5 h-3.5 transition-transform"
                            :class="{ 'rotate-180': expanded }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>

                        <svg x-show="sidebarCollapsed" class="sidebar-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M3 4h2l2.5 12h11L21 8H6"/>
                            <circle cx="9" cy="20" r="1"/>
                            <circle cx="18" cy="20" r="1"/>
                        </svg>
                    </button>

                    <div x-show="expanded && !sidebarCollapsed" x-collapse>
                        @can('purchase-orders.view')
                            @if(Route::has('purchase-orders.index'))
                                <a href="{{ route('purchase-orders.index') }}"
                                    class="sidebar-sub-link {{ $isActive('purchase-orders.*') ? 'active' : '' }}">
                                    Purchase Orders
                                </a>
                            @endif
                        @endcan

                        @can('supplier-invoices.view')
                            @if(Route::has('supplier-invoices.index'))
                                <a href="{{ route('supplier-invoices.index') }}"
                                    class="sidebar-sub-link {{ $isActive('supplier-invoices.*') ? 'active' : '' }}">
                                    Supplier Invoices
                                </a>
                            @endif
                        @endcan

                        @can('supplier-payments.view')
                            @if(Route::has('supplier-payments.index'))
                                <a href="{{ route('supplier-payments.index') }}"
                                    class="sidebar-sub-link {{ $isActive('supplier-payments.*') ? 'active' : '' }}">
                                    Supplier Payments
                                </a>
                            @endif
                        @endcan

                        @can('supplier-returns.view')
                            @if(Route::has('supplier-returns.index'))
                                <a href="{{ route('supplier-returns.index') }}"
                                    class="sidebar-sub-link {{ $isActive('supplier-returns.*') ? 'active' : '' }}">
                                    Supplier Returns
                                </a>
                            @endif
                        @endcan
                    </div>
                </div>
            @endcanany

            {{-- FINANCE & ACCOUNTS --}}
            @canany([
                'expenses.view',
                'expenses.create',
                'expense-categories.view',
                'expense-categories.edit',
                'recurring-expenses.view',
                'cash-deposits.view',
                'cash-deposits.create'
            ])
                <div class="mt-2"
                    x-data="{ expanded: {{ $isActive([
                        'finance.*',
                        'expenses.*',
                        'expense-categories.*',
                        'recurring-expenses.*',
                        'expense-payments.*',
                        'cash-deposits.*'
                    ]) ? 'true' : 'false' }} }">

                    <button type="button" class="sidebar-group-toggle" @click="expanded = !expanded">
                        <span x-show="!sidebarCollapsed">Finance & Accounts</span>

                        <svg x-show="!sidebarCollapsed" class="w-3.5 h-3.5 transition-transform"
                            :class="{ 'rotate-180': expanded }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>

                        <svg x-show="sidebarCollapsed" class="sidebar-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="3" y="4" width="18" height="16" rx="2"/>
                            <path d="M7 9h10M7 13h4"/>
                            <path d="m14 16 2 2 4-4"/>
                        </svg>
                    </button>

                    <div x-show="expanded && !sidebarCollapsed" x-collapse>

                        {{-- CASH DEPOSITS --}}
                        @can('cash-deposits.view')
                            @if(Route::has('cash-deposits.index'))
                                <a href="{{ route('cash-deposits.index') }}"
                                    class="sidebar-sub-link {{ $isActive('cash-deposits.*') ? 'active' : '' }}">
                                    <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 24 24"
                                        fill="none" stroke="currentColor" stroke-width="1.8"
                                        stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="5" width="18" height="14" rx="2"/>
                                        <path d="M7 9h.01M17 15h.01M12 9v6"/>
                                        <path d="M10 11h4M10 13h4"/>
                                    </svg>
                                    Cash Deposits
                                </a>
                            @endif
                        @endcan

                        {{-- EXPENSE REGISTER --}}
                        @can('expenses.view')
                            @if(Route::has('expenses.index'))
                                <a href="{{ route('expenses.index') }}"
                                    class="sidebar-sub-link {{ $isActive('expenses.index') ? 'active' : '' }}">
                                    Expense Register
                                </a>
                            @endif

                            @if(Route::has('expenses.outstanding'))
                                <a href="{{ route('expenses.outstanding') }}"
                                    class="sidebar-sub-link {{ $isActive('expenses.outstanding') ? 'active' : '' }}">
                                    Outstanding Expenses
                                </a>
                            @endif
                        @endcan

                        {{-- RECORD EXPENSE --}}
                        @can('expenses.create')
                            @if(Route::has('expenses.create'))
                                <a href="{{ route('expenses.create') }}"
                                    class="sidebar-sub-link {{ $isActive('expenses.create') ? 'active' : '' }}">
                                    Record Expense
                                </a>
                            @endif
                        @endcan

                        {{-- EXPENSE CATEGORIES --}}
                        @can('expense-categories.view')
                            @if(Route::has('expense-categories.index'))
                                <a href="{{ route('expense-categories.index') }}"
                                    class="sidebar-sub-link {{ $isActive('expense-categories.*') ? 'active' : '' }}">
                                    Expense Categories
                                </a>
                            @endif
                        @endcan

                        {{-- RECURRING EXPENSES --}}
                        @can('recurring-expenses.view')
                            @if(Route::has('recurring-expenses.index'))
                                <a href="{{ route('recurring-expenses.index') }}"
                                    class="sidebar-sub-link {{ $isActive('recurring-expenses.*') ? 'active' : '' }}">
                                    Recurring Expenses
                                </a>
                            @endif
                        @endcan
                    </div>
                </div>
            @endcanany

            {{-- ACCOUNTING --}}
            @if(
                $isAdministrator ||
                ($currentUser && $currentUser->canAny([
                    'accounting.accounts.view',
                    'accounting.ledger.view',
                    'accounting.journals.view',
                    'reports.view'
                ]))
            )
                <div class="mt-2"
                    x-data="{
                        expanded: {{ $isActive([
                            'accounting.accounts.*',
                            'accounting.ledger.*',
                            'accounting.journals.*',
                            'accounting-periods.*',
                            'reports.balance-sheet.*',
                            'reports.cash-flow.*',
                            'reports.profit-and-loss.*',
                            'trial-balance.*'
                        ]) ? 'true' : 'false' }}
                    }">

                    <button type="button" class="sidebar-group-toggle" @click="expanded = !expanded">
                        <span class="flex items-center gap-2" x-show="!sidebarCollapsed">
                            <svg class="sidebar-nav-icon" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="1.8">
                                <rect x="3" y="4" width="18" height="16" rx="2"/>
                                <path d="M8 8h8M8 12h8M8 16h4"/>
                            </svg>
                            Accounting
                        </span>

                        <svg x-show="!sidebarCollapsed"
                            class="w-3.5 h-3.5 transition-transform"
                            :class="{ 'rotate-180': expanded }"
                            viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>

                        <svg x-show="sidebarCollapsed" class="sidebar-nav-icon"
                            viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="1.8">
                            <rect x="3" y="4" width="18" height="16" rx="2"/>
                            <path d="M8 8h8M8 12h8M8 16h4"/>
                        </svg>
                    </button>

                    <div x-show="expanded && !sidebarCollapsed" x-collapse>

                        {{-- CHART OF ACCOUNTS --}}
                        @if($isAdministrator || ($currentUser && $currentUser->can('accounting.accounts.view')))
                            @if(Route::has('accounting.accounts.index'))
                                <a href="{{ route('accounting.accounts.index') }}"
                                    class="sidebar-sub-link {{ $isActive('accounting.accounts.*') ? 'active' : '' }}">
                                    Chart of Accounts
                                </a>
                            @endif
                        @endif

                        {{-- GENERAL LEDGER --}}
                        @if($isAdministrator || ($currentUser && $currentUser->can('accounting.ledger.view')))
                            @if(Route::has('accounting.ledger.index'))
                                <a href="{{ route('accounting.ledger.index') }}"
                                    class="sidebar-sub-link {{ $isActive('accounting.ledger.*') ? 'active' : '' }}">
                                    General Ledger
                                </a>
                            @endif
                        @endif

                        {{-- JOURNAL ENTRIES --}}
                        @if($isAdministrator || ($currentUser && $currentUser->can('accounting.journals.view')))
                            @if(Route::has('accounting.journals.index'))
                                <a href="{{ route('accounting.journals.index') }}"
                                    class="sidebar-sub-link {{ $isActive('accounting.journals.*') ? 'active' : '' }}">
                                    Journal Entries
                                </a>
                            @endif
                        @endif

                        {{-- FINANCIAL YEARS AND PERIODS --}}
                        @if($isAdministrator || ($currentUser && $currentUser->can('accounting.ledger.view')))
                            @if(Route::has('accounting-periods.index'))
                                <a href="{{ route('accounting-periods.index') }}"
                                    class="sidebar-sub-link {{ $isActive('accounting-periods.*') && !$isActive('accounting-periods.audit') ? 'active' : '' }}">
                                    Financial Years & Periods
                                </a>
                            @endif

                            @if(Route::has('accounting-periods.audit'))
                                <a href="{{ route('accounting-periods.audit') }}"
                                    class="sidebar-sub-link {{ $isActive('accounting-periods.audit') ? 'active' : '' }}">
                                    Period Audit Trail
                                </a>
                            @endif
                        @endif

                        {{-- TRIAL BALANCE --}}
                        @if($isAdministrator || ($currentUser && $currentUser->can('reports.view')))
                            @if(Route::has('trial-balance.index'))
                                <a href="{{ route('trial-balance.index') }}"
                                    class="sidebar-sub-link {{ $isActive('trial-balance.*') ? 'active' : '' }}">
                                    Trial Balance
                                </a>
                            @endif
                        @endif

                        {{-- PROFIT AND LOSS --}}
                        @if($isAdministrator || ($currentUser && $currentUser->can('reports.view')))
                            @if(Route::has('reports.profit-and-loss.index'))
                                <a href="{{ route('reports.profit-and-loss.index') }}"
                                    class="sidebar-sub-link {{ $isActive('reports.profit-and-loss.*') ? 'active' : '' }}">
                                    Profit & Loss
                                </a>
                            @endif
                        @endif

                        {{-- BALANCE SHEET --}}
                        @if($isAdministrator || ($currentUser && $currentUser->can('reports.view')))
                            @if(Route::has('reports.balance-sheet.index'))
                                <a href="{{ route('reports.balance-sheet.index') }}"
                                    class="sidebar-sub-link {{ $isActive('reports.balance-sheet.*') ? 'active' : '' }}">
                                    Balance Sheet
                                </a>
                            @endif
                        @endif

                        {{-- CASH FLOW --}}
                        @if($isAdministrator || ($currentUser && $currentUser->can('reports.view')))
                            @if(Route::has('reports.cash-flow.index'))
                                <a href="{{ route('reports.cash-flow.index') }}"
                                    class="sidebar-sub-link {{ $isActive('reports.cash-flow.*') ? 'active' : '' }}">
                                    Cash Flow Statement
                                </a>
                            @endif
                        @endif

                    </div>
                </div>
            @endif

            {{-- REPORTS & ANALYTICS --}}
            @canany(['reports.view', 'pos.sales.view', 'inventory.view'])
                <div class="mt-2"
                    x-data="{ expanded: {{ $isActive([
                        'reports.sales.*',
                        'reports.inventory.*'
                    ]) ? 'true' : 'false' }} }">

                    <button type="button" class="sidebar-group-toggle" @click="expanded = !expanded">
                        <span x-show="!sidebarCollapsed">Reports & Analytics</span>

                        <svg x-show="!sidebarCollapsed" class="w-3.5 h-3.5 transition-transform"
                            :class="{ 'rotate-180': expanded }" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>

                        <svg x-show="sidebarCollapsed" class="sidebar-nav-icon" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M4 19V5M4 19h17"/>
                            <path d="m7 15 4-4 3 2 6-7"/>
                        </svg>
                    </button>

                    <div x-show="expanded && !sidebarCollapsed" x-collapse>
                        @can('pos.sales.view')
                            @if(Route::has('reports.sales.index'))
                                <a href="{{ route('reports.sales.index') }}"
                                    class="sidebar-sub-link {{ $isActive('reports.sales.*') ? 'active' : '' }}">
                                    Sales Report
                                </a>
                            @endif
                        @endcan

                        @can('inventory.view')
                            @if(Route::has('reports.inventory.index'))
                                <a href="{{ route('reports.inventory.index') }}"
                                    class="sidebar-sub-link {{ $isActive('reports.inventory.*') ? 'active' : '' }}">
                                    Inventory Report
                                </a>
                            @endif
                        @endcan
                    </div>
                </div>
            @endcanany

      
{{-- POS MANAGEMENT --}}
@canany(['pos.registers.view', 'pos.sessions.view'])
    <div class="mt-2"
        x-data="{ expanded: {{ $isActive(['pos.registers.*', 'pos.sessions.*', 'pos.mpesa-c2b.*']) ? 'true' : 'false' }} }">

        <button type="button"
            class="sidebar-group-toggle"
            @click="expanded = !expanded">

            <span x-show="!sidebarCollapsed">POS Management</span>

            <svg x-show="!sidebarCollapsed"
                class="w-3.5 h-3.5 transition-transform"
                :class="{ 'rotate-180': expanded }"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2">
                <path d="m6 9 6 6 6-6"/>
            </svg>

            <svg x-show="sidebarCollapsed"
                class="sidebar-nav-icon"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8">
                <rect x="3" y="5" width="18" height="14" rx="2"/>
                <path d="M7 9h10M7 13h5"/>
            </svg>
        </button>

        <div x-show="expanded && !sidebarCollapsed" x-collapse>

            {{-- POS REGISTERS --}}
            @can('pos.registers.view')
                @if(Route::has('pos.registers.index'))
                    <a href="{{ route('pos.registers.index') }}"
                        class="sidebar-sub-link {{ $isActive('pos.registers.*') ? 'active' : '' }}">
                        <i data-lucide="monitor" class="w-4 h-4 shrink-0"></i>
                        <span>POS Registers</span>
                    </a>
                @endif

                {{-- M-PESA RECONCILIATION --}}
                @if(Route::has('pos.mpesa-c2b.index'))
                    <a href="{{ route('pos.mpesa-c2b.index') }}"
                        class="sidebar-sub-link {{ $isActive('pos.mpesa-c2b.*') ? 'active' : '' }}">
                        <i data-lucide="wallet" class="w-4 h-4 shrink-0"></i>
                        <span>M-Pesa Reconciliation</span>
                    </a>
                @endif
            @endcan

            {{-- POS SESSIONS --}}
            @can('pos.sessions.view')
                @if(Route::has('pos.sessions.index'))
                    <a href="{{ route('pos.sessions.index') }}"
                        class="sidebar-sub-link {{ $isActive('pos.sessions.*') ? 'active' : '' }}">
                        <i data-lucide="clock" class="w-4 h-4 shrink-0"></i>
                        <span>POS Sessions</span>
                    </a>
                @endif
            @endcan

        </div>
    </div>
@endcanany

            {{-- ADMINISTRATION --}}
            @if($isAdministrator)
                <div class="mt-2 mb-4"
                    x-data="{ expanded: {{ $isActive(['users.*', 'roles.*']) ? 'true' : 'false' }} }">

                    <button type="button" class="sidebar-group-toggle" @click="expanded = !expanded">
                        <span x-show="!sidebarCollapsed">Administration</span>

                        <svg x-show="!sidebarCollapsed" class="w-3.5 h-3.5 transition-transform"
                            :class="{ 'rotate-180': expanded }" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>

                        <svg x-show="sidebarCollapsed" class="sidebar-nav-icon" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="1.8">
                            <circle cx="12" cy="12" r="3"/>
                            <path d="M19.4 15a2 2 0 0 0 .1-2l-.1-.1a2 2 0 0 0-1.4-3.4h-.2a2 2 0 0 1-1-1.6v-.2a2 2 0 0 0-4 0v.2a2 2 0 0 1-1 1.6 2 2 0 0 1-1.9-.3l-.1-.1-1.7 1.7.1.1a2 2 0 0 1 .3 1.9 2 2 0 0 1-1.6 1H6.5v2.4h.2a2 2 0 0 1 1.6 1 2 2 0 0 1-.3 1.9l-.1.1 1.7 1.7.1-.1a2 2 0 0 1 1.9-.3 2 2 0 0 1 1 1.6v.2h2.4v-.2a2 2 0 0 1 1-1.6 2 2 0 0 1 1.9.3l.1.1 1.7-1.7-.1-.1a2 2 0 0 1-.3-1.9"/>
                        </svg>
                    </button>

                    <div x-show="expanded && !sidebarCollapsed" x-collapse>
                        @if(Route::has('users.index'))
                            <a href="{{ route('users.index') }}"
                                class="sidebar-sub-link {{ $isActive('users.*') ? 'active' : '' }}">
                                Users
                            </a>
                        @endif

                        @can('roles.view')
                            @if(Route::has('roles.index'))
                                <a href="{{ route('roles.index') }}"
                                    class="sidebar-sub-link {{ $isActive('roles.*') ? 'active' : '' }}">
                                    Roles & Permissions
                                </a>
                            @endif
                        @endcan
                    </div>
                </div>
            @endif

        </div>

        {{-- LOWER SIDEBAR --}}
        <div class="sidebar-bottom">
            <div class="sidebar-profile">
                <div class="sidebar-avatar">{{ $userInitials ?: 'DA' }}</div>

                <div class="min-w-0 flex-1" x-show="!sidebarCollapsed">
                    <div class="sidebar-profile-name truncate">{{ $userName }}</div>
                    <div class="sidebar-profile-role truncate">{{ $userRole }}</div>
                </div>
            </div>

            <button
                type="button"
                @click="sidebarCollapsed = !sidebarCollapsed"
                class="w-full mt-3 flex items-center justify-center gap-2 py-2 rounded-lg text-white/80 hover:bg-white/10 text-xs"
                :title="sidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'"
            >
                <svg class="w-4 h-4 transition-transform"
                    :class="{ 'rotate-180': sidebarCollapsed }"
                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="m15 18-6-6 6-6"/>
                </svg>

                <span x-show="!sidebarCollapsed">Collapse Sidebar</span>
            </button>
        </div>
    </aside>

    {{-- MAIN APPLICATION AREA --}}
    <div class="pharmacy-shell-main">

        {{-- TOP NAVIGATION --}}
        <header class="pharmacy-topbar">
            <div class="flex items-center gap-4">

                <button
                    type="button"
                    class="mobile-menu-button topbar-icon-button"
                    @click="sidebarOpen = true"
                    aria-label="Open navigation"
                >
                    <svg width="20" height="20" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <button
                    type="button"
                    class="hidden md:flex topbar-icon-button"
                    @click="sidebarCollapsed = !sidebarCollapsed"
                    title="Toggle sidebar"
                >
                    <svg width="19" height="19" viewBox="0 0 24 24"
                        fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="4" width="18" height="16" rx="2"/>
                        <path d="M9 4v16"/>
                    </svg>
                </button>

                <div class="hidden sm:block">
                    <div class="text-sm font-bold text-slate-800">
                        @yield('page-heading', 'Dashboard')
                    </div>

                    <div class="text-[11px] text-slate-400 mt-0.5">
                        Pharmacy Management / @yield('breadcrumb', 'Overview')
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3">

                {{-- GLOBAL SEARCH --}}
                <div class="relative">
                    <div class="topbar-search">
                        <svg width="16" height="16" viewBox="0 0 24 24"
                            fill="none" stroke="#8793A4" stroke-width="2">
                            <circle cx="11" cy="11" r="8"/>
                            <path d="m21 21-4.3-4.3"/>
                        </svg>

                        <input
                            type="search"
                            x-model="globalSearchQuery"
                            @input.debounce.300ms="searchGlobal()"
                            @focus="if (globalSearchQuery.trim().length >= 2) globalSearchOpen = true"
                            @keydown.escape="globalSearchOpen = false"
                            placeholder="Search medicines, patients..."
                            aria-label="Search medicines, patients, prescriptions and sales"
                        >

                        <span class="text-[10px] text-slate-400 whitespace-nowrap">Search</span>
                    </div>

                    <div
                        class="topbar-search-dropdown"
                        x-show="globalSearchOpen"
                        x-cloak
                        x-transition
                        @click.outside="globalSearchOpen = false"
                    >
                        <div class="px-3 py-2 border-b border-slate-100">
                            <div class="text-xs font-bold text-slate-800">Search Results</div>
                            <div class="text-[10px] text-slate-400 mt-1">
                                Medicines, patients, prescriptions and sales
                            </div>
                        </div>

                        <div x-show="globalSearchLoading"
                            class="px-4 py-5 text-center text-xs text-slate-500">
                            Searching...
                        </div>

                        <div x-show="globalSearchError" x-text="globalSearchError"
                            class="px-4 py-4 text-xs text-red-600"></div>

                        <template x-for="result in globalSearchResults" :key="result.type + result.url">
                            <a :href="result.url" class="topbar-search-result">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-slate-800 truncate"
                                            x-text="result.title"></div>
                                        <div class="text-[10px] text-slate-500 mt-1"
                                            x-text="result.subtitle"></div>
                                    </div>

                                    <div class="text-right flex-shrink-0">
                                        <div class="text-[10px] font-semibold text-blue-700"
                                            x-text="result.type"></div>
                                        <div class="text-[10px] text-slate-400 mt-1"
                                            x-text="result.status"></div>
                                    </div>
                                </div>
                            </a>
                        </template>

                        <div
                            x-show="!globalSearchLoading && !globalSearchError && globalSearchQuery.trim().length >= 2 && globalSearchResults.length === 0"
                            class="px-4 py-5 text-center text-xs text-slate-500"
                        >
                            No matching records found.
                        </div>

                        <div class="px-3 py-2 border-t border-slate-100 text-[10px] text-slate-400">
                            Enter at least 2 characters to search.
                        </div>
                    </div>
                </div>

                {{-- DATE --}}
                <div class="hidden lg:flex flex-col items-end mr-2">
                    <span class="text-xs font-semibold text-slate-700">
                        {{ now()->format('d M Y') }}
                    </span>
                    <span class="text-[10px] text-slate-400">
                        {{ now()->format('l') }}
                    </span>
                </div>

                {{-- NOTIFICATIONS --}}
                <div class="relative">
                    <button
                        type="button"
                        class="topbar-icon-button"
                        @click="
                            notificationsOpen = !notificationsOpen;
                            profileOpen = false;
                            if (notificationsOpen) loadNotifications();
                        "
                        aria-label="Notifications"
                    >
                        <svg width="18" height="18" viewBox="0 0 24 24"
                            fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                            <path d="M10 21h4"/>
                        </svg>

                        <span
                            x-show="unreadCount > 0"
                            x-cloak
                            class="absolute top-0 right-0 h-2 w-2 rounded-full bg-red-500 ring-2 ring-white"
                            aria-label="Unread notifications"
                        ></span>
                    </button>

                    <div
                        class="topbar-dropdown topbar-notifications-dropdown"
                        x-show="notificationsOpen"
                        x-cloak
                        x-transition
                        @click.outside="notificationsOpen = false"
                    >
                        <div class="px-3 py-3 border-b border-slate-100 flex items-center justify-between">
                            <div>
                                <div class="font-bold text-slate-800 text-xs">Notifications</div>
                                <div class="text-[10px] text-slate-400 mt-1">
                                    Pharmacy alerts and updates
                                </div>
                            </div>

                            <button
                                type="button"
                                x-show="unreadCount > 0"
                                @click="markAllNotificationsRead()"
                                class="text-[10px] font-semibold text-blue-700"
                            >
                                Mark all read
                            </button>
                        </div>

                        <div x-show="notificationLoading"
                            class="py-5 text-center text-xs text-slate-500">
                            Loading notifications...
                        </div>

                        <div x-show="notificationError" x-text="notificationError"
                            class="px-3 py-3 text-xs text-red-600"></div>

                        <template x-for="item in notificationItems" :key="item.id">
                            <button
                                type="button"
                                class="topbar-notification-item"
                                @click="markNotificationRead(item)"
                            >
                                <div class="flex items-start gap-2">
                                    <span
                                        class="w-2 h-2 mt-1 rounded-full flex-shrink-0"
                                        :class="item.read_at ? 'bg-slate-200' : 'bg-blue-600'"
                                    ></span>

                                    <div class="min-w-0 flex-1">
                                        <div class="text-xs font-bold text-slate-800"
                                            x-text="item.title"></div>
                                        <div class="text-[11px] text-slate-500 mt-1"
                                            x-text="item.message"></div>
                                        <div class="text-[10px] text-slate-400 mt-1"
                                            x-text="item.created_at ? new Date(item.created_at).toLocaleString() : ''"></div>
                                    </div>
                                </div>
                            </button>
                        </template>

                        <div
                            x-show="!notificationLoading && !notificationError && notificationItems.length === 0"
                            class="py-6 text-center"
                        >
                            <svg class="mx-auto mb-2 text-slate-300" width="25" height="25"
                                viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="1.5">
                                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                                <path d="M10 21h4"/>
                            </svg>

                            <p class="text-xs text-slate-500">No notifications yet.</p>
                        </div>
                    </div>
                </div>

                {{-- PROFILE --}}
                <div class="relative">
                    <button
                        type="button"
                        class="topbar-profile"
                        @click="profileOpen = !profileOpen; notificationsOpen = false"
                    >
                        <div class="topbar-avatar">{{ $userInitials ?: 'DA' }}</div>

                        <div class="hidden sm:block text-left">
                            <div class="text-xs font-bold text-slate-800">{{ $userName }}</div>
                            <div class="text-[10px] text-slate-400">{{ $userRole }}</div>
                        </div>

                        <svg class="hidden sm:block w-3.5 h-3.5 text-slate-400"
                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="m6 9 6 6 6-6"/>
                        </svg>
                    </button>

                    <div
                        class="topbar-dropdown"
                        x-show="profileOpen"
                        x-cloak
                        x-transition
                        @click.outside="profileOpen = false"
                    >
                        <div class="px-3 py-2 border-b border-slate-100">
                            <div class="text-xs font-bold text-slate-800">{{ $userName }}</div>
                            <div class="text-[10px] text-slate-400 mt-1">
                                {{ $currentUser?->email ?? 'Administrator account' }}
                            </div>
                        </div>

                        <div class="border-t border-slate-100 my-1"></div>

                        @auth
                            @if(Route::has('logout'))
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf

                                    <button type="submit" class="text-red-600 hover:bg-red-50">
                                        <svg width="16" height="16" viewBox="0 0 24 24"
                                            fill="none" stroke="currentColor" stroke-width="1.8">
                                            <path d="M10 17l5-5-5-5"/>
                                            <path d="M15 12H3"/>
                                            <path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>
                                        </svg>
                                        Sign Out
                                    </button>
                                </form>
                            @endif
                        @endauth
                    </div>
                </div>
            </div>
        </header>

        {{-- PAGE CONTENT --}}
        <main class="pharmacy-content flex-1">
            @if(session('success'))
                <div class="mb-5 flex items-center gap-3 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                    <span class="font-bold">Success:</span>
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-5 flex items-center gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <span class="font-bold">Error:</span>
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <div class="font-bold mb-1">Please correct the following:</div>
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>

        {{-- FOOTER --}}
        <footer class="pharmacy-footer">
            <div>
                © {{ date('Y') }} Dieterai Pharmacy Management System.
                All rights reserved.
            </div>

            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-green-500"></span>
                Pharmacy Management
            </div>
        </footer>
    </div>
</div>

@livewireScripts
@stack('scripts')

</body>
</html>
