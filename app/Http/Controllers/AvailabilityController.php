<?php

namespace App\Http\Controllers;

use App\Services\SlotService;
use Illuminate\Http\JsonResponse;

class AvailabilityController extends Controller
{

    public function index(SlotService $slotService): JsonResponse
    {
        return response()->json($slotService->getAvailability());
    }
}
