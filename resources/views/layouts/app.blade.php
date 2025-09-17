<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'MonnetBot Admin Dashboard')</title>
    
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    {{-- LINK FONT & FONT AWESOME DARI CDN --}}
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    
    {{-- LINK ASET LOKAL DENGAN VITE (INI PENTING!) --}}
    @vite([
        'resources/css/app.css', // CSS bawaan Laravel Breeze/Tailwind Anda jika masih dipakai
        'resources/js/app.js',   // JS bawaan Laravel Breeze/Tailwind Anda jika masih dipakai
        'resources/js/chart.js', // Chart.js functionality untuk dashboard
        'resources/ui_assets/css/style.css', // <--- PASTIJKAN PATH CSS UTAMA UI ANDA
        'resources/ui_assets/js/main.js',   // <--- PASTIJKAN PATH JS UTAMA UI ANDA
        // Tambahkan file CSS/JS utama lainnya dari resources/ui_assets jika ada
    ])

    <style>
        /* Modern & Telkom-inspired Colors */
        :root {
            /* Color Palette */
            --sidebar-bg: #2D3250; /* Deep Slate Blue */
            --sidebar-text: #F0F0F0; /* Off-White */
            --telkom-red: #E4002B; /* Telkom's Signature Red */
            --telkom-red-dark: #C00025; /* Darker Telkom Red */
            --content-bg: #F4F6F9; /* Light Grey Blue */
            --card-bg: #FFFFFF;
            --primary-blue: #4299E1; /* Kept for general blue actions */
            --success-green: #48BB78;
            --danger-red: #F56565; /* General error red, slightly different from Telkom red */
            --warning-orange: #ED8936;
            --text-dark: #333333;
            --text-light: #666666;
            --border-color: #E2E8F0;
            --hover-bg: rgba(255, 255, 255, 0.08); /* Lighter hover effect for sidebar items */
            --active-bg: rgba(255, 255, 255, 0.15); /* Slightly brighter active background */

            /* Spacing & Sizing */
            --spacing-unit: 20px;
            --sidebar-width-expanded: 250px;
            --sidebar-width-collapsed: 80px;

            /* Border Radius */
            --border-radius-sm: 5px;
            --border-radius-md: 8px;
            --border-radius-lg: 50%; /* For circular elements */

            /* Shadows */
            --shadow-sm: 0 2px 5px rgba(0,0,0,0.1);
            --shadow-md: 0 6px 15px rgba(0,0,0,0.08);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.15);
        }

        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            background-color: var(--content-bg);
            display: flex;
            min-height: 100vh;
            overflow-x: hidden; /* THIS IS KEY: Prevent horizontal scroll for the whole body */
        }

        /* Sidebar Styling - Collapsed by default, expands on hover */
        .sidebar {
            width: var(--sidebar-width-collapsed); /* Start collapsed */
            background-color: var(--sidebar-bg);
            color: var(--sidebar-text);
            padding: var(--spacing-unit) 0;
            display: flex;
            flex-direction: column;
            box-shadow: var(--shadow-lg);
            position: sticky; /* Keep sidebar fixed even if content scrolls */
            top: 0;
            height: 100vh;
            overflow-y: auto;
            transition: width 0.3s ease-in-out; /* Animation for width */
            z-index: 100; /* Pastikan sidebar di atas konten lain */
            flex-shrink: 0; /* Prevent sidebar from shrinking when content grows */
        }

        /* Sidebar hover effect - Expands on hover */
        .sidebar:hover {
            width: var(--sidebar-width-expanded); /* Expand on hover */
        }

        /* Logo and Icon behavior based on sidebar hover */
        .sidebar-logo-container {
            padding-bottom: 30px;
            text-align: center;
        }

        .sidebar-logo {
            font-size: 28px;
            font-weight: 700;
            color: #FFF;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            transition: opacity 0.3s ease, height 0.3s ease, padding 0.3s ease;
            display: block; /* Important for height transition */
            opacity: 0; /* Hidden by default */
            height: 0; /* No height when hidden */
            padding: 0; /* No padding when hidden */
        }

        .sidebar-logo-icon {
            display: block;
            text-align: center;
            font-size: 30px; /* Size for collapsed icon */
            color: #FFF;
            padding: 0 0 20px 0; /* Padding when icon is visible */
            opacity: 1; /* Always visible initially */
            transition: opacity 0.3s ease, height 0.3s ease, padding 0.3s ease;
        }

        /* Show full logo text and hide icon when sidebar is hovered */
        .sidebar:hover .sidebar-logo {
            opacity: 1;
            height: auto; /* Allow height */
            padding-bottom: 30px;
        }
        .sidebar:hover .sidebar-logo-icon {
            opacity: 0;
            height: 0; /* Collapse height */
            padding: 0;
        }

        .sidebar-menu {
            flex-grow: 1;
            padding: 0 10px;
        }

        .sidebar-menu ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar-menu li {
            margin-bottom: 8px;
            border-radius: var(--border-radius-sm);
            overflow: hidden; 
        }

        .sidebar-menu li a {
            display: flex;
            align-items: center;
            padding: 12px var(--spacing-unit);
            color: var(--sidebar-text);
            text-decoration: none;
            font-weight: 500;
            transition: background-color 0.3s ease, color 0.3s ease;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sidebar-menu li a i {
            font-size: 20px;
            width: 24px; /* Fixed width for consistent icon alignment */
            text-align: center;
            margin-right: 0; /* Default: no margin for collapsed state */
            transition: margin-right 0.3s ease, font-size 0.3s ease;
        }

        /* Text behavior: Initially hidden/collapsed, becomes visible on sidebar hover */
        .sidebar-menu li a span {
            opacity: 0;
            width: 0;
            overflow: hidden;
            pointer-events: none;
            transition: opacity 0.3s ease, width 0.3s ease;
        }

        /* When sidebar is hovered, show full text and adjust icon margin */
        .sidebar:hover .sidebar-menu li a span {
            opacity: 1;
            width: auto; /* Let text take natural width */
            pointer-events: auto;
        }

        .sidebar:hover .sidebar-menu li a i {
            margin-right: var(--spacing-unit); /* Add margin back when expanded */
            font-size: 20px; /* Revert to normal icon size */
        }

        /* Hover for menu items */
        .sidebar-menu li a:hover {
            background-color: var(--hover-bg);
            color: var(--telkom-red);
        }
        .sidebar-menu li a:hover i {
            color: var(--telkom-red);
        }

        /* Active menu item */
        .sidebar-menu li.active a {
            background-color: var(--active-bg);
            color: var(--telkom-red);
            position: relative;
        }
        .sidebar-menu li.active a i {
            color: var(--telkom-red);
        }

        /* Active bar indicator (for expanded state) */
        .sidebar-menu li.active a::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 5px;
            background-color: var(--telkom-red);
            border-radius: 0 var(--border-radius-sm) var(--border-radius-sm) 0;
            display: block; /* Always visible for expanded active state */
        }
        /* Adjust padding for active item to make space for the bar */
        .sidebar-menu li.active a {
            padding-left: calc(var(--spacing-unit) + 5px);
        }

        /* Adjust active state when sidebar is collapsed (no space for bar, use inset shadow) */
        .sidebar:not(:hover) .sidebar-menu li.active a {
            padding-left: var(--spacing-unit); /* Revert padding for collapsed state */
            box-shadow: inset 5px 0 0 var(--telkom-red); /* Inset shadow for collapsed active state */
            border-radius: var(--border-radius-sm);
        }
        .sidebar:not(:hover) .sidebar-menu li.active a::before {
            display: none; /* Hide the left bar when collapsed */
        }

        .sidebar-menu .logout {
            margin-top: var(--spacing-unit);
            padding-top: var(--spacing-unit);
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        /* Main Content Styling */
        .main-content {
            flex-grow: 1;
            padding: calc(var(--spacing-unit) * 1.5); /* 30px */
            background-color: var(--content-bg);
            position: relative; 
            z-index: 1; /* Lebih rendah dari sidebar */
            overflow-x: auto; /* Tambahan agar konten bisa di-scroll horizontal jika tabel lebar */
        }

        /* Header Styling */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: calc(var(--spacing-unit) * 1.5);
            padding-bottom: var(--spacing-unit);
            border-bottom: 1px solid var(--border-color);
        }

        .header-left h1 {
            margin: 0;
            font-size: 28px;
            color: var(--text-dark);
            font-weight: 600;
        }

        .header-left p {
            margin: 5px 0 0;
            font-size: 14px;
            color: var(--text-light);
        }

        .header-right {
            display: flex;
            align-items: center;
        }

        .user-info {
            display: flex;
            align-items: center;
            margin-left: var(--spacing-unit);
            cursor: pointer;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: var(--border-radius-lg);
            background-color: var(--primary-blue);
            color: #FFF;
            display: flex;
            justify-content: center;
            align-items: center;
            font-weight: 600;
            font-size: 18px;
            margin-right: 10px;
        }

        .user-info span {
            font-weight: 500;
            color: var(--text-dark);
        }

        /* Card Styling */
        .card {
            background-color: var(--card-bg);
            border-radius: var(--border-radius-md);
            padding: var(--spacing-unit);
            box-shadow: var(--shadow-md);
            margin-bottom: var(--spacing-unit);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .card-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-dark);
        }

        /* Buttons */
        .btn {
            padding: 10px 15px;
            border-radius: var(--border-radius-sm);
            border: none;
            cursor: pointer;
            font-weight: 500;
            transition: background-color 0.2s ease-in-out, color 0.2s ease-in-out;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-primary {
            background-color: var(--telkom-red);
            color: #FFF;
        }

        .btn-primary:hover {
            background-color: var(--telkom-red-dark);
        }

        .btn-secondary {
            background-color: transparent;
            color: var(--telkom-red);
            border: 1px solid var(--telkom-red);
        }

        .btn-secondary:hover {
            background-color: rgba(228, 0, 43, 0.1);
        }

        .btn-danger {
            background-color: var(--danger-red);
            color: #FFF;
        }

        .btn-danger:hover {
            background-color: #C53030;
        }

        .btn-outline {
            background-color: transparent;
            border: 1px solid var(--border-color);
            color: var(--text-light);
        }
        .btn-outline:hover {
            background-color: var(--border-color);
        }
        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        /* Forms */
        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: var(--text-dark);
        }

        .form-label.required::after {
            content: ' *';
            color: var(--danger-red);
        }

        .form-control {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius-sm);
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
            font-size: 14px;
        }

        .form-control.error {
            border-color: var(--danger-red);
        }

        .error-message {
            color: var(--danger-red);
            font-size: 12px;
            margin-top: 5px;
            display: block;
        }

        .form-help {
            color: var(--text-light);
            font-size: 12px;
            margin-top: 5px;
            display: block;
        }

        .form-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-actions {
            margin-top: 30px;
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            cursor: pointer;
            font-weight: 500;
            color: var(--text-dark);
        }

        .checkbox-label input[type="checkbox"] {
            margin-right: 10px;
            width: auto;
        }

        .checkmark {
            margin-left: 8px;
        }

        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }

        /* Table Styling */
        .table-responsive {
            width: 100%;
            overflow-x: auto !important; /* THIS IS KEY FOR HORIZONTAL SCROLL */
            -webkit-overflow-scrolling: touch;
            display: block;
        }

        .data-table {
            width: 100%; /* Ensure it tries to take full width */
            min-width: 900px; /* Allow table to grow beyond container if content is wide */
            border-collapse: collapse;
            margin-top: var(--spacing-unit);
            font-size: 14px;
        }

        .data-table th, .data-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--border-color);
            vertical-align: top; /* Ensure content aligns nicely */
            white-space: nowrap; /* Prevent wrapping for wide tables */
        }

        .data-table th {
            background-color: var(--telkom-red); /* Changed to Telkom Red */
            color: #FFF; /* Changed text to white */
            font-weight: 600;
            white-space: nowrap; /* Prevent wrapping */
            text-transform: uppercase; /* Uppercase text as in the image */
            font-size: 12px; /* Smaller font size for many columns */
            vertical-align: middle; /* Align text to middle for multi-row headers */
            border-right: 1px solid rgba(255,255,255,0.2); /* Slight separator */
            box-sizing: border-box; /* Include padding and border in the element's total width and height */
        }
        /* Remove right border for the last th */
        .data-table th:last-child {
            border-right: none;
        }
        /* Special styling for blank cells in the first header row */
        .data-table thead tr:first-child th {
            border-bottom: none; /* Remove bottom border for combined cells in the first row */
        }
        .data-table thead tr:not(:first-child) th { /* Apply to 2nd and 3rd row headers */
            border-top: 1px solid rgba(255,255,255,0.2); /* Add top border for sub-headers */
        }

        .data-table tbody tr:hover {
            background-color: #E2E8F0; /* Lighter hover effect */
        }

        .data-table tbody tr:nth-child(even) {
            background-color: #F7FAFC; /* Stripe effect */
        }

        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
            text-transform: capitalize;
        }
        .status-badge.online { background-color: var(--success-green); color: #FFF; }
        .status-badge.loss { background-color: var(--danger-red); color: #FFF; }
        .status-badge.offline { background-color: var(--warning-orange); color: #FFF; }
        .status-badge.reported { background-color: var(--primary-blue); color: #FFF; }
        .status-badge.unreported { background-color: var(--text-light); color: #FFF; }
        .status-badge.admin { background-color: var(--telkom-red); color: #FFF; }
        .status-badge.helpdesk { background-color: var(--primary-blue); color: #FFF; }

        .pagination {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            padding: 15px 0;
            border-top: 1px solid var(--border-color);
            margin-top: var(--spacing-unit);
            font-size: 14px;
            color: var(--text-light);
        }

        .pagination span {
            margin-right: 15px;
        }

        .pagination button {
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            padding: 8px 12px;
            border-radius: var(--border-radius-sm);
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .pagination button:hover:not(:disabled) {
            background-color: #E2E8F0;
        }

        .pagination button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* Alert Styling */
        .alert {
            padding: 12px 16px;
            border-radius: var(--border-radius-sm);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background-color: #D4FADA;
            color: #047857;
            border: 1px solid #10B981;
        }

        .alert-error {
            background-color: #FED7D7;
            color: #C53030;
            border: 1px solid #F56565;
        }

        .alert-info {
            background-color: #DBEAFE;
            color: #1E40AF;
            border: 1px solid #3B82F6;
        }

        .alert-warning {
            background-color: #FEF3CD;
            color: #B45309;
            border: 1px solid #F59E0B;
        }

        /* Action Buttons in Tables */
        .action-buttons {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .action-buttons a,
        .action-buttons button {
            padding: 6px 10px;
            border-radius: var(--border-radius-sm);
            border: none;
            cursor: pointer;
            font-size: 12px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s ease;
        }

        .action-buttons .btn-view {
            background-color: var(--primary-blue);
            color: #FFF;
        }

        .action-buttons .btn-edit {
            background-color: var(--warning-orange);
            color: #FFF;
        }

        .action-buttons .btn-delete {
            background-color: var(--danger-red);
            color: #FFF;
        }

        .action-buttons a:hover,
        .action-buttons button:hover {
            opacity: 0.8;
            transform: translateY(-1px);
        }

        /* Utility classes */
        .flex { display: flex; }
        .flex-col { flex-direction: column; }
        .justify-between { justify-content: space-between; }
        .items-center { align-items: center; }
        .gap-3 { gap: 12px; } /* Added utility for gap */
        .grid { display: grid; }
        .grid-3-cols { grid-template-columns: repeat(3, 1fr); gap: var(--spacing-unit); }
        .grid-2-cols { grid-template-columns: repeat(2, 1fr); gap: var(--spacing-unit); }
        .text-center { text-align: center; }
        .mb-10 { margin-bottom: 10px; }
        .mb-20 { margin-bottom: var(--spacing-unit); }
        .mt-20 { margin-top: var(--spacing-unit); }
        .p-20 { padding: var(--spacing-unit); }
        .w-full { width: 100%; }
        .text-red { color: var(--danger-red); }
        .text-green { color: var(--success-green); }
        .text-orange { color: var(--warning-orange); }
        .text-dark { color: var(--text-dark); }
        .font-bold { font-weight: 700; }
        .text-2xl { font-size: 24px; }
        .text-3xl { font-size: 30px; }
        .text-4xl { font-size: 36px; }

        /* Responsive Design */
        @media (max-width: 992px) {
            body {
                flex-direction: column;
            }

            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
                box-shadow: var(--shadow-md);
                padding: 10px 0;
                overflow-y: visible;
            }

            .sidebar:hover {
                width: 100%;
            }

            .sidebar-logo-container {
                padding-bottom: 10px;
            }

            .sidebar-logo {
                font-size: 24px;
                text-align: left;
                padding-left: 20px;
                padding-bottom: 0;
                opacity: 1;
                height: auto;
            }
            .sidebar-logo-icon {
                display: none;
            }

            .sidebar-menu {
                padding: 0;
            }
            .sidebar-menu ul {
                display: flex;
                flex-wrap: wrap;
                justify-content: center;
                padding: 0 10px;
            }
            .sidebar-menu li {
                margin: 5px;
                flex: 1 1 150px;
                max-width: 180px;
            }

            .sidebar-menu li a {
                flex-direction: column;
                padding: 10px;
                font-size: 12px;
                text-align: center;
                height: auto;
            }
            .sidebar-menu li a i {
                margin-right: 0;
                margin-bottom: 5px;
                font-size: 20px;
            }
            .sidebar-menu li a span {
                opacity: 1;
                width: auto;
                transition: none;
            }

            .sidebar-menu li.active a {
                padding-left: 10px;
                border-left: none;
                border-bottom: 3px solid var(--telkom-red);
                border-radius: var(--border-radius-sm);
            }
            .sidebar-menu li.active a::before {
                display: none;
            }
            .sidebar:not(:hover) .sidebar-menu li.active a {
                box-shadow: none;
            }

            .sidebar-menu .logout {
                margin-top: 10px;
                padding-top: 10px;
                text-align: center;
            }
            .sidebar-menu .logout a {
                flex-direction: row;
                justify-content: center;
                font-size: 14px;
                padding: 10px 20px;
            }
            .sidebar-menu .logout a i {
                margin-right: 10px;
                margin-bottom: 0;
                font-size: 18px;
            }

            .main-content {
                padding: var(--spacing-unit);
            }

            .header {
                flex-direction: column;
                align-items: flex-start;
                margin-bottom: var(--spacing-unit);
            }
            .header-left {
                width: 100%;
                margin-bottom: 10px;
            }
            .header-right {
                width: 100%;
                justify-content: flex-end;
            }
            .data-table th, .data-table td {
                padding: 8px 10px;
                font-size: 12px;
            }
        }
    </style>
    @stack('styles') {{-- Untuk CSS tambahan per halaman --}}
</head>
<body>
    <div class="sidebar" id="sidebar">
        <div class="sidebar-logo-container">
            <div class="sidebar-logo">MonnetBot</div>
            <div class="sidebar-logo-icon"><i class="fas fa-robot"></i></div>
        </div>

        <div class="sidebar-menu">
            <ul>
                <li class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <a href="{{ route('dashboard') }}">
                        <i class="fas fa-home"></i> 
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="{{ request()->routeIs('monet.index') ? 'active' : '' }}">
                    <a href="{{ route('monet.index') }}">
                        <i class="fas fa-database"></i> 
                        <span>Data Monnet</span>
                    </a>
                </li>
                <li class="{{ request()->routeIs('laporan_los.index') ? 'active' : '' }}">
                    <a href="{{ route('laporan_los.index') }}">
                        <i class="fas fa-chart-line"></i> 
                        <span>Laporan LOS</span>
                    </a>
                </li>
                
                @if(auth()->user()->isAdmin())
                    <li class="{{ request()->routeIs('users.*') ? 'active' : '' }}">
                        <a href="{{ route('users.index') }}">
                            <i class="fas fa-users"></i> 
                            <span>Manajemen User</span>
                        </a>
                    </li>
                @endif
                
                @if(auth()->user()->isAdmin() || auth()->user()->isHelpdesk())
                    <li class="{{ request()->routeIs('telegram_users.*') ? 'active' : '' }}">
                        <a href="{{ route('telegram_users.index') }}">
                            <i class="fab fa-telegram-plane"></i> 
                            <span>Username Telegram</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('area_telegram_mapping.*') ? 'active' : '' }}">
                        <a href="{{ route('area_telegram_mapping.index') }}">
                            <i class="fas fa-map-marked-alt"></i> 
                            <span>Mapping Area TL</span>
                        </a>
                    </li>
                @endif
                
                @if(auth()->user()->isAdmin())
                    <li class="{{ request()->routeIs('pengaturan_bot') ? 'active' : '' }}">
                        <a href="{{ route('pengaturan_bot') }}">
                            <i class="fas fa-cog"></i> 
                            <span>Pengaturan Bot</span>
                        </a>
                    </li>
                    <li class="{{ request()->routeIs('log_aktivitas') ? 'active' : '' }}">
                        <a href="{{ route('log_aktivitas') }}">
                            <i class="fas fa-clipboard-list"></i> 
                            <span>Log Aktivitas</span>
                        </a>
                    </li>
                @endif
                
                <li class="logout">
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <a href="#" onclick="this.closest('form').submit(); return false;">
                            <i class="fas fa-power-off"></i> 
                            <span>Logout</span>
                        </a>
                    </form>
                </li>
            </ul>
        </div>
    </div>

    <div class="main-content">
        <div class="header">
            <div class="header-left">
                <h1 id="page-title">@yield('page_title', 'MonnetBot Admin Dashboard')</h1>
                <p id="page-datetime"></p>
            </div>
            <div class="header-right">
                <div class="user-info">
                    <div class="user-avatar">{{ auth()->user()->name[0] ?? 'A' }}</div>
                    <span>Halo, {{ auth()->user()->name ?? 'Admin' }} ({{ ucfirst(auth()->user()->role ?? 'User') }})!</span>
                </div>
            </div>
        </div>

        <div id="page-content">
            @yield('content')
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Update DateTime
            const updateDateTime = () => {
                const dtElement = document.getElementById('page-datetime');
                if (dtElement) {
                    const now = new Date();
                    const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit', hour12: false };
                    dtElement.innerText = now.toLocaleDateString('id-ID', options) + ', ' + now.toLocaleTimeString('id-ID') + ' WIB';
                }
            };

            updateDateTime();
            setInterval(updateDateTime, 60000);
        });
    </script>
    @stack('scripts') {{-- Untuk JavaScript tambahan per halaman --}}
</body>
</html>