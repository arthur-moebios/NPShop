@extends('errors.layout')

@section('title', '429')
@section('code', 'Erro 429')
@section('headline', 'Muitas tentativas')
@section('message', 'Foram feitas requisições demais em pouco tempo e o sistema aplicou um limite temporário.')
@section('help', 'Aguarde alguns instantes antes de tentar novamente. Se estiver usando automação, reduza a frequência das requisições.')
