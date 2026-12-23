@extends('layouts.app')

@section('title', 'Classifiche')

@section('content')
    <x-recapp.leaderboard-section />
@endsection

@script
document.addEventListener('DOMContentLoaded', () => {
    window.RecAppSecurity?.initClientSecurity();
});
@endscript
