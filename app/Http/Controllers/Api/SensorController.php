<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Galon;
use App\Services\SensorService;
use Illuminate\Http\Request;

class SensorController extends Controller
{
    public function store(Request $request, SensorService $service)
    {
        $token = (string) config('services.sensor.token');
        abort_unless(
            $token !== '' && hash_equals($token, (string) $request->header('X-Sensor-Token')),
            401
        );

        $data = $request->validate([
            'galon_id' => 'required|integer|exists:galons,id',
            'level'    => 'required|integer|between:0,100',
        ]);

        $galon = Galon::with('rumah')->findOrFail($data['galon_id']);
        $baru = $service->terima($galon, (int) $data['level']);

        return response()->json([
            'ok' => true,
            'level' => $galon->level,
            'status' => $galon->status,
            'permintaan_baru' => $baru !== null,
        ]);
    }
}