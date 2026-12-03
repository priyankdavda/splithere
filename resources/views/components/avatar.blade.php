@props(['name', 'size' => 32, 'user' => null])
@php
    $hue = crc32(mb_strtolower((string) $name)) % 360;
    $initials = collect(preg_split('/\s+/u', trim((string) $name)))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    $photo = $user?->photoUrl();
@endphp
@if ($photo)
    <img class="avatar" src="{{ $photo }}" alt="" loading="lazy" style="--size: {{ (int) $size }}px; object-fit: cover;" aria-hidden="true">
@else
    <span class="avatar" style="--size: {{ (int) $size }}px; background: linear-gradient(135deg, hsl({{ $hue }}, 72%, 56%), hsl({{ ($hue + 45) % 360 }}, 72%, 42%));" aria-hidden="true">{{ $initials ?: '?' }}</span>
@endif
