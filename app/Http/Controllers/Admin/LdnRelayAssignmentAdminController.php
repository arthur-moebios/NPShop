<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeviceCode;
use App\Models\Game;
use App\Models\LdnRelayAssignment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LdnRelayAssignmentAdminController extends Controller
{
    public function searchGames(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
        ]);

        $query = trim((string) ($data['q'] ?? ''));
        if ($query === '') {
            return response()->json(['items' => []]);
        }

        $like = '%' . $query . '%';
        $qUpper = Str::upper($query);

        $items = Game::query()
            
            ->whereRaw("LOWER(TRIM(console)) = 'switch'")
            ->where(function ($q) use ($like, $qUpper) {
                $q->where('title', 'like', $like)
                    ->orWhereRaw('UPPER(TRIM(titleid)) LIKE ?', ['%' . $qUpper . '%']);
            })
            ->whereNotNull('titleid')
            ->whereRaw("TRIM(titleid) <> ''")
            ->whereNotNull('title')
            ->whereRaw("TRIM(title) <> ''")
            ->orderBy('title')
            ->limit(60)
            ->get(['titleid', 'title'])
            ->map(fn (Game $game): array => [
                'game_id' => Str::upper(trim((string) $game->titleid)),
                'name' => trim((string) $game->title),
            ])
            ->filter(fn (array $row) => $row['game_id'] !== '' && $row['name'] !== '')
            ->unique('game_id')
            ->take(50)
            ->values();

        return response()->json(['items' => $items]);
    }

    public function index(): View
    {
        $hostDevices = DeviceCode::query()
            ->whereNotNull('user_id')
            ->whereNotNull('device_id')
            ->whereRaw("TRIM(device_id) <> ''")
            ->where('status', 'approved')
            ->get(['user_id', 'device_id', 'console_name']);

        $hostUsers = User::query()
            ->whereIn('id', $hostDevices->pluck('user_id')->unique()->values())
            ->get(['id', 'name', 'email'])
            ->sortBy(fn (User $user) => Str::lower(trim((string) ($user->name ?: $user->email ?: ('User #' . $user->id)))))
            ->values();

        $hostDevicesByUser = $hostDevices
            ->groupBy('user_id')
            ->map(function ($devices) {
                return $devices
                    ->map(function (DeviceCode $device): array {
                        return [
                            'device_id' => Str::upper(trim((string) $device->device_id)),
                            'console_name' => trim((string) ($device->console_name ?: 'Console sem nome')),
                        ];
                    })
                    ->sortBy('console_name')
                    ->values();
            });

        $gameOptions = Game::query()
            
            ->whereRaw("LOWER(TRIM(console)) = 'switch'")
            ->whereNotNull('titleid')
            ->whereRaw("TRIM(titleid) <> ''")
            ->whereNotNull('title')
            ->whereRaw("TRIM(title) <> ''")
            ->orderBy('title')
            ->limit(4000)
            ->get(['titleid', 'title'])
            ->unique(fn (Game $game) => Str::upper(trim((string) $game->titleid)))
            ->map(fn (Game $game): array => [
                'game_id' => Str::upper(trim((string) $game->titleid)),
                'name' => trim((string) $game->title),
            ])
            ->values();

        $assignments = LdnRelayAssignment::query()
            ->with('user:id,name,email')
            ->latest('updated_at')
            ->limit(150)
            ->get();

        return view('admin.support.relay-assignments.index', [
            'hostUsers' => $hostUsers,
            'hostDevicesByUser' => $hostDevicesByUser,
            'gameOptions' => $gameOptions,
            'assignments' => $assignments,
            'actions' => LdnRelayAssignment::ACTIONS,
        ]);
    }

    public function upsert(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'host_user_id' => ['required', 'integer', 'exists:users,id'],
            'host_device_id' => ['required', 'string', 'max:64'],
            'action' => ['required', 'string', 'in:' . implode(',', LdnRelayAssignment::ACTIONS)],
            'game_id' => ['nullable', 'string', 'max:32'],
            'room_code' => ['nullable', 'string', 'max:32', 'regex:/^[A-Za-z0-9_-]+$/'],
            'session_id' => ['nullable', 'integer', 'min:1'],
            'ttl_seconds' => ['nullable', 'integer', 'min:1', 'max:604800'],
            'enabled' => ['nullable', 'boolean'],
            'policy_json' => ['nullable', 'string', 'max:20000'],
        ]);

        $hostUserId = (int) $data['host_user_id'];
        $consoleId = Str::upper(trim((string) $data['host_device_id']));

        $device = DeviceCode::query()
            ->withTrashed()
            ->where('user_id', $hostUserId)
            ->whereRaw('UPPER(TRIM(device_id)) = ?', [$consoleId])
            ->first();

        if (!$device) {
            return redirect()
                ->route('admin.support.relay-assignments.index')
                ->withInput()
                ->with('error', 'Device selecionado nao pertence ao usuario informado.');
        }

        $policy = null;
        $policyRaw = trim((string) ($data['policy_json'] ?? ''));
        if ($policyRaw !== '') {
            $decoded = json_decode($policyRaw, true);
            if (!is_array($decoded)) {
                return redirect()
                    ->route('admin.support.relay-assignments.index')
                    ->withInput()
                    ->with('error', 'Policy JSON invalido. Informe um objeto JSON.');
            }
            $policy = $decoded;
        }

        $actorId = (int) $request->user()->id;

        DB::transaction(function () use ($data, $hostUserId, $consoleId, $policy, $actorId) {
            $assignment = LdnRelayAssignment::query()->lockForUpdate()->firstOrNew([
                'console_id' => $consoleId,
            ]);

            $isNew = !$assignment->exists;
            $assignment->user_id = $hostUserId;
            $assignment->action = (string) $data['action'];
            $assignment->game_id = filled($data['game_id'] ?? null) ? Str::upper(trim((string) $data['game_id'])) : null;
            $assignment->room_code = filled($data['room_code'] ?? null) ? Str::upper(trim((string) $data['room_code'])) : null;
            $assignment->session_id = isset($data['session_id']) ? (int) $data['session_id'] : null;
            $assignment->policy = $policy;
            $assignment->enabled = (bool) ($data['enabled'] ?? true);
            $assignment->expires_at = isset($data['ttl_seconds']) ? now()->addSeconds((int) $data['ttl_seconds']) : null;
            $assignment->updated_by = $actorId;

            if ($isNew) {
                $assignment->created_by = $actorId;
                $assignment->version = 1;
            } else {
                $assignment->version = (int) $assignment->version + 1;
            }

            $assignment->save();
        });

        return redirect()
            ->route('admin.support.relay-assignments.index')
            ->with('success', 'Assignment salvo com sucesso.');
    }

    public function clear(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'host_device_id' => ['required', 'string', 'max:64'],
        ]);

        $consoleId = Str::upper(trim((string) $data['host_device_id']));
        $actorId = (int) $request->user()->id;

        DB::transaction(function () use ($consoleId, $actorId) {
            $assignment = LdnRelayAssignment::query()->lockForUpdate()->firstOrNew([
                'console_id' => $consoleId,
            ]);

            $isNew = !$assignment->exists;
            $assignment->action = LdnRelayAssignment::ACTION_IDLE;
            $assignment->game_id = null;
            $assignment->room_code = null;
            $assignment->session_id = null;
            $assignment->policy = null;
            $assignment->enabled = true;
            $assignment->expires_at = null;
            $assignment->updated_by = $actorId;

            if ($isNew) {
                $assignment->created_by = $actorId;
                $assignment->version = 1;
            } else {
                $assignment->version = (int) $assignment->version + 1;
            }

            $assignment->save();
        });

        return redirect()
            ->route('admin.support.relay-assignments.index')
            ->with('success', 'Assignment limpo (idle).');
    }
}
