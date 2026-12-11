@php
    $canViewAllPlants = auth()->check() && in_array(auth()->user()->role, ['admin', 'manager', 'asst_manager', 'supervisor', 'kashift', 'karu_qc']);

    $canInputAllPlants = auth()->check() && in_array(auth()->user()->role, ['admin', 'manager', 'asst_manager', 'supervisor', 'kashift', 'karu_qc']);
@endphp

<style>
    .main-nav {
        margin: 0 !important;
        padding: 0 !important;
        list-style: none !important;
    }
    @media (min-width: 992px) {
        .main-nav {
            display: flex !important;
            flex-direction: row !important;
            flex-wrap: nowrap !important;
            align-items: center !important;
            height: 100% !important;
        }
        .main-nav > li {
            position: relative;
            margin: 0 2px;
            z-index: 1001;
            height: 100% !important;
            display: flex !important;
            align-items: center !important;
        }
        .main-nav > li > a {
            font-family: 'Inter', sans-serif !important;
            color: rgba(255, 255, 255, 0.85) !important;
            padding: 0 0.9rem !important;
            height: 38px !important;
            line-height: 38px !important;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            transition: background 0.2s ease, color 0.2s ease;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            white-space: nowrap !important;
            flex-shrink: 0 !important;
            border-radius: 4px;
            text-decoration: none !important;
            border: 0 !important;
            outline: none !important;
            box-shadow: none !important;
            box-sizing: border-box !important;
        }
    }
    .main-nav i,
    #topbar-nav-menu i,
    .main-nav .fas,
    .main-nav .fa,
    #topbar-nav-menu .fas,
    #topbar-nav-menu .fa {
        font-family: "Font Awesome 5 Free" !important;
        font-weight: 900 !important;
        font-style: normal !important;
        display: inline-block !important;
        font-size: 0.85rem !important;
        line-height: 1 !important;
        width: 1.1em !important;
        text-align: center !important;
        margin-right: 0.35rem !important;
        flex-shrink: 0 !important;
        opacity: 0.9;
    }
</style>

