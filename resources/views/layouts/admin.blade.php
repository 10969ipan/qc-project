<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard')</title>
    <link rel="icon" href="{{ asset('ipp.png') }}" type="image/png">
    <script>
        window.appAudioSuccessUrl = "{{ asset('audio/QR CODE BERHASIL DI SCAN.mp3') }}";
        window.appAudioFormatErrorUrl = "{{ asset('audio/FORMAT QR CODE SALAH, SCAN QR INTERNAL.mp3') }}";
        window.appAudioDuplicateSavedUrl = "{{ asset('audio/QR CODE DUPLICATE, SUDAH DI SIMPAN SEBELUM NYA.mp3') }}";
        window.appAudioDuplicateListUrl = "{{ asset('audio/QR CODE SUDAH ADA DI LIST.mp3') }}";
        window.appAudioItemNotFoundUrl = "{{ asset('audio/ITEM PART INI TIDAK ADA DI CHECKSHEET INI.mp3') }}";

        window.playAppAudio = function(type) {
            try {
                if (navigator.vibrate) navigator.vibrate(100);
                let url = "";
                if (type === 'success') url = window.appAudioSuccessUrl;
                else if (type === 'format_error') url = window.appAudioFormatErrorUrl;
                else if (type === 'duplicate_saved') url = window.appAudioDuplicateSavedUrl;
                else if (type === 'duplicate_list') url = window.appAudioDuplicateListUrl;
                else if (type === 'item_not_found') url = window.appAudioItemNotFoundUrl;
                else url = type;

                if (url) {
                    const audio = new Audio(url);
                    const promise = audio.play();
                    if (promise !== undefined) {
                        promise.catch(e => console.warn("Audio play warning:", e));
                    }
                }
            } catch (e) {
                console.warn("Audio play error:", e);
            }
        };
    </script>

    <link rel="preload" href="{{ asset('startbootstrap-sb-admin-2-gh-pages/vendor/fontawesome-free/webfonts/fa-solid-900.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link href="{{ asset('startbootstrap-sb-admin-2-gh-pages/vendor/fontawesome-free/css/all.min.css') }}"
        rel="stylesheet" type="text/css">

    <link href="{{ asset('fonts/inter.css') }}" rel="stylesheet">

    <link href="{{ asset('startbootstrap-sb-admin-2-gh-pages/css/sb-admin-2.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/custom-responsive.css') }}?v={{ filemtime(public_path('css/custom-responsive.css')) }}" rel="stylesheet">
    @stack('styles')

    <link href="{{ asset('startbootstrap-sb-admin-2-gh-pages/vendor/datatables/dataTables.bootstrap4.min.css') }}"
        rel="stylesheet">

    <script src="{{ asset('js/vendor/chart.umd.min.js') }}" defer></script>
    <script src="{{ asset('js/vendor/chartjs-plugin-datalabels.min.js') }}" defer></script>

    {{-- FusionCharts dipindah ke bottom body agar tidak timing-race dengan script yang butuh window.FusionCharts --}}

    <style>
        @font-face {
            font-family: 'Font Awesome 5 Free';
            font-style: normal;
            font-weight: 900;
            font-display: block;
            src: url("{{ asset('startbootstrap-sb-admin-2-gh-pages/vendor/fontawesome-free/webfonts/fa-solid-900.woff2') }}") format("woff2");
        }

        html {
            overflow-y: scroll !important;
            overflow-x: hidden !important;
        }
        body {
            overflow-x: hidden !important;
        }

        #wrapper,
        #content-wrapper,
        #content {
            overflow: visible !important;
        }

        /* Custom Scrollbar Ramping & Clean */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #f8f9fc;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        html, body {
            height: 100%;
            margin: 0;
        }
        body,
        h1,
        h2,
        h3,
        h4,
        h5,
        h6,
        p,
        span:not([class*="fa"]):not([class*="icon"]):not([class*="material"]),
        div:not([class*="fa"]):not([class*="icon"]):not([class*="material"]),
        a:not([class*="fa"]):not([class*="icon"]):not([class*="material"]),
        button:not([class*="fa"]):not([class*="icon"]):not([class*="material"]),
        input,
        textarea,
        select,
        label,
        td,
        th,
        li:not([class*="fa"]):not([class*="material"]) {
            font-family: 'Inter', sans-serif !important;
        }

        i,
        .fa,
        .fas,
        .far,
        .fab,
        [class*="fa-"],
        [class*="icon"] {
            font-family: "Font Awesome 5 Free" !important;
            font-style: normal !important;
        }
        .far {
            font-weight: 400 !important;
        }
        .fab {
            font-family: "Font Awesome 5 Brands" !important;
        }

        .material-icons,
        .material-icons-round,
        .material-icons-outlined,
        .material-symbols-outlined,
        [class*="material-icons"] {
            font-family: 'Material Icons Round', 'Material Icons', sans-serif !important;
            font-weight: normal !important;
            font-style: normal !important;
            text-transform: none !important;
            letter-spacing: normal !important;
            word-wrap: normal !important;
            white-space: nowrap !important;
            direction: ltr !important;
            -webkit-font-smoothing: antialiased;
        }

        body {
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            font-feature-settings: 'liga' 1, 'calt' 1;
        }

        h1,
        h2,
        h3,
        h4,
        h5,
        h6,
        .h1,
        .h2,
        .h3,
        .h4,
        .h5,
        .h6 {
            font-weight: 700;
            letter-spacing: -0.02em;
        }

        p,
        span,
        div,
        td,
        th,
        li {
            font-weight: 400;
            letter-spacing: -0.011em;
        }

        strong,
        b,
        .font-weight-bold {
            font-weight: 600;
        }

        table thead th,
        table thead td,
        .table thead th,
        .table thead td {
            background-color: #4e73df;
            color: #ffffff;
            font-weight: 600;
            border-color: #3a5bc7;
            padding: 0.75rem;
            vertical-align: middle;
        }

        table tr:first-child th,
        .table tr:first-child th,
        table>tr:first-child th,
        .table>tr:first-child th {
            background-color: #4e73df;
            color: #ffffff;
            font-weight: 600;
            border-color: #3a5bc7;
            padding: 0.75rem;
            vertical-align: middle;
        }

        table tbody tr:first-child th,
        .table tbody tr:first-child th {
            background-color: #4e73df;
            color: #ffffff;
            font-weight: 600;
            border-color: #3a5bc7;
            padding: 0.75rem;
            vertical-align: middle;
        }

        table th:not(table table th):not(td table th):not(.table .table th),
        .table th:not(table table th):not(td table th):not(.table .table th) {
            background-color: #4e73df;
            color: #ffffff;
            font-weight: 600;
            border-color: #3a5bc7;
        }

        td table th,
        td table tbody th,
        td table thead th,
        td .table th,
        td .table tbody th,
        td .table thead th,
        .kimia-col table th,
        .kimia-col .table th,
        .kimia-col table tbody th,
        .kimia-col table thead th,
        table table th,
        table table tbody th,
        table table thead th,
        .table .table th,
        .table .table tbody th,
        .table .table thead th,
        table tbody td table th,
        .table tbody td table th,
        tbody td table th,
        tbody td table tbody th,
        tbody td table thead th,
        table.table-bordered tbody td table th,
        .table.table-bordered tbody td table th {
            background-color: white !important;
            background: white !important;
            color: #5a5c69 !important;
            font-weight: 500 !important;
            border-color: #dee2e6 !important;
            font-size: 0.85rem !important;
            padding: 0.25rem !important;
        }

        td table td,
        td table tbody td,
        td .table td,
        td .table tbody td,
        .kimia-col table td,
        .kimia-col .table td,
        .kimia-col table tbody td,
        table table td,
        table table tbody td,
        .table .table td,
        .table .table tbody td,
        table tbody td table td,
        .table tbody td table td,
        tbody td table td,
        tbody td table tbody td,
        table.table-bordered tbody td table td,
        .table.table-bordered tbody td table td {
            background-color: white !important;
            background: white !important;
            color: #5a5c69 !important;
            border-color: #dee2e6 !important;
            padding: 0.25rem !important;
        }

        td table,
        td .table,
        .kimia-col table,
        .kimia-col .table,
        table tbody td table,
        .table tbody td table,
        tbody td table {
            background-color: white !important;
            background: white !important;
        }

        .table-striped tbody tr:nth-of-type(odd) {
            background-color: rgba(0, 0, 0, 0.02);
        }

        .table-hover tbody tr:hover {
            background-color: rgba(78, 115, 223, 0.08);
        }

        table,
        .table {
            border: 1.5px solid #dee2e6 !important;
        }

        table th,
        table td,
        .table th,
        .table td {
            border: 1.5px solid #dee2e6 !important;
        }

        
        .table-bordered {
            border: 1.5px solid #dee2e6 !important;
        }

        .table-bordered th,
        .table-bordered td {
            border: 1.5px solid #dee2e6 !important;
        }

        
        .sidebar .nav-item .nav-link {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .sidebar .nav-item .nav-link i {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: inline-block;
        }

        
        .sidebar .nav-item:hover .nav-link i {
            transform: scale(1.2) rotate(10deg);
            color: #fff;
            text-shadow: 0 0 10px rgba(255, 255, 255, 0.5);
        }

        
        .sidebar .nav-item .nav-link:hover {
            padding-left: 1.5rem !important;
            background: rgba(255, 255, 255, 0.1);
            color: #fff !important;
        }

        
        @keyframes activePulse {
            0% {
                background: rgba(255, 255, 255, 0.15);
            }

            50% {
                background: rgba(255, 255, 255, 0.25);
            }

            100% {
                background: rgba(255, 255, 255, 0.15);
            }
        }

        .sidebar .nav-item.active {
            position: relative;
        }

        .sidebar .nav-item.active .nav-link {
            animation: activePulse 2s infinite ease-in-out;
            border-left: 4px solid #fff;
            font-weight: 700;
        }

        
        .sidebar .collapse-inner .collapse-item {
            transition: all 0.2s ease;
            border-left: 0 solid transparent;
        }

        .sidebar .collapse-inner .collapse-item:hover {
            padding-left: 2rem !important;
            border-left: 4px solid #4e73df;
            background-color: #f8f9fc !important;
            color: #4e73df !important;
            transform: translateX(5px);
        }

        
        .btn-logout i {
            transition: transform 0.3s ease;
        }

        .btn-logout:hover i {
            transform: translateX(10px) scale(1.2) !important;
            color: #e74a3b !important;
            text-shadow: 0 0 10px rgba(231, 74, 59, 0.4);
        }

        
        .sidebar.toggled .nav-item .nav-link i {
            transform: none !important;
        }

        
        .sidebar-brand {
            transition: all 0.3s ease;
        }

        .sidebar-brand:hover {
            transform: scale(1.05);
        }

        .sidebar-brand:hover .sidebar-brand-icon {
            animation: rotateBrand 0.5s ease-in-out;
        }

        @keyframes rotateBrand {
            0% {
                transform: rotate(-15deg);
            }

            50% {
                transform: rotate(15deg);
            }

            100% {
                transform: rotate(-15deg);
            }
        }

        
        .btn,
        .btn-sm {
            transition: all 0.3s cubic-bezier(0.23, 1, 0.32, 1) !important;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            position: relative;
        }

        .btn:hover,
        .btn-sm:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.15) !important;
        }

        .btn:active,
        .btn-sm:active {
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.12) !important;
        }

        
        .btn-primary:hover {
            box-shadow: 0 8px 15px rgba(78, 115, 223, 0.4) !important;
        }

        .btn-success:hover {
            box-shadow: 0 8px 15px rgba(28, 200, 138, 0.4) !important;
        }

        .btn-danger:hover {
            box-shadow: 0 8px 15px rgba(231, 74, 59, 0.4) !important;
        }

        .btn-warning:hover {
            box-shadow: 0 8px 15px rgba(246, 194, 62, 0.4) !important;
        }

        .btn-info:hover {
            box-shadow: 0 8px 15px rgba(54, 185, 204, 0.4) !important;
        }

        
        .btn i,
        .btn-sm i {
            transition: transform 0.3s ease;
            display: inline-block;
        }

        .btn:hover i,
        .btn-sm:hover i {
            transform: scale(1.2);
        }

        
        #content-wrapper {
            background-color: #f8f9fc;
        }

        .topbar {
            height: 60px !important;
            min-height: 60px !important;
            padding: 0 1rem !important;
            flex-direction: row !important;
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            background-color: #4e73df !important;
            background-image: linear-gradient(135deg, #4e73df 0%, #224abe 100%) !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
        }

        .nav-menu-central {
            display: none;
        }

        .main-nav {
            display: flex !important;
            flex-direction: row !important;
            flex-wrap: nowrap !important;
            align-items: center !important;
            height: 100% !important;
            margin: 0 !important;
            padding: 0 !important;
            list-style: none !important;
        }

        .main-nav > li {
            position: relative;
            margin: 0 2px;
            z-index: 1001;
            height: 100% !important;
            display: flex !important;
            align-items: center !important;
        }

        @media (max-width: 991.98px) {
            .topbar {
                flex-wrap: nowrap !important;
                padding: 0 0.5rem !important;
            }

            .topbar>div:first-child {
                flex-grow: 0 !important;
                flex-shrink: 1 !important;
                min-width: 0 !important;
                max-width: 70% !important;
            }

            .nav-menu-container:not(.show) {
                display: none !important;
            }

            .topbar>div:last-child {
                flex-shrink: 0 !important;
                margin-left: auto !important;
            }

            .topbar .sidebar-brand {
                margin-right: 0.5rem !important;
            }

            .topbar .mr-4 {
                margin-right: 0.5rem !important;
            }

            @media (max-width: 576px) {
                .topbar .sidebar-brand-text {
                    display: none !important;
                }
            }

            .nav-menu-container {
                display: none;
                position: absolute;
                top: 60px;
                left: 0;
                width: 100%;
                background: linear-gradient(180deg, #4e73df 0%, #224abe 100%);
                z-index: 1050;
                padding: 1rem 0;
                box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            }

            .nav-menu-container.show {
                display: block !important;
            }

            .main-nav {
                flex-direction: column !important;
                align-items: stretch !important;
                height: auto !important;
                padding: 0 1rem;
            }

            .main-nav>li {
                width: 100%;
                height: auto;
                border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            }

            .main-nav>li>a {
                padding: 0.8rem 0 !important;
                height: auto;
                display: flex;
                justify-content: flex-start !important;
                width: 100%;
            }

            .main-nav .dropdown-menu,
            .main-nav .dropdown-menu .dropdown-menu,
            .main-nav .dropdown-menu .sub-menu {
                position: static !important;
                float: none !important;
                width: 100% !important;
                background: #1e40af !important;
                border: none !important;
                box-shadow: none !important;
                padding: 0.5rem 0 0.5rem 1rem !important;
                margin: 0 !important;
                left: auto !important;
                right: auto !important;
                top: auto !important;
                display: none !important;
                max-height: none !important;
                border-radius: 0 !important;
            }

            .main-nav .dropdown-menu.show,
            .main-nav .dropdown-menu .dropdown-menu.show,
            .main-nav .dropdown-menu .sub-menu.show {
                display: block !important;
            }

            .main-nav .dropdown-menu .dropdown-menu,
            .main-nav .dropdown-menu .sub-menu {
                background: #1e3a8a !important;
                padding-left: 2rem !important;
            }

            .main-nav .dropdown-menu .dropdown-menu .dropdown-menu {
                background: #172554 !important;
                padding-left: 3rem !important;
            }

            .main-nav .dropdown-item {
                color: rgba(255, 255, 255, 0.85) !important;
                padding: 0.7rem 0 !important;
                font-size: 0.85rem;
            }

            .main-nav .dropdown-item:hover {
                background: rgba(255, 255, 255, 0.1) !important;
                color: white !important;
            }

            .main-nav>li.expanded>a i.fa-chevron-down,
            .main-nav .dropdown-item.expanded i {
                transform: rotate(180deg);
            }
        }

        .main-nav>li {
            height: 100%;
            display: flex;
            align-items: center;
        }

        .main-nav>li>a {
            color: rgba(255, 255, 255, 0.85);
            font-size: 0.85rem;
            font-weight: 500;
            padding: 0 1rem !important;
            height: 38px !important;
            line-height: 38px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            white-space: nowrap !important;
            flex-shrink: 0 !important;
            border-radius: 0.5rem;
            transition: background 0.2s, color 0.2s;
            text-decoration: none;
            border: 0 !important;
            outline: none !important;
            box-shadow: none !important;
            box-sizing: border-box !important;
        }

        .main-nav>li:hover>a,
        .main-nav>li.active>a {
            background: rgba(255, 255, 255, 0.15) !important;
            color: white !important;
            border: 0 !important;
            outline: none !important;
            box-shadow: none !important;
        }

        .dropdown-item-hover:hover>.dropdown-menu {
            display: block !important;
        }

        .has-submenu:hover>.dropdown-menu {
            display: block !important;
            left: 0 !important;
            top: 100% !important;
            margin-top: 0 !important;
        }

        .theme-toggle:hover {
            color: white !important;
            transform: rotate(30deg);
        }

        .cursor-pointer {
            cursor: pointer;
        }

        .transition-all {
            transition: all 0.3s ease;
        }

        .topbar .topbar-divider {
            border-right: 1px solid rgba(255, 255, 255, 0.15) !important;
        }

        .main-nav {
            display: flex;
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .main-nav li {
            position: relative;
        }

        .main-nav li {
            position: relative;
        }

        .main-nav .dropdown-item {
            cursor: pointer;
            width: 100%;
            text-align: left;
            border: none !important;
            outline: none !important;
            box-shadow: none !important;
        }

        .main-nav .dropdown-item i.submenu-arrow,
        .main-nav>li>a i.fa-chevron-down {
            font-size: 0.7rem;
        }

        .main-nav>li.expanded>a i.fa-chevron-down,
        .main-nav .dropdown-item.expanded i.submenu-arrow {
            transform: rotate(180deg);
        }

        .main-nav .dropdown-menu .dropdown-menu,
        .main-nav .dropdown-menu .sub-menu,
        .main-nav .dropdown-menu li .dropdown-menu,
        .main-nav .dropdown-menu .has-submenu>.dropdown-menu,
        .main-nav .dropdown-menu .has-submenu>.sub-menu {
            position: static !important;
            display: none !important;
            box-shadow: none !important;
            border: none !important;
            background: #f8f9fc !important;
            padding: 0.5rem 0 0.5rem 1.5rem !important;
            margin: 0 !important;
            border-radius: 0 !important;
            width: 100% !important;
            min-width: auto !important;
            left: 0 !important;
            right: auto !important;
            top: auto !important;
            bottom: auto !important;
            float: none !important;
            transform: none !important;
        }

        .main-nav .dropdown-menu .dropdown-menu.show,
        .main-nav .dropdown-menu .sub-menu.show {
            display: block !important;
            max-height: none !important;
        }

        .main-nav .dropdown-menu .dropdown-menu .dropdown-menu {
            background: #eaecf4 !important;
            padding-left: 2.5rem !important;
        }

        .main-nav .dropdown-menu .dropdown-menu .dropdown-item,
        .main-nav .dropdown-menu .sub-menu .dropdown-item {
            font-size: 0.8rem;
            padding: 0.6rem 1rem;
            color: #5a5c69 !important;
        }

        .main-nav .dropdown-menu .dropdown-menu .dropdown-item:hover,
        .main-nav .dropdown-menu .sub-menu .dropdown-item:hover {
            background-color: #e2e6ea !important;
            color: #4e73df !important;
        }

        .main-nav .dropdown-menu li {
            position: relative;
        }


        .sidebar {
            display: none !important;
        }

        .form-control {
            font-size: 0.85rem !important;
            padding: 0.3rem 0.5rem !important;
            height: auto !important;
            min-height: calc(1.5em + 0.5rem + 2px);
        }

        select.form-control {
            padding-right: 1.5rem !important;
        }

        .form-control-sm {
            font-size: 0.75rem !important;
            padding: 0.2rem 0.4rem !important;
            min-height: calc(1.25em + 0.4rem + 2px);
        }

        .btn {
            font-size: 0.85rem !important;
            padding: 0.3rem 0.6rem !important;
        }

        .btn-sm {
            font-size: 0.75rem !important;
            padding: 0.2rem 0.4rem !important;
        }

        table th,
        table td,
        .table th,
        .table td {
            padding: 0.35rem 0.5rem !important;
            font-size: 0.8rem !important;
        }

        label {
            font-size: 0.8rem !important;
            margin-bottom: 0.2rem !important;
        }

        .input-group-text {
            padding: 0.3rem 0.5rem !important;
            font-size: 0.85rem !important;
        }

        .card-body {
            padding: 1rem !important;
        }

        .badge-counter {
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            text-align: center !important;
            padding: 0.25em 0.4em !important;
            line-height: normal !important;
        }

        .top-brand-row {
            padding: 0.35rem 1.5rem !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1) !important;
        }

        td table th,
        td table tbody th,
        td table thead th,
        td .table th,
        td .table tbody th,
        td .table thead th,
        .kimia-col table th,
        .kimia-col .table th,
        .kimia-col table tbody th,
        .kimia-col table thead th,
        table table th,
        table table tbody th,
        table table thead th,
        .table .table th,
        .table .table tbody th,
        .table .table thead th {
            background-color: #4e73df;
            color: #ffffff;
            font-weight: 600;
            border-color: #3a5bc7;
        }

        .main-nav>li>a {
            padding: 0.6rem 1.25rem !important;
            font-size: 0.8rem !important;
            font-weight: 600 !important;
            white-space: nowrap !important;
            display: flex;
            align-items: center;
        }

        body.modal-open {
            overflow: hidden !important;
            padding-right: 0 !important;
        }

        #content-wrapper {
            transition: none !important;
            width: 100% !important;
            max-width: 100% !important;
            margin-left: 0 !important;
        }

        .animated--grow-in,
        .animated--fade-in,
        #topbar-nav-menu .dropdown-menu {
            animation: none !important;
            transition: none !important;
        }

        body.sidebar-toggled #content-wrapper {
            width: 100% !important;
        }

        .topbar .dropdown-list {
            width: 320px !important;
            padding: 0;
            border: 1px solid #e3e6f0 !important;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1) !important;
            margin-top: 0 !important;
            position: absolute !important;
            top: 100% !important;
            right: 0 !important;
            z-index: 1060 !important;
        }

        .topbar .dropdown-list .dropdown-header {
            background-color: #4e73df;
            padding: 0.5rem 1rem;
            color: white;
            text-transform: uppercase;
            font-weight: 800;
            font-size: 0.65rem;
            border-radius: 0;
        }

        .topbar .dropdown-list .dropdown-item {
            white-space: normal;
            padding: 0.5rem 1rem;
            border-bottom: 1px solid #e3e6f0;
            font-size: 0.75rem;
        }

        .topbar .dropdown-list .dropdown-item:last-child {
            border-bottom: none;
        }

        .topbar .dropdown-list .dropdown-item:active {
            background-color: #f8f9fc;
            color: #4e73df;
        }

        #notification-list {
            max-height: 350px;
            overflow-y: auto;
        }

        .topbar .dropdown-menu {
            position: absolute !important;
            top: 100% !important;
            right: 0 !important;
            z-index: 1060 !important;
            margin-top: 0 !important;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
        }

        .topbar .nav-item.dropdown {
            position: relative !important;
            display: flex !important;
            align-items: center !important;
            height: 100% !important;
        }

        .menu-toggle {
            display: none;
            background: transparent;
            border: 1px solid rgba(255, 255, 255, 0.5);
            color: white;
            padding: 0.25rem 0.6rem;
            border-radius: 0.25rem;
            font-size: 1.25rem;
            cursor: pointer;
            transition: all 0.2s;
            margin-right: 0.5rem;
        }

        .menu-toggle:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .menu-toggle:focus {
            outline: none;
            border-color: white;
        }

        @media (max-width: 991.98px) {
            .menu-toggle {
                display: block;
            }

            .nav-menu-row {
                display: none;
                flex-direction: column;
                height: auto !important;
                padding: 0.5rem 1.5rem !important;
                background: #224abe !important;
                position: absolute;
                top: 50px;
                left: 0;
                right: 0;
                z-index: 1050;
                box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.3);
            }

            .nav-menu-row.show {
                display: flex;
            }

            .main-nav {
                flex-direction: column;
                width: 100%;
            }

            .main-nav>li {
                width: 100%;
                border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            }

            .main-nav>li:last-child {
                border-bottom: none;
            }

            .main-nav>li>a {
                padding: 0.75rem 0 !important;
                justify-content: space-between;
                width: 100%;
            }

            .main-nav .dropdown-menu {
                position: static !important;
                float: none;
                width: 100% !important;
                background: rgba(255, 255, 255, 0.05) !important;
                box-shadow: none !important;
                border: none !important;
                margin: 0 !important;
                padding: 0.5rem 0 0.5rem 1rem !important;
            }

            .main-nav .dropdown-menu .dropdown-item {
                color: rgba(255, 255, 255, 0.8) !important;
                padding: 0.5rem 0 !important;
                font-size: 0.75rem !important;
            }

            .main-nav .dropdown-menu .dropdown-item:hover {
                background: transparent !important;
                color: white !important;
            }

            .main-nav .sub-menu {
                padding-left: 1.5rem !important;
            }

            .topbar .topbar-divider {
                display: none;
            }
        }

        #global-loader {
            display: none;
            position: fixed;
            top: 60px;
            left: 0;
            width: 100%;
            height: calc(100% - 60px);
            background: #f8fafc;
            z-index: 1020;
            overflow: hidden;
            transition: opacity 0.25s ease;
        }

        .sk-shell {
            display: flex;
            width: 100%;
            height: 100%;
        }

        .sk-main {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            background: #f8fafc;
        }

        .sk-content {
            flex: 1;
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
            overflow: hidden;
        }

        .sk-header-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }

        .sk-stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1rem;
        }

        .sk-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 1rem 1.25rem;
        }

        .sk-table-card {
            flex: 1;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 1.25rem;
            display: flex;
            flex-direction: column;
            gap: 0.9rem;
            overflow: hidden;
        }

        .sk-table-row {
            display: grid;
            grid-template-columns: 0.6fr 2fr 1.5fr 1fr 1fr;
            gap: 1rem;
            align-items: center;
            padding: 0.55rem 0;
            border-bottom: 1px solid #f1f5f9;
        }

        .sk-box {
            background: linear-gradient(90deg, #e2e8f0 25%, #f1f5f9 50%, #e2e8f0 75%);
            background-size: 200% 100%;
            animation: skeletonShimmer 1.3s infinite linear;
            border-radius: 6px;
        }

        .sk-circle {
            border-radius: 9999px;
        }

        .sk-variant {
            display: none;
            flex: 1;
            min-height: 0;
        }

        .sk-variant.is-active {
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
        }

        .sk-grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
        }

        .sk-grid-3 {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1rem;
        }

        .sk-settings-split {
            display: grid;
            grid-template-columns: 270px minmax(0, 1fr);
            gap: 1.25rem;
            flex: 1;
            min-height: 0;
        }

        .sk-form-row {
            display: grid;
            grid-template-columns: 1.4fr 1.1fr 1fr 1fr 1fr 0.9fr 0.8fr;
            gap: 0.75rem;
            align-items: center;
            padding: 0.6rem 0;
            border-bottom: 1px solid #f1f5f9;
        }

        .sk-modal-wrap {
            width: 100%;
            display: flex;
            flex-direction: column;
            gap: 1rem;
            padding: 0.25rem;
        }

        .sk-modal-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 1rem;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .unified-ips-field:not(:has(.ips-wrapper)) {
            position: relative;
            min-height: 24px;
        }

        .unified-ips-field:not(:has(.ips-wrapper))::before {
            content: "";
            display: block;
            height: 16px;
            margin: 4px 8px;
            border-radius: 4px;
            background: linear-gradient(90deg, #e2e8f0 25%, #f1f5f9 50%, #e2e8f0 75%);
            background-size: 200% 100%;
            animation: skeletonShimmer 1.3s infinite linear;
        }

        @keyframes skeletonShimmer {
            0% {
                background-position: 200% 0;
            }
            100% {
                background-position: -200% 0;
            }
        }

        @media (max-width: 991.98px) {
            .sk-stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .sk-grid-2,
            .sk-grid-3,
            .sk-settings-split {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 767.98px) {
            .sk-topbar-nav .sk-nav-pill {
                display: none;
            }
            .sk-table-row {
                grid-template-columns: 1fr 2fr 1fr;
            }
            .sk-table-row > :nth-child(n+4) {
                display: none;
            }
        }
        .main-content-container {
            padding-top: calc(56px + 1.5rem) !important;
        }
        @media print {
            .main-content-container,
            #content-wrapper .main-content-container,
            #content > .container-fluid {
                padding: 0 !important;
                padding-top: 0 !important;
                margin: 0 !important;
            }
        }
    </style>

</head>

<body id="page-top">

    <div id="wrapper">

        <div id="content-wrapper" class="d-flex flex-column">

            <div id="content" class="d-flex flex-column">

                @include('layouts.topbar')

                <div class="container-fluid px-3 px-md-4 px-xl-5 py-4 main-content-container">

                    @yield('content')

                </div>

            </div>
        </div>
    </div>
    <a class="scroll-to-top rounded" href="#page-top">
        <i class="fas fa-angle-up"></i>
    </a>

    <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
        @csrf
    </form>

    <script src="{{ asset('startbootstrap-sb-admin-2-gh-pages/vendor/jquery/jquery.min.js') }}"></script>
    <script
        src="{{ asset('startbootstrap-sb-admin-2-gh-pages/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>

    <script src="{{ asset('startbootstrap-sb-admin-2-gh-pages/vendor/jquery-easing/jquery.easing.min.js') }}"></script>

    <script src="{{ asset('startbootstrap-sb-admin-2-gh-pages/js/sb-admin-2.min.js') }}"></script>

    <script src="{{ asset('startbootstrap-sb-admin-2-gh-pages/vendor/datatables/jquery.dataTables.min.js') }}"></script>
    <script
        src="{{ asset('startbootstrap-sb-admin-2-gh-pages/vendor/datatables/dataTables.bootstrap4.min.js') }}"></script>

    <script src="{{ asset('sweetalert/sweetalert2.all.min.js') }}"></script>
    <script id="layouts-admin-data" type="application/json"
        data-session-ping-url="{{ route('session.ping') }}">
        @json($unreadRejections ?? [])
    </script>
    <script>
        (function() {
            const dataEl = document.getElementById('layouts-admin-data');
            if (dataEl) {
                const unreadRejections = JSON.parse(dataEl.textContent);
                window.__LAYOUTS_ADMIN__ = {
                    sessionPingUrl: dataEl.getAttribute('data-session-ping-url'),
                    unreadRejections: unreadRejections.map(r => ({
                        ...r,
                        markReadUrl: `{{ url('notifications') }}/${r.id}/read`
                    }))
                };
            }
        })();
    </script>
    <script src="{{ asset('js/layouts/layouts-admin.js') }}?v={{ filemtime(public_path('js/layouts/layouts-admin.js')) }}"></script>

    @if(session('success'))
        <div id="session-success-data" class="d-none" data-message="{{ session('success') }}"></div>
        <script>
            (function() {
                const successEl = document.getElementById('session-success-data');
                if (successEl) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: successEl.getAttribute('data-message'),
                        showConfirmButton: false,
                        timer: 1500
                    });
                }
            })();
        </script>
    @endif

    @if(session('error'))
        <div id="session-error-data" class="d-none" data-message="{{ session('error') }}"></div>
        <script>
            (function() {
                const errorEl = document.getElementById('session-error-data');
                if (errorEl) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: errorEl.getAttribute('data-message'),
                    });
                }
            })();
        </script>
    @endif

    @if(session('warning'))
        <div id="session-warning-data" class="d-none" data-message="{{ session('warning') }}"></div>
        <script>
            (function() {
                const warningEl = document.getElementById('session-warning-data');
                if (warningEl) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Peringatan',
                        text: warningEl.getAttribute('data-message'),
                    });
                }
            })();
        </script>
    @endif

    @if(session('info'))
        <div id="session-info-data" class="d-none" data-message="{{ session('info') }}"></div>
        <script>
            (function() {
                const infoEl = document.getElementById('session-info-data');
                if (infoEl) {
                    Swal.fire({
                        icon: 'info',
                        title: 'Info',
                        text: infoEl.getAttribute('data-message'),
                    });
                }
            })();
        </script>
    @endif

    @if(session('maintenance_alert'))
        <div id="session-maintenance-data" class="d-none" data-message="{{ session('maintenance_alert') }}"></div>
        <script>
            (function() {
                const maintEl = document.getElementById('session-maintenance-data');
                if (maintEl) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Maintenance',
                        text: maintEl.getAttribute('data-message'),
                    });
                }
            })();
        </script>
    @endif

    <script src="{{ asset('js/sticky-scroll.js') }}?v={{ time() }}"></script>

    <div id="global-loader" aria-hidden="true">
        <div class="sk-shell">
            <div class="sk-main">
                <div class="sk-content">
                    {{-- Variant: Dashboard (Welcome Banner + 3 Chart Cards + Monitoring Grids) --}}
                    <div class="sk-variant" data-skeleton="dashboard">
                        <div class="sk-card" style="padding: 1.5rem; display: flex; justify-content: space-between; align-items: center;">
                            <div style="display: flex; flex-direction: column; gap: 0.6rem; width: 55%;">
                                <div class="sk-box" style="height: 24px; width: 65%;"></div>
                                <div class="sk-box" style="height: 14px; width: 40%;"></div>
                                <div class="sk-box" style="height: 28px; width: 130px; border-radius: 9999px; margin-top: 0.25rem;"></div>
                            </div>
                            <div class="sk-box" style="height: 36px; width: 180px; border-radius: 10px;"></div>
                        </div>
                        <div class="sk-grid-3">
                            @for ($c = 0; $c < 3; $c++)
                                <div class="sk-card" style="height: 220px; display: flex; flex-direction: column; justify-content: space-between;">
                                    <div style="display: flex; align-items: center; gap: 0.75rem;">
                                        <div class="sk-box" style="height: 36px; width: 36px; border-radius: 10px;"></div>
                                        <div style="flex: 1;">
                                            <div class="sk-box" style="height: 14px; width: 60%; margin-bottom: 0.35rem;"></div>
                                            <div class="sk-box" style="height: 10px; width: 40%;"></div>
                                        </div>
                                    </div>
                                    <div class="sk-box" style="height: 140px; width: 100%;"></div>
                                </div>
                            @endfor
                        </div>
                        <div class="sk-grid-2" style="flex: 1; min-height: 0;">
                            @for ($panel = 0; $panel < 2; $panel++)
                                <div class="sk-card" style="overflow: hidden;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                                        <div class="sk-box" style="height: 18px; width: 190px;"></div>
                                        <div class="sk-box" style="height: 24px; width: 90px; border-radius: 9999px;"></div>
                                    </div>
                                    <div class="sk-grid-3">
                                        @for ($m = 0; $m < 6; $m++)
                                            <div class="sk-card" style="background: #f8fafc; padding: 0.75rem;">
                                                <div class="sk-box" style="height: 14px; width: 55%; margin-bottom: 0.45rem;"></div>
                                                <div class="sk-box" style="height: 11px; width: 85%; margin-bottom: 0.3rem;"></div>
                                                <div class="sk-box" style="height: 11px; width: 65%;"></div>
                                            </div>
                                        @endfor
                                    </div>
                                </div>
                            @endfor
                        </div>
                    </div>

                    {{-- Variant: Form / Input Checksheet (Doc Header + Wide Input Table) --}}
                    <div class="sk-variant" data-skeleton="form">
                        <div class="sk-card" style="display: flex; justify-content: space-between; align-items: center; gap: 1rem;">
                            <div style="display: flex; align-items: center; gap: 1rem;">
                                <div class="sk-box" style="height: 48px; width: 62px;"></div>
                                <div style="display: flex; flex-direction: column; gap: 0.45rem;">
                                    <div class="sk-box" style="height: 20px; width: 260px;"></div>
                                    <div class="sk-box" style="height: 12px; width: 170px;"></div>
                                </div>
                            </div>
                            <div class="sk-box" style="height: 54px; width: 190px;"></div>
                        </div>
                        <div class="sk-table-card">
                            <div class="sk-form-row" style="border-bottom-width: 2px;">
                                @for ($fh = 0; $fh < 7; $fh++)
                                    <div class="sk-box" style="height: 16px;"></div>
                                @endfor
                            </div>
                            @for ($skFormRow = 0; $skFormRow < 4; $skFormRow++)
                                <div class="sk-form-row">
                                    <div class="sk-box" style="height: 36px; width: 95%;"></div>
                                    <div class="sk-box" style="height: 36px; width: 92%;"></div>
                                    <div class="sk-box" style="height: 36px; width: 90%;"></div>
                                    <div class="sk-box" style="height: 36px; width: 90%;"></div>
                                    <div class="sk-box" style="height: 36px; width: 90%;"></div>
                                    <div class="sk-box" style="height: 36px; width: 88%;"></div>
                                    <div class="sk-box" style="height: 32px; width: 80%;"></div>
                                </div>
                            @endfor
                            <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: auto;">
                                <div class="sk-box" style="height: 36px; width: 110px; border-radius: 9999px;"></div>
                                <div class="sk-box" style="height: 36px; width: 150px; border-radius: 9999px;"></div>
                            </div>
                        </div>
                    </div>

                    {{-- Variant: Report / Kalibrasi / Monthly Summary (Cards + Table) --}}
                    <div class="sk-variant" data-skeleton="report">
                        <div class="sk-header-row">
                            <div class="sk-box" style="height: 28px; width: 260px;"></div>
                            <div style="display: flex; gap: 0.5rem;">
                                <div class="sk-box" style="height: 34px; width: 110px; border-radius: 8px;"></div>
                                <div class="sk-box" style="height: 34px; width: 130px; border-radius: 8px;"></div>
                            </div>
                        </div>
                        <div class="sk-stats-grid">
                            @for ($i = 0; $i < 4; $i++)
                                <div class="sk-card">
                                    <div class="sk-box" style="height: 12px; width: 55%; margin-bottom: 0.65rem;"></div>
                                    <div class="sk-box" style="height: 26px; width: 40%;"></div>
                                </div>
                            @endfor
                        </div>
                        <div class="sk-card" style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                            <div class="sk-box" style="height: 34px; width: 170px;"></div>
                            <div class="sk-box" style="height: 34px; width: 150px;"></div>
                            <div class="sk-box" style="height: 34px; width: 140px;"></div>
                            <div class="sk-box" style="height: 34px; width: 90px; margin-left: auto;"></div>
                        </div>
                        <div class="sk-table-card">
                            <div class="sk-table-row" style="border-bottom-width: 2px;">
                                @for ($rh = 0; $rh < 5; $rh++)
                                    <div class="sk-box" style="height: 16px;"></div>
                                @endfor
                            </div>
                            @for ($rr = 0; $rr < 5; $rr++)
                                <div class="sk-table-row">
                                    <div class="sk-box" style="height: 14px; width: 70%;"></div>
                                    <div class="sk-box" style="height: 14px; width: 90%;"></div>
                                    <div class="sk-box" style="height: 14px; width: 80%;"></div>
                                    <div class="sk-box" style="height: 22px; width: 65%; border-radius: 9999px;"></div>
                                    <div class="sk-box" style="height: 26px; width: 75%;"></div>
                                </div>
                            @endfor
                        </div>
                    </div>

                    {{-- Variant: Traceability / Audit / Compliance --}}
                    <div class="sk-variant" data-skeleton="traceability">
                        <div class="sk-header-row">
                            <div class="sk-box" style="height: 28px; width: 250px;"></div>
                            <div class="sk-box" style="height: 34px; width: 130px;"></div>
                        </div>
                        <div class="sk-card" style="display: flex; gap: 0.75rem; align-items: center;">
                            <div class="sk-box" style="height: 40px; flex: 1;"></div>
                            <div class="sk-box" style="height: 40px; width: 120px;"></div>
                        </div>
                        <div class="sk-grid-3">
                            @for ($t = 0; $t < 3; $t++)
                                <div class="sk-card" style="display: flex; flex-direction: column; gap: 0.65rem;">
                                    <div class="sk-box" style="height: 16px; width: 60%;"></div>
                                    <div class="sk-box" style="height: 14px; width: 90%;"></div>
                                    <div class="sk-box" style="height: 14px; width: 75%;"></div>
                                    <div class="sk-box" style="height: 26px; width: 45%; border-radius: 9999px;"></div>
                                </div>
                            @endfor
                        </div>
                        <div class="sk-table-card">
                            @for ($tr = 0; $tr < 4; $tr++)
                                <div class="sk-table-row">
                                    <div class="sk-box" style="height: 14px; width: 75%;"></div>
                                    <div class="sk-box" style="height: 14px; width: 90%;"></div>
                                    <div class="sk-box" style="height: 14px; width: 80%;"></div>
                                    <div class="sk-box" style="height: 14px; width: 70%;"></div>
                                    <div class="sk-box" style="height: 24px; width: 70%;"></div>
                                </div>
                            @endfor
                        </div>
                    </div>

                    {{-- Variant: Settings (Left Vertical Menu Card + Right Config Panel) --}}
                    <div class="sk-variant" data-skeleton="settings">
                        <div class="sk-header-row">
                            <div class="sk-box" style="height: 28px; width: 210px;"></div>
                        </div>
                        <div class="sk-settings-split">
                            <div class="sk-card" style="display: flex; flex-direction: column; gap: 0.55rem; align-self: start;">
                                <div class="sk-box" style="height: 12px; width: 45%; margin-bottom: 0.25rem;"></div>
                                <div class="sk-box" style="height: 36px; width: 100%; border-radius: 10px;"></div>
                                <div class="sk-box" style="height: 36px; width: 100%; border-radius: 10px;"></div>
                                <div class="sk-box" style="height: 36px; width: 100%; border-radius: 10px;"></div>
                                <div class="sk-box" style="height: 36px; width: 100%; border-radius: 10px;"></div>
                                <div class="sk-box" style="height: 12px; width: 60%; margin-top: 0.5rem; margin-bottom: 0.25rem;"></div>
                                <div class="sk-box" style="height: 36px; width: 100%; border-radius: 10px;"></div>
                                <div class="sk-box" style="height: 36px; width: 100%; border-radius: 10px;"></div>
                                <div class="sk-box" style="height: 36px; width: 100%; border-radius: 10px;"></div>
                            </div>
                            <div class="sk-card" style="flex: 1; display: flex; flex-direction: column; gap: 1rem;">
                                <div class="sk-header-row">
                                    <div>
                                        <div class="sk-box" style="height: 20px; width: 180px; margin-bottom: 0.4rem;"></div>
                                        <div class="sk-box" style="height: 12px; width: 250px;"></div>
                                    </div>
                                    <div class="sk-box" style="height: 36px; width: 150px; border-radius: 9999px;"></div>
                                </div>
                                @for ($s = 0; $s < 4; $s++)
                                    <div class="sk-card" style="background: #f8fafc; display: flex; justify-content: space-between; align-items: center;">
                                        <div style="width: 65%;">
                                            <div class="sk-box" style="height: 15px; width: 55%; margin-bottom: 0.4rem;"></div>
                                            <div class="sk-box" style="height: 11px; width: 85%;"></div>
                                        </div>
                                        <div class="sk-box" style="height: 24px; width: 48px; border-radius: 9999px;"></div>
                                    </div>
                                @endfor
                            </div>
                        </div>
                    </div>

                    {{-- Variant: Table / Laporan Checksheet / Master Data (Default) --}}
                    <div class="sk-variant is-active" data-skeleton="table">
                        <div class="sk-header-row">
                            <div class="sk-box" style="height: 28px; width: 250px;"></div>
                            <div style="display: flex; gap: 0.5rem;">
                                <div class="sk-box" style="height: 34px; width: 110px; border-radius: 8px;"></div>
                                <div class="sk-box" style="height: 34px; width: 130px; border-radius: 8px;"></div>
                            </div>
                        </div>
                        <div class="sk-card" style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                            <div class="sk-box" style="height: 34px; width: 180px;"></div>
                            <div class="sk-box" style="height: 34px; width: 150px;"></div>
                            <div class="sk-box" style="height: 34px; width: 140px;"></div>
                            <div class="sk-box" style="height: 34px; width: 90px; margin-left: auto;"></div>
                        </div>
                        <div class="sk-table-card">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.25rem;">
                                <div class="sk-box" style="height: 28px; width: 140px;"></div>
                                <div class="sk-box" style="height: 30px; width: 210px;"></div>
                            </div>
                            <div class="sk-table-row" style="border-bottom-width: 2px;">
                                <div class="sk-box" style="height: 16px;"></div>
                                <div class="sk-box" style="height: 16px;"></div>
                                <div class="sk-box" style="height: 16px;"></div>
                                <div class="sk-box" style="height: 16px;"></div>
                                <div class="sk-box" style="height: 16px;"></div>
                            </div>
                            @for ($skRow = 0; $skRow < 7; $skRow++)
                                <div class="sk-table-row">
                                    <div class="sk-box" style="height: 14px; width: 70%;"></div>
                                    <div class="sk-box" style="height: 14px; width: 90%;"></div>
                                    <div class="sk-box" style="height: 14px; width: 80%;"></div>
                                    <div class="sk-box" style="height: 22px; width: 65%; border-radius: 9999px;"></div>
                                    <div class="sk-box" style="height: 26px; width: 75%;"></div>
                                </div>
                            @endfor
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Reusable Thermal Print Preview Modal -->
    <div class="modal fade" id="printQrPreviewModal" tabindex="-1" role="dialog" aria-labelledby="printQrPreviewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document">
            <div class="modal-content shadow border-0">
                <div class="modal-header bg-primary text-white border-0 py-3">
                    <h5 class="modal-title font-weight-bold" id="printQrPreviewModalLabel">
                        <i class="fas fa-print mr-2"></i> Pratinjau Label Cetak Plating
                    </h5>
                    <button type="button" class="close text-white font-weight-bold" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4 bg-light d-flex flex-row flex-wrap justify-content-center align-items-start gap-3" id="printQrPreviewModalBody" style="min-height: 200px; max-height: 80vh; overflow-y: auto;">
                    <!-- Content loaded dynamically -->
                </div>
                <div class="modal-footer border-0 bg-white py-3">
                    <button type="button" class="btn btn-secondary font-weight-bold shadow-sm" data-dismiss="modal">
                        <i class="fas fa-times mr-1"></i> Batal
                    </button>
                    <button type="button" class="btn btn-primary font-weight-bold shadow-sm" id="btnPrintModalAction">
                        <i class="fas fa-print mr-1"></i> Cetak Label
                    </button>
                </div>
            </div>
        </div>
    </div>

    <style>
        /* Print Preview Scoped Styles for Modal Content */
        #printQrPreviewModal .print-pages {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 20px;
            width: 100%;
        }

        #printQrPreviewModal .label-container {
            display: flex !important;
            flex-direction: row !important;
            flex-wrap: wrap !important;
            justify-content: flex-start !important;
            align-content: flex-start !important;
            gap: 15px !important;
            width: 715px !important;
            height: 1045px !important;
            background-color: #ffffff !important;
            border: 1px solid #ccc !important;
            padding: 30px !important;
            box-sizing: border-box !important;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1) !important;
            position: relative;
        }

        #printQrPreviewModal .thermal-label {
            background-color: #ffffff;
            width: 320px !important;
            height: 230px !important;
            padding: 8px 10px !important;
            border: 1.5px dashed #000 !important;
            border-radius: 4px;
            box-sizing: border-box;
            position: relative;
            color: #000 !important;
            font-family: 'Courier New', Courier, monospace !important;
            display: flex !important;
            flex-direction: column !important;
            justify-content: space-between !important;
        }

        #printQrPreviewModal .label-header {
            text-align: center;
            font-weight: bold;
            font-size: 13px !important;
            border-bottom: 2px solid #000 !important;
            padding-bottom: 4px !important;
            margin-bottom: 6px !important;
            letter-spacing: 0.5px;
            color: #000 !important;
        }

        #printQrPreviewModal .label-content {
            display: flex !important;
            align-items: stretch !important;
            gap: 8px !important;
            flex-grow: 1 !important;
        }

        #printQrPreviewModal .qr-section {
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            justify-content: center !important;
            width: 100px !important;
            flex-shrink: 0 !important;
        }

        #printQrPreviewModal .qr-image {
            width: 90px !important;
            height: 90px !important;
            object-fit: contain;
            border: 1px solid #000 !important;
            padding: 1px !important;
        }

        #printQrPreviewModal .qr-text {
            font-size: 6.5px !important;
            font-weight: bold !important;
            word-break: break-all;
            text-align: center;
            margin-top: 3px !important;
            color: #000 !important;
            max-width: 90px !important;
            line-height: 1.1 !important;
        }

        #printQrPreviewModal .details-section {
            flex-grow: 1 !important;
            width: 0 !important;
            display: flex !important;
        }

        #printQrPreviewModal .details-table {
            width: 100% !important;
            height: 100% !important;
            border-collapse: collapse !important;
            border: 1.5px solid #000 !important;
        }

        #printQrPreviewModal .details-table td {
            font-family: 'Courier New', Courier, monospace !important;
            font-size: 8px !important;
            font-weight: bold !important;
            padding: 2px 3px !important;
            vertical-align: middle !important;
            color: #000 !important;
            border: 1.5px solid #000 !important;
        }

        #printQrPreviewModal .details-table td.label {
            width: 45% !important;
            text-transform: uppercase;
            white-space: nowrap;
        }

        #printQrPreviewModal .details-table td.value {
            width: 55% !important;
            word-break: break-word;
        }

        #printQrPreviewModal .label-footer {
            margin-top: 6px !important;
            border-top: 1px dashed #000 !important;
            padding-top: 4px !important;
            text-align: center;
            font-size: 7.5px !important;
            font-weight: bold !important;
            color: #000 !important;
        }
    </style>

    <script>
        function printQrLabel(url) {
            let iframe = document.getElementById('print-iframe');
            if (!iframe) {
                iframe = document.createElement('iframe');
                iframe.id = 'print-iframe';
                iframe.style.position = 'absolute';
                iframe.style.width = '0px';
                iframe.style.height = '0px';
                iframe.style.border = 'none';
                document.body.appendChild(iframe);
            }
            iframe.src = url;
            iframe.onload = function() {
                iframe.contentWindow.focus();
                iframe.contentWindow.print();
            };
        }

        function showPrintPreview(url) {
            $('#printQrPreviewModalBody').html(
                window.renderModalSkeleton ? window.renderModalSkeleton('preview') : '<div class="sk-modal-wrap"><div class="sk-modal-card"><div class="sk-box" style="height: 220px; width: 100%;"></div></div></div>'
            );
            $('#printQrPreviewModal').modal('show');
            
            $.get(url, function(html) {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const printPages = doc.querySelector('.print-pages');
                if (printPages) {
                    $('#printQrPreviewModalBody').html(printPages.innerHTML);
                    $('#btnPrintModalAction').attr('onclick', `printQrLabel('${url}')`);
                } else {
                    const labelContainer = doc.querySelector('.label-container');
                    if (labelContainer) {
                        $('#printQrPreviewModalBody').html(labelContainer.innerHTML);
                        $('#btnPrintModalAction').attr('onclick', `printQrLabel('${url}')`);
                    } else {
                        $('#printQrPreviewModalBody').html('<div class="alert alert-danger">Gagal memuat format label.</div>');
                    }
                }
            }).fail(function() {
                $('#printQrPreviewModalBody').html('<div class="alert alert-danger">Gagal memuat pratinjau dari server.</div>');
            });
        }

        window.formatInitialsInput = function(value) {
            if (!value) return '';
            const clean = value.replace(/[^a-zA-Z]/g, '').toUpperCase();
            if (!clean) return '';
            const chunks = clean.match(/.{1,2}/g) || [];
            return chunks.join(' / ');
        };

        document.addEventListener('input', function(e) {
            if (e.target && (
                e.target.name === 'injection_initials' || 
                e.target.name === 'plating_initials' || 
                e.target.name === 'operator_initials' || 
                e.target.id === 'operatorInitialsInput' || 
                e.target.id === 'injectionInitialsInput' || 
                e.target.id === 'platingInitialsInput' || 
                e.target.id === 'operator_initials_edit' || 
                e.target.id === 'plating_initials_edit' || 
                e.target.classList.contains('initials-format')
            )) {
                const val = e.target.value;
                const formatted = window.formatInitialsInput(val);
                if (formatted !== val) {
                    e.target.value = formatted;
                }
            }
        });
    </script>

    @stack('fusioncharts')
    <script src="{{ asset('js/checksheet/approval-guard.js') }}"></script>
    @include('partials.pending_approval_modal')
    @include('partials.user_profile_modal')
    @stack('scripts')
    <script src="{{ asset('js/vendor/instant-navigation.js') }}" defer></script>

</body>

</html>
