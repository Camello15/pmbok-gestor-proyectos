<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use MongoDB\Laravel\Connection;
use Throwable;

/**
 * Página de estado (spec 001). Responde en HTML o en JSON (Accept: application/json).
 */
class StatusController extends Controller
{
    public function __invoke(Request $request): View|JsonResponse
    {
        $database = 'ok';
        try {
            /** @var Connection $connection */
            $connection = DB::connection('mongodb');
            $connection->getDatabase()->command(['ping' => 1]);
        } catch (Throwable) {
            $database = 'error';
        }

        $status = [
            'app' => config('app.name'),
            'version' => config('app.version'),
            'environment' => app()->environment(),
            'database' => $database,
            'time' => now()->toIso8601String(),
        ];

        $code = $database === 'ok' ? 200 : 503;

        if ($request->wantsJson()) {
            return response()->json($status, $code);
        }

        return view('status', ['status' => $status]);
    }
}
