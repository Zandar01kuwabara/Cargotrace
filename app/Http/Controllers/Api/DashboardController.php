<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard): JsonResponse
    {
        $stats = $dashboard->stats($request->user());
        unset($stats['recent_delayed'], $stats['open_exceptions']);

        return response()->json(['data' => $stats]);
    }
}
