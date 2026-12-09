@php
    $logoPath = public_path('assets/image/brand/logo-upy.png');
@endphp

<x-mail::layout>
{{-- Header --}}
<x-slot:header>
<x-mail::header :url="config('app.url')">
@if (isset($message) && is_file($logoPath) && blank($message->getSymfonyMessage()->getHtmlBody()))
<img src="{{ $message->embed($logoPath) }}" alt="Logo UPY Language Test" width="72" style="display: block; margin: 0 auto 10px;">
@endif
{{ config('app.name') }}
</x-mail::header>
</x-slot:header>

{{-- Greeting --}}
@if (! empty($greeting))
# {{ $greeting }}
@else
# Halo!
@endif

{{-- Intro Lines --}}
@foreach ($introLines as $line)
{{ $line }}

@endforeach

{{-- Action Button --}}
@isset($actionText)
@if (isset($message) && filled($message->getSymfonyMessage()->getHtmlBody()))
{{ $actionText }}: {{ $actionUrl }}
@else
<table class="action" align="center" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td align="center">
<table width="100%" border="0" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td align="center">
<table border="0" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td>
<a href="{{ $actionUrl }}" class="button button-primary" target="_self" rel="noopener">{!! $actionText !!}</a>
</td>
</tr>
</table>
</td>
</tr>
</table>
</td>
</tr>
</table>
@endif
@endisset

{{-- Outro Lines --}}
@foreach ($outroLines as $line)
{{ $line }}

@endforeach

{{-- Salutation --}}
@if (! empty($salutation))
{{ $salutation }}
@else
Salam,<br>
{{ config('app.name') }}
@endif

{{-- Subcopy --}}
@isset($actionText)
<x-slot:subcopy>
<x-mail::subcopy>
Jika tombol "{{ $actionText }}" tidak dapat diklik, salin dan tempel URL berikut ke browser Anda:
<span class="break-all">[{{ $displayableActionUrl }}]({{ $actionUrl }})</span>
</x-mail::subcopy>
</x-slot:subcopy>
@endisset
</x-mail::layout>
