@extends('errors.layout')

@section('title', '500')
@section('code', 'Erro 500')
@section('headline', 'Erro interno do sistema')
@section('message', 'O NPShop encontrou uma falha inesperada ao processar sua solicitação.')
@section('help', 'Tente novamente em alguns minutos. Se continuar falhando, informe ao suporte o que você estava fazendo e o horário aproximado.')

@section('extra-actions')
    @auth
        <a href="{{ route('support.tickets.index') }}" class="secondary">Abrir ticket com diagnóstico</a>
    @else
        <a href="{{ route('login') }}" class="secondary">Entrar para abrir ticket</a>
    @endauth
@endsection
