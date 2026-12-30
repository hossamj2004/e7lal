@php
    $resolved = $resolved ?? ($lead->getAttribute('_resolved_action') ?: $lead->resolvedAction());
    $size = $size ?? 'md';
    $actionClass = 'action-badge action-badge--' . ($resolved['action'] ?? 'waiting_client');
    $priorityClass = 'priority-badge priority-badge--' . ($resolved['priority'] ?? 'normal');
@endphp
<span class="{{ $actionClass }} {{ $size === 'lg' ? 'action-badge--lg' : '' }}">
    {{ $resolved['label'] ?? '—' }}
</span>
<span class="{{ $priorityClass }}">{{ $resolved['priority_label'] ?? '' }}</span>
