<?php

namespace App\Helpers;

use App\Models\AppMenu as AppMenuModel;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class AppMenu
{
    /**
     * In-memory cache per request agar lookup route ke app_menus tidak berulang.
     *
     * @var array<string, Collection>
     */
    protected static array $menusByRouteCache = [];

    /**
     * Resolve menu records dari nama route (mendukung route turunan seperti .report.*, .thickness.*, dll).
     */
    protected static function resolveMenusByRoute(string $route): Collection
    {
        if (isset(static::$menusByRouteCache[$route])) {
            return static::$menusByRouteCache[$route];
        }

        $menus = AppMenuModel::where('route', $route)->get();

        $suffixPattern = '/(\.report(\.[a-z_]+)?|(\.thickness)?\.(bulk_approve|bulk_destroy|bulk_copy|store|update|destroy|edit|create|show|approve|reject|update_approval|import|template|export_pdf|export_excel|export|print)|-template)$/';

        // 1. Coba normalisasi ke .index tanpa menghapus -trial terlebih dahulu
        // agar standard-performance-tests-trial.report* cocok ke menu Trial (84/85)
        if ($menus->isEmpty()) {
            $baseRoute = preg_replace($suffixPattern, '.index', $route);
            if ($baseRoute && $baseRoute !== $route) {
                $menus = AppMenuModel::where('route', $baseRoute)->get();
            }
        }

        // 2. Fallback: hapus -trial lalu normalisasi ke .index
        if ($menus->isEmpty() && str_contains($route, '-trial')) {
            $cleanRoute = str_replace('-trial', '', $route);
            $baseRoute = preg_replace($suffixPattern, '.index', $cleanRoute);
            $menus = AppMenuModel::where('route', $baseRoute ?: $cleanRoute)->get();
        }

        return static::$menusByRouteCache[$route] = $menus;
    }

    /**
     * Check if the user has permission for a specific route and action.
     *
     * @param string $route
     * @param string $action
     * @param mixed $user
     * @return bool
     */
    public static function checkPermission($route, $action = 'view', $user = null)
    {
        $user = $user ?: Auth::user();
        if (!$user) {
            return false;
        }

        if ($user->role === 'admin') {
            return true;
        }

        $menus = static::resolveMenusByRoute((string) $route);
        if ($menus->isEmpty()) {
            return false;
        }

        foreach ($menus as $m) {
            if ($user->hasPermission($m->id, $action)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if user has permission to any menus under a group or globally.
     *
     * @param array $routes
     * @param string $action
     * @param mixed $user
     * @return bool
     */
    public static function hasAnyRoutePermission(array $routes, $action = 'view', $user = null)
    {
        $user = $user ?: Auth::user();
        if (!$user) {
            return false;
        }

        if ($user->role === 'admin') {
            return true;
        }

        foreach ($routes as $route) {
            if (self::checkPermission($route, $action, $user)) {
                return true;
            }
        }

        return false;
    }
}
