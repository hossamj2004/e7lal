@php
    /** @var string $key */
    /** @var string $label */
@endphp
<div class="part-label-cell">
    <div class="part-label-text">{{ $label }}</div>
    <img
        class="part-diagram-img"
        src="{{ \App\Models\CarInspection::partImageUrl($key) }}"
        alt="{{ $label }}"
        width="72"
        height="72"
        loading="lazy"
        decoding="async"
    >
</div>
