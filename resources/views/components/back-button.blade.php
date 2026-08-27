@props([
    'fallback' => route('dashboard'),
    'label' => '返回',
])

<div class="mb-3">
    <a href="{{ $fallback }}"
       class="btn btn-outline-secondary btn-sm"
       onclick="if (document.referrer && document.referrer.indexOf(window.location.origin) === 0) { window.history.back(); return false; }">
        {{ $label }}
    </a>
</div>
