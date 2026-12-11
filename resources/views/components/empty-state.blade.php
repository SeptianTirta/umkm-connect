@props([
    'title' => 'Belum ada data',
    'description' => 'Data yang Anda cari belum tersedia saat ini.',
    'actionUrl' => null,
    'actionLabel' => null,
])

<div {{ $attributes->merge(['class' => 'empty-state']) }}>
    <h3 class="empty-state-title">{{ $title }}</h3>
    @if ($description)
        <p class="empty-state-desc">{{ $description }}</p>
    @endif

    @if ($slot->isNotEmpty())
        <div class="flex-center justify-center">
            {{ $slot }}
        </div>
    @elseif ($actionUrl && $actionLabel)
        <a href="{{ $actionUrl }}" class="btn btn-primary">{{ $actionLabel }}</a>
    @endif
</div>
