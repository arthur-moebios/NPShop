<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeviceCode;
use App\Models\DeviceError;
use App\Models\DeviceLog;
use App\Models\SupportTicket;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class SupportDiagnosticsController extends Controller
{
    public function index(Request $request): View
    {
        $data = $this->buildDiagnosticsData($request);

        return view('admin.support.diagnostics.index', $data);
    }

    public function detail(Request $request): View
    {
        $data = $this->buildDiagnosticsData($request);

        $data['classifiedDeviceErrors'] = $data['deviceErrors']->map(fn (DeviceError $row) => [
            'row' => $row,
            'tone' => $this->toneFromErrorSeverity((string) $row->severity, (string) $row->message),
        ]);

        $data['classifiedDeviceLogs'] = $data['deviceLogs']->map(fn (DeviceLog $row) => [
            'row' => $row,
            'tone' => $this->toneFromLogLevel((string) $row->level, (string) $row->message),
        ]);

        $data['classifiedLaravelLogs'] = $data['laravelLogs']->map(fn (array $row) => [
            'row' => $row,
            'tone' => $this->toneFromLaravelLine((string) ($row['raw'] ?? '')),
        ]);

        return view('admin.support.diagnostics.detail', $data);
    }

    private function buildDiagnosticsData(Request $request): array
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'device_id' => $this->normalizeDeviceId((string) $request->query('device_id', '')),
            'user_id' => trim((string) $request->query('user_id', '')),
            'email' => trim((string) $request->query('email', '')),
            'ticket' => trim((string) $request->query('ticket', '')),
            'level' => strtolower(trim((string) $request->query('level', ''))),
            'date_from' => trim((string) $request->query('date_from', '')),
            'date_to' => trim((string) $request->query('date_to', '')),
            'limit' => max(20, min((int) $request->query('limit', 200), 1000)),
            'include_completed' => $request->boolean('include_completed'),
        ];

        $resolvedUser = $this->resolveUser($filters['user_id'], $filters['email']);
        $resolvedTicket = $this->resolveTicket($filters['ticket']);

        if (!$resolvedUser && $resolvedTicket) {
            $resolvedUser = User::query()->find($resolvedTicket->user_id);
        }

        $deviceIds = $this->collectDeviceIds($filters['device_id'], $resolvedUser, $resolvedTicket);
        $userIds = collect([$resolvedUser?->id, $resolvedTicket?->user_id])->filter()->unique()->values();

        $dateFrom = $this->parseDateStart($filters['date_from']);
        $dateTo = $this->parseDateEnd($filters['date_to']);

        $tickets = $this->queryTickets($filters, $userIds, $deviceIds, $dateFrom, $dateTo);
        $deviceLogs = $this->queryDeviceLogs($filters, $userIds, $deviceIds, $dateFrom, $dateTo);
        $deviceErrors = $this->queryDeviceErrors($filters, $userIds, $deviceIds, $dateFrom, $dateTo);

        $logTerms = $this->buildLogTerms($filters, $resolvedUser, $resolvedTicket, $deviceIds, $userIds);
        $laravelLogs = $this->scanLaravelLogs($logTerms, $filters['level'], $dateFrom, $dateTo, $filters['limit']);

        return [
            'filters' => $filters,
            'resolvedUser' => $resolvedUser,
            'resolvedTicket' => $resolvedTicket,
            'deviceIds' => $deviceIds,
            'tickets' => $tickets,
            'deviceLogs' => $deviceLogs,
            'deviceErrors' => $deviceErrors,
            'laravelLogs' => $laravelLogs,
            'summary' => [
                'tickets' => $tickets->count(),
                'device_logs' => $deviceLogs->count(),
                'device_errors' => $deviceErrors->count(),
                'laravel_matches' => $laravelLogs->count(),
            ],
        ];
    }

    private function toneFromErrorSeverity(string $severity, string $message): string
    {
        $s = strtolower($severity);
        $m = strtolower($message);

        if (str_contains($m, 'exception')) {
            return 'warning';
        }

        return match ($s) {
            'critical', 'alert', 'emergency', 'error' => 'danger',
            'warning' => 'warning',
            default => 'secondary',
        };
    }

    private function toneFromLogLevel(string $level, string $message): string
    {
        $l = strtolower($level);
        $m = strtolower($message);

        if (str_contains($m, 'exception')) {
            return 'warning';
        }

        return match ($l) {
            'critical', 'alert', 'emergency', 'error' => 'danger',
            'warning' => 'warning',
            'info', 'notice' => 'info',
            default => 'secondary',
        };
    }

    private function toneFromLaravelLine(string $line): string
    {
        $v = strtolower($line);

        if (str_contains($v, 'exception') || str_contains($v, 'viewexception')) {
            return 'warning';
        }

        if (str_contains($v, '.error:') || str_contains($v, '.critical:') || str_contains($v, '.emergency:') || str_contains($v, '.alert:')) {
            return 'danger';
        }

        if (str_contains($v, '.warning:')) {
            return 'warning';
        }

        if (str_contains($v, '.info:') || str_contains($v, '.notice:')) {
            return 'info';
        }

        return 'secondary';
    }

    private function resolveUser(string $userId, string $email): ?User
    {
        if ($userId !== '' && ctype_digit($userId)) {
            return User::query()->find((int) $userId);
        }

        if ($email !== '') {
            return User::query()->where('email', $email)->first();
        }

        return null;
    }

    private function resolveTicket(string $ticket): ?SupportTicket
    {
        if ($ticket === '') {
            return null;
        }

        return SupportTicket::query()
            ->where(function ($q) use ($ticket) {
                if (ctype_digit($ticket)) {
                    $q->orWhere('id', (int) $ticket);
                }
                $q->orWhere('ticket_number', $ticket);
            })
            ->first();
    }

    private function collectDeviceIds(string $rawDeviceId, ?User $user, ?SupportTicket $ticket): Collection
    {
        $ids = collect();

        if ($rawDeviceId !== '') {
            $ids->push($rawDeviceId);
        }

        $snapshotDevice = data_get($ticket?->meta, 'snapshot.primary_console.device_id');
        if (is_string($snapshotDevice) && trim($snapshotDevice) !== '') {
            $ids->push($this->normalizeDeviceId($snapshotDevice));
        }

        if ($user) {
            $userDeviceIds = DeviceCode::query()
                ->where('user_id', $user->id)
                ->whereNotNull('device_id')
                ->pluck('device_id')
                ->map(fn ($id) => $this->normalizeDeviceId((string) $id));

            $ids = $ids->merge($userDeviceIds);
        }

        return $ids
            ->filter(fn ($id) => is_string($id) && $id !== '')
            ->unique()
            ->values();
    }

    private function queryTickets(array $filters, Collection $userIds, Collection $deviceIds, ?Carbon $dateFrom, ?Carbon $dateTo): Collection
    {
        return SupportTicket::query()
            ->with(['user', 'assignedAdmin'])
            ->withCount('messages')
            ->when(
                !$filters['include_completed'],
                fn ($q) => $q->whereIn('status', [
                    SupportTicket::STATUS_PENDING_SUPPORT,
                    SupportTicket::STATUS_PENDING_USER,
                ])
            )
            ->when($filters['ticket'] !== '', function ($q) use ($filters) {
                $q->where(function ($nested) use ($filters) {
                    if (ctype_digit($filters['ticket'])) {
                        $nested->orWhere('id', (int) $filters['ticket']);
                    }
                    $nested->orWhere('ticket_number', $filters['ticket']);
                });
            })
            ->when($userIds->isNotEmpty(), fn ($q) => $q->whereIn('user_id', $userIds->all()))
            ->when($deviceIds->isNotEmpty(), function ($q) use ($deviceIds) {
                $q->where(function ($nested) use ($deviceIds) {
                    foreach ($deviceIds as $deviceId) {
                        $nested->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(meta, '$.snapshot.primary_console.device_id')) = ?", [$deviceId]);
                    }
                });
            })
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $search = '%' . $filters['q'] . '%';
                $q->where(function ($nested) use ($search) {
                    $nested->where('subject', 'like', $search)
                        ->orWhere('ticket_number', 'like', $search)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $search)->orWhere('email', 'like', $search));
                });
            })
            ->when($dateFrom, fn ($q) => $q->where('created_at', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->where('created_at', '<=', $dateTo))
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();
    }

    private function queryDeviceErrors(array $filters, Collection $userIds, Collection $deviceIds, ?Carbon $dateFrom, ?Carbon $dateTo): Collection
    {
        return DeviceError::query()
            ->with('user:id,name,email')
            ->when($filters['level'] !== '', fn ($q) => $q->where('severity', $filters['level']))
            ->when($userIds->isNotEmpty(), fn ($q) => $q->whereIn('user_id', $userIds->all()))
            ->when($deviceIds->isNotEmpty(), fn ($q) => $q->whereIn('device_id', $deviceIds->all()))
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $search = '%' . $filters['q'] . '%';
                $q->where(function ($nested) use ($search) {
                    $nested->where('message', 'like', $search)
                        ->orWhere('code', 'like', $search);
                });
            })
            ->when($dateFrom, fn ($q) => $q->where(function ($nested) use ($dateFrom) {
                $nested->where('reported_at', '>=', $dateFrom)->orWhere('created_at', '>=', $dateFrom);
            }))
            ->when($dateTo, fn ($q) => $q->where(function ($nested) use ($dateTo) {
                $nested->where('reported_at', '<=', $dateTo)->orWhere('created_at', '<=', $dateTo);
            }))
            ->orderByDesc('created_at')
            ->limit(300)
            ->get();
    }

    private function queryDeviceLogs(array $filters, Collection $userIds, Collection $deviceIds, ?Carbon $dateFrom, ?Carbon $dateTo): Collection
    {
        return DeviceLog::query()
            ->with('user:id,name,email')
            ->when($filters['level'] !== '', fn ($q) => $q->where('level', $filters['level']))
            ->when($userIds->isNotEmpty(), fn ($q) => $q->whereIn('user_id', $userIds->all()))
            ->when($deviceIds->isNotEmpty(), fn ($q) => $q->whereIn('device_id', $deviceIds->all()))
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $search = '%' . $filters['q'] . '%';
                $q->where('message', 'like', $search);
            })
            ->when($dateFrom, fn ($q) => $q->where(function ($nested) use ($dateFrom) {
                $nested->where('occurred_at', '>=', $dateFrom)->orWhere('created_at', '>=', $dateFrom);
            }))
            ->when($dateTo, fn ($q) => $q->where(function ($nested) use ($dateTo) {
                $nested->where('occurred_at', '<=', $dateTo)->orWhere('created_at', '<=', $dateTo);
            }))
            ->orderByDesc('created_at')
            ->limit(300)
            ->get();
    }

    private function buildLogTerms(array $filters, ?User $user, ?SupportTicket $ticket, Collection $deviceIds, Collection $userIds): array
    {
        $terms = collect();

        if ($filters['q'] !== '') {
            $terms->push($filters['q']);
        }

        if ($ticket) {
            $terms->push($ticket->ticket_number);
            preg_match('/(ERR-[A-Z0-9\-]+)/', (string) $ticket->subject, $matches);
            if (!empty($matches[1])) {
                $terms->push($matches[1]);
            }
        }

        foreach ($deviceIds as $deviceId) {
            $terms->push($deviceId);
        }

        foreach ($userIds as $uid) {
            $terms->push('user_id":' . (int) $uid);
            $terms->push('user_id=' . (int) $uid);
        }

        if ($user) {
            $terms->push($user->email);
            $terms->push($user->username);
        }

        return $terms->filter(fn ($t) => is_string($t) && trim($t) !== '')->unique()->values()->all();
    }

    private function scanLaravelLogs(array $terms, string $levelFilter, ?Carbon $dateFrom, ?Carbon $dateTo, int $limit): Collection
    {
        $files = glob(storage_path('logs/laravel*.log')) ?: [];
        usort($files, static fn ($a, $b) => filemtime($b) <=> filemtime($a));

        $matches = collect();

        foreach ($files as $file) {
            if ($matches->count() >= $limit) {
                break;
            }

            $handle = @fopen($file, 'r');
            if (!$handle) {
                continue;
            }

            $lineNumber = 0;
            while (($line = fgets($handle)) !== false) {
                $lineNumber++;

                if (!$this->linePassesDate($line, $dateFrom, $dateTo)) {
                    continue;
                }

                if ($levelFilter !== '' && !$this->linePassesLevel($line, $levelFilter)) {
                    continue;
                }

                if (!empty($terms) && !$this->lineContainsAnyTerm($line, $terms)) {
                    continue;
                }

                $matches->push([
                    'file' => basename($file),
                    'line' => $lineNumber,
                    'raw' => trim($line),
                ]);

                if ($matches->count() >= $limit) {
                    break;
                }
            }

            fclose($handle);
        }

        return $matches;
    }

    private function linePassesDate(string $line, ?Carbon $dateFrom, ?Carbon $dateTo): bool
    {
        if (!$dateFrom && !$dateTo) {
            return true;
        }

        if (!preg_match('/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\]/', $line, $match)) {
            return false;
        }

        try {
            $date = Carbon::createFromFormat('Y-m-d H:i:s', $match[1]);
        } catch (\Throwable) {
            return false;
        }

        if ($dateFrom && $date->lt($dateFrom)) {
            return false;
        }

        if ($dateTo && $date->gt($dateTo)) {
            return false;
        }

        return true;
    }

    private function linePassesLevel(string $line, string $level): bool
    {
        return str_contains(strtolower($line), '.' . $level . ':');
    }

    private function lineContainsAnyTerm(string $line, array $terms): bool
    {
        foreach ($terms as $term) {
            if ($term !== '' && stripos($line, $term) !== false) {
                return true;
            }
        }

        return false;
    }

    private function parseDateStart(string $value): ?Carbon
    {
        if ($value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    private function parseDateEnd(string $value): ?Carbon
    {
        if ($value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->endOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    private function normalizeDeviceId(string $value): string
    {
        return strtoupper(trim($value));
    }
}
