@php
    /** @var string $key */
    /** @var string $label */
@endphp
<div class="part-label-cell">
    <div class="part-label-text">{{ $label }}</div>
    <x-inspection-part-diagram :part="$key" />
</div>