<nav class="navbar topbar shadow px-4 d-flex align-items-center justify-content-between flex-nowrap" style="position: fixed; top: 0; left: 0; width: 100%; z-index: 1030; height: 60px; min-height: 60px;">
    <div class="d-flex align-items-center flex-grow-1">
        <button class="menu-toggle mr-2" id="mobile-menu-toggle">
            <i class="fas fa-bars"></i>
        </button>
        <a class="sidebar-brand d-flex align-items-center text-decoration-none mr-3" href="{{ url('/') }}" style="border: none !important; outline: none !important; background: transparent !important; box-shadow: none !important;">
            <div class="sidebar-brand-text font-weight-bold text-white h6 mb-0" style="border: none !important; outline: none !important; background: transparent !important;">QC APPS</div>
        </a>
        @if(auth()->check() && auth()->user()->plant)
            <div class="px-2 py-1 rounded text-white small font-weight-bold mr-4"
                style="font-size: 0.65rem; border: 1px solid rgba(255,255,255,0.4) !important; background: transparent !important; outline: none !important; box-shadow: none !important;">
                {{ strtoupper(auth()->user()->plant->name) }}
            </div>
        @endif

        <div class="nav-menu-container flex-grow-1" id="topbar-nav-menu" style="z-index: 1000;">
            <ul class="main-nav list-unstyled mb-0">
                    @foreach($dynamicMenus ?? [] as $menu)
                        @php
                            $menuRoutePath = trim($menu->route, '/');
                            $isActive = false;
                            
                            if ($menu->route && $menu->route !== '#') {
                                if ($menuRoutePath === '') { // Root path '/'
                                    $isActive = request()->is('/');
                                } else {
                                    $isActive = request()->is($menuRoutePath . '*') || request()->routeIs($menu->route);
                                }
                            }

                            if (!$isActive) {
                                foreach($menu->children as $c) {
                                    $cPath = trim($c->route, '/');
                                    if ($c->route && $c->route !== '#' && $cPath !== '') {
                                        if (request()->is($cPath . '*') || request()->routeIs($c->route)) { $isActive = true; break; }
                                    } elseif ($c->route === '/' || $cPath === '') {
                                        if (request()->is('/')) { $isActive = true; break; }
                                    }
                                    
                                    foreach($c->children as $gc) {
                                        $gcPath = trim($gc->route, '/');
                                        if ($gc->route && $gc->route !== '#' && $gcPath !== '') {
                                            if (request()->is($gcPath . '*') || request()->routeIs($gc->route)) { $isActive = true; break; }
                                        } elseif ($gc->route === '/' || $gcPath === '') {
                                            if (request()->is('/')) { $isActive = true; break; }
                                        }
                                    }
                                    if ($isActive) break;
                                }
                            }
                        @endphp
                        
                        @php
                            $hasMenuRoute = !empty($menu->route) && $menu->route !== '#';
                            $menuRouteValid = $hasMenuRoute ? Route::has($menu->route) : false;
                            $menuIsDev = $hasMenuRoute && !$menuRouteValid;
                            $menuIsMaint = $menu->is_maintenance || $menuIsDev;
                            $menuMaintMsg = $menu->maintenance_message ?: ($menuIsDev ? 'Menu ' . $menu->name . ' sedang dalam tahap pengembangan dan belum dapat diakses.' : 'Modul ini sedang dalam pemeliharaan.');
                            $menuUrl = $menuRouteValid ? route($menu->route) : '#';
                        @endphp

                        @if($menu->children->isEmpty())
                            <li class="{{ $isActive ? 'active' : '' }}">
                                <a href="{{ $menuUrl }}" 
                                @if($menuIsMaint) 
                                    class="menu-maintenance-trigger" 
                                    data-message="{{ $menuMaintMsg }}"
                                    onclick="return false;" 
                                @endif>
                                <i class="{{ $menu->icon }} mr-1"></i> {{ $menu->name }}
                                </a>
                            </li>
                        @else
                            <li class="dropdown-item-hover @if($menuIsMaint) menu-maintenance @endif">
                                <a href="#" class="{{ $isActive ? 'expanded' : '' }} @if($menuIsMaint) menu-maintenance-trigger @endif"
                                @if($menuIsMaint) 
                                    data-message="{{ $menuMaintMsg }}"
                                    onclick="return false;" 
                                @endif>
                                <i class="{{ $menu->icon }} mr-1"></i> {{ $menu->name }} <i class="fas fa-chevron-down ml-1 small"></i>
                                </a>
                                <ul class="dropdown-menu">
                                     @foreach($menu->children as $child)
                                        @php
                                            $childPlant = $child->plant_code ?: request('plant');
                                            $hasChildRoute = !empty($child->route) && $child->route !== '#';
                                            $childRouteValid = $hasChildRoute ? Route::has($child->route) : false;
                                            $childIsDev = $hasChildRoute && !$childRouteValid;
                                            $childIsMaint = $child->is_maintenance || $childIsDev;
                                            $childMaintMsg = $child->maintenance_message ?: ($childIsDev ? 'Menu ' . $child->name . ' sedang dalam tahap pengembangan dan belum dapat diakses.' : 'Modul ini sedang dalam pemeliharaan.');
                                            $childUrl = $childRouteValid ? route($child->route, $childPlant ? ['plant' => $childPlant] : []) : '#';
                                        @endphp
                                        @if($child->children->isEmpty())
                                            <li>
                                                <a class="dropdown-item @if($childIsMaint) menu-maintenance-trigger @endif" href="{{ $childUrl }}"
                                                    @if($childIsMaint) 
                                                    data-message="{{ $childMaintMsg }}"
                                                    onclick="return false;" 
                                                    @endif>
                                                    {{ $child->name }}
                                                </a>
                                            </li>
                                        @else
                                            <li class="has-submenu">
                                                <a href="#" class="dropdown-item d-flex justify-content-between">{{ $child->name }} <i class="fas fa-chevron-right small"></i></a>
                                                <ul class="dropdown-menu sub-menu">
                                                    @foreach($child->children as $grand)
                                                        @php
                                                            $grandPlant = $grand->plant_code ?: $childPlant ?: request('plant');
                                                            $hasGrandRoute = !empty($grand->route) && $grand->route !== '#';
                                                            $grandRouteValid = $hasGrandRoute ? Route::has($grand->route) : false;
                                                            $grandIsDev = $hasGrandRoute && !$grandRouteValid;
                                                            $grandIsMaint = $grand->is_maintenance || $grandIsDev;
                                                            $grandMaintMsg = $grand->maintenance_message ?: ($grandIsDev ? 'Menu ' . $grand->name . ' sedang dalam tahap pengembangan dan belum dapat diakses.' : 'Modul ini sedang dalam pemeliharaan.');
                                                            $grandUrl = $grandRouteValid ? route($grand->route, $grandPlant ? ['plant' => $grandPlant] : []) : '#';
                                                        @endphp
                                                        @if($grand->children->isEmpty())
                                                            <li>
                                                                <a class="dropdown-item @if($grandIsMaint) menu-maintenance-trigger @endif" href="{{ $grandUrl }}"
                                                                @if($grandIsMaint) 
                                                                    data-message="{{ $grandMaintMsg }}"
                                                                    onclick="return false;" 
                                                                @endif>
                                                                {{ $grand->name }}
                                                            </a>
                                                            </li>
                                                        @else
                                                            <li class="has-submenu">
                                                                <a href="#" class="dropdown-item d-flex justify-content-between">{{ $grand->name }} <i class="fas fa-chevron-right small"></i></a>
                                                                <ul class="dropdown-menu sub-menu">
                                                                    @foreach($grand->children as $sub)
                                                                        @php
                                                                            $subPlant = $sub->plant_code ?: $grandPlant;
                                                                            $hasSubRoute = !empty($sub->route) && $sub->route !== '#';
                                                                            $subRouteValid = $hasSubRoute ? Route::has($sub->route) : false;
                                                                            $subIsDev = $hasSubRoute && !$subRouteValid;
                                                                            $subIsMaint = $sub->is_maintenance || $subIsDev;
                                                                            $subMaintMsg = $sub->maintenance_message ?: ($subIsDev ? 'Menu ' . $sub->name . ' sedang dalam tahap pengembangan dan belum dapat diakses.' : 'Modul ini sedang dalam pemeliharaan.');
                                                                            $subUrl = $subRouteValid ? route($sub->route, $subPlant ? ['plant' => $subPlant] : []) : '#';
                                                                        @endphp
                                                                        @if($sub->children->isEmpty())
                                                                            <li>
                                                                                <a class="dropdown-item @if($subIsMaint) menu-maintenance-trigger @endif" href="{{ $subUrl }}"
                                                                                @if($subIsMaint) 
                                                                                    data-message="{{ $subMaintMsg }}"
                                                                                    onclick="return false;" 
                                                                                @endif>
                                                                                {{ $sub->name }}
                                                                                </a>
                                                                            </li>
                                                                        @else
                                                                            <li class="has-submenu">
                                                                                <a href="#" class="dropdown-item d-flex justify-content-between">{{ $sub->name }} <i class="fas fa-chevron-right small"></i></a>
                                                                                <ul class="dropdown-menu sub-menu">
                                                                                    @foreach($sub->children as $deep)
                                                                                        @php
                                                                                            $deepPlant = $deep->plant_code ?: $subPlant;
                                                                                            $hasDeepRoute = !empty($deep->route) && $deep->route !== '#';
                                                                                            $deepRouteValid = $hasDeepRoute ? Route::has($deep->route) : false;
                                                                                            $deepIsDev = $hasDeepRoute && !$deepRouteValid;
                                                                                            $deepIsMaint = $deep->is_maintenance || $deepIsDev;
                                                                                            $deepMaintMsg = $deep->maintenance_message ?: ($deepIsDev ? 'Menu ' . $deep->name . ' sedang dalam tahap pengembangan dan belum dapat diakses.' : 'Modul ini sedang dalam pemeliharaan.');
                                                                                            $deepUrl = $deepRouteValid ? route($deep->route, $deepPlant ? ['plant' => $deepPlant] : []) : '#';
                                                                                        @endphp
                                                                                        <li>
                                                                                            <a class="dropdown-item @if($deepIsMaint) menu-maintenance-trigger @endif" href="{{ $deepUrl }}"
                                                                                            @if($deepIsMaint) 
                                                                                                data-message="{{ $deepMaintMsg }}"
                                                                                                onclick="return false;" 
                                                                                            @endif>
                                                                                            {{ $deep->name }}
                                                                                            </a>
                                                                                        </li>
                                                                                    @endforeach
                                                                                </ul>
                                                                            </li>
                                                                        @endif
                                                                    @endforeach
                                                                </ul>
                                                            </li>
                                                        @endif
                                                    @endforeach
                                                </ul>
                                            </li>
                                        @endif
                                    @endforeach
                                </ul>
                            </li>
                        @endif
                    @endforeach
                </ul>
        </div>
    </div>

    <div class="d-flex align-items-center flex-shrink-0">
        <div class="dropdown no-arrow mx-2">
            <a class="nav-link dropdown-toggle text-white p-0" href="#" id="alertsDropdown" role="button"
                data-toggle="dropdown">
                <i class="fas fa-bell fa-fw" style="font-size: 1.4rem;"></i>
                <span class="badge badge-danger badge-counter d-none" id="notification-badge">0</span>
            </a>
            <div class="dropdown-menu dropdown-menu-right shadow notif-nav-dropdown" aria-labelledby="alertsDropdown">
                <div class="notif-nav-header px-3 py-2 d-flex align-items-center justify-content-between">
                    <span class="font-weight-bold text-dark" style="font-size: 0.9rem;">Notifications</span>
                    <span class="text-muted" style="font-size: 0.72rem;">Approvals &amp; Info</span>
                </div>
                <div id="notification-list">
                    <div class="text-center p-4 small text-muted">Loading notifications...</div>
                </div>
                <div class="d-flex justify-content-between border-top notif-nav-footer">
                    <a class="dropdown-item text-center small text-muted border-right py-2" href="#" id="mark-all-read">
                        <i class="fas fa-check-double mr-1"></i> Mark Read
                    </a>
                    <a class="dropdown-item text-center small text-danger py-2" href="#" id="clear-all-notifications">
                        <i class="fas fa-trash-alt mr-1"></i> Clear All
                    </a>
                </div>
            </div>
        </div>

        <div class="topbar-divider d-none d-sm-block mx-3"
            style="height: 24px; width: 1px; background: rgba(255,255,255,0.2);"></div>

        <div class="dropdown no-arrow d-flex align-items-center">
            <a class="dropdown-toggle d-flex align-items-center text-decoration-none" href="#" id="userDropdown"
                role="button" data-toggle="dropdown">
                <div class="text-right mr-2 d-none d-lg-block">
                    <div id="topbar-user-name" class="text-white font-weight-bold" style="font-size: 0.85rem; line-height: 1.1;">
                        {{ Auth::user()->name ?? 'User' }}
                    </div>
                    <div class="text-white-50 small" style="font-size: 0.65rem;">
                        {{ Auth::user()->role_display_name ?? strtoupper(Auth::user()->role ?? 'STAFF') }}
                    </div>
                </div>
                <img class="img-profile rounded-circle"
                    style="width: 32px; height: 32px; border: 2px solid rgba(255,255,255,0.3);"
                    src="{{ asset('startbootstrap-sb-admin-2-gh-pages/img/undraw_profile.svg') }}">
            </a>
            <div class="dropdown-menu dropdown-menu-right shadow user-nav-dropdown" aria-labelledby="userDropdown">
                <div class="user-nav-header px-3 py-2">
                    <div id="dropdown-user-name" class="font-weight-bold text-dark" style="font-size: 0.85rem; line-height: 1.2;">
                        {{ Auth::user()->name ?? 'User' }}
                    </div>
                    <div class="text-muted" style="font-size: 0.7rem;">
                        {{ Auth::user()->role_display_name ?? strtoupper(Auth::user()->role ?? 'STAFF') }}
                        @if(Auth::check() && Auth::user()->plant)
                            &middot; {{ Auth::user()->plant->name }}
                        @endif
                        @if(Auth::check() && Auth::user()->initials)
                            &middot; <span class="font-weight-bold text-primary">{{ Auth::user()->initials }}</span>
                        @endif
                    </div>
                </div>
                <div class="dropdown-divider my-1"></div>
                <a class="dropdown-item" href="#" data-toggle="modal" data-target="#modalUserProfile">
                    <i class="fas fa-user-cog fa-sm fa-fw mr-2"></i> My Profile
                </a>
                <a class="dropdown-item btn-logout" href="#">
                    <i class="fas fa-sign-out-alt fa-sm fa-fw mr-2"></i> Logout
                </a>
            </div>
        </div>
    </div>
