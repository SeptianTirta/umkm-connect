@props([
    'title',
    'value',
    'subtitle' => null,
    'variant' => 'default',
])

@php
    $variantClass = match ($variant) {
        'primary' => 'metric-card--primary',
        'warning' => 'metric-card--warning',
        'success' => 'metric-card--success',
        default => '',
    };
@endphp

<div {{ $attributes->merge(['class' => trim('metric-card ' . $variantClass)]) }}>
    <span class="metric-title">{{ $title }}</span>
    <span class="metric-value">{{ $value }}</span>
    @if ($subtitle)
        <span class="metric-subtitle">{{ $subtitle }}</span>
    @endif
</div>
