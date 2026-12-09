<?php

namespace App\Http\Controllers;

use App\Services\LotTraceabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LotTraceabilityController extends Controller
{
    public function __construct(
        private readonly LotTraceabilityService $traceabilityService
    ) {
    }

    /**
     * Endpoint AJAX on-demand untuk menampilkan detail traceability 1 lot produksi.
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $this->traceabilityService->canViewTraceabilityModal($user),
            403,
            'Anda tidak memiliki akses ke fitur traceability ini.'
        );

        $validated = $request->validate([
            'date' => 'required|date',
            'shift' => 'required|string|max:20',
            'lot_no' => 'required|string|max:100',
            'part_name' => 'nullable|string|max:255',
            'part_number' => 'nullable|string|max:255',
            'scope' => 'nullable|in:aktual,trial,both,auto',
        ]);

        $requestedScope = $validated['scope'] ?? 'auto';
        $scope = ($requestedScope === 'auto' || $requestedScope === '')
            ? $this->traceabilityService->getConfiguredPerformanceScope()
            : $requestedScope;

        $data = $this->traceabilityService->getLotDetail(
            $validated['date'],
            $validated['shift'],
            $validated['lot_no'],
            (string) ($validated['part_name'] ?? ''),
            (string) ($validated['part_number'] ?? ''),
            $scope,
            $user
        );

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }
}
