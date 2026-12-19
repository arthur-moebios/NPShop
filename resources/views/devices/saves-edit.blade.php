@extends('layouts.saves')

@section('title', 'Editar console')

@section('content')
@php
    $standardColors = [
        'White' => '#f5f5f5', 'Gray' => '#7c818e', 'Neon Blue' => '#0ab9e6',
        'Blue' => '#4655f5', 'Neon Red' => '#ff3c28', 'Neon Pink' => '#ff3278',
        'Neon Green' => '#1edc00', 'Neon Yellow' => '#f5e31b', 'Neon Orange' => '#ff8c32',
        'Neon Purple' => '#b04bff', 'Pastel Purple' => '#c8b6ff', 'Pastel Green' => '#b8f2d6',
        'Pastel Pink' => '#ffd6e8', 'Pastel Yellow' => '#fff1a8',
        'Splatoon Green' => '#1edc00', 'Splatoon Pink' => '#ff3278',
    ];
    $liteColors = [
        'Gray' => '#7c818e', 'Lite Coral' => '#ff7a7a', 'Lite Turquoise' => '#39d0c8',
        'Lite Yellow' => '#ffd447', 'Lite Blue' => '#4b76ff',
    ];
    $model = old('switch_model', $console->switch_model ?: 'Padrão');
    $left = old('joycon_left_color', $console->joycon_left_color ?: ($model === 'Lite' ? 'Gray' : 'Neon Blue'));
    $right = old('joycon_right_color', $console->joycon_right_color ?: ($model === 'Lite' ? $left : 'Neon Red'));
    $colors = $model === 'Lite' ? $liteColors : $standardColors;
    $iconUrl = function ($model, $left, $right) use ($standardColors, $liteColors) {
        $palette = $model === 'Lite' ? $liteColors : $standardColors;
        $leftHex = ltrim($palette[$left] ?? '#0ab9e6', '#');
        $rightHex = ltrim($palette[$right] ?? '#ff3c28', '#');
        $params = [
            'pc' => $model === 'Lite' ? 'HDH' : ($model === 'OLED' ? 'HEG' : 'HAC'),
            'size' => 'm', 'hmsDisplay' => '555555', 'hmsMain' => '323232',
            'hmsSub' => 'ffffff', 'hmsBezel' => '000000', 'lcMain' => $leftHex,
            'lcSub' => '001e1e', 'rcMain' => $rightHex, 'rcSub' => '1e0a0a',
        ];
        return 'https://wb.lp1.chameleon.srv.nintendo.net/img?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    };
@endphp

<div class="row justify-content-center">
    <div class="col-lg-8 col-xl-7">
        <section class="card border shadow-sm">
            <div class="card-body p-4">
                <a class="small text-decoration-none" href="{{ route('devices.index') }}">← Voltar aos consoles</a>
                <h1 class="h4 mt-3 mb-1">Editar console</h1>
                <p class="text-muted">Personalize o nome, modelo e cores usados para identificar este Switch.</p>

                @if($errors->any())
                    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                @endif

                <div class="d-flex align-items-center gap-3 p-3 mb-4 rounded border bg-light">
                    <img id="console-preview" src="{{ $iconUrl($model, $left, $right) }}" alt="Prévia do Nintendo Switch" width="112" height="64" style="object-fit:contain">
                    <span class="small text-muted">A prévia acompanha o modelo e as cores selecionadas.</span>
                </div>

                <form method="POST" action="{{ route('devices.profile.update', $console->id) }}" id="console-profile-form">
                    @csrf
                    @method('PATCH')
                    <div class="mb-3">
                        <label class="form-label" for="console_name">Nome do console</label>
                        <input class="form-control" id="console_name" name="console_name" maxlength="64" value="{{ old('console_name', $console->console_name) }}" placeholder="Meu Switch">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="switch_model">Modelo</label>
                        <select class="form-select" id="switch_model" name="switch_model" required>
                            @foreach(['Padrão', 'Lite', 'OLED'] as $option)
                                <option value="{{ $option }}" @selected($model === $option)>{{ $option === 'Padrão' ? 'Nintendo Switch' : 'Nintendo Switch ' . $option }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="joycon_left_color">Cor esquerda</label>
                            <select class="form-select" id="joycon_left_color" name="joycon_left_color" required>
                                @foreach($colors as $name => $hex)
                                    <option value="{{ $name }}" @selected($left === $name)>{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
        <div class="col-sm-6" id="right-color-field">
                            <label class="form-label" for="joycon_right_color">Cor direita</label>
                            <select class="form-select" id="joycon_right_color" name="joycon_right_color" required>
                                @foreach($colors as $name => $hex)
                                    <option value="{{ $name }}" @selected($right === $name)>{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <a class="btn btn-outline-secondary" href="{{ route('devices.index') }}">Cancelar</a>
                        <button class="btn btn-primary" type="submit">Salvar perfil</button>
                    </div>
                </form>
            </div>
        </section>
    </div>
</div>
@endsection

@push('script-page')
<script>
(() => {
    const palettes = @json(['standard' => $standardColors, 'lite' => $liteColors]);
    const model = document.getElementById('switch_model');
    const left = document.getElementById('joycon_left_color');
    const right = document.getElementById('joycon_right_color');
    const rightField = document.getElementById('right-color-field');
    const preview = document.getElementById('console-preview');

    function refreshProfileOptions(select, palette, fallback) {
        const previous = select.value;
        select.replaceChildren(...Object.keys(palette).map(name => new Option(name, name)));
        select.value = Object.hasOwn(palette, previous) ? previous : fallback;
    }

    function refreshPreview() {
        const lite = model.value === 'Lite';
        const palette = lite ? palettes.lite : palettes.standard;
        refreshProfileOptions(left, palette, lite ? 'Gray' : 'Neon Blue');
        refreshProfileOptions(right, palette, lite ? left.value : 'Neon Red');
        if (lite) right.value = left.value;
        right.disabled = false;
        rightField.classList.toggle('d-none', lite);
        const values = new URLSearchParams({
            pc: lite ? 'HDH' : (model.value === 'OLED' ? 'HEG' : 'HAC'), size: 'm',
            hmsDisplay: '555555', hmsMain: '323232', hmsSub: 'ffffff', hmsBezel: '000000',
            lcMain: palette[left.value].slice(1), lcSub: '001e1e',
            rcMain: palette[right.value].slice(1), rcSub: '1e0a0a'
        });
        preview.src = `https://wb.lp1.chameleon.srv.nintendo.net/img?${values}`;
        preview.alt = `Prévia ${model.value}: ${left.value} / ${lite ? left.value : right.value}`;
    }

    model.addEventListener('change', refreshPreview);
    left.addEventListener('change', refreshPreview);
    right.addEventListener('change', refreshPreview);
    refreshPreview();
})();
</script>
@endpush
