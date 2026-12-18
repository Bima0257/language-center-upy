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

{{-- Kode OTP --}}
<div style="margin: 24px 0; text-align: center;">
    <div style="display: inline-block; padding: 16px 28px; border: 1px solid #d1d5db; border-radius: 12px; background-color: #f9fafb;">
        <span style="display: block; margin-bottom: 6px; font-size: 13px; color: #6b7280;">Kode Verifikasi Email</span>
        <span style="display: block; font-size: 32px; font-weight: 700; letter-spacing: 8px; color: #111827;">{{ $kode }}</span>
    </div>
</div>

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
</x-mail::layout>
