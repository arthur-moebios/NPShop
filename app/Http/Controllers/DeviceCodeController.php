<?php

namespace App\Http\Controllers;

use App\Models\DeviceCode;
use App\Models\User;
use App\Services\DeviceAuth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class DeviceCodeController extends Controller
{
    public function userCodeStatus(Request $request)
    {
        return app(DeviceWebController::class)->userCodeStatus($request);
    }

    public function selfDeauthorize(Request $req)
    {
        $deviceId = $this->normalizeDeviceId(
            (string) ($req->input('device_id') ?: $req->header('X-Device-ID', ''))
        );
        if ($deviceId === null || $deviceId === '') {
            return response()->json(['ok' => false, 'error' => 'invalid_device_id'], 400);
        }

        // Revoke all current and legacy rows for this physical device. Include
        // soft-deleted rows so an older approved duplicate can never be reused.
        $bindings = DeviceCode::withTrashed()
            ->whereRaw('UPPER(device_id) = ?', [$deviceId])
            ->get();
        $unbound = 0;
        foreach ($bindings as $binding) {
            $binding->status = 'revoked';
            $binding->revoked_at = now();
            if ($binding->trashed()) {
                $binding->save();
            } else {
                $binding->delete();
            }
            $unbound++;
        }
        Cache::forget("devstat:{$deviceId}");

        Log::notice('device_self_deauthorized', [
            'device_id' => $deviceId,
            'unbound' => $unbound,
        ]);
        return response()->json(['ok' => true, 'unbound' => (int) $unbound]);
    }

    public function start(Request $r)
    {
        $data = $r->validate([
            'device_id' => 'required|string|min:16|max:64',
            'serial'    => 'nullable|string|max:64',
        ]);

        $deviceId = $this->normalizeDeviceId($data['device_id']);
        if ($deviceId === null) {
            return response()->json(['error' => 'invalid_device_id'], 400);
        }

        $interval = 5;
        $serial   = $data['serial'] ?? null;

        // Legacy databases can contain duplicates: always use the same newest
        // binding that status/check uses, never an arbitrary older approval.
        $dev = DeviceCode::withTrashed()
            ->where('device_id', $deviceId)
            ->latest('id')
            ->first();

        if ($dev) {
            $wasTrashed = $dev->trashed();
            $previousStatus = strtolower((string) ($dev->status ?? ''));
            $previousUserId = (int) ($dev->user_id ?? 0);
            $dev->restore();

            // Proteção contra "sumiço":
            // se o device já está aprovado/ativo para um usuário, não resetamos para pending.
            $ownerStillExists = $previousUserId > 0 && User::query()->whereKey($previousUserId)->exists();
            if (!$wasTrashed && $ownerStillExists && in_array($previousStatus, ['approved', 'active', 'enabled', 'ok'], true)) {
                if ($serial && trim((string) $serial) !== '') {
                    $normalizedSerial = strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string) $serial));
                    if ($normalizedSerial !== '' && (string) $dev->serial !== $normalizedSerial) {
                        $dev->serial = $normalizedSerial;
                        $dev->save();
                    }
                }

                Log::info('device_start_preserved_existing_approved_binding', [
                    'device_id' => $deviceId,
                    'user_id' => $previousUserId,
                    'status' => $previousStatus,
                ]);
                return response()->json([
                    'activated' => true,
                    'status' => $previousStatus,
                    'verification_uri' => url('/device'),
                    'interval' => $interval,
                ], 200);
            }

            // 🔄 RESET TOTAL DO DEVICE (reautorização)
            $dev->update([
                'serial'       => $serial,
                'status'       => 'pending',
                'user_id'      => null,
                'approved_at'  => null,
                'revoked_at'   => null,
                'user_code'    => sprintf('%s-%s', strtoupper(Str::random(4)), strtoupper(Str::random(4))),
                'device_code'  => 'dev_' . Str::random(40),
                'interval_sec' => $interval,
            ]);
            Cache::forget("devstat:{$deviceId}");
            Log::info('device_start_reset_to_pending', [
                'device_id' => $deviceId,
                'previous_user_id' => $previousUserId > 0 ? $previousUserId : null,
                'previous_status' => $previousStatus,
                'restored_from_trash' => $wasTrashed,
            ]);
        } else {
            // 🆕 primeira vez que o console aparece
            $dev = DeviceCode::create([
                'device_id'    => $deviceId,
                'serial'       => $serial,
                'status'       => 'pending',
                'user_code'    => sprintf('%s-%s', strtoupper(Str::random(4)), strtoupper(Str::random(4))),
                'device_code'  => 'dev_' . Str::random(40),
                'interval_sec' => $interval,
            ]);
        }

        return response()->json([
            'activated'        => false,
            'status'           => 'pending',
            'device_id'        => $deviceId,
            'verification_uri' => url('/device'),
            'user_code'        => $dev->user_code,
            'device_code'      => $dev->device_code,
            'interval'         => $interval,
            'qr_url'           => url('/api/auth/device/qrcode/' . $dev->user_code),
        ], 200);
    }

    public function poll(Request $r)
    {
        $data = $r->validate([
            'device_code' => 'required|string',
            'device_id' => 'required|string|min:16|max:64',
        ]);

        $deviceId = $this->normalizeDeviceId($data['device_id']);

        if ($deviceId === null) {
            return response()->json([
                'error' => 'invalid_device_id',
            ], 400);
        }

        $deviceCode = $data['device_code'];

        $rec = DeviceCode::where('device_code', $deviceCode)
            ->where('device_id', $deviceId)
            ->first();

        if (!$rec) {
            return response()->json(['error' => 'invalid_device'], 400);
        }

        // ✨ UPDATE SERIAL IF PROVIDED
        $serial = $r->header('X-Serial');
        if ($serial && trim($serial) !== '') {
            $normalizedSerial = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $serial));

            if ($normalizedSerial !== '' && $rec->serial !== $normalizedSerial) {
                $rec->serial = $normalizedSerial;
                $rec->save();
                Cache::forget("devstat:{$deviceId}");
            }
        }

        $status = strtolower((string)$rec->status);

        if ($rec->status === 'revoked' || $rec->status === 'denied') {
            return response()->json(['error' => 'access_denied'], 403);
        }

        if ($rec->status !== 'approved' || is_null($rec->user_id)) {
            return response()->json([
                'error' => 'authorization_pending',
                'interval' => $rec->interval_sec ?? 5,
            ], 200);
        }

        return response()->json([
            'approved' => true,
            'user_id' => $rec->user_id,
            'status' => $status,
        ], 200);
    }

    public function qrcode(Request $r, string $user_code)
    {
        $code = strtoupper(preg_replace('/[^A-Z0-9\-]/i', '', $user_code));
        if ($code === '') {
            return response()->json(['error' => 'invalid_user_code'], 400);
        }

        $payload = url('/device/qrauth') . '?code=' . urlencode($code);

        try {
            $png = QrCode::format('png')
                ->size(320)
                ->margin(1)
                ->errorCorrection('H')
                ->generate($payload);

            return response($png, 200)->header('Content-Type', 'image/png');
        } catch (\Throwable $e) {
            Log::warning('QR code PNG generation failed, trying fallback.', [
                'error' => $e->getMessage(),
            ]);

            $fallback = $this->renderFallbackPng($code);
            if ($fallback !== null) {
                return response($fallback, 200, [
                    'Content-Type' => 'image/png',
                    'X-QR-Fallback' => 'gd',
                ]);
            }

            return response()->json([
                'error' => 'qrcode_renderer_unavailable',
                'message' => 'QR rendering backend unavailable (Imagick/GD missing).',
            ], 503);
        }
    }

    private function renderFallbackPng(string $code): ?string
    {
        if (!function_exists('imagecreatetruecolor')) {
            return null;
        }

        $im = imagecreatetruecolor(720, 180);
        if ($im === false) {
            return null;
        }

        $bg = imagecolorallocate($im, 255, 255, 255);
        $fg = imagecolorallocate($im, 32, 32, 32);
        $accent = imagecolorallocate($im, 230, 0, 18);

        imagefilledrectangle($im, 0, 0, 719, 179, $bg);
        imageline($im, 20, 40, 700, 40, $accent);
        imagestring($im, 5, 24, 60, 'QR unavailable: use this code on /device', $fg);
        imagestring($im, 5, 24, 96, $code, $accent);

        ob_start();
        imagepng($im);
        $png = ob_get_clean();
        imagedestroy($im);

        return is_string($png) && $png !== '' ? $png : null;
    }

    public function status(Request $request)
    {
        $deviceId = $this->normalizeDeviceId(
            (string) $request->header('X-Device-ID', '')
        );

        if ($deviceId === null) {
            return response()->json([
                'activated' => false,
                'error' => 'invalid_device_id',
            ], 400);
        }

        if ($deviceId === '') {
            return response()->json([
                'activated' => false,
                'error' => 'missing_device_id',
            ], 400);
        }

        $rec = DeviceCode::where('device_id', $deviceId)->latest('id')->first();

        if (!$rec) {
            return response()->json([
                'activated' => false,
                'status' => 'not_found',
            ], 200);
        }

        // ✨ UPDATE SERIAL IF PROVIDED
        $serial = $request->header('X-Serial');
        if ($serial && trim($serial) !== '') {
            $normalizedSerial = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $serial));

            // Only update if different to avoid unnecessary DB writes
            if ($normalizedSerial !== '' && $rec->serial !== $normalizedSerial) {
                $rec->serial = $normalizedSerial;
                $rec->save();

                // Clear cache to reflect new serial
                Cache::forget("devstat:{$deviceId}");
            }
        }

        $status = strtolower((string)$rec->status);
        $isApproved = in_array($status, ['approved', 'active', 'enabled', 'ok'], true);
        $ownerExists = $rec->user_id && User::query()->whereKey($rec->user_id)->exists();
        $activated = $isApproved && $ownerExists;
        if ($isApproved && !$ownerExists) {
            Log::warning('device_status_denied_missing_owner', ['device_suffix' => substr($deviceId, -6)]);
        }

        if (!$activated) {
            return response()->json([
                'activated' => false,
                'status' => $status,
                'updated_at' => optional($rec->updated_at)->getTimestamp(),
                'expires_at' => null,
            ], 200);
        }

        return response()->json([
            'activated' => true,
            'status' => $status,
            'device_id' => $deviceId,
            'user_id' => $rec->user_id,
            'updated_at' => optional($rec->updated_at)->getTimestamp(),
            'expires_at' => null,
        ], 200);
    }

    public function validateDevice(Request $request)
    {
        $versionGate = DeviceAuth::validateMinimumAppVersion($request);
        $updateRequired = (bool) ($versionGate && !($versionGate['ok'] ?? false));
        $versionError = $updateRequired ? (string) ($versionGate['error'] ?? 'app_version_not_supported') : null;
        $currentAppVersion = $versionGate['app_version'] ?? DeviceAuth::normalizeAppVersion(DeviceAuth::rawAppVersion($request));
        $minimumAppVersion = $versionGate['min_app_version'] ?? DeviceAuth::minimumSupportedAppVersion();

        $rawDeviceId = (string)($request->input('device_id') ?: $request->header('X-Device-ID', ''));
        $deviceId = $this->normalizeDeviceId($rawDeviceId);

        if ($deviceId === null) {
            return response()->json([
                'activated' => false,
                'error' => 'invalid_device_id',
            ], 400);
        }

        $rec = DeviceCode::where('device_id', $deviceId)->latest('id')->first();
        if (!$rec) {
            return response()->json([
                'activated' => false,
                'status' => 'not_found',
                'device_id' => $deviceId,
                'update_required' => $updateRequired,
                'error' => $versionError,
                'app_version' => $currentAppVersion,
                'min_app_version' => $minimumAppVersion,
            ], 200);
        }

        $status = strtolower((string)$rec->status);
        $isApproved = in_array($status, ['approved', 'active', 'enabled', 'ok'], true);
        $ownerExists = $rec->user_id && User::query()->whereKey($rec->user_id)->exists();
        $activated = $isApproved && $ownerExists;

        return response()->json([
            'activated' => $activated,
            'approved' => $activated,
            'status' => $status,
            'device_id' => $deviceId,
            'user_id' => $activated ? $rec->user_id : null,
            'update_required' => $updateRequired,
            'error' => $versionError,
            'app_version' => $currentAppVersion,
            'min_app_version' => $minimumAppVersion,
        ], 200);
    }

    private function normalizeDeviceId(string $raw): ?string
    {
        $deviceId = strtoupper(preg_replace('/[^A-F0-9]/i', '', $raw));

        if (strlen($deviceId) < 16) {
            return null;
        }

        return $deviceId;
    }



}
