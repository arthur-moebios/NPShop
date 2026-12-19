@php
    $consoleState = $consoleStatesByDevice[strtoupper(trim((string) $console->device_id))] ?? [];
    $system = is_array($consoleState['system_metadata'] ?? null) ? $consoleState['system_metadata'] : [];
    $controller = is_array($consoleState['controller_colors'] ?? null) ? $consoleState['controller_colors'] : [];
    $left = is_array($controller['joycon_left'] ?? null) ? $controller['joycon_left'] : [];
    $right = is_array($controller['joycon_right'] ?? null) ? $controller['joycon_right'] : [];
    $rawModel = strtolower(trim((string) ($console->switch_model ?: ($system['model'] ?? $system['console_model'] ?? ''))));
    $isLite = (bool) ($console->is_switch_lite ?? false) || str_contains($rawModel, 'lite') || str_contains($rawModel, 'hdh');
    $isOled = (bool) ($console->is_switch_oled ?? false) || str_contains($rawModel, 'oled') || str_contains($rawModel, 'heg');
    $modelLabel = $isLite ? 'Nintendo Switch Lite' : ($isOled ? 'Nintendo Switch OLED' : (str_contains($rawModel, 'v2') || str_contains($rawModel, 'mariko') ? 'Nintendo Switch (V2)' : 'Nintendo Switch'));
    $deviceLabel = trim((string) ($system['console_name'] ?? '')) ?: trim((string) ($consoleState['alias'] ?? '')) ?: trim((string) ($console->console_name ?? '')) ?: $modelLabel;
    $knownColors = [
        'white' => 'f5f5f5', 'gray' => '7c818e', 'grey' => '7c818e',
        'neon blue' => '0ab9e6', 'blue' => '4655f5', 'neon red' => 'ff3c28', 'red' => 'ff3c28',
        'neon pink' => 'ff3278', 'neon green' => '1edc00', 'neon yellow' => 'f5e31b',
        'neon orange' => 'ff8c32', 'neon purple' => 'b04bff', 'pastel purple' => 'c8b6ff',
        'pastel green' => 'b8f2d6', 'pastel pink' => 'ffd6e8', 'pastel yellow' => 'fff1a8',
        'splatoon green' => '1edc00', 'splatoon pink' => 'ff3278', 'lite coral' => 'ff7a7a',
        'lite turquoise' => '39d0c8', 'lite yellow' => 'ffd447', 'lite blue' => '4b76ff',
    ];
    $colorHex = function ($value, string $fallback) use ($knownColors): string {
        $value = strtolower(trim((string) $value));
        if (preg_match('/^(?:#|0x)?([a-f0-9]{6})$/i', $value, $m)) return strtolower($m[1]);
        if (preg_match('/^(?:#|0x)?([a-f0-9]{8})$/i', $value, $m)) return strtolower(substr($m[1], 0, 6));
        return $knownColors[$value] ?? $fallback;
    };
    $productCode = strtoupper(trim((string) ($system['product_code'] ?? '')));
    if (!in_array($productCode, ['HAC', 'HAD', 'HDH', 'HEG'], true)) {
        $productCode = $isLite ? 'HDH' : ($isOled ? 'HEG' : 'HAC');
    }
    $params = [
        'pc' => $productCode,
        'size' => 'm',
        'hmsDisplay' => $colorHex($system['hms_display'] ?? '', '555555'),
        'hmsMain' => $colorHex($system['hms_main'] ?? '', $isLite ? $colorHex($left['main'] ?? $system['lc_main'] ?? '', '7c818e') : '323232'),
        'hmsSub' => $colorHex($system['hms_sub'] ?? '', 'ffffff'),
        'hmsBezel' => $colorHex($system['hms_bezel'] ?? '', '000000'),
        'lcMain' => $colorHex($console->joycon_left_color ?? '', $colorHex($left['main'] ?? $system['lc_main'] ?? '', $isLite ? '7c818e' : '0ab9e6')),
        'lcSub' => $colorHex($left['sub'] ?? $system['lc_sub'] ?? '', '001e1e'),
        'rcMain' => $colorHex($console->joycon_right_color ?? '', $colorHex($right['main'] ?? $system['rc_main'] ?? '', $isLite ? '7c818e' : 'ff3c28')),
        'rcSub' => $colorHex($right['sub'] ?? $system['rc_sub'] ?? '', '1e0a0a'),
    ];
    $consoleImageUrl = 'https://wb.lp1.chameleon.srv.nintendo.net/img?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    $linked = in_array($console->status, ['approved', 'active', 'enabled', 'ok'], true);
    $reportedAt = $consoleState['report_at'] ?? $console->updated_at;
@endphp

<article class="saves-console-card">
    <div class="saves-console-art">
        <img src="{{ $consoleImageUrl }}" alt="{{ $modelLabel }} com Joy-Con {{ strtoupper($params['lcMain']) }} e {{ strtoupper($params['rcMain']) }}" width="112" height="64" loading="lazy" decoding="async" referrerpolicy="no-referrer">
    </div>
    <div class="saves-console-copy">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <strong>{{ $deviceLabel }}</strong>
            <span class="saves-console-status {{ $linked ? 'is-linked' : '' }}">{{ $linked ? 'Vinculado' : ucfirst($console->status) }}</span>
        </div>
        <span>{{ $modelLabel }} · Joy-Con <i class="saves-color-dot" style="--joy-color:#{{ $params['lcMain'] }}"></i> {{ $console->joycon_left_color ?: strtoupper($params['lcMain']) }} / <i class="saves-color-dot" style="--joy-color:#{{ $params['rcMain'] }}"></i> {{ $console->joycon_right_color ?: strtoupper($params['rcMain']) }}</span>
        <span class="text-muted">{{ $reportedAt ? \Illuminate\Support\Carbon::parse($reportedAt)->diffForHumans() : 'Sem telemetria recente' }}</span>
    </div>
    <div class="saves-console-actions">
        <a class="btn btn-outline-primary btn-sm" href="{{ route('devices.profile.edit', $console->id) }}">Editar</a>
        <form method="POST" action="{{ route('devices.destroy', $console->id) }}" onsubmit="return confirm('Desvincular este console? Backups já enviados continuarão na sua conta.');">
            @csrf
            @method('DELETE')
            <button class="btn btn-outline-secondary btn-sm" type="submit">Desvincular</button>
        </form>
    </div>
</article>