</nav>

@push('scripts')
    <script id="layouts-topbar-data" type="application/json"
        data-notifications-index-url="{{ route('notifications.index') }}"
        data-mark-all-read-url="{{ route('notifications.mark-all-read') }}"
        data-clear-all-notifications-url="{{ route('notifications.clear-all') }}"
        data-mark-as-read-url-template="{{ route('notifications.mark-as-read', ['id' => ':id']) }}"
        data-default-avatar-url="{{ asset('startbootstrap-sb-admin-2-gh-pages/img/undraw_profile.svg') }}">
        {}
    </script>
    <script>
        (function() {
            const dataEl = document.getElementById('layouts-topbar-data');
            if (dataEl) {
                window.__LAYOUTS_TOPBAR__ = {
                    notificationsIndexUrl: dataEl.getAttribute('data-notifications-index-url'),
                    notificationsMarkAllReadUrl: dataEl.getAttribute('data-mark-all-read-url'),
                    notificationsClearAllUrl: dataEl.getAttribute('data-clear-all-notifications-url'),
                    markAsReadUrlTemplate: dataEl.getAttribute('data-mark-as-read-url-template'),
                    defaultAvatarUrl: dataEl.getAttribute('data-default-avatar-url')
                };
            }

            // Maintenance / Dev Alert Handler (Delegated listener)
            $(document).on('click', '.menu-maintenance-trigger', function(e) {
                e.preventDefault();
                e.stopPropagation();
                var msg = $(this).attr('data-message') || 'Menu ini sedang dalam tahap pengembangan dan belum dapat diakses.';
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'info',
                        title: 'Tahap Pengembangan',
                        text: msg,
                        confirmButtonColor: '#4e73df',
                        confirmButtonText: 'Mengerti'
                    });
                } else {
                    alert(msg);
                }
                return false;
            });
        })();
    </script>
    <script src="{{ asset('js/layouts/layouts-topbar.js') }}?v={{ filemtime(public_path('js/layouts/layouts-topbar.js')) }}"></script>
