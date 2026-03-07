<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Panel') - Quản lý Khóa học</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Flasher Toastr CSS -->
    <link rel="stylesheet" href="{{ asset('vendor/flasher/toastr.min.css') }}">
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            /* Black & White & Blue Color Palette */
            --sidebar-width: 260px;
            --primary-color: #0ea5e9;
            --primary-hover: #0ea5e9;
            --primary-light: #38bdf8;
            --secondary-color: #1e293b;
            --accent-cyan: #06b6d4;
            --accent-emerald: #10b981;
            --accent-rose: #f43f5e;
            --accent-yellow: #f59e0b;
            
            /* Text Colors */
            --text-dark: #0f172a;
            --text-muted: #64748b;
            
            /* Shadows */
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1);
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #f1f5f9;
        }

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: var(--sidebar-width);
            background: #1e293b;
            color: white;
            overflow-y: auto;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.15);
            z-index: 1000;
        }

        .sidebar-brand {
            padding: 1.5rem;
            font-size: 1.3rem;
            font-weight: 700;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .sidebar-brand-icon {
            width: 36px;
            height: 36px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .sidebar-menu {
            padding: 1rem 0;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 0.85rem 1.5rem;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.25s ease;
            border-left: 3px solid transparent;
            font-weight: 500;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: rgba(14, 165, 233, 0.25);
            color: #38bdf8;
            border-left-color: #0ea5e9;
        }

        .sidebar-menu a.active {
            background: rgba(255,255,255,0.2);
            font-weight: 600;
        }

        .sidebar-menu i {
            width: 25px;
            margin-right: 12px;
            text-align: center;
        }

        .main-content {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
        }

        .topbar {
            background: white;
            padding: 1rem 2rem;
            box-shadow: var(--shadow-sm);
            margin-bottom: 2rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .content-wrapper {
            padding: 0 2rem 2rem;
        }

        .card {
            border: none;
            border-radius: 16px;
            box-shadow: var(--shadow-md);
            margin-bottom: 2rem;
            overflow: hidden;
        }

        .card-header {
            background: white;
            border-bottom: 1px solid #e2e8f0;
            padding: 1.25rem 1.5rem;
            font-weight: 600;
            font-size: 1rem;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            border-radius: 10px;
            padding: 0.5rem 1.25rem;
            font-weight: 500;
            transition: all 0.25s ease;
        }

        .btn-primary:hover {
            background-color: var(--primary-hover);
            border-color: var(--primary-hover);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.3);
        }

        .btn-outline-primary {
            border-color: var(--primary-color);
            color: var(--primary-color);
            border-radius: 10px;
        }

        .btn-outline-primary:hover {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .alert {
            border-radius: 12px;
            border: none;
        }

        .alert-danger {
            background: linear-gradient(135deg, rgba(244, 63, 94, 0.1) 0%, rgba(244, 63, 94, 0.05) 100%);
            color: #9f1239;
            border-left: 4px solid var(--accent-rose);
        }

        .table-hover tbody tr:hover {
            background-color: rgba(2, 132, 199, 0.04);
        }

        .badge {
            padding: 0.4rem 0.75rem;
            font-weight: 500;
            border-radius: 8px;
        }

        /* Badge colors - clear visibility */
        .badge.bg-success {
            background: #10b981 !important;
            color: white !important;
        }

        .badge.bg-primary {
            background: #0ea5e9 !important;
            color: white !important;
        }

        .badge.bg-warning {
            background: #f59e0b !important;
            color: #1e293b !important;
        }

        .badge.bg-danger {
            background: #ef4444 !important;
            color: white !important;
        }

        .badge.bg-info {
            background: #0ea5e9 !important;
            color: white !important;
        }

        .badge.bg-secondary {
            background: #64748b !important;
            color: white !important;
        }

        .stat-card {
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: var(--shadow-md);
            transition: all 0.3s ease;
        }

        /* Mobile: 2 columns grid - save space */
        @media (max-width: 576px) {
            .stat-card {
                min-width: unset;
                flex: unset;
                padding: 0.75rem;
                border-radius: 12px;
            }

            .stat-card .text-xs {
                font-size: 0.6rem;
                margin-bottom: 0.25rem;
            }

            .stat-card .h4, .stat-card .h5 {
                font-size: 1rem;
                margin-bottom: 0;
            }

            .stat-card .text-white,
            .stat-card [style*="font-size: 2rem"] {
                font-size: 1.25rem !important;
                opacity: 0.4;
                margin: 0;
            }

            .stat-card .d-flex {
                gap: 0.5rem;
            }

            /* Grid 2 columns */
            .row:not(.table-row):not(.no-g) {
                display: grid !important;
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 0.5rem;
                overflow-x: unset;
            }

            .row > [class*="col-"] {
                padding-right: 0;
                padding-left: 0;
            }

            .mb-4, .mb-3 {
                margin-bottom: 0.5rem !important;
            }

            .card {
                margin-bottom: 0.75rem;
                border-radius: 12px;
            }

            .card-body {
                padding: 0.75rem;
            }

            .card-header {
                padding: 0.75rem 1rem;
                font-size: 0.9rem;
            }

            /* Compact table */
            .table {
                font-size: 0.8rem;
            }

            .table th, .table td {
                padding: 0.5rem 0.25rem;
            }

            .btn {
                padding: 0.35rem 0.75rem;
                font-size: 0.8rem;
            }

            .badge {
                padding: 0.25rem 0.5rem;
                font-size: 0.7rem;
            }

            /* Smaller topbar */
            .topbar {
                padding: 0.75rem 1rem;
                margin-bottom: 1rem;
            }

            .topbar h4 {
                font-size: 1rem;
            }

            .content-wrapper {
                padding: 0 0.75rem 0.75rem;
            }
        }

        /* Tablet: 2 columns */
        @media (min-width: 577px) and (max-width: 768px) {
            .row:not(.table-row):not(.no-g) {
                display: grid !important;
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 0.75rem;
            }
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }

        .stat-card.primary {
            background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
            color: white;
        }

        .stat-card.success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }

        .stat-card.warning {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
        }

        .stat-card.info {
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            color: white;
        }

        /* Stat card text colors */
        .stat-card .text-white-50 {
            color: rgba(255, 255, 255, 0.8) !important;
        }

        .stat-card .text-white {
            color: #ffffff !important;
        }

        /* Form controls */
        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15);
        }

        /* Pagination */
        .page-link {
            color: var(--primary-color);
            border-radius: 8px;
            margin: 0 3px;
        }

        .page-link:hover {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }

        .page-item.active .page-link {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        /* Modal */
        .modal-content {
            border-radius: 16px;
            border: none;
        }

        .modal-header {
            border-bottom: 1px solid #e2e8f0;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }

            .sidebar.show {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .topbar {
                padding: 1rem;
            }

            .content-wrapper {
                padding: 0 1rem 1rem;
            }

            .topbar h4 {
                font-size: 1.1rem;
            }
        }

        /* Mobile sidebar overlay */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
        }

        @media (max-width: 768px) {
            .sidebar-overlay.show {
                display: block;
            }
        }
    </style>

    <!-- Text color overrides -->
    <style>
        .text-primary {
            color: var(--primary-color) !important;
        }
        .text-info {
            color: var(--accent-cyan) !important;
        }
        .text-success {
            color: var(--accent-emerald) !important;
        }
        .text-warning {
            color: var(--accent-yellow) !important;
        }
        .text-danger {
            color: var(--accent-rose) !important;
        }

        .text-muted {
            color: #64748b !important;
        }

        /* Override for white text on gradient backgrounds */
        .text-white-50 {
            color: rgba(255, 255, 255, 0.75) !important;
        }
    </style>

    @stack('styles')
</head>
<body>
    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="sidebar-brand-icon">
                <i class="fas fa-graduation-cap"></i>
            </div>
            <span>Admin Panel</span>
        </div>
        <div class="sidebar-menu">
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="{{ route('admin.courses.index') }}" class="{{ request()->routeIs('admin.courses.*') ? 'active' : '' }}">
                <i class="fas fa-book"></i> Quản lý Khóa học
            </a>
            <a href="{{ route('admin.orders.index') }}" class="{{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
                <i class="fas fa-shopping-cart"></i> Quản lý Đơn hàng
            </a>
            <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                <i class="fas fa-users"></i> Quản lý Người dùng
            </a>
            <a href="{{ route('admin.enrollments.index') }}" class="{{ request()->routeIs('admin.enrollments.*') ? 'active' : '' }}">
                <i class="fas fa-user-graduate"></i> Quản lý Ghi danh
            </a>
            <a href="{{ route('admin.statistics.index') }}" class="{{ request()->routeIs('admin.statistics.*') ? 'active' : '' }}">
                <i class="fas fa-chart-bar"></i> Thống kê
            </a>
            <hr style="border-color: rgba(255,255,255,0.2);">
            <a href="/">
                <i class="fas fa-home"></i> Về trang chủ
            </a>
            <a href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                <i class="fas fa-sign-out-alt"></i> Đăng xuất
            </a>
            <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                @csrf
            </form>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Topbar -->
        <div class="topbar d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center">
                <!-- Mobile Menu Toggle -->
                <button class="btn me-3 d-lg-none" onclick="toggleSidebar()" style="font-size: 1.2rem;">
                    <i class="fas fa-bars"></i>
                </button>
                <h4 class="mb-0">@yield('page-title', 'Dashboard')</h4>
            </div>
            <div class="d-flex align-items-center">
                <!-- Avatar Section -->
                <div class="dropdown">
                    <button class="btn d-flex align-items-center" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        @if(auth()->user()->avatar)
                            <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}"
                                 class="rounded-circle me-2" width="36" height="36" style="object-fit: cover;">
                        @else
                            <div class="rounded-circle d-flex align-items-center justify-content-center text-white me-2"
                                 style="width: 36px; height: 36px; background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%); font-size: 0.9rem;">
                                {{ auth()->user()->avatar_initials }}
                            </div>
                        @endif
                        <span class="me-2">{{ auth()->user()->name }}</span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('profile.show') }}">
                            <i class="fas fa-user me-2"></i>Thông tin cá nhân
                        </a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item text-danger" href="#" onclick="event.preventDefault(); document.getElementById('logout-form-topbar').submit();">
                                <i class="fas fa-sign-out-alt me-2"></i>Đăng xuất
                            </a>
                        </li>
                    </ul>
                    <form id="logout-form-topbar" action="{{ route('logout') }}" method="POST" style="display: none;">
                        @csrf
                    </form>
                </div>
            </div>
        </div>

        <!-- Content -->
        <div class="content-wrapper">
            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Có lỗi xảy ra:</strong>
                    <ul class="mb-0 mt-2">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <!-- Main Content -->
            @yield('content')
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Flasher Toastr JS -->
    <script src="{{ asset('vendor/flasher/flasher.min.js') }}"></script>
    <script src="{{ asset('vendor/flasher/toastr.min.js') }}"></script>

    <!-- Render Flasher notifications -->
    @flasher_render

    <!-- Include SweetAlert -->
    @include('sweetalert::alert')

    <script>
        // Toggle sidebar on mobile
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            sidebar.classList.toggle('show');
            if (overlay) {
                overlay.classList.toggle('show');
            }
        }

        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('img[src*="/storage/thumbnails/"]').forEach(function (img) {
                img.addEventListener('error', function () {
                    this.style.display = 'none';
                    var fallback = document.createElement('div');
                    fallback.innerHTML = '<i class="fas fa-image fa-2x text-muted"></i>';
                    fallback.style.cssText = 'display:inline-flex;align-items:center;justify-content:center;width:60px;height:40px;';
                    if (this.parentElement) {
                        this.parentElement.insertBefore(fallback, this.nextSibling);
                    }
                });
            });
        });
    </script>

    @stack('scripts')
</body>
</html>
