<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $page = AuditLog::with('user:id,name')->latest('id')->paginate($request->integer('per_page', 25));

        return response()->json([
            'data' => $page->getCollection()->map(fn ($l) => [
                'id' => $l->id, 'actor' => $l->user?->name, 'action' => $l->action,
                'entity_type' => $l->entity_type, 'entity_id' => $l->entity_id,
                'old_values' => $l->old_values, 'new_values' => $l->new_values,
                'created_at' => $l->created_at->toIso8601String(),
            ]),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }
}
