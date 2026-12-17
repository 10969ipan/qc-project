<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const CHECKSHEET_MENUS = [
        ['name' => 'Incoming Material', 'route' => 'incoming.materials.create', 'order' => 6],
        ['name' => 'Incoming Sub-Part', 'route' => 'incoming.sub_parts.create', 'order' => 7],
        ['name' => 'Outgoing Export', 'route' => 'incoming.exports.create', 'order' => 8],
        ['name' => 'Incoming Chemical', 'route' => 'incoming.chemicals.create', 'order' => 9],
    ];

    private const LAPORAN_MENUS = [
        ['name' => 'Incoming Material', 'route' => 'incoming.materials.index', 'order' => 6],
        ['name' => 'Incoming Sub-Part', 'route' => 'incoming.sub_parts.index', 'order' => 7],
        ['name' => 'Outgoing Export', 'route' => 'incoming.exports.index', 'order' => 8],
        ['name' => 'Incoming Chemical', 'route' => 'incoming.chemicals.index', 'order' => 9],
    ];

    private const JAKARTA_CATEGORIES = [
        'INCOMING PART',
        'INCOMING MATERIAL',
        'INCOMING SUB-PART',
        'OUTGOING EXPORT',
        'INCOMING CHEMICAL',
    ];

    public function up(): void
    {
        $jakartaPlantMenu = DB::table('app_menus')
            ->where('name', 'PLANT JAKARTA')
            ->where('plant_code', 'jakarta')
            ->first();

        if ($jakartaPlantMenu) {
            $checksheetParent = DB::table('app_menus')
                ->where('parent_id', $jakartaPlantMenu->id)
                ->where('name', 'CHECKSHEET')
                ->first();

            $laporanParent = DB::table('app_menus')
                ->where('parent_id', $jakartaPlantMenu->id)
                ->where('name', 'LAPORAN')
                ->first();

            $roles = DB::table('role_permissions')->distinct()->pluck('role')
                ->merge(DB::table('users')->whereNotNull('role')->distinct()->pluck('role'))
                ->filter()
                ->unique()
                ->values();

            $newMenuIds = [];

            if ($checksheetParent) {
                foreach (self::CHECKSHEET_MENUS as $item) {
                    $newMenuIds[] = $this->upsertMenuAndDefaultPermissions($checksheetParent->id, $item, $roles);
                }
            }

            if ($laporanParent) {
                foreach (self::LAPORAN_MENUS as $item) {
                    $newMenuIds[] = $this->upsertMenuAndDefaultPermissions($laporanParent->id, $item, $roles);
                }
            }
        }

        // Ensure Plant Jakarta has required Incoming/Export item categories
        $jakartaPlantId = DB::table('plants')->whereRaw('LOWER(code) = ?', ['jakarta'])->value('id');
        if ($jakartaPlantId) {
            foreach (self::JAKARTA_CATEGORIES as $catName) {
                $exists = DB::table('categories')
                    ->where('plant_id', $jakartaPlantId)
                    ->whereRaw('UPPER(name) = ?', [$catName])
                    ->exists();

                if (!$exists) {
                    DB::table('categories')->insert([
                        'id' => (string) Str::uuid(),
                        'plant_id' => $jakartaPlantId,
                        'name' => $catName,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        Cache::flush();
    }

    public function down(): void
    {
        $jakartaPlantMenu = DB::table('app_menus')
            ->where('name', 'PLANT JAKARTA')
            ->where('plant_code', 'jakarta')
            ->first();

        if ($jakartaPlantMenu) {
            $parentIds = DB::table('app_menus')
                ->where('parent_id', $jakartaPlantMenu->id)
                ->whereIn('name', ['CHECKSHEET', 'LAPORAN'])
                ->pluck('id');

            $routes = array_merge(
                array_column(self::CHECKSHEET_MENUS, 'route'),
                array_column(self::LAPORAN_MENUS, 'route')
            );

            $menuIds = DB::table('app_menus')
                ->whereIn('parent_id', $parentIds)
                ->whereIn('route', $routes)
                ->pluck('id');

            if ($menuIds->isNotEmpty()) {
                DB::table('user_permissions')->whereIn('menu_id', $menuIds)->delete();
                DB::table('role_permissions')->whereIn('menu_id', $menuIds)->delete();
                DB::table('app_menus')->whereIn('id', $menuIds)->delete();
            }
        }

        Cache::flush();
    }

    private function upsertMenuAndDefaultPermissions(int $parentId, array $item, $roles): int
    {
        $existing = DB::table('app_menus')
            ->where('parent_id', $parentId)
            ->where('route', $item['route'])
            ->first();

        $now = now();

        if ($existing) {
            $menuId = $existing->id;
            DB::table('app_menus')->where('id', $menuId)->update([
                'name' => $item['name'],
                'plant_code' => 'jakarta',
                'order' => $item['order'],
                'is_active' => true,
                'updated_at' => $now,
            ]);
        } else {
            $menuId = DB::table('app_menus')->insertGetId([
                'parent_id' => $parentId,
                'name' => $item['name'],
                'route' => $item['route'],
                'icon' => null,
                'plant_code' => 'jakarta',
                'order' => $item['order'],
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Default inactive for all non-admin roles until explicitly configured in Settings
        foreach ($roles as $role) {
            $exists = DB::table('role_permissions')
                ->where('menu_id', $menuId)
                ->where('role', $role)
                ->exists();

            if (!$exists) {
                $isAdmin = ($role === 'admin');
                DB::table('role_permissions')->insert([
                    'menu_id' => $menuId,
                    'role' => $role,
                    'can_view' => $isAdmin,
                    'can_input' => $isAdmin,
                    'can_edit' => $isAdmin,
                    'can_delete' => $isAdmin,
                    'can_approve' => $isAdmin,
                    'can_approve_all' => $isAdmin,
                    'can_export' => $isAdmin,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        return $menuId;
    }
};
