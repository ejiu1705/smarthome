@props(['name', 'class' => 'ui-icon'])
<svg {{ $attributes->merge(['class' => $class, 'viewBox' => '0 0 24 24', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '1.85', 'stroke-linecap' => 'round', 'stroke-linejoin' => 'round', 'aria-hidden' => 'true']) }}>
@switch($name)
  @case('door')
    <path d="M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16"/><path d="M2 21h20"/><circle cx="15" cy="12" r="1"/>
    @break
  @case('droplet')
    <path d="M12 2.7 6.3 9.4a7 7 0 1 0 11.4 0Z"/>
    @break
  @case('sprout')
    <path d="M7 20h10"/><path d="M10 20c5.5-2.5.8-6.4 3-10"/><path d="M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8Z"/><path d="M14.1 6a7 7 0 0 0-1.1 4c1.9-.1 3.3-.6 4.3-1.4 1-1 1.6-2.3 1.7-4.6-2.7.1-4 1-4.9 2Z"/>
    @break
  @case('thermometer')
    <path d="M14 14.8V5a2 2 0 0 0-4 0v9.8a4 4 0 1 0 4 0Z"/><path d="M12 18v-5"/>
    @break
  @case('sun')
    <circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4M2 12h2m16 0h2M6.3 17.7l-1.4 1.4M19.1 4.9l-1.4 1.4"/>
    @break
  @case('activity')
    <path d="M3 12h4l2.5-7 5 14 2.5-7H21"/>
    @break
  @case('shield')
    <path d="M12 3 5 6v6c0 5 3.4 8.4 7 9.5 3.6-1.1 7-4.5 7-9.5V6l-7-3Z"/><path d="m9.5 12 1.8 1.8 3.6-3.8"/>
    @break
  @case('sliders')
    <path d="M4 21v-7m0-4V3m8 18v-9m0-4V3m8 18v-5m0-4V3M2 14h4m4-6h4m4 8h4"/>
    @break
  @case('radar')
    <circle cx="12" cy="12" r="2"/><path d="M16.2 7.8a6 6 0 0 1 0 8.4m-8.4 0a6 6 0 0 1 0-8.4m11.3-2.9a10 10 0 0 1 0 14.2m-14.2 0a10 10 0 0 1 0-14.2"/>
    @break
  @case('bell')
    <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a2 2 0 0 0 3.4 0"/>
    @break
  @case('bulb')
    <path d="M15 14c.2-1 .7-1.7 1.5-2.5a6 6 0 1 0-9 0c.8.8 1.3 1.5 1.5 2.5"/><path d="M9 18h6m-5 4h4"/>
    @break
  @case('code')
    <path d="m8 8-4 4 4 4m8-8 4 4-4 4m-2-12-4 16"/>
    @break
  @case('clock')
    <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
    @break
  @case('user')
    <circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>
    @break
  @case('search')
    <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
    @break
  @case('zap')
    <path d="M13 2 4 14h7l-1 8 9-12h-7l1-8Z"/>
    @break
  @case('check')
    <path d="m5 12 5 5L20 7"/>
    @break
  @case('alert')
    <path d="M12 9v4m0 4h.01M10.3 3.9 2.6 17.3A2 2 0 0 0 4.3 20h15.4a2 2 0 0 0 1.7-2.7L13.7 3.9a2 2 0 0 0-3.4 0Z"/>
    @break
  @case('info')
    <circle cx="12" cy="12" r="9"/><path d="M12 16v-4m0-4h.01"/>
    @break
  @default
    <circle cx="12" cy="12" r="4"/>
@endswitch
</svg>
