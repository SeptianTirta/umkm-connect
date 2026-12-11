@php
    $flashTypes = [
        'success' => 'alert-success',
        'error' => 'alert-error',
        'warning' => 'alert-warning',
        'info' => 'alert-info',
    ];
@endphp

@foreach ($flashTypes as $key => $cssClass)
    @if (session()->has($key))
        <div class="alert {{ $cssClass }}" role="alert" data-alert data-auto-dismiss="5000">
            <div class="alert-content">
                {{ session($key) }}
            </div>
            <button type="button" class="alert-close" aria-label="Tutup notifikasi" data-alert-close>&times;</button>
        </div>
    @endif
@endforeach

@if ($errors->any())
    <div class="alert alert-error" role="alert" data-alert>
        <div class="alert-content">
            <strong>Terjadi kesalahan pada input Anda:</strong>
            <ul class="alert-list">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        <button type="button" class="alert-close" aria-label="Tutup notifikasi" data-alert-close>&times;</button>
    </div>
@endif