@endpush

    <style>
        #notification-list {
            max-height: 440px;
            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: #cbd5e1 transparent;
        }

        #notification-list::-webkit-scrollbar {
            width: 6px;
        }

        #notification-list::-webkit-scrollbar-track {
            background: transparent;
        }

        #notification-list::-webkit-scrollbar-thumb {
            background-color: #cbd5e1;
            border-radius: 9999px;
        }

        .notif-nav-dropdown {
            background-color: #ffffff !important;
            border: none !important;
            border-radius: 14px !important;
            box-shadow: 0 14px 34px rgba(15, 23, 42, 0.16), 0 2px 8px rgba(15, 23, 42, 0.08) !important;
            width: 560px !important;
            min-width: 560px !important;
            max-width: calc(100vw - 24px) !important;
            padding: 0 !important;
            margin-top: 20px !important;
            overflow: visible !important;
        }

        @media (max-width: 640px) {
            .notif-nav-dropdown {
                width: calc(100vw - 24px) !important;
                min-width: 0 !important;
            }
        }

        .notif-nav-dropdown::before {
            content: "";
            position: absolute;
            top: -9px;
            right: 8px;
            width: 22px;
            height: 10px;
            background-color: transparent;
            background-repeat: no-repeat;
            background-size: 100% 100%;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 22 10'%3E%3Cpath d='M0 10 C6 10 9 2 11 0 C13 2 16 10 22 10 Z' fill='%23ffffff'/%3E%3C/svg%3E");
            filter: drop-shadow(0 -2px 3px rgba(15, 23, 42, 0.1));
            pointer-events: none;
        }

        .notif-nav-header {
            border-bottom: 1px solid #e2e8f0;
            background: #ffffff;
            border-top-left-radius: 14px;
            border-top-right-radius: 14px;
        }

        .notif-nav-footer {
            border-top: 1px solid #e2e8f0 !important;
            background: #f8fafc;
            border-bottom-left-radius: 14px;
            border-bottom-right-radius: 14px;
            overflow: hidden;
        }

        .notif-nav-dropdown .notification-item {
            white-space: normal !important;
            padding: 0.85rem 1rem !important;
            border: 0 !important;
            border-bottom: 1px solid #f1f5f9 !important;
            align-items: flex-start !important;
            gap: 0.85rem;
            color: #1e293b !important;
            background-color: #ffffff !important;
            outline: none !important;
            box-shadow: none !important;
        }

        .notif-nav-dropdown .notification-item:last-child {
            border-bottom: 0 !important;
        }

        .notif-nav-dropdown .notification-item:hover,
        .notif-nav-dropdown .notification-item.is-unread:hover,
        .notif-nav-dropdown .notification-item:focus,
        .notif-nav-dropdown .notification-item:active {
            background-color: #f1f5f9 !important;
            color: #0f172a !important;
            box-shadow: none !important;
            outline: none !important;
            cursor: pointer;
        }

        .notif-nav-footer .dropdown-item {
            background-color: transparent !important;
            outline: none !important;
            box-shadow: none !important;
        }

        .notif-nav-footer .dropdown-item:hover,
        .notif-nav-footer .dropdown-item:focus,
        .notif-nav-footer .dropdown-item:active {
            background-color: #e2e8f0 !important;
        }

        .notif-profile-col {
            width: 96px;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }

        .notif-profile-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #e2e8f0;
            margin-bottom: 0.35rem;
        }

        .notif-profile-name {
            font-size: 0.72rem;
            font-weight: 700;
            color: #1e293b;
            line-height: 1.2;
            word-break: break-word;
        }

        .notif-profile-role {
            font-size: 0.62rem;
            color: #64748b;
            font-weight: 600;
            text-transform: uppercase;
            margin-top: 0.15rem;
            line-height: 1.15;
        }

        .notif-meta-row {
            display: flex;
            flex-wrap: wrap;
            gap: 0.35rem;
            margin-top: 0.35rem;
        }

        .notif-meta-chip {
            display: inline-flex;
            align-items: center;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            color: #334155;
            font-size: 0.7rem;
            padding: 0.15rem 0.5rem;
            border-radius: 6px;
            line-height: 1.25;
        }

        .line-clamp-notification {
            display: -webkit-box;
            -webkit-line-clamp: 4;
            line-clamp: 4;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .main-nav > li {
            position: relative;
            margin: 0 2px;
            z-index: 1001;
            height: 100%;
            display: flex;
            align-items: center;
        }

        .main-nav > li > a {
            font-family: 'Inter', sans-serif !important;
            color: rgba(255, 255, 255, 0.85) !important;
            padding: 0 0.9rem !important;
            height: 38px !important;
            line-height: 38px !important;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            transition: background 0.2s ease, color 0.2s ease;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            white-space: nowrap !important;
            flex-shrink: 0 !important;
            border-radius: 4px;
            text-decoration: none !important;
            border: 0 !important;
            outline: none !important;
            box-shadow: none !important;
            box-sizing: border-box !important;
        }

        .main-nav > li > a:hover,
        .main-nav > li.dropdown-item-hover > a.expanded {
            color: #ffffff !important;
            background: rgba(255, 255, 255, 0.15) !important;
            border: 0 !important;
            outline: none !important;
            box-shadow: none !important;
        }

        .main-nav > li.active > a {
            color: #ffffff !important;
            background: rgba(255, 255, 255, 0.25) !important;
            border: 0 !important;
            outline: none !important;
            box-shadow: none !important;
        }

        .main-nav i,
        #topbar-nav-menu i,
        .main-nav .fas,
        .main-nav .fa,
        #topbar-nav-menu .fas,
        #topbar-nav-menu .fa {
            font-family: "Font Awesome 5 Free" !important;
            font-weight: 900 !important;
            font-style: normal !important;
            display: inline-block !important;
            font-size: 0.85rem !important;
            line-height: 1 !important;
            width: 1.1em !important;
            text-align: center !important;
            margin-right: 0.35rem !important;
            flex-shrink: 0 !important;
            opacity: 0.9;
        }

        #topbar-nav-menu .dropdown-menu,
        #topbar-nav-menu .dropdown-menu .sub-menu {
            background-color: #4e73df !important;
            border: none;
            box-shadow: 0 0.5rem 1.75rem 0 rgba(0, 0, 0, 0.25);
            min-width: 250px !important;
            max-height: 75vh; /* Responsive max height */
            overflow-y: auto;  /* Enable vertical scroll */
            scrollbar-width: thin;
            scrollbar-color: rgba(255, 255, 255, 0.3) transparent;
            z-index: 1050 !important;
            border-radius: 6px !important;
        }

        #topbar-nav-menu .dropdown-menu::-webkit-scrollbar {
            width: 6px;
        }
        #topbar-nav-menu .dropdown-menu::-webkit-scrollbar-track {
            background: transparent;
        }
        #topbar-nav-menu .dropdown-menu::-webkit-scrollbar-thumb {
            background-color: rgba(255, 255, 255, 0.3);
            border-radius: 10px;
        }
        #topbar-nav-menu .dropdown-menu::-webkit-scrollbar-thumb:hover {
            background-color: rgba(255, 255, 255, 0.5);
        }

        #topbar-nav-menu .dropdown-item,
        #topbar-nav-menu .dropdown-menu .dropdown-item {
            color: #ffffff !important;
            padding-top: 6px !important;    /* Compact padding */
            padding-bottom: 6px !important; /* Compact padding */
            padding-left: 14px !important;
            padding-right: 14px !important;
            white-space: nowrap !important; /* Ensure long menu names don't wrap awkwardly */
            font-size: 0.81rem !important;
        }

        #topbar-nav-menu .dropdown-item:hover,
        #topbar-nav-menu .dropdown-item:active,
        #topbar-nav-menu .dropdown-item:focus {
            background-color: rgba(255, 255, 255, 0.15) !important;
            color: #ffffff !important;
            outline: none;
            box-shadow: none;
        }

        #topbar-nav-menu a:focus,
        #topbar-nav-menu a:active,
        .dropdown-item:focus,
        .dropdown-item:active {
            outline: none !important;
            box-shadow: none !important;
        }

        #topbar-nav-menu .dropdown-divider {
            border-top: 1px solid rgba(255, 255, 255, 0.2);
        }

        #topbar-nav-menu .dropdown-item i {
            color: rgba(255, 255, 255, 0.7);
        }

        #topbar-nav-menu .dropdown-item:hover i {
            color: #ffffff;
        }

        .user-nav-dropdown {
            background-color: #ffffff !important;
            background-image: none !important;
            border: none !important;
            border-radius: 14px !important;
            box-shadow: 0 14px 34px rgba(15, 23, 42, 0.16), 0 2px 8px rgba(15, 23, 42, 0.08) !important;
            min-width: 220px !important;
            padding: 0.45rem 0 !important;
            margin-top: 20px !important;
            overflow: visible !important;
        }

        .user-nav-dropdown::before {
            content: "";
            position: absolute;
            top: -9px;
            right: 10px;
            width: 22px;
            height: 10px;
            background-color: transparent;
            background-repeat: no-repeat;
            background-size: 100% 100%;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 22 10'%3E%3Cpath d='M0 10 C6 10 9 2 11 0 C13 2 16 10 22 10 Z' fill='%23ffffff'/%3E%3C/svg%3E");
            filter: drop-shadow(0 -2px 3px rgba(15, 23, 42, 0.1));
            pointer-events: none;
        }

        .user-nav-dropdown .dropdown-divider {
            border-top: 1px solid #e2e8f0 !important;
        }

        .user-nav-dropdown .dropdown-item {
            color: #1e293b !important;
            font-size: 0.82rem !important;
            font-weight: 500;
            padding: 0.5rem 1rem !important;
        }

        .user-nav-dropdown .dropdown-item i {
            color: #64748b !important;
        }

        .user-nav-dropdown .dropdown-item:hover,
        .user-nav-dropdown .dropdown-item:focus,
        .user-nav-dropdown .dropdown-item:active {
            background-color: #f1f5f9 !important;
            color: #0f172a !important;
        }

        .user-nav-dropdown .dropdown-item:hover i {
            color: #0f172a !important;
        }

        .dropdown-item-hover .dropdown-menu {
            display: none;
            opacity: 0;
            transition: opacity 0.15s ease;
            margin-top: 0 !important;
            z-index: 1000;
        }

        .dropdown-item-hover .dropdown-menu.show {
            display: block;
            opacity: 1;
        }

        .has-submenu>.sub-menu {
            position: static !important; /* Make nested menu inline/accordion style */
            width: 100% !important;
            box-shadow: none !important;
            background: rgba(0, 0, 0, 0.08) !important;
            margin: 0 !important;
            padding-left: 10px;
            display: none;
        }

        .has-submenu>.sub-menu.show {
            display: block;
        }

        .badge-counter {
            position: absolute;
            transform: translate(50%, -50%);
            transform-origin: top right;
            top: 10% !important;
            right: 10% !important;
            margin-top: 0;
        }

        @media (max-width: 991.98px) {
            .nav-menu-container:not(.show) {
                display: none !important;
            }

            #topbar-nav-menu {
                position: absolute !important;
                top: 60px !important;
                left: 0 !important;
                right: 0 !important;
                width: 100% !important;
                background: linear-gradient(180deg, #4e73df 0%, #224abe 100%) !important;
                z-index: 1050 !important;
                padding: 10px 0 20px 0 !important;
                box-shadow: 0 1rem 3rem rgba(0, 0, 0, 0.3) !important;
                max-height: calc(100vh - 60px) !important;
                overflow-y: auto !important;
            }

            #topbar-nav-menu.show {
                display: block !important;
            }

            .main-nav {
                display: flex !important;
                flex-direction: column !important;
                align-items: stretch !important;
                width: 100% !important;
                height: auto !important;
            }

            .main-nav > li {
                width: 100% !important;
                display: block !important;
                height: auto !important;
                border-bottom: 1px solid rgba(255, 255, 255, 0.15) !important;
                margin: 0 !important;
            }

            .main-nav > li:last-child {
                border-bottom: none !important;
            }

            .main-nav > li > a {
                padding: 12px 20px !important;
                font-size: 0.85rem !important;
                display: flex !important;
                justify-content: flex-start !important;
                align-items: center !important;
                text-transform: uppercase !important;
                letter-spacing: 0.5px !important;
                color: rgba(255, 255, 255, 0.9) !important;
                width: 100% !important;
                height: auto !important;
                line-height: normal !important;
                text-decoration: none !important;
            }

            #topbar-nav-menu .dropdown-menu {
                display: none;
                position: static !important;
                float: none !important;
                width: 100% !important;
                background: rgba(0, 0, 0, 0.1) !important;
                border-radius: 0;
                padding: 0;
                margin: 0 !important;
                box-shadow: none;
                opacity: 1 !important;
                transition: none;
                max-height: none !important; /* Disable individual scroll on mobile */
                overflow-y: visible !important;
            }

            #topbar-nav-menu .dropdown-menu.show {
                display: block !important;
            }

            .main-nav>li.active>a {
                background: rgba(255, 255, 255, 0.15);
                font-weight: bold;
            }

            #topbar-nav-menu .dropdown-item {
                padding: 12px 20px 12px 40px !important;
                font-size: 0.85rem;
                display: flex !important;
                justify-content: space-between !important;
                align-items: center !important;
                border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            }

            #topbar-nav-menu .dropdown-item:last-child {
                border-bottom: none;
            }

            #topbar-nav-menu .has-submenu {
                display: block !important;
                width: 100% !important;
            }

            #topbar-nav-menu .has-submenu>.sub-menu {
                display: none;
                position: static !important;
                width: 100% !important;
                background: rgba(0, 0, 0, 0.2) !important;
                padding-left: 0;
            }

            #topbar-nav-menu .has-submenu>.sub-menu.show {
                display: block !important;
            }

            #topbar-nav-menu .sub-menu .dropdown-item {
                padding-left: 60px !important;
            }

            #topbar-nav-menu .sub-menu .sub-menu .dropdown-item {
                padding-left: 80px !important;
            }

            .main-nav>li.dropdown-item-hover>a i:last-child,
            .has-submenu>a i:last-child {
                margin-left: auto !important;
            }

            .main-nav>li.dropdown-item-hover>a.expanded i.fa-chevron-down {
                transform: rotate(180deg);
            }

            .has-submenu>a.expanded i:last-child {
                transform: rotate(90deg);
            }
        }

        @media (min-width: 992px) {
            .nav-menu-container {
                display: block !important;
            }

            .dropdown-item-hover {
                position: relative;
            }

            .has-submenu {
                position: relative;
            }

            .dropdown-item-hover>a.expanded i.fa-chevron-down {
                transform: rotate(180deg);
            }

            .has-submenu>a.expanded i.fa-chevron-right {
                transform: rotate(90deg);
            }

            .dropdown-item-hover>a i,
            .has-submenu>a i {
                transition: transform 0.2s ease;
            }
        }
    </style>
