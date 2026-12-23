@extends('layouts.app')

@section('title', 'I miei materiali')

@section('content')
    <x-recapp.materials-section />
@endsection

@script
document.addEventListener('DOMContentLoaded', () => {
    window.RecAppSecurity?.initClientSecurity();
});
@endscript
