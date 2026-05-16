<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMonitorRequest;
use App\Http\Resources\MonitorCheckResource;
use App\Http\Resources\MonitorResource;
use App\Models\Monitor;
use App\Services\MonitorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MonitorController extends Controller
{
    public function __construct(private readonly MonitorService $monitorService) {}

    public function store(StoreMonitorRequest $request): JsonResponse
    {
        $monitor = $this->monitorService->createMonitor($request->validated());

        return response()->json(['data' => new MonitorResource($monitor),], 201);
    }

    public function index(): JsonResponse
    {
        $monitors = Monitor::query()
            ->latest()
            ->get();

        return response()->json(['data' => MonitorResource::collection($monitors),]);
    }

    public function history(Request $request, int $id): JsonResponse
    {
        $monitor = Monitor::query()->find($id);

        if (! $monitor) {
            return response()->json(['message' => 'Monitor not found.',], 404);
        }

        $perPage = min((int) $request->query('per_page', 15), 100);

        $checks = $monitor->checks()
            ->latest('checked_at')
            ->paginate($perPage);

        return response()->json([
            'data' => MonitorCheckResource::collection($checks)->resolve(),
            'meta' => [
                'current_page' => $checks->currentPage(),
                'per_page' => $checks->perPage(),
                'total' => $checks->total(),
            ],
        ]);
    }
}