<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'DevStark - Học Lập Trình Để Đi Làm')</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Toastr CSS from CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">

    <!-- Custom Toastr styles -->
    <style>
        /* Force bottom right positioning for toastr */
        #toast-container {
            position: fixed !important;
            bottom: 20px !important;
            right: 12px !important;
            top: auto !important;
            left: auto !important;
            z-index: 9999 !important;
            width: 300px !important;
        }

        #toast-container.toast-bottom-right {
            bottom: 20px !important;
            right: 12px !important;
            top: auto !important;
            left: auto !important;
        }

        #toast-container.toast-top-right {
            bottom: 20px !important;
            right: 12px !important;
            top: auto !important;
            left: auto !important;
        }

        .toast-top-right {
            top: auto !important;
            bottom: 20px !important;
            right: 12px !important;
        }

        .toast-bottom-right {
            bottom: 20px !important;
            right: 12px !important;
            top: auto !important;
        }

        #toast-container > .toast-bottom-right {
            bottom: 20px !important;
            right: 12px !important;
            top: auto !important;
        }

        .toast-title {
            font-weight: bold;
        }

        .toast-message {
            word-wrap: break-word;
        }

        .toast {
            background-color: #030303;
            pointer-events: auto;
            position: relative !important;
            margin-bottom: 10px !important;
        }

        .toast-success {
            background-color: #51A351;
        }

        .toast-error {
            background-color: #BD362F;
        }

        .toast-info {
            background-color: #2F96B4;
        }

        .toast-warning {
            background-color: #F89406;
        }
    </style>

    <style>
        :root {
            /* Black & White & Blue Palette */
            --primary-color: #0284c7;
                --primary-hover: #0369a1;
            --primary-light: #38bdf8;
            --primary-dark: #0ea5e9;
            
            /* Secondary Colors - Black & White */
            --secondary-color: #1e293b;
            --secondary-hover: #0f172a;
            
            /* Accent Colors */
            --accent-cyan: #06b6d4;
            --accent-emerald: #10b981;
            --accent-rose: #f43f5e;
            --accent-violet: #8b5cf6;
            
            /* Gradients - Ocean Blue Theme */
            --gradient-primary: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
            --gradient-success: linear-gradient(135deg, #0ea5e9 0%, #06b6d4 100%);
            --gradient-warm: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
            --gradient-cool: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            
            /* Text Colors */
            --text-dark: #0f172a;
            --text-dark-2: #1e293b;
            --text-muted: #64748b;
            --text-light: #94a3b8;
            --text-white: #ffffff;
            
            /* Background Colors */
            --bg-light: #f8fafc;
            --bg-white: #ffffff;
            --bg-card: #ffffff;
            
            /* Shadows */
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
            --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
            --shadow-card: 0 4px 20px rgba(2, 132, 199, 0.08);
            --shadow-card-hover: 0 20px 40px rgba(2, 132, 199, 0.15);
            
            /* Border Radius */
            --radius-sm: 6px;
            --radius-md: 10px;
            --radius-lg: 16px;
            --radius-xl: 24px;
            --radius-full: 9999px;
            
            /* Layout */
            --sidebar-width: 260px;
            --header-height: 70px;
            
            /* Transitions */
            --transition-fast: 0.15s ease;
            --transition-base: 0.25s ease;
            --transition-slow: 0.4s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            line-height: 1.6;
            color: var(--text-dark);
            font-size: 15px;
            background-color: var(--bg-light);
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        /* ===== HEADER ===== */
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            padding: 0 1.5rem;
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1030;
            height: var(--header-height);
            transition: all var(--transition-base);
        }

        .navbar.scrolled {
            box-shadow: var(--shadow-md);
        }

        .navbar-brand {
            font-weight: 800;
            font-size: 1.5rem;
            color: var(--text-dark) !important;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
        }

        .navbar-brand .logo-icon {
            width: 38px;
            height: 38px;
            background: var(--gradient-primary);
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 1.1rem;
            box-shadow: 0 4px 12px rgba(14, 165, 233, 0.3);
        }

        .navbar-brand .logo-text {
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Search Bar */
        .search-container {
            flex: 1;
            max-width: 480px;
            margin: 0 2rem;
        }

        .search-form {
            position: relative;
        }

        .search-input {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 2.75rem;
            border: 2px solid transparent;
            border-radius: var(--radius-full);
            font-size: 0.9rem;
            transition: all var(--transition-base);
            background: var(--bg-light);
            color: var(--text-dark);
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary-color);
            background: white;
            box-shadow: 0 0 0 4px rgba(2, 132, 199, 0.1);
        }

        .search-input::placeholder {
            color: var(--text-light);
        }

        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-light);
            font-size: 0.9rem;
        }

        .search-btn {
            position: absolute;
            right: 4px;
            top: 4px;
            bottom: 4px;
            background: var(--primary-color);
            border: none;
            border-radius: var(--radius-full);
            width: 34px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            transition: all var(--transition-base);
        }

        .search-btn:hover {
            background: var(--primary-hover);
            transform: scale(1.05);
        }

        /* Buttons */
        .btn-primary-custom {
            background: var(--primary-color);
            border: none;
            border-radius: var(--radius-full);
            padding: 0.5rem 1rem;
            font-weight: 600;
            color: white;
            transition: all var(--transition-base);
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            white-space: nowrap;
        }

        .btn-primary-custom:hover {
            background: var(--primary-hover);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(14, 165, 233, 0.3);
        }

        .btn-outline-custom {
            border: 2px solid var(--primary-color);
            color: var(--primary-color);
            background: transparent;
            border-radius: var(--radius-full);
            padding: 0.4rem 0.8rem;
            font-weight: 600;
            transition: all var(--transition-base);
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            white-space: nowrap;
        }

        .btn-outline-custom:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(2, 132, 199, 0.2);
        }

        /* User Dropdown */
        .user-dropdown {
            position: relative;
        }

        /* Guest Dropdown */
        .guest-dropdown {
            position: relative;
        }

        .guest-dropdown-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 42px;
            height: 42px;
            border: 2px solid var(--primary-color);
            border-radius: 50%;
            background: var(--primary-color);
            color: white;
            cursor: pointer;
            transition: all var(--transition-base);
            font-size: 1.3rem;
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.3);
        }

        .guest-dropdown-btn:hover {
            background: var(--primary-hover);
            border-color: var(--primary-hover);
            transform: scale(1.05);
            box-shadow: 0 6px 16px rgba(2, 132, 199, 0.4);
        }

        .guest-dropdown-menu {
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            min-width: 160px;
            background: white;
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-lg);
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all var(--transition-base);
            z-index: 1050;
            overflow: hidden;
        }

        .guest-dropdown-menu.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .guest-dropdown-menu .dropdown-item-custom {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            color: var(--text-dark);
            text-decoration: none;
            transition: all var(--transition-base);
            font-size: 0.9rem;
        }

        .guest-dropdown-menu .dropdown-item-custom:hover {
            background: var(--primary-bg);
            color: var(--primary-color);
        }

        .guest-dropdown-menu .dropdown-item-custom i {
            width: 16px;
            text-align: center;
        }

        .user-dropdown-btn {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.4rem 1rem 0.4rem 0.4rem;
            border: 2px solid var(--bg-light);
            border-radius: var(--radius-full);
            background: white;
            cursor: pointer;
            transition: all var(--transition-base);
        }

        .user-dropdown-btn:hover {
            border-color: var(--primary-color);
            box-shadow: var(--shadow-md);
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.85rem;
            overflow: hidden;
        }

        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .user-name {
            font-weight: 500;
            color: var(--text-dark);
            font-size: 0.9rem;
        }

        .user-dropdown-menu {
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            background: white;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-xl);
            min-width: 220px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all var(--transition-base);
            z-index: 1050;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .user-dropdown:hover .user-dropdown-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .dropdown-header-info {
            padding: 1rem;
            border-bottom: 1px solid var(--bg-light);
        }

        .dropdown-header-info .name {
            font-weight: 600;
            color: var(--text-dark);
        }

        .dropdown-header-info .email {
            font-size: 0.8rem;
            color: var(--text-muted);
        }

        .dropdown-item-custom {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            color: var(--text-dark-2);
            text-decoration: none;
            transition: all var(--transition-fast);
            border: none;
            background: none;
            width: 100%;
            text-align: left;
            cursor: pointer;
            font-size: 0.9rem;
        }

        .dropdown-item-custom:hover {
            background: var(--bg-light);
            color: var(--primary-color);
        }

        .dropdown-item-custom i {
            width: 18px;
            color: var(--text-muted);
        }

        .dropdown-item-custom:hover i {
            color: var(--primary-color);
        }

        .dropdown-divider-custom {
            height: 1px;
            background: var(--bg-light);
            margin: 0.5rem 0;
        }

        /* ===== SIDEBAR ===== */
        .sidebar {
            position: fixed;
            top: var(--header-height);
            left: 0;
            width: var(--sidebar-width);
            height: calc(100vh - var(--header-height));
            background: white;
            border-right: 1px solid rgba(0, 0, 0, 0.05);
            z-index: 1020;
            overflow-y: auto;
            padding: 1.5rem 0;
            transition: all var(--transition-base);
        }

        .sidebar-menu {
            list-style: none;
            padding: 0 0.75rem;
            margin: 0;
        }

        .sidebar-menu li {
            margin-bottom: 0.25rem;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.85rem 1rem;
            color: var(--text-dark-2);
            text-decoration: none;
            transition: all var(--transition-base);
            font-size: 0.9rem;
            font-weight: 500;
            border-radius: var(--radius-md);
            position: relative;
            overflow: hidden;
        }

        .sidebar-menu a::before {
            content: '';
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 0;
            height: 0;
            background: var(--primary-color);
            border-radius: 0 var(--radius-sm) var(--radius-sm) 0;
            transition: all var(--transition-base);
            opacity: 0;
        }

        .sidebar-menu a:hover {
            background: rgba(2, 132, 199, 0.08);
            color: var(--primary-color);
        }

        .sidebar-menu a:hover::before {
            width: 4px;
            height: 60%;
            opacity: 1;
        }

        .sidebar-menu a.active {
            background: rgba(2, 132, 199, 0.12);
            color: var(--primary-color);
            font-weight: 600;
        }

        .sidebar-menu a.active::before {
            width: 4px;
            height: 60%;
            opacity: 1;
        }

        .sidebar-menu i {
            width: 20px;
            font-size: 1rem;
            text-align: center;
        }

        /* ===== MAIN CONTENT ===== */
        .main-content {
            margin-left: var(--sidebar-width);
            margin-top: var(--header-height);
            min-height: calc(100vh - var(--header-height));
            padding: 2rem;
            background: var(--bg-light);
        }

        /* ===== HERO SECTION ===== */
        .hero-section {
            min-height: 45vh;
            position: relative;
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .hero-slide {
            min-height: 45vh;
            display: flex;
            align-items: center;
            position: relative;
            border-radius: var(--radius-xl);
            overflow: hidden;
            padding: 2rem 0;
        }

        .hero-slide.slide-1 {
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        }

        .hero-slide.slide-2 {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        }

        .hero-slide.slide-3 {
            background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
        }

        .hero-slide::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.08'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
            opacity: 0.5;
        }

        .hero-content {
            position: relative;
            z-index: 2;
            padding-left: 2rem;
        }

        .hero-content h1 {
            font-size: 2.5rem;
            font-weight: 800;
            color: white;
            margin-bottom: 1rem;
            line-height: 1.2;
            text-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .hero-content p {
            font-size: 1.1rem;
            color: rgba(255, 255, 255, 0.95);
            margin-bottom: 1.5rem;
            line-height: 1.6;
            max-width: 90%;
        }

        .hero-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .hero-buttons .btn {
            font-size: 0.95rem;
            padding: 0.85rem 1.75rem;
            border-radius: var(--radius-full);
            font-weight: 600;
            transition: all var(--transition-base);
            border: 2px solid transparent;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .hero-buttons .btn-light {
            background: rgba(255, 255, 255, 0.95);
            color: #333;
            border-color: rgba(255, 255, 255, 0.95);
        }

        .hero-buttons .btn-light:hover {
            background: white;
            color: #333;
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        .hero-buttons .btn-outline-light {
            background: transparent;
            color: white;
            border-color: rgba(255, 255, 255, 0.6);
        }

        .hero-buttons .btn-outline-light:hover {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            border-color: white;
            transform: translateY(-3px);
        }

        .hero-image {
            position: relative;
            z-index: 2;
            text-align: right;
            padding: 1rem;
        }

        .hero-image img {
            max-width: 100%;
            height: auto;
            border-radius: var(--radius-xl);
            box-shadow: 0 25px 50px rgba(0,0,0,0.2);
            max-height: 280px;
            object-fit: cover;
        }

        /* ===== COURSE CARDS ===== */
        .course-card {
            background: white;
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-card);
            transition: all var(--transition-slow);
            border: 1px solid rgba(0, 0, 0, 0.04);
            height: 100%;
            display: flex;
            flex-direction: column;
            position: relative;
        }

        .course-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-primary);
            opacity: 0;
            transition: opacity var(--transition-base);
        }

        .course-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-card-hover);
        }

        .course-card:hover::before {
            opacity: 1;
        }

        .course-card .card-image {
            position: relative;
            height: 170px;
            overflow: hidden;
            background: linear-gradient(135deg, #e0f2fe 0%, #bae6fd 100%);
        }

        .course-card .card-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform var(--transition-slow);
        }

        .course-card:hover .card-image img {
            transform: scale(1.08);
        }

        .course-card .card-badge {
            position: absolute;
            top: 12px;
            left: 12px;
            background: var(--secondary-color);
            color: white;
            padding: 4px 12px;
            border-radius: var(--radius-full);
            font-size: 0.75rem;
            font-weight: 600;
            z-index: 1;
            box-shadow: 0 2px 8px rgba(245, 158, 11, 0.4);
        }

        .course-card .card-body {
            padding: 1.25rem;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .course-card .card-title {
            font-size: 1.05rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .course-card .card-instructor {
            color: var(--text-muted);
            font-size: 0.85rem;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }

        .course-card .card-meta {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 0.75rem;
            font-size: 0.8rem;
            color: var(--text-muted);
        }

        .course-card .card-meta span {
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .course-card .card-price {
            margin-top: auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 0.75rem;
            border-top: 1px solid var(--bg-light);
        }

        .course-card .price-current {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--primary-color);
        }

        .course-card .price-free {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--accent-emerald);
        }

        .course-card .price-original {
            text-decoration: line-through;
            color: var(--text-light);
            font-size: 0.9rem;
        }

        /* ===== SECTION STYLES ===== */
        .section-title {
            font-size: 1.75rem;
            font-weight: 800;
            margin-bottom: 1.5rem;
            color: var(--text-dark);
            position: relative;
            display: inline-block;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -6px;
            left: 0;
            width: 60px;
            height: 4px;
            background: var(--gradient-primary);
            border-radius: 2px;
        }

        /* ===== CAROUSEL CONTROLS ===== */
        .carousel-control-prev,
        .carousel-control-next {
            width: 50px;
            height: 50px;
            background: white;
            border-radius: 50%;
            top: 50%;
            transform: translateY(-50%);
            opacity: 0;
            box-shadow: var(--shadow-lg);
            transition: all var(--transition-base);
            align-items: center;
            justify-content: center;
        }

        .carousel:hover .carousel-control-prev,
        .carousel:hover .carousel-control-next {
            opacity: 1;
        }

        .carousel-control-prev:hover,
        .carousel-control-next:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-50%) scale(1.1);
        }

        .carousel-control-prev {
            left: -20px;
        }

        .carousel-control-next {
            right: -20px;
        }

        .carousel-indicators [data-bs-target] {
            background-color: rgba(255, 255, 255, 0.6);
            border: 2px solid white;
            border-radius: 50%;
            width: 10px;
            height: 10px;
            margin: 0 4px;
            transition: all var(--transition-base);
        }

        .carousel-indicators [data-bs-target].active {
            background-color: white;
            transform: scale(1.2);
        }

        /* ===== FOOTER ===== */
        .footer {
            background: white;
            color: var(--text-dark);
            padding: 1.5rem 0 1rem;
            margin-top: 4rem;
            margin-left: 0;
            width: 100%;
            position: relative;
            z-index: 50;
            border-top: 1px solid rgba(0, 0, 0, 0.05);
        }

        .footer-horizontal {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .footer-left {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .footer-brand {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0;
        }

        .footer-logo {
            width: 36px;
            height: 36px;
            background: var(--gradient-primary);
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 1rem;
        }

        .footer-links {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            flex-wrap: wrap;
        }

        .footer-links a {
            color: var(--text-muted);
            text-decoration: none;
            font-size: 0.9rem;
            transition: all var(--transition-fast);
        }

        .footer-links a:hover {
            color: var(--primary-color);
        }

        .footer-social {
            display: flex;
            gap: 0.75rem;
        }

        .footer-social a {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--bg-light);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-muted);
            transition: all var(--transition-base);
        }

        .footer-social a:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }

        .footer hr {
            border-color: var(--bg-light);
            margin: 1rem 0;
        }

        .footer-copyright {
            text-align: center;
            color: var(--text-muted);
            font-size: 0.85rem;
        }

        /* Footer Responsive */
        @media (max-width: 991px) {
            .footer-horizontal {
                flex-direction: column;
                text-align: center;
            }

            .footer-left {
                flex-direction: column;
            }

            .footer-links {
                justify-content: center;
                gap: 1rem;
            }
        }

        @media (max-width: 576px) {
            .footer-links {
                gap: 0.75rem;
                font-size: 0.85rem;
            }

            .footer-social a {
                width: 32px;
                height: 32px;
            }
        }

        /* ===== ALERTS ===== */
        .alert-custom {
            border: none;
            border-radius: var(--radius-lg);
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            font-size: 0.95rem;
            box-shadow: var(--shadow-sm);
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
        }

        .alert-custom.alert-success {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(6, 182, 212, 0.05) 100%);
            color: #065f46;
            border-left: 4px solid var(--accent-emerald);
        }

        .alert-custom.alert-danger {
            background: linear-gradient(135deg, rgba(244, 63, 94, 0.1) 0%, rgba(244, 63, 94, 0.05) 100%);
            color: #9f1239;
            border-left: 4px solid var(--accent-rose);
        }

        .alert-custom.alert-warning {
            background: linear-gradient(135deg, rgba(245, 158, 11, 0.1) 0%, rgba(245, 158, 11, 0.05) 100%);
            color: #92400e;
            border-left: 4px solid var(--secondary-color);
        }

        .alert-custom.alert-info {
            background: linear-gradient(135deg, rgba(6, 182, 212, 0.1) 0%, rgba(6, 182, 212, 0.05) 100%);
            color: #0e7490;
            border-left: 4px solid var(--accent-cyan);
        }

        /* ===== ANIMATIONS ===== */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInLeft {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes fadeInRight {
            from {
                opacity: 0;
                transform: translateX(30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes scaleIn {
            from {
                opacity: 0;
                transform: scale(0.9);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .animate-fade-in {
            animation: fadeInUp 0.6s ease-out forwards;
        }

        .animate-fade-in-left {
            animation: fadeInLeft 0.6s ease-out forwards;
        }

        .animate-fade-in-right {
            animation: fadeInRight 0.6s ease-out forwards;
        }

        .animate-scale-in {
            animation: scaleIn 0.5s ease-out forwards;
        }

        /* Staggered animation delays */
        .delay-1 { animation-delay: 0.1s; }
        .delay-2 { animation-delay: 0.2s; }
        .delay-3 { animation-delay: 0.3s; }
        .delay-4 { animation-delay: 0.4s; }
        .delay-5 { animation-delay: 0.5s; }
        .delay-6 { animation-delay: 0.6s; }

        /* ===== MOBILE MENU ===== */
        .mobile-menu-toggle {
            display: none;
            width: 40px;
            height: 40px;
            border: none;
            background: var(--bg-light);
            border-radius: var(--radius-md);
            color: var(--text-dark);
            font-size: 1.2rem;
            cursor: pointer;
            transition: all var(--transition-base);
        }

        .mobile-menu-toggle:hover {
            background: var(--primary-color);
            color: white;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 991px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform var(--transition-base);
                z-index: 1050;
            }

            .sidebar.show {
                transform: translateX(0);
            }

            .sidebar-overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0, 0, 0, 0.5);
                z-index: 1040;
            }

            .sidebar-overlay.show {
                display: block;
            }

            .main-content {
                margin-left: 0;
            }

            .mobile-menu-toggle {
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .search-container {
                display: none;
            }

            /* Mobile search toggle */
            .mobile-search-toggle {
                display: flex !important;
            }

            .hero-section,
            .hero-slide {
                min-height: auto;
                padding: 2rem 0;
            }

            .hero-content h1 {
                font-size: 1.8rem;
            }

            .hero-content p {
                font-size: 1rem;
            }

            .hero-image {
                display: none;
            }

            .hero-content {
                text-align: center;
                padding: 1rem;
            }

            .hero-buttons {
                justify-content: center;
            }

            /* Hide desktop navbar buttons on mobile, show mobile versions */
            .navbar-actions-mobile {
                display: flex !important;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 1rem;
            }

            .section-title {
                font-size: 1.4rem;
            }

            .course-card .card-image {
                height: 150px;
            }

            .user-name {
                display: none;
            }

            /* Mobile auth buttons */
            .btn-outline-custom, .btn-primary-custom {
                padding: 0.5rem 0.8rem;
                font-size: 0.8rem;
                white-space: nowrap;
            }

            .navbar .d-flex.gap-2 {
                gap: 0.5rem !important;
            }

            /* Course grid - 1 column on mobile */
            .row-cols-md-2 > * {
                flex: 0 0 auto;
                width: 100%;
            }

            .row-cols-lg-3 > * {
                flex: 0 0 auto;
                width: 100%;
            }

            /* Footer adjustments */
            .footer {
                padding: 1.5rem 0 1rem;
            }

            /* Guest dropdown mobile */
            .guest-dropdown-menu {
                min-width: 140px;
                right: -5px;
            }

            .guest-dropdown-menu .dropdown-item-custom {
                padding: 0.65rem 0.85rem;
                font-size: 0.85rem;
            }
        }

        @media (max-width: 576px) {
            :root {
                --header-height: 60px;
            }

            /* Navbar adjustments for very small screens */
            .navbar {
                padding: 0 0.75rem;
            }

            .navbar-brand {
                font-size: 1.2rem;
            }

            .navbar-brand .logo-icon {
                width: 32px;
                height: 32px;
                font-size: 0.9rem;
            }

            .mobile-menu-toggle {
                width: 36px;
                height: 36px;
            }

            .mobile-search-toggle {
                width: 36px;
                height: 36px;
            }

            .guest-dropdown-btn {
                width: 36px;
                height: 36px;
                font-size: 1.1rem;
            }

            .guest-dropdown-menu {
                right: -10px;
                min-width: 130px;
            }

            /* Hero section mobile */
            .hero-section {
                padding: 1.5rem 0;
            }

            .hero-content h1 {
                font-size: 1.5rem;
            }

            .hero-content p {
                font-size: 0.9rem;
            }

            .hero-buttons .btn {
                padding: 0.6rem 1rem;
                font-size: 0.85rem;
            }

            /* Course cards */
            .course-card {
                margin-bottom: 1rem;
            }

            .course-card .card-body {
                padding: 0.75rem;
            }

            .course-card .card-title {
                font-size: 1rem;
            }

            /* Section padding */
            .section {
                padding: 2rem 0;
            }

            .section-title {
                font-size: 1.25rem;
                margin-bottom: 1rem;
            }
        }

        /* Mobile search button */
        .mobile-search-toggle {
            display: none;
            width: 40px;
            height: 40px;
            border: none;
            background: var(--bg-light);
            border-radius: var(--radius-md);
            color: var(--text-dark);
            font-size: 1.1rem;
            cursor: pointer;
            transition: all var(--transition-base);
            align-items: center;
            justify-content: center;
        }

        .mobile-search-toggle:hover {
            background: var(--primary-color);
            color: white;
        }

        /* Mobile search modal */
        .mobile-search-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.8);
            z-index: 9999;
            align-items: flex-start;
            justify-content: center;
            padding-top: 80px;
        }

        .mobile-search-modal.show {
            display: flex;
        }

        .mobile-search-box {
            background: white;
            border-radius: var(--radius-lg);
            width: 90%;
            max-width: 500px;
            padding: 1rem;
            box-shadow: var(--shadow-xl);
        }

        .mobile-search-box input {
            width: 100%;
            padding: 1rem;
            border: 2px solid var(--bg-light);
            border-radius: var(--radius-md);
            font-size: 1rem;
            margin-bottom: 0.5rem;
        }

        .mobile-search-box input:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        .mobile-search-close {
            float: right;
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-muted);
        }

        /* ===== DROPDOWN OVERRIDES ===== */
        .dropdown-menu {
            border: none;
            box-shadow: var(--shadow-xl);
            border-radius: var(--radius-lg);
            padding: 0.5rem;
            min-width: 200px;
        }

        .dropdown-item {
            padding: 0.75rem 1rem;
            font-size: 0.9rem;
            border-radius: var(--radius-md);
            transition: all var(--transition-fast);
        }

        .dropdown-item:hover {
            background: rgba(2, 132, 199, 0.1);
            color: var(--primary-color);
        }

        .dropdown-header {
            font-size: 0.75rem;
            color: var(--text-muted);
            padding: 0.75rem 1rem 0.5rem;
        }

        /* Placeholder image styling */
        .placeholder-course {
            background: linear-gradient(135deg, #e0f2fe 0%, #bae6fd 100%);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .placeholder-course i {
            font-size: 3rem;
            color: var(--primary-light);
        }

        /* ===== CUSTOM SCROLLBAR ===== */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: var(--bg-light);
        }

        ::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, var(--primary-light) 0%, var(--primary-color) 100%);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--primary-color);
        }

    </style>

    @stack('styles')
