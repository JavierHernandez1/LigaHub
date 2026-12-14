@props(['status'])

<span class="lh-status" data-status="{{ $status }}">
    {{ match ($status) {
        'scheduled' => __('Programado'),
        'completed' => __('Finalizado'),
        'postponed' => __('Aplazado'),
        'cancelled' => __('Cancelado'),
        default => $status,
    } }}
</span>
