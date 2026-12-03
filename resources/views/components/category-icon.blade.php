@props(['category' => null])
@php
    $icons = [
        'food' => '🍽️', 'stay' => '🏨', 'travel' => '🚕', 'fuel' => '⛽', 'tickets' => '🎟️',
        'shopping' => '🛍️', 'groceries' => '🛒', 'rent' => '🏠', 'bills' => '💡',
    ];
    $icon = $icons[mb_strtolower(trim((string) $category))] ?? '🧾';
@endphp
<span class="cat-icon" aria-hidden="true">{{ $icon }}</span>
