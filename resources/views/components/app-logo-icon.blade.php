{{-- Ícono de marca (public/img/icon.png) — provisto por el usuario. --}}
<img src="{{ asset('img/icon.png') }}" alt="{{ config('app.name') }}" {{ $attributes->merge(['class' => 'object-contain']) }} />
