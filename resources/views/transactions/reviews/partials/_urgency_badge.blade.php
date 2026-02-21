<x-status-badge :status="$urgency ?? 'normal'" :labels="[
    'normal' => 'Normal',
    'urgent' => 'Urgent',
    'highly_urgent' => 'Highly Urgent',
]" :variants="[
    'normal' => 'badge-ghost',
    'urgent' => 'badge-warning',
    'highly_urgent' => 'badge-error',
]" />
