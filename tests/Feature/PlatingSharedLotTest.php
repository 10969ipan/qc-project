<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Plant;
use App\Models\PlatingChecksheet;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PlatingSharedLotTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected Plant $plant;
    protected Category $platingCategory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->plant = Plant::whereRaw('LOWER(code) = ?', ['krw'])->first()
            ?: Plant::whereRaw('LOWER(name) like ?', ['%karawang%'])->first()
            ?: Plant::firstOrFail();

        $this->admin = User::where('role', 'admin')->firstOrFail();

        $this->platingCategory = Category::withoutGlobalScope('plant')
            ->whereRaw('LOWER(name) like ?', ['%plating%'])
            ->where('plant_id', $this->plant->id)
            ->first()
            ?: Category::withoutGlobalScope('plant')->firstOrFail();
    }

    private function createPlatingItem(string $name, string $partNumber): Item
    {
        return Item::create([
            'plant_id' => $this->plant->id,
            'category_id' => $this->platingCategory->id,
            'name' => $name,
            'part_number' => $partNumber,
            'customer' => 'FUSO',
            'approval_status' => 'approved',
        ]);
    }

    private function validStorePayload(Item $item, array $overrides = []): array
    {
        return array_merge([
            'plant' => 'karawang',
            'item_id' => $item->id,
            'date' => '2026-12-02',
            'shift' => '1',
            'injection_date' => '2026-12-01',
            'injection_shift' => '1',
            'injection_initials' => 'AB',
            'plating_date' => '2026-12-01',
            'plating_shift' => '3',
            'no_lot' => '998877',
            'line' => 'Line 1',
            'total_qty' => 100,
            'sampling_qty' => 10,
            'total_ok' => 10,
            'total_ng' => 0,
            'judgment' => 'OK',
            'operator_initials' => 'XY',
            'is_scanned' => 0,
        ], $overrides);
    }

    public function test_conflict_without_lot_group_blocks_store_unless_confirmed(): void
    {
        $itemF = $this->createPlatingItem('EMBLEM F (FUSO) QA', 'MT08-QA-F');
        $itemU = $this->createPlatingItem('EMBLEM U (FUSO) QA', 'MT08-QA-U');

        // 1. Simpan EMBLEM F terlebih dahulu
        $res1 = $this->actingAs($this->admin)->post(route('plating.store'), $this->validStorePayload($itemF));
        $res1->assertSessionHasNoErrors();

        // 2. API checkLotConflict untuk EMBLEM U harus mendeteksi konflik + allow_shared_lot_override
        $checkRes = $this->actingAs($this->admin)->getJson(route('plating.check_lot_conflict', [
            'item_id' => $itemU->id,
            'plating_date' => '2026-12-01',
            'plating_shift' => '3',
            'no_lot' => '998877',
        ]));
        $checkRes->assertOk()->assertJson([
            'conflict' => true,
            'duplicate_same_part' => false,
            'allow_shared_lot_override' => true,
            'part_name' => 'EMBLEM F (FUSO) QA',
        ]);

        // 3. Submit EMBLEM U tanpa confirm_shared_lot harus ditolak
        $res2Blocked = $this->actingAs($this->admin)->post(route('plating.store'), $this->validStorePayload($itemU));
        $res2Blocked->assertSessionHasErrors('no_lot');

        // 4. Submit EMBLEM U dengan confirm_shared_lot = 1 harus berhasil
        $res2Allowed = $this->actingAs($this->admin)->post(route('plating.store'), $this->validStorePayload($itemU, [
            'confirm_shared_lot' => 1,
        ]));
        $res2Allowed->assertSessionHasNoErrors();

        // 5. Submit ulang EMBLEM F (part yang SAMA) tanpa continued_from_id harus tetap ditolak
        $resSamePartBlocked = $this->actingAs($this->admin)->post(route('plating.store'), $this->validStorePayload($itemF, [
            'confirm_shared_lot' => 1,
        ]));
        $resSamePartBlocked->assertSessionHasErrors('no_lot');
    }

    public function test_update_plating_respects_confirm_shared_lot(): void
    {
        $itemF = $this->createPlatingItem('EMBLEM F EDIT QA', 'MT08-QA-EF');
        $itemU = $this->createPlatingItem('EMBLEM U EDIT QA', 'MT08-QA-EU');

        $this->actingAs($this->admin)->post(route('plating.store'), $this->validStorePayload($itemF, [
            'no_lot' => '776655',
        ]))->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->post(route('plating.store'), $this->validStorePayload($itemU, [
            'no_lot' => '776654',
        ]))->assertSessionHasNoErrors();

        $rowU = PlatingChecksheet::withoutGlobalScope('plant')
            ->where('item_id', $itemU->id)
            ->where('no_lot', '776654')
            ->firstOrFail();

        // Edit row U ke no_lot 776655 tanpa konfirmasi -> ditolak
        $this->actingAs($this->admin)->put(route('plating.update', $rowU->id), $this->validStorePayload($itemU, [
            'no_lot' => '776655',
        ]))->assertSessionHasErrors('no_lot');

        // Edit row U ke no_lot 776655 dengan confirm_shared_lot = 1 -> lolos
        $this->actingAs($this->admin)->put(route('plating.update', $rowU->id), $this->validStorePayload($itemU, [
            'no_lot' => '776655',
            'confirm_shared_lot' => 1,
        ]))->assertSessionHasNoErrors();
    }
}
