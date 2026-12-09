@props(['variant' => 'tile'])
@if($variant === 'emblem')
<span {{ $attributes->merge(['class' => 'dashboard-brand-emblem']) }} aria-hidden="true">
    <svg class="brand-mark-svg" viewBox="0 0 256 256" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path fill="#b4ebc9" fill-rule="evenodd" d="M 116 30 A 17 17 0 0 1 140 30 L 214 104 A 20 20 0 0 1 220 118 V 206 A 28 28 0 0 1 192 234 H 146 V 175 A 44 44 0 1 0 110 175 V 234 H 64 A 28 28 0 0 1 36 206 V 118 A 20 20 0 0 1 42 104 Z"/>
        <circle cx="128" cy="134" r="21" fill="#ffffff"/>
    </svg>
</span>
@elseif($variant === 'mint')
<span {{ $attributes->merge(['class' => 'brand-mark brand-mark-mint']) }} aria-hidden="true">
    <svg class="brand-mark-svg" viewBox="0 0 256 256" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path fill="#132238" fill-rule="evenodd" d="M 116 30 A 17 17 0 0 1 140 30 L 214 104 A 20 20 0 0 1 220 118 V 206 A 28 28 0 0 1 192 234 H 146 V 175 A 44 44 0 1 0 110 175 V 234 H 64 A 28 28 0 0 1 36 206 V 118 A 20 20 0 0 1 42 104 Z"/>
        <circle cx="128" cy="134" r="21" fill="#25865d"/>
    </svg>
</span>
@else
<span {{ $attributes->merge(['class' => 'brand-mark']) }} aria-hidden="true">
    <svg class="brand-mark-svg" viewBox="0 0 256 256" fill="none" xmlns="http://www.w3.org/2000/svg">
        <path fill="#b4ebc9" fill-rule="evenodd" d="M 116 30 A 17 17 0 0 1 140 30 L 214 104 A 20 20 0 0 1 220 118 V 206 A 28 28 0 0 1 192 234 H 146 V 175 A 44 44 0 1 0 110 175 V 234 H 64 A 28 28 0 0 1 36 206 V 118 A 20 20 0 0 1 42 104 Z"/>
        <circle cx="128" cy="134" r="21" fill="#ffffff"/>
    </svg>
</span>
@endif
