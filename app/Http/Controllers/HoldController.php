<?php

namespace App\Http\Controllers;

use App\Services\SlotService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class HoldController extends Controller
{
    public function create(Request $request, SlotService $service, int $slotId): JsonResponse
    {
        $key = $request->header('Idempotency-Key');

        if (!$key) {
            abort(400, 'Missing Idempotency-Key header');
        }

        $hold = $service->createHold($slotId, $key);

        return response()->json($hold);
    }

    public function confirm(SlotService $service, int $holdId): JsonResponse
    {
        $hold = $service->confirmHold($holdId);

        return response()->json($hold);
    }

    public function cancel(SlotService $service, int $holdId): JsonResponse
    {
        $hold = $service->cancelHold($holdId);

        return response()->json($hold);
    }
}
