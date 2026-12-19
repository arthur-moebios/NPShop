@extends('layouts.admin')

@section('title', 'Minha Banda')
@section('breadcrumb', 'Minha Banda')

@section('content')
    @php
        $formatBytes = static function ($bytes) {
            $bytes = (float) $bytes;
            $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
            $power = $bytes > 0 ? min((int) floor(log($bytes, 1024)), count($units) - 1) : 0;
            $value = $bytes > 0 ? ($bytes / (1024 ** $power)) : 0;
            return number_format($value, $power === 0 ? 0 : 2, ',', '.') . ' ' . $units[$power];
        };

        $limit = max(0, (int) ($usageWindow->bytes_limit ?? 0));
        $used = max(0, (int) ($usageWindow->bytes_used ?? 0));
        $bonus = max(0, (int) ($usageWindow->bonus_bytes ?? 0));
        $remaining = max(0, $limit - $used);
        $totalRemaining = max(0, (int) ($usageWindow->bytes_total_available ?? ($remaining + $bonus)));

        $fairUseEnabled = (bool) ($fairUse['enabled'] ?? true);
        $fairUseNumerator = max(0, (int) ($fairUse['numerator'] ?? 1));
        $fairUseDenominator = max(1, (int) ($fairUse['denominator'] ?? 3));
        $fairUseLabel = $fairUseEnabled ? ($fairUseNumerator . '/' . $fairUseDenominator) : '1/1';

        $usagePct = $limit > 0 ? min(100, round(($used / $limit) * 100, 2)) : 0;
        $remainingPct = $limit > 0 ? min(100, round(($remaining / $limit) * 100, 2)) : 0;
        $usageRatio = max(0, min(1, $usagePct / 100));
        $mixColor = static function (array $from, array $to, float $t): array {
            return [
                'r' => (int) round($from['r'] + (($to['r'] - $from['r']) * $t)),
                'g' => (int) round($from['g'] + (($to['g'] - $from['g']) * $t)),
                'b' => (int) round($from['b'] + (($to['b'] - $from['b']) * $t)),
            ];
        };
        $toHex = static function (array $rgb): string {
            return sprintf('#%02x%02x%02x', $rgb['r'], $rgb['g'], $rgb['b']);
        };
        $semaphoreColor = static function (float $ratio) use ($mixColor): array {
            $ratio = max(0, min(1, $ratio));
            $green = ['r' => 34, 'g' => 197, 'b' => 94];
            $yellow = ['r' => 245, 'g' => 191, 'b' => 36];
            $red = ['r' => 239, 'g' => 68, 'b' => 68];

            if ($ratio <= 0.5) {
                return $mixColor($green, $yellow, $ratio / 0.5);
            }

            return $mixColor($yellow, $red, ($ratio - 0.5) / 0.5);
        };
        $progressGradient = static function (float $ratio) use ($semaphoreColor, $mixColor, $toHex): string {
            $base = $semaphoreColor($ratio);
            $highlight = $mixColor($base, ['r' => 255, 'g' => 255, 'b' => 255], 0.18);
            return 'linear-gradient(90deg, ' . $toHex($highlight) . ' 0%, ' . $toHex($base) . ' 100%)';
        };
        $consumedProgressGradient = $progressGradient($usageRatio);
        $availableProgressGradient = $progressGradient($usageRatio);

        $resolveAccountingSource = static function (?string $source): array {
            return match ($source ?: 'none') {
                'bunny' => ['label' => 'B2/CDN legado', 'badge' => 'bg-success'],
                'client_report' => ['label' => 'App', 'badge' => 'bg-primary'],
                'fallback_expected', 'fallback_plausible' => ['label' => 'Estimado', 'badge' => 'bg-warning text-dark'],
                default => ['label' => 'Pendente', 'badge' => 'bg-light text-muted'],
            };
        };
        $quotaDebitForDownloaded = static function (int $downloadedBytes) use ($fairUseEnabled, $fairUseNumerator, $fairUseDenominator): int {
            $downloadedBytes = max(0, $downloadedBytes);
            if (!$fairUseEnabled) {
                return $downloadedBytes;
            }
            if ($fairUseNumerator <= 0) {
                return 0;
            }
            $q = intdiv($downloadedBytes, $fairUseDenominator);
            $r = $downloadedBytes % $fairUseDenominator;
            return ($q * $fairUseNumerator) + intdiv($r * $fairUseNumerator, $fairUseDenominator);
        };
    @endphp

    <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-3">
        <div>
            <h3 class="mb-1">Minha Banda</h3>
            <p class="text-muted mb-0">
                Janela selecionada: <strong>{{ $monthStart->format('d/m/Y') }}</strong> até <strong>{{ $monthEnd->format('d/m/Y') }}</strong>
            </p>
        </div>
        <form method="get" class="row g-2 align-items-end">
            <div class="col-auto">
                <label class="form-label mb-1" for="window">Mês</label>
                <select class="form-select" id="window" name="window" onchange="this.form.submit()">
                    @foreach($windowOptions as $key => $label)
                        <option value="{{ $key }}" @selected($windowKey === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>

    <div class="alert alert-info border-0 shadow-sm mb-4">
        <h6 class="mb-1">Upgrade de banda aplicado</h6>
        <p class="mb-0">
            Houve um upgrade devido ao recálculo de banda possível dentro do plano selecionado.
            Se sua assinatura anual estiver ativa, o novo limite já é refletido nesta página.
        </p>
    </div>

    @if(!$canUsePremiumDownloads)
        <div class="alert alert-warning border-0 shadow-sm mb-4">
            <h6 class="mb-1">Conta gratuita (sem cota de download premium)</h6>
            <p class="mb-0">
                Sua cota premium mensal é <strong>0 GB</strong>. Para liberar downloads premium, ative acesso premium anual.
            </p>
        </div>
    @else
        <div class="alert alert-success border-0 shadow-sm mb-4">
            <h6 class="mb-1">Conta com acesso premium ativo</h6>
            <p class="mb-0">
                Sua cota premium mensal está ativa e usa contabilização real de downloads completos (<strong>1:1</strong>).
            </p>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase">Cota mensal premium</small>
                    <h4 class="fw-bold mb-2">{{ $formatBytes($limit) }}</h4>
                    <p class="text-muted mb-0 mt-2 small">Total disponível no mês para downloads premium.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase">Consumido na cota</small>
                    <h4 class="fw-bold mb-2">{{ $formatBytes($used) }}</h4>
                    <div class="progress" style="height: 10px;">
                        <div class="progress-bar" style="width: {{ $usagePct }}%; background-image: {{ $consumedProgressGradient }}; transition: width .5s ease, background-image .5s ease, background-color .5s ease;"></div>
                    </div>
                    <p class="text-muted mb-0 mt-2 small">{{ number_format($usagePct, 2, ',', '.') }}% da cota mensal.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase">Disponível agora</small>
                    <h4 class="fw-bold mb-2">{{ $formatBytes($totalRemaining) }}</h4>
                    <div class="progress" style="height: 10px;">
                        <div class="progress-bar" style="width: {{ $remainingPct }}%; background-image: {{ $availableProgressGradient }}; transition: width .5s ease, background-image .5s ease, background-color .5s ease;"></div>
                    </div>
                    <p class="text-muted mb-0 mt-2 small">
                        {{ $formatBytes($remaining) }} mensal + {{ $formatBytes($bonus) }} banda extra.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body">
            <h5 class="mb-3">Como esse cálculo funciona</h5>
            <ol class="mb-0">
                <li>Somamos o que foi realmente baixado no mês: <strong>{{ $formatBytes($monthDownloadedBytes) }}</strong>.</li>
                <li>Contabilizamos apenas downloads completos (sem contar erros/parciais).</li>
                <li>Débito na cota neste mês (1:1): <strong>{{ $formatBytes($monthDebitByPolicy) }}</strong>.</li>
                <li>Seu saldo final é: <strong>cota mensal restante</strong> + <strong>banda extra</strong>.</li>
            </ol>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase">Downloads no mês</small>
                    <h4 class="fw-bold mb-1">{{ number_format((int) ($monthTotals->count_all ?? 0), 0, ',', '.') }}</h4>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase">Baixado real (mês)</small>
                    <h4 class="fw-bold mb-1">{{ $formatBytes((int) ($monthTotals->bytes_accounted ?? 0)) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase">Debitado na cota</small>
                    <h4 class="fw-bold mb-1">{{ $formatBytes($monthDebitByPolicy) }}</h4>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body">
                    <small class="text-muted text-uppercase">Total histórico</small>
                    <h4 class="fw-bold mb-1">{{ $formatBytes((int) ($lifetimeTotals->bytes_accounted ?? 0)) }}</h4>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white border-0">
            <h5 class="mb-0">Histórico de downloads do mês</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Data</th>
                        <th>Jogo/Conteúdo</th>
                        <th>Origem</th>
                        <th>Baixado real</th>
                        <th>Débito na cota</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($grants as $grant)
                        @php($resolved = $grant->resolved_game)
                        @php($sourceMeta = $resolveAccountingSource($grant->accounting_source))
                        <tr>
                            <td>{{ optional($grant->created_at)->format('d/m/Y H:i') }}</td>
                            <td>
                                @if($resolved)
                                    <strong>{{ $resolved['title'] }}</strong>
                                    <div class="small text-muted">TID {{ $resolved['titleid'] ?: '-' }}</div>
                                @else
                                    <span class="text-muted">Não identificado</span>
                                @endif
                            </td>
                            <td><span class="badge {{ $sourceMeta['badge'] }}">{{ $sourceMeta['label'] }}</span></td>
                            <td>{{ $formatBytes((int) $grant->bytes_accounted) }}</td>
                            <td>{{ $canUsePremiumDownloads ? $formatBytes($quotaDebitForDownloaded((int) $grant->bytes_accounted)) : '0 B' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Sem downloads nesta janela.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex justify-content-end">{{ $grants->links() }}</div>
    </div>
@endsection
