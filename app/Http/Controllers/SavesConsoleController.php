<?php

namespace App\Http\Controllers;

use App\Models\DeviceCode;
use App\Models\ConsoleState;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class SavesConsoleController extends Controller
{
    public function pair()
    {
        return view('devices.saves-pair');
    }

    public function index(Request $request)
    {
        $consoles = DeviceCode::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('deleted_at')
            ->whereNotNull('device_id')
            ->orderByDesc('updated_at')
            ->get(['id', 'device_id', 'console_name', 'switch_model', 'joycon_left_color', 'joycon_right_color', 'is_switch_lite', 'is_switch_oled', 'status', 'created_at', 'updated_at', 'approved_at'])
            ->groupBy('device_id')
            ->map(function ($bindings) {
                return $bindings->first(function ($binding) {
                    return in_array($binding->status, ['approved', 'active', 'enabled', 'ok'], true);
                }) ?? $bindings->first();
            })
            ->values();

        $deviceIds = $consoles->pluck('device_id')
            ->map(fn ($id) => strtoupper(trim((string) $id)))
            ->filter()
            ->unique()
            ->values();
        $consoleStatesByDevice = [];
        if ($deviceIds->isNotEmpty()) {
            $states = ConsoleState::query()
                ->where('user_id', $request->user()->id)
                ->whereIn(DB::raw('UPPER(device_id)'), $deviceIds->all())
                ->orderByDesc('report_at')
                ->orderByDesc('id')
                ->get(['device_id', 'alias', 'controller_colors', 'system_metadata', 'report_at']);

            foreach ($states as $state) {
                $key = strtoupper(trim((string) $state->device_id));
                if ($key !== '' && !isset($consoleStatesByDevice[$key])) {
                    $consoleStatesByDevice[$key] = [
                        'alias' => (string) ($state->alias ?? ''),
                        'controller_colors' => is_array($state->controller_colors) ? $state->controller_colors : [],
                        'system_metadata' => is_array($state->system_metadata) ? $state->system_metadata : [],
                        'report_at' => $state->report_at,
                    ];
                }
            }
        }

        return view('devices.saves-index', compact('consoles', 'consoleStatesByDevice'));
    }

    public function editProfile(Request $request, int $id)
    {
        $console = DeviceCode::query()
            ->where('user_id', $request->user()->id)
            ->whereKey($id)
            ->firstOrFail();

        return view('devices.saves-edit', compact('console'));
    }

    public function updateProfile(Request $request, int $id)
    {
        $console = DeviceCode::query()
            ->where('user_id', $request->user()->id)
            ->whereKey($id)
            ->firstOrFail();

        $model = (string) $request->input('switch_model', '');
        $standardColors = [
            'White', 'Gray', 'Neon Blue', 'Blue', 'Neon Red', 'Neon Pink', 'Neon Green',
            'Neon Yellow', 'Neon Orange', 'Neon Purple', 'Pastel Purple', 'Pastel Green',
            'Pastel Pink', 'Pastel Yellow', 'Splatoon Green', 'Splatoon Pink',
        ];
        $liteColors = ['Gray', 'Lite Coral', 'Lite Turquoise', 'Lite Yellow', 'Lite Blue'];
        $allowedColors = $model === 'Lite' ? $liteColors : $standardColors;

        $data = $request->validate([
            'console_name' => ['nullable', 'string', 'max:64'],
            'switch_model' => ['required', Rule::in(['Padrão', 'Lite', 'OLED'])],
            'joycon_left_color' => ['required', Rule::in($allowedColors)],
            'joycon_right_color' => ['required', Rule::in($allowedColors)],
        ]);

        $leftColor = $data['joycon_left_color'];
        $rightColor = $data['switch_model'] === 'Lite' ? $leftColor : $data['joycon_right_color'];
        $console->console_name = trim((string) ($data['console_name'] ?? '')) ?: null;
        $console->switch_model = $data['switch_model'];
        $console->is_switch_lite = $data['switch_model'] === 'Lite';
        $console->is_switch_oled = $data['switch_model'] === 'OLED';
        $console->joycon_left_color = $leftColor;
        $console->joycon_right_color = $rightColor;
        $console->joycon_color = $leftColor === $rightColor ? $leftColor : ($leftColor . ' / ' . $rightColor);
        $console->profile_locked_at = now();
        $console->save();

        return redirect()->route('devices.index')->with('success', 'Perfil do console atualizado.');
    }

    public function destroy(Request $request, int $id)
    {
        $console = DeviceCode::query()
            ->where('user_id', $request->user()->id)
            ->whereKey($id)
            ->firstOrFail();

        DB::transaction(function () use ($console, $request) {
            // A device ID is the physical console identity. Revoke every active
            // binding for it, including duplicate legacy rows owned by another
            // account, so the API cannot pick an older approved record.
            $deviceId = strtoupper(trim((string) $console->device_id));
            $bindings = DeviceCode::withTrashed()
                ->whereRaw('UPPER(device_id) = ?', [$deviceId])
                ->get();
            $revokedAt = now();

            foreach ($bindings as $binding) {
                $binding->status = 'revoked';
                $binding->revoked_at = $revokedAt;
                if ($binding->trashed()) {
                    $binding->save();
                } else {
                    $binding->delete();
                }
            }

            Cache::forget("devstat:{$deviceId}");
        });

        Log::notice('save_console_unlinked', [
            'user_id' => (int) $request->user()->id,
            'device_id' => (string) $console->device_id,
        ]);

        return redirect()->route('devices.index')->with('success', 'Console desvinculado da conta.');
    }
}