</head>
<body>
    <!-- Header -->
    <nav class="navbar">
        <div class="container-fluid px-0">
            <div class="d-flex align-items-center w-100 justify-content-between">
                <!-- Left: Logo -->
                <div class="d-flex align-items-center">
                    <button class="mobile-menu-toggle me-2" type="button" onclick="toggleSidebar()">
                        <i class="fas fa-bars"></i>
                    </button>

                    <a class="navbar-brand" href="{{ route('home') }}">
                        <div class="logo-icon">
                            <span>DS</span>
                        </div>
                        <span class="logo-text">DevStark</span>
                    </a>
                </div>

                <!-- Center: Search Bar -->
                <div class="search-container d-none d-md-flex flex-grow-1 justify-content-center">
                    <form class="search-form" method="GET" action="{{ route('home') }}">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" name="search" class="search-input" placeholder="Tìm kiếm khóa học..." value="{{ request('search') }}">
                        <button type="submit" class="search-btn">
                            <i class="fas fa-arrow-right"></i>
                        </button>
                    </form>
                </div>

                <!-- Right: User Actions -->
                <div class="d-flex align-items-center gap-2">
                    <!-- Mobile Search Button -->
                    <button class="mobile-search-toggle" type="button" onclick="toggleMobileSearch()">
                        <i class="fas fa-search"></i>
                    </button>

                    @guest
                        <!-- Guest User Icon with Dropdown -->
                        <div class="guest-dropdown">
                            <button class="guest-dropdown-btn" type="button" onclick="toggleGuestDropdown()">
                                <i class="fas fa-user-circle"></i>
                            </button>
                            <div class="guest-dropdown-menu" id="guestDropdown">
                                <a class="dropdown-item-custom" href="{{ route('login') }}">
                                    <i class="fas fa-sign-in-alt"></i>
                                    Đăng nhập
                                </a>
                                <a class="dropdown-item-custom" href="{{ route('register') }}">
                                    <i class="fas fa-user-plus"></i>
                                    Đăng ký
                                </a>
                            </div>
                        </div>
                    @else
                        <!-- User Dropdown -->
                        <div class="user-dropdown">
                            <button class="user-dropdown-btn" type="button">
                                @if(Auth::user()->avatar)
                                    <img src="{{ Auth::user()->avatar_url }}" alt="{{ Auth::user()->name }}"
                                         class="user-avatar" style="object-fit: cover;">
                                @else
                                    <div class="user-avatar">
                                        {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
                                    </div>
                                @endif
                                <span class="user-name d-none d-md-inline">{{ Auth::user()->name }}</span>
                                <i class="fas fa-chevron-down" style="font-size: 0.7rem; color: var(--text-muted);"></i>
                            </button>

                            <div class="user-dropdown-menu">
                                <div class="dropdown-header-info">
                                    <div class="name">{{ Auth::user()->name }}</div>
                                    <div class="email">{{ Auth::user()->email }}</div>
                                </div>

                                <a class="dropdown-item-custom" href="{{ route('profile.show') }}">
                                    <i class="fas fa-user"></i>
                                    Thông tin cá nhân
                                </a>
                                <a class="dropdown-item-custom" href="{{ route('orders.history') }}">
                                    <i class="fas fa-shopping-cart"></i>
                                    Lịch sử đơn hàng
                                </a>
                                <a class="dropdown-item-custom" href="{{ route('profile.my-courses') }}">
                                    <i class="fas fa-book-open"></i>
                                    Khóa học của tôi
                                </a>

                                @if(Auth::user()->role === 'admin')
                                    <div class="dropdown-divider-custom"></div>
                                    <a class="dropdown-item-custom" href="{{ route('admin.dashboard') }}">
                                        <i class="fas fa-cogs"></i>
                                        Quản trị hệ thống
                                    </a>
                                @endif

                                <div class="dropdown-divider-custom"></div>

                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item-custom text-danger" style="width: 100%;">
                                        <i class="fas fa-sign-out-alt"></i>
                                        Đăng xuất
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endguest
                </div>
            </div>
        </div>
    </nav>

    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <ul class="sidebar-menu">
            <li>
                <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">
                    <i class="fas fa-home"></i>
                    Trang chủ
                </a>
            </li>
            <li>
                <a href="{{ route('learning-path') }}" class="{{ request()->routeIs('learning-path') ? 'active' : '' }}">
                    <i class="fas fa-route"></i>
                    Lộ trình
                </a>
            </li>
            <li>
                <a href="{{ route('blog.index') }}" class="{{ request()->routeIs('blog.*') ? 'active' : '' }}">
                    <i class="fas fa-newspaper"></i>
                    Bài viết
                </a>
            </li>
            <li>
                <a href="{{ route('about') }}" class="{{ request()->routeIs('about') ? 'active' : '' }}">
                    <i class="fas fa-info-circle"></i>
                    Giới thiệu
                </a>
            </li>
            <li>
                <a href="{{ route('contact') }}" class="{{ request()->routeIs('contact') ? 'active' : '' }}">
                    <i class="fas fa-envelope"></i>
                    Liên hệ
                </a>
            </li>
        </ul>
    </div>

    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <!-- Mobile Search Modal -->
    <div class="mobile-search-modal" id="mobileSearchModal">
        <div class="mobile-search-box">
            <button class="mobile-search-close" onclick="toggleMobileSearch()">&times;</button>
            <form method="GET" action="{{ route('home') }}" id="mobileSearchForm">
                <input type="text" name="search" placeholder="Tìm kiếm khóa học...">
                <button type="submit" class="btn btn-primary w-100">Tìm kiếm</button>
            </form>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        @yield('content')
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-horizontal">
                <div class="footer-left">
                    <div class="footer-brand">
                        <div class="footer-logo">
                            <span>DS</span>
                        </div>
                        <h5 class="mb-0" style="font-weight: 800; font-size: 1.1rem;">
                            <span style="background: var(--gradient-primary); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">DevStark</span>
                        </h5>
                    </div>
                    <p class="mb-0 d-none d-lg-block">Nền tảng học lập trình hàng đầu Việt Nam</p>
                </div>

                <div class="footer-links">
                    <a href="{{ route('home') }}">Trang chủ</a>
                    <a href="{{ route('learning-path') }}">Lộ trình</a>
                    <a href="{{ route('blog.index') }}">Bài viết</a>
                    <a href="{{ route('about') }}">Giới thiệu</a>
                    <a href="{{ route('contact') }}">Liên hệ</a>
                </div>

                <div class="footer-social">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-youtube"></i></a>
                    <a href="#"><i class="fab fa-github"></i></a>
                    <a href="#"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>
            <hr>
            <div class="footer-copyright text-center">
                &copy; 2025 <strong>DevStark</strong>. All rights reserved. Made with <i class="fas fa-heart text-danger"></i> in Vietnam
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        // Search functionality
        const searchInput = document.querySelector('.search-input');
        const searchForm = document.querySelector('.search-form');

        if (searchInput && searchForm) {
            // Add loading state when searching
            searchForm.addEventListener('submit', function(e) {
                const query = searchInput.value.trim();
                if (query.length < 2) {
                    e.preventDefault();
                    toastr.warning('Vui lòng nhập ít nhất 2 ký tự để tìm kiếm');
                    return;
                }

                // Add loading state
                const submitBtn = searchForm.querySelector('.search-btn');
                const originalIcon = submitBtn.innerHTML;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                submitBtn.disabled = true;

                // Reset after 3 seconds (in case of slow loading)
                setTimeout(() => {
                    submitBtn.innerHTML = originalIcon;
                    submitBtn.disabled = false;
                }, 3000);
            });

            // Auto-submit when Enter is pressed
            searchInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    searchForm.submit();
                }
            });
        }

        // Toggle sidebar on mobile
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            sidebar.classList.toggle('show');
            if (overlay) {
                overlay.classList.toggle('show');
            }
        }

        // Toggle guest dropdown
        function toggleGuestDropdown() {
            const dropdown = document.getElementById('guestDropdown');
            dropdown.classList.toggle('show');
        }

        // Close guest dropdown when clicking outside
        document.addEventListener('click', function(e) {
            const guestDropdown = document.querySelector('.guest-dropdown');
            if (guestDropdown && !guestDropdown.contains(e.target)) {
                document.getElementById('guestDropdown').classList.remove('show');
            }
        });

        // Toggle mobile search
        function toggleMobileSearch() {
            const modal = document.getElementById('mobileSearchModal');
            modal.classList.toggle('show');
            if (modal.classList.contains('show')) {
                setTimeout(() => {
                    modal.querySelector('input').focus();
                }, 100);
            }
        }

        // Close mobile search when clicking outside
        document.getElementById('mobileSearchModal').addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('show');
            }
        });

        // Close sidebar when clicking outside on mobile
        document.getElementById('sidebarOverlay').addEventListener('click', function() {
            toggleSidebar();
        });

        // Close sidebar when clicking anywhere outside on mobile
        document.addEventListener('click', function(e) {
            // Only run on mobile
            if (window.innerWidth > 768) return;

            const sidebar = document.getElementById('sidebar');
            const toggleBtn = document.querySelector('.mobile-menu-toggle');
            const overlay = document.getElementById('sidebarOverlay');

            if (sidebar && sidebar.classList.contains('show')) {
                if (!sidebar.contains(e.target) && (!toggleBtn || !toggleBtn.contains(e.target))) {
                    sidebar.classList.remove('show');
                    if (overlay) {
                        overlay.classList.remove('show');
                    }
                }
            }
        });

        // Active menu item
        document.addEventListener('DOMContentLoaded', function() {
            const currentPath = window.location.pathname;
            const menuItems = document.querySelectorAll('.sidebar-menu a');

            menuItems.forEach(item => {
                if (item.getAttribute('href') === currentPath) {
                    menuItems.forEach(i => i.classList.remove('active'));
                    item.classList.add('active');
                }
            });
        });

        // Course card animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animate-fade-in');
                }
            });
        }, observerOptions);

        document.querySelectorAll('.course-card').forEach(card => {
            observer.observe(card);
        });

        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>

    <!-- SweetAlert2 CSS & JS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- jQuery and Toastr JS from CDN -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

    <!-- Initialize Toastr -->
    <script>
        // Configure Toastr
        toastr.options = {
            "closeButton": true,
            "debug": false,
            "newestOnTop": true,
            "progressBar": true,
            "positionClass": "toast-bottom-right",
            "preventDuplicates": false,
            "onclick": null,
            "showDuration": "300",
            "hideDuration": "1000",
            "timeOut": "5000",
            "extendedTimeOut": "1000",
            "showEasing": "swing",
            "hideEasing": "linear",
            "showMethod": "fadeIn",
            "hideMethod": "fadeOut"
        };

        // Override toastr positioning with custom function
        var originalToastr = toastr.success;
        toastr.success = function(message, title, options) {
            var result = originalToastr(message, title, options);
            setTimeout(function() {
                $('#toast-container').attr('style', 'position: fixed !important; bottom: 20px !important; right: 12px !important; top: auto !important; z-index: 9999 !important;');
                $('#toast-container .toast').each(function() {
                    $(this).css({
                        'position': 'relative',
                        'margin-bottom': '10px'
                    });
                });
            }, 10);
            return result;
        };

        var originalToastrError = toastr.error;
        toastr.error = function(message, title, options) {
            var result = originalToastrError(message, title, options);
            setTimeout(function() {
                $('#toast-container').attr('style', 'position: fixed !important; bottom: 20px !important; right: 12px !important; top: auto !important; z-index: 9999 !important;');
                $('#toast-container .toast').each(function() {
                    $(this).css({
                        'position': 'relative',
                        'margin-bottom': '10px'
                    });
                });
            }, 10);
            return result;
        };

        var originalToastrWarning = toastr.warning;
        toastr.warning = function(message, title, options) {
            var result = originalToastrWarning(message, title, options);
            setTimeout(function() {
                $('#toast-container').attr('style', 'position: fixed !important; bottom: 20px !important; right: 12px !important; top: auto !important; z-index: 9999 !important;');
                $('#toast-container .toast').each(function() {
                    $(this).css({
                        'position': 'relative',
                        'margin-bottom': '10px'
                    });
                });
            }, 10);
            return result;
        };

        var originalToastrInfo = toastr.info;
        toastr.info = function(message, title, options) {
            var result = originalToastrInfo(message, title, options);
            setTimeout(function() {
                $('#toast-container').attr('style', 'position: fixed !important; bottom: 20px !important; right: 12px !important; top: auto !important; z-index: 9999 !important;');
                $('#toast-container .toast').each(function() {
                    $(this).css({
                        'position': 'relative',
                        'margin-bottom': '10px'
                    });
                });
            }, 10);
            return result;
        };

        // Force position override
        $(document).ready(function() {
            // Override toastr container positioning
            toastr.options.positionClass = "toast-bottom-right";

            // Apply custom styles after toastr loads
            setTimeout(function() {
                $('#toast-container').css({
                    'bottom': '20px',
                    'right': '12px',
                    'top': 'auto'
                });
            }, 100);
        });

        // Check for Laravel flash messages and convert to toastr
        @if(Session::has('success'))
            toastr.success("{{ Session::get('success') }}");
        @endif

        @if(Session::has('error'))
            toastr.error("{{ Session::get('error') }}");
        @endif

        @if(Session::has('warning'))
            toastr.warning("{{ Session::get('warning') }}");
        @endif

        @if(Session::has('info'))
            toastr.info("{{ Session::get('info') }}");
        @endif
    </script>

    <!-- Include SweetAlert -->
    @include('sweetalert::alert')

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('img[src*="/storage/thumbnails/"]').forEach(function (img) {
                img.addEventListener('error', function () {
                    this.style.display = 'none';
                    var fallback = document.createElement('div');
                    fallback.className = 'text-white text-center w-100';
                    fallback.innerHTML = '<i class="fas fa-laptop-code fa-4x mb-2"></i>';
                    if (this.parentElement) {
                        this.parentElement.appendChild(fallback);
                    }
                });
            });
        });
    </script>

    @stack('scripts')
</body>
</html>
