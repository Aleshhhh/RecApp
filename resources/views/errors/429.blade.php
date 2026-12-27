@extends('errors.page')

@section('title', 'Troppi tentativi')
@section('description', trans_choice('Per sicurezza abbiamo messo in pausa questa operazione. Riprova tra un minuto.|Per sicurezza abbiamo messo in pausa questa operazione. Riprova tra :count minuti.', max(1, (int) ceil(($exception->getHeaders()['Retry-After'] ?? 60) / 60))))
