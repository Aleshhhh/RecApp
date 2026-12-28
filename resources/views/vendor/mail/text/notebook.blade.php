@props(['title', 'name', 'url', 'action'])
{{ $title }}

Ciao {{ $name }},

{{ strip_tags($slot) }}

{{ $action }}: {{ $url }}

{{ strip_tags($note) }}

RecApp, apprendimento attivo per il Politecnico di Bari
