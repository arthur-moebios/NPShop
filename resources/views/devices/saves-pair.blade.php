@extends('layouts.saves')

@section('title', 'Vincular console')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <section class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h3">Vincular Nintendo Switch</h1>
                <ol class="text-muted">
                    <li>Abra NPShopSwitch no console e escolha <strong>Vincular conta</strong>.</li>
                    <li>Digite abaixo o código de 8 caracteres exibido na tela do console.</li>
                    <li>Volte ao console; ele concluirá o vínculo automaticamente.</li>
                </ol>
                @if(session('error'))<div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif
                @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
                <form method="POST" action="{{ route('devices.approve') }}" class="d-flex gap-2 flex-wrap">
                    @csrf
                    <label class="visually-hidden" for="user_code">Código do console</label>
                    <input class="form-control text-uppercase" id="user_code" name="user_code" required maxlength="9" placeholder="ABCD-EFGH" autocomplete="one-time-code" style="max-width: 15rem">
                    <button class="btn btn-primary" type="submit">Vincular</button>
                </form>
                <a class="btn btn-link px-0 mt-3" href="{{ route('devices.index') }}">Voltar aos consoles</a>
            </div>
        </section>
    </div>
</div>
@endsection
