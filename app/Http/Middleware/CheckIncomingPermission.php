<?php

namespace App\Http\Middleware;

use App\Helpers\AppMenu;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class CheckIncomingPermission
{
    /**
     * Role bawaan yang tetap menggunakan behavior RoleMiddleware pada plant non-Jakarta.
     */
    private const LEGACY_CHECK_ROLES = [
        'admin', 'supervisor', 'inspector', 'kashift', 'asst_manager', 'manager',
        'karu_qc', 'kashift_plating', 'supervisor_plating', 'asst_manager_plating',
        'manager_plating', 'oshef',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->role === 'admin') {
            return $next($request);
        }

        $routeName = $request->route() ? $request->route()->getName() : null;
        if (!$routeName) {
            return $next($request);
        }

        $recordPlantId = $this->resolveRecordPlantId($request, $routeName);
        $requestPlant = $request->input('plant') ?? $request->input('plant_id');

        $recordPlantCode = $recordPlantId ? AppMenu::resolvePlantCode($recordPlantId, $user) : null;
        $requestedPlantCode = $requestPlant ? AppMenu::resolvePlantCode($requestPlant, $user) : null;
        $effectivePlantCode = $recordPlantCode ?? $requestedPlantCode ?? AppMenu::resolvePlantCode(null, $user);

        // Enforce strict per-menu permissions for Plant Jakarta, or for non-legacy roles anywhere
        if ($effectivePlantCode === 'jakarta' || $requestedPlantCode === 'jakarta') {
            if (!AppMenu::canPerformIncomingAction($routeName, $user, 'jakarta')) {
                return $this->denyResponse($request, 'Anda tidak memiliki hak akses untuk modul Incoming pada Plant Jakarta.');
            }

            return $next($request);
        }

        $userRole = strtolower(trim($user->role ?? ''));
        if (!in_array($userRole, self::LEGACY_CHECK_ROLES, true)) {
            if (!AppMenu::canPerformIncomingAction($routeName, $user, $effectivePlantCode)) {
                return $this->denyResponse($request, 'Anda tidak memiliki akses ke halaman atau tindakan ini.');
            }
        }

        return $next($request);
    }

    private function resolveRecordPlantId(Request $request, string $routeName): ?string
    {
        $id = $request->route('id');
        if (!$id) {
            $ids = $request->input('ids');
            if (!is_array($ids) || empty($ids[0])) {
                return null;
            }
            $id = $ids[0];
        }

        if (in_array($routeName, ['incoming.parts.update_arrival', 'incoming.parts.destroy_arrival'], true)) {
            return DB::table('incoming_part_arrivals')->where('id', $id)->value('plant_id');
        }

        $tableMap = [
            'parts'     => 'incoming_parts',
            'materials' => 'incoming_materials',
            'sub_parts' => 'incoming_sub_parts',
            'chemicals' => 'incoming_chemicals',
            'exports'   => 'incoming_exports',
        ];

        if (preg_match('/^incoming\.(parts|materials|sub_parts|chemicals|exports)\./', $routeName, $m)) {
            $table = $tableMap[$m[1]] ?? null;
            if ($table) {
                return DB::table($table)->where('id', $id)->value('plant_id');
            }
        }

        return null;
    }

    private function denyResponse(Request $request, string $message): Response
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], 403);
        }

        abort(403, $message);
    }
}
