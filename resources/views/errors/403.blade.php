@extends('errors.page')

@section('title', 'Accesso non consentito')
{{-- Without a previous exception the reason comes from our own abort(403, '…'). --}}
@section('description', $exception->getPrevious() === null && $exception->getMessage() !== '' ? $exception->getMessage() : 'Il tuo account non può aprire questa pagina o fare questa operazione.')
