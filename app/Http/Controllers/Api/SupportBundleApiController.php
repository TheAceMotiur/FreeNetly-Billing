<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SupportBundle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupportBundleApiController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:32', 'regex:/^[A-Z0-9]{6,32}$/'],
            'bundle' => ['required', 'array'],
        ]);

        $encoded = json_encode($data['bundle']);

        if ($encoded === false || strlen($encoded) > 200000) {
            return response()->json([
                'ok' => false,
                'message' => 'The diagnostic report is too large.',
            ], 422);
        }

        SupportBundle::updateOrCreate(
            ['code' => strtoupper(trim($data['code']))],
            [
                'payload' => $data['bundle'],
                'expires_at' => now()->addDays(7),
            ],
        );

        return response()->json(['ok' => true], 201);
    }
}
