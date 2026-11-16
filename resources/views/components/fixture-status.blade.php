@props(['status'])

<span class="lh-status" data-status="{{ $status }}">
    {{ match ($status) {
        'scheduled' => 'Programado',
        'completed' => 'Finalizado',
        'postponed' => 'Aplazado',
        'cancelled' => 'Cancelado',
        default => $status,
    } }}
</span>
