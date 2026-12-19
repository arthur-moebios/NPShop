<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeviceCode;
use App\Models\Game;
use App\Models\LdnRelayNode;
use App\Models\LdnRelayPacket;
use App\Models\LdnRelayRuntimeStat;
use App\Models\LdnRelaySession;
use App\Models\User;
use App\Services\LdnRelay\RelayRuntimeControlService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\LdnRelay\RelayPresenceService;
use App\Services\LdnRelay\RelayDockerService;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SwitchLdnRelayController extends Controller
{
    public function __construct(
        private readonly RelayRuntimeControlService $runtimeControl
    ) {
    }

    public function index(Request $request, RelayPresenceService $presenceService): View
    {
        $activeRoomsCount = DB::table('ldn_relay_instances')->where('status', 'running')->count();
        $totalPlayers = DB::table('ldn_relay_instances')->where('status', 'running')->sum('current_players');
        $relays = DB::table('ldn_relay_instances')->whereIn('status', ['running', 'creating'])->orderByDesc('created_at')->get();

        return view('admin.switch-ldn-relay.index', [
            'activeRoomsCount' => $activeRoomsCount,
            'totalPlayers' => $totalPlayers,
            'relays' => $relays,
        ]);
    }

    public function destroyInstance($id, RelayDockerService $dockerService): RedirectResponse
    {
        $relay = DB::table('ldn_relay_instances')->find($id);
        if ($relay) {
            $dockerService->destroyContainer($relay->docker_container_name);
            DB::table('ldn_relay_instances')->where('id', $id)->update(['status' => 'stopped']);
        }
        return redirect()->route('admin.switch-ldn-relay.index')->with('success', 'Relay destruído com sucesso.');
    }

    public function snapshot(): JsonResponse
    {
        $data = $this->buildDashboardData();
        $html = view('admin.switch-ldn-relay._dashboard', $data)->render();

        return response()->json([
            'html' => $html,
            'refreshed_at' => now()->toIso8601String(),
        ]);
    }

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
            ->limit(300)
            ->get(['titleid', 'title'])
            ->map(fn (Game $game): array => [
                'game_id' => Str::upper(trim((string) $game->titleid)),
                'name' => trim((string) $game->title),
            ]);

        $items = $items
            ->filter(fn (array $item) => $item['game_id'] !== '' && $item['name'] !== '')
            ->unique('game_id')
            ->take(50)
            ->values();

        return response()->json(['items' => $items]);
    }

    public function startServer(): RedirectResponse
    {
        $result = $this->runtimeControl->start('udp-main');

        return redirect()
            ->route('admin.switch-ldn-relay.index')
            ->with($result['ok'] ? 'success' : 'error', $result['message'])
            ->with('control_output', $result['output']);
    }

    public function stopServer(): RedirectResponse
    {
        $result = $this->runtimeControl->stop('udp-main');

        return redirect()
            ->route('admin.switch-ldn-relay.index')
            ->with($result['ok'] ? 'success' : 'error', $result['message'])
            ->with('control_output', $result['output']);
    }

    public function restartServer(): RedirectResponse
    {
        $result = $this->runtimeControl->restart('udp-main');

        return redirect()
            ->route('admin.switch-ldn-relay.index')
            ->with($result['ok'] ? 'success' : 'error', $result['message'])
            ->with('control_output', $result['output']);
    }

    public function openSession(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'room_code' => ['nullable', 'string', 'max:32'],
            'game_id' => ['required', 'string', 'size:16', 'regex:/^[A-Fa-f0-9]{16}$/'],
            'max_peers' => ['nullable', 'integer', 'min:2', 'max:16'],
            'host_user_id' => ['required', 'integer', 'exists:users,id'],
            'host_device_id' => ['required', 'string', 'max:64'],
        ]);

        $roomCode = $this->normalizeRoomCode((string) ($data['room_code'] ?? ''));
        $hostUserId = (int) $data['host_user_id'];
        $hostConsoleId = $this->normalizeConsoleId((string) ($data['host_device_id'] ?? ''));
        $hostDevice = DeviceCode::query()
            ->withTrashed()
            ->where('user_id', $hostUserId)
            ->whereRaw('UPPER(TRIM(device_id)) = ?', [$hostConsoleId])
            ->first();

        if (!$hostDevice) {
            return redirect()
                ->route('admin.switch-ldn-relay.index')
                ->withInput()
                ->with('error', 'Device selecionado nao pertence ao usuario informado.');
        }

        $hostUser = User::query()->find($hostUserId);
        $hostNickname = trim((string) ($hostDevice->console_name ?? ''));
        if ($hostNickname === '') {
            $hostNickname = trim((string) ($hostUser?->name ?: $hostUser?->username ?: 'Host Console'));
        }

        $maxPeers = (int) ($data['max_peers'] ?? 8);
        $gameId = Str::upper(trim((string) $data['game_id']));

        $session = DB::transaction(function () use ($request, $roomCode, $hostConsoleId, $hostNickname, $gameId, $maxPeers) {
            $node = LdnRelayNode::query()->firstOrNew(['console_id' => $hostConsoleId]);
            $node->nickname = $hostNickname;
            $node->last_ip = (string) ($request->ip() ?? '');
            $node->last_seen_at = now();
            $node->save();

            if ($roomCode !== '') {
                $existingSession = LdnRelaySession::query()
                    ->where('room_code', $roomCode)
                    ->lockForUpdate()
                    ->first();

                if ($existingSession && $existingSession->status === LdnRelaySession::STATUS_OPEN) {
                    return null;
                }

                if ($existingSession) {
                    LdnRelayPacket::query()->where('session_id', (int) $existingSession->id)->delete();
                    $existingSession->members()->detach();

                    $existingSession->fill([
                        'game_id' => $gameId,
                        'host_node_id' => (int) $node->id,
                        'status' => LdnRelaySession::STATUS_OPEN,
                        'max_peers' => $maxPeers,
                        'region' => 'BR',
                        'last_seen_at' => now(),
                        'closed_at' => null,
                        'metadata' => [
                            'created_from' => 'admin-web',
                        ],
                    ]);
                    $existingSession->save();

                    $existingSession->members()->syncWithoutDetaching([
                        (int) $node->id => [
                            'last_poll_at' => now(),
                            'last_ack_packet_id' => 0,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ],
                    ]);

                    return $existingSession;
                }
            }

            $session = LdnRelaySession::query()->create([
                'room_code' => $roomCode !== '' ? $roomCode : $this->generateRoomCode(),
                'game_id' => $gameId,
                'host_node_id' => (int) $node->id,
                'status' => LdnRelaySession::STATUS_OPEN,
                'max_peers' => $maxPeers,
                'region' => 'BR',
                'last_seen_at' => now(),
                'metadata' => [
                    'created_from' => 'admin-web',
                ],
            ]);

            $session->members()->syncWithoutDetaching([
                (int) $node->id => [
                    'last_poll_at' => now(),
                    'last_ack_packet_id' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);

            return $session;
        });

        if (!$session) {
            return redirect()
                ->route('admin.switch-ldn-relay.index')
                ->with('error', 'ROOM já está em uso por uma sessão aberta.');
        }

        return redirect()
            ->route('admin.switch-ldn-relay.index')
            ->with('success', "Sessão {$session->room_code} aberta manualmente (ID {$session->id}).");
    }

    public function closeSession(LdnRelaySession $session): RedirectResponse
    {
        $session->update([
            'status' => LdnRelaySession::STATUS_CLOSED,
            'closed_at' => now(),
            'last_seen_at' => now(),
        ]);

        LdnRelayPacket::query()->where('session_id', (int) $session->id)->delete();

        return redirect()
            ->route('admin.switch-ldn-relay.index')
            ->with('success', "Sessao {$session->room_code} encerrada.");
    }

    public function purgeExpiredPackets(): RedirectResponse
    {
        $deleted = LdnRelayPacket::query()
            ->where('expires_at', '<=', now())
            ->delete();

        return redirect()
            ->route('admin.switch-ldn-relay.index')
            ->with('success', "Pacotes expirados removidos: {$deleted}.");
    }

    private function buildDashboardData(): array
    {
        $activityWindowSeconds = (int) config('ldn-relay.node_activity_window_seconds', 120);
        $activeSince = now()->subSeconds($activityWindowSeconds);

        $activeNodes = LdnRelayNode::query()
            ->where('last_seen_at', '>=', $activeSince)
            ->latest('last_seen_at')
            ->limit(50)
            ->get();

        $relaySessionsOpen = LdnRelaySession::query()
            ->with('hostNode:id,console_id,nickname')
            ->withCount('members')
            ->where('status', LdnRelaySession::STATUS_OPEN)
            ->latest('id')
            ->limit(50)
            ->get();

        $relaySessionsClosed = LdnRelaySession::query()
            ->with('hostNode:id,console_id,nickname')
            ->withCount('members')
            ->where('status', LdnRelaySession::STATUS_CLOSED)
            ->latest('id')
            ->limit(100)
            ->get();

        $allRelaySessions = $relaySessionsOpen->concat($relaySessionsClosed);

        $hostConsoleIds = $allRelaySessions
            ->map(fn (LdnRelaySession $session) => Str::upper((string) optional($session->hostNode)->console_id))
            ->filter(fn (string $consoleId) => $consoleId !== '')
            ->unique()
            ->values();

        $activeConsoleIds = $activeNodes
            ->map(fn (LdnRelayNode $node) => Str::upper((string) $node->console_id))
            ->filter(fn (string $consoleId) => $consoleId !== '')
            ->unique()
            ->values();

        $allConsoleIds = $hostConsoleIds
            ->merge($activeConsoleIds)
            ->unique()
            ->values();

        $devicesByConsoleId = collect();
        if ($allConsoleIds->isNotEmpty()) {
            $devicesByConsoleId = DeviceCode::query()
                ->withTrashed()
                ->with('user:id,name,username')
                ->whereIn('device_id', $allConsoleIds->all())
                ->get()
                ->keyBy(fn (DeviceCode $device) => Str::upper((string) $device->device_id));
        }

        $allRelaySessions->each(function (LdnRelaySession $session) use ($devicesByConsoleId): void {
            $consoleId = Str::upper((string) optional($session->hostNode)->console_id);
            $device = $consoleId !== '' ? $devicesByConsoleId->get($consoleId) : null;

            $session->setAttribute('hostDevice', $device);
            $session->setAttribute('hostOwner', optional($device)->user);
        });

        $activeNodes->each(function (LdnRelayNode $node) use ($devicesByConsoleId): void {
            $consoleId = Str::upper((string) $node->console_id);
            $device = $consoleId !== '' ? $devicesByConsoleId->get($consoleId) : null;

            $node->setAttribute('nodeDevice', $device);
            $node->setAttribute('nodeOwner', optional($device)->user);
        });

        $openSessionsCount = (int) LdnRelaySession::query()
            ->where('status', LdnRelaySession::STATUS_OPEN)
            ->count();

        $queuedPackets = (int) LdnRelayPacket::query()
            ->where('expires_at', '>', now())
            ->count();

        $expiredPackets = (int) LdnRelayPacket::query()
            ->where('expires_at', '<=', now())
            ->count();

        $runtime = LdnRelayRuntimeStat::query()
            ->where('name', 'udp-main')
            ->first();

        $runtimeOnlineWindowSeconds = max(4, (int) config('ldn-relay.runtime_heartbeat_seconds', 2) * 3);
        $isRuntimeOnline = $runtime?->status === 'running'
            && $runtime?->last_heartbeat_at
            && $runtime->last_heartbeat_at->greaterThanOrEqualTo(now()->subSeconds($runtimeOnlineWindowSeconds));
        $controlModeLabel = $this->runtimeControl->detectControlMode();

        $hostDevices = DeviceCode::query()
            ->whereNotNull('user_id')
            ->whereNotNull('device_id')
            ->whereRaw("TRIM(device_id) <> ''")
            ->where('status', 'approved')
            ->get(['user_id', 'device_id', 'console_name']);

        $hostUsers = User::query()
            ->whereIn('id', $hostDevices->pluck('user_id')->unique()->values())
            ->get(['id', 'name', 'email', 'username'])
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
            ->map(function (Game $game): array {
                return [
                    'game_id' => Str::upper(trim((string) $game->titleid)),
                    'name' => trim((string) $game->title),
                ];
            })
            ->values();

        return compact(
            'activeNodes',
            'relaySessionsOpen',
            'relaySessionsClosed',
            'openSessionsCount',
            'queuedPackets',
            'expiredPackets',
            'activityWindowSeconds',
            'runtime',
            'runtimeOnlineWindowSeconds',
            'isRuntimeOnline',
            'controlModeLabel',
            'hostUsers',
            'hostDevicesByUser',
            'gameOptions'
        );
    }

    private function normalizeRoomCode(string $roomCode): string
    {
        return Str::upper(preg_replace('/[^A-Za-z0-9]/', '', trim($roomCode)) ?? '');
    }

    private function normalizeConsoleId(string $consoleId): string
    {
        return Str::upper(trim($consoleId));
    }

    private function generateRoomCode(): string
    {
        do {
            $code = Str::upper(Str::random(10));
        } while (LdnRelaySession::query()->where('room_code', $code)->exists());

        return $code;
    }
}
