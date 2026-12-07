<?php

namespace App\Http\Controllers;

use App\Services\MetricsService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MetricsController extends Controller
{
    public function __invoke(Request $request, MetricsService $metrics): Response
    {
        $token = config('metrics.token');
        if ($token && ! hash_equals('Bearer '.$token, (string) $request->header('Authorization'))) {
            abort(401);
        }

        return response($metrics->render(), 200, [
            'Content-Type' => 'text/plain; version=0.0.4; charset=utf-8',
        ]);
    }
}
