<?php

declare(strict_types=1);

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SecurityAlert;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->hasPermission('audit.view'), 403);

        $query = AuditLog::query()->latest('id');

        if ($request->filled('table_name')) {
            $query->where('table_name', $request->string('table_name')->toString());
        }
        if ($request->filled('record_id')) {
            $query->where('record_id', (int) $request->input('record_id'));
        }

        return response()->json(['data' => $query->paginate(50)]);
    }

    public function alerts(Request $request): JsonResponse
    {
        abort_unless($request->user()->isSuperAdmin() || $request->user()->hasPermission('audit.view'), 403);

        return response()->json([
            'data' => SecurityAlert::latest('id')->limit(50)->get(),
        ]);
    }
}
