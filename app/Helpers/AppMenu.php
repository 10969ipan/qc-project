<?php

namespace App\Helpers;

use App\Models\AppMenu as AppMenuModel;
use App\Models\Plant;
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

    protected static ?Collection $allMenusMapCache = null;

    protected static array $menuPlantCodesCache = [];

    public static function clearCache(): void
    {
        static::$menusByRouteCache = [];
        static::$allMenusMapCache = null;
        static::$menuPlantCodesCache = [];
    }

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
     * Resolve normalized plant code from explicit input, current request, or user's assigned plant.
     */
    public static function resolvePlantCode($plant = null, $user = null): ?string
    {
        $user = $user ?: Auth::user();
        $rawPlant = $plant;

        if ($rawPlant === null || $rawPlant === '') {
            $req = request();
            $rawPlant = $req ? ($req->input('plant') ?? $req->input('plant_id')) : null;
        }

        if (($rawPlant === null || $rawPlant === '') && $user) {
            $rawPlant = optional($user->plant)->code ?? $user->plant_id;
        }

        if ($rawPlant === null || $rawPlant === '') {
            return null;
        }

        if (is_object($rawPlant)) {
            $code = $rawPlant->code ?? null;
            return $code ? strtolower(trim((string) $code)) : null;
        }

        $str = trim((string) $rawPlant);
        if ($str === '') {
            return null;
        }

        if (in_array(strtolower($str), ['jakarta', 'karawang', 'total'], true)) {
            return strtolower($str);
        }

        $resolved = Plant::resolveCode($str);
        return $resolved ? strtolower(trim($resolved)) : strtolower($str);
    }

    /**
     * Resolve effective plant codes from a menu or its ancestor hierarchy.
     *
     * @return array<int, string>
     */
    protected static function resolveMenuPlantCodes(AppMenuModel $menu): array
    {
        if (isset(static::$menuPlantCodesCache[$menu->id])) {
            return static::$menuPlantCodesCache[$menu->id];
        }

        if (static::$allMenusMapCache === null) {
            static::$allMenusMapCache = AppMenuModel::get(['id', 'parent_id', 'plant_code'])->keyBy('id');
        }

        $current = static::$allMenusMapCache->get($menu->id) ?? $menu;
        $codes = [];
        $depth = 0;

        while ($current && $depth < 10) {
            if (!empty($current->plant_code)) {
                $codes = array_values(array_filter(array_map(
                    fn($c) => strtolower(trim($c)),
                    explode(',', (string) $current->plant_code)
                )));
                break;
            }
            $current = $current->parent_id ? static::$allMenusMapCache->get($current->parent_id) : null;
            $depth++;
        }

        return static::$menuPlantCodesCache[$menu->id] = $codes;
    }

    /**
     * Filter resolved menus to those matching the active plant context.
     */
    public static function resolveMenusForPlant(string $route, $plant = null, $user = null): Collection
    {
        $menus = static::resolveMenusByRoute($route);
        if ($menus->isEmpty()) {
            return $menus;
        }

        $targetPlant = static::resolvePlantCode($plant, $user);
        if (!$targetPlant || $targetPlant === 'total') {
            return $menus;
        }

        return $menus->filter(function (AppMenuModel $m) use ($targetPlant) {
            $codes = static::resolveMenuPlantCodes($m);
            return empty($codes) || in_array($targetPlant, $codes, true);
        })->values();
    }

    public static function inferActionFromRoute(?string $routeName): string
    {
        if (!$routeName) {
            return 'view';
        }
        if (preg_match('/\.(export|export_pdf|export_excel|print)$/', $routeName)) {
            return 'export';
        }
        if (preg_match('/\.(edit|update)$/', $routeName)) {
            return 'edit';
        }
        if (preg_match('/\.(destroy|bulk_destroy)$/', $routeName)) {
            return 'delete';
        }
        if (preg_match('/\.(approve|reject)$/', $routeName)) {
            return 'approve';
        }
        if (str_ends_with($routeName, '.bulk_approve')) {
            return 'approve_all';
        }
        if (preg_match('/\.(store|store_arrival)$/', $routeName)) {
            return 'input';
        }
        return 'view';
    }

    public static function isIncomingRoute(?string $routeName): bool
    {
        return !empty($routeName) && str_starts_with($routeName, 'incoming.');
    }

    public static function isIncomingJakartaContext($plant = null, $user = null, ?string $routeName = null): bool
    {
        $routeName = $routeName ?? request()?->route()?->getName();
        if (!static::isIncomingRoute($routeName)) {
            return false;
        }
        return static::resolvePlantCode($plant, $user) === 'jakarta';
    }

    public static function canPerformIncomingAction(string $routeName, $user = null, $plant = null): bool
    {
        $user = $user ?: Auth::user();
        if (!$user) {
            return false;
        }
        if ($user->role === 'admin') {
            return true;
        }

        $plantCode = static::resolvePlantCode($plant, $user);

        if (preg_match('/^incoming\.(parts|materials|sub_parts|chemicals|exports)\.create$/', $routeName)) {
            return static::checkPermission($routeName, 'view', $user, $plantCode)
                || static::checkPermission($routeName, 'input', $user, $plantCode);
        }

        if (preg_match('/^incoming\.(parts|materials|sub_parts|chemicals|exports)\.store$/', $routeName, $m)) {
            return static::checkPermission("incoming.{$m[1]}.create", 'input', $user, $plantCode);
        }

        if ($routeName === 'incoming.parts.store_arrival') {
            return static::checkPermission('incoming.parts.create', 'input', $user, $plantCode)
                || static::checkPermission('incoming.parts.index', 'input', $user, $plantCode);
        }

        if (in_array($routeName, ['incoming.parts.arrivals', 'incoming.parts.arrival_logs', 'incoming.parts.check_first_time'], true)) {
            return static::checkPermission('incoming.parts.create', 'view', $user, $plantCode)
                || static::checkPermission('incoming.parts.create', 'input', $user, $plantCode)
                || static::checkPermission('incoming.parts.index', 'view', $user, $plantCode);
        }

        if ($routeName === 'incoming.parts.update_arrival') {
            return static::checkPermission('incoming.parts.create', 'input', $user, $plantCode)
                || static::checkPermission('incoming.parts.index', 'edit', $user, $plantCode);
        }

        if ($routeName === 'incoming.parts.destroy_arrival') {
            return static::checkPermission('incoming.parts.create', 'input', $user, $plantCode)
                || static::checkPermission('incoming.parts.index', 'delete', $user, $plantCode);
        }

        if ($routeName === 'incoming.sub_parts.leader_sampling_data') {
            return static::checkPermission('incoming.sub_parts.index', 'view', $user, $plantCode)
                || static::checkPermission('incoming.sub_parts.index', 'approve', $user, $plantCode);
        }

        if (preg_match('/^incoming\.(parts|materials|sub_parts|chemicals|exports)\.(index|edit|update|destroy|bulk_destroy|export_pdf|print|approve|reject|bulk_approve)$/', $routeName, $m)) {
            $action = static::inferActionFromRoute($routeName);
            return static::checkPermission("incoming.{$m[1]}.index", $action, $user, $plantCode);
        }

        return static::checkPermission($routeName, static::inferActionFromRoute($routeName), $user, $plantCode);
    }

    /**
     * Check if the user has permission for a specific route and action.
     *
     * @param string $route
     * @param string $action
     * @param mixed $user
     * @param mixed $plant
     * @return bool
     */
    public static function checkPermission($route, $action = 'view', $user = null, $plant = null)
    {
        $user = $user ?: Auth::user();
        if (!$user) {
            return false;
        }

        if ($user->role === 'admin') {
            return true;
        }

        $menus = static::resolveMenusForPlant((string) $route, $plant, $user);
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
     * @param mixed $plant
     * @return bool
     */
    public static function hasAnyRoutePermission(array $routes, $action = 'view', $user = null, $plant = null)
    {
        $user = $user ?: Auth::user();
        if (!$user) {
            return false;
        }

        if ($user->role === 'admin') {
            return true;
        }

        foreach ($routes as $route) {
            if (self::checkPermission($route, $action, $user, $plant)) {
                return true;
            }
        }

        return false;
    }
}
