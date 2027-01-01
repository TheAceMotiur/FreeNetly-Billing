<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\LicenseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LicenseApiController extends Controller
{
    public function __construct(private LicenseService $licenses) {}

    public function validateKey(Request $request): JsonResponse
    {
        $data = $request->validate([
            'license_key' => ['required', 'string', 'max:64'],
            'ip' => ['nullable', 'ip', 'max:45'],
            'instance_id' => ['nullable', 'string', 'max:255'],
            'version' => ['nullable', 'string', 'max:40'],
            'info' => ['nullable', 'array'],
        ]);

        $result = $this->licenses->validate(
            $data['license_key'],
            $data['ip'] ?? null,
            $data['instance_id'] ?? null,
            $data['version'] ?? null,
            is_array($data['info'] ?? null) ? $data['info'] : [],
        );

        if (! $result['valid']) {
            return response()->json([
                'valid' => false,
                'reason' => $result['reason'],
            ]);
        }

        return response()->json([
            'valid' => true,
            'reason' => null,
            ...$this->licenses->payload(
                $result['license'],
                $result['activation'] ?? null,
                ! empty($data['instance_id']),
            ),
        ]);
    }

    public function activate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'license_key' => ['required', 'string', 'max:64'],
            'ip' => ['required', 'ip', 'max:45'],
            'domain' => ['nullable', 'string', 'max:255'],
            'instance_id' => ['nullable', 'string', 'max:255'],
            'version' => ['nullable', 'string', 'max:40'],
            'info' => ['nullable', 'array'],
        ]);

        $result = $this->licenses->activate(
            $data['license_key'],
            $data['ip'],
            $data['domain'] ?? null,
            $data['instance_id'] ?? null,
            $data['version'] ?? null,
            is_array($data['info'] ?? null) ? $data['info'] : [],
        );

        if (! $result['ok']) {
            return response()->json([
                'activated' => false,
                'reason' => $result['reason'],
            ], 422);
        }

        return response()->json([
            'activated' => true,
            'reason' => null,
            ...$this->licenses->payload($result['license'], $result['activation'] ?? null, true),
        ]);
    }

    public function deactivate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'license_key' => ['required', 'string', 'max:64'],
            'ip' => ['required', 'ip', 'max:45'],
        ]);

        $result = $this->licenses->deactivate($data['license_key'], $data['ip']);

        if (! $result['ok']) {
            return response()->json([
                'deactivated' => false,
                'reason' => $result['reason'],
            ], 422);
        }

        return response()->json([
            'deactivated' => true,
            'reason' => null,
            ...$this->licenses->payload($result['license']),
        ]);
    }
}
