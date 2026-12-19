<?php

namespace App\Http\Controllers;

use Illuminate\Encryption\MissingAppKeyException;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DashboardRealtimeController extends Controller
{
    public function index(): View
    {
        return view('admin.realtime-dashboard');
    }

    public function metrics(): JsonResponse
    {
        try {
            $payload = telemetry()->snapshot();
        } catch (MissingAppKeyException $e) {
            return response()->json(['message' => 'Realtime metrics unavailable because APP_KEY is missing'], 503);
        }

        return response()->json($payload);
    }
}
