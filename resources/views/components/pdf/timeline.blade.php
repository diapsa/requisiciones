@props(['approvals'])

@php
    $toneByDecision = [
        'returned' => 'warning',
        'rejected' => 'danger',
    ];
@endphp

<table>
    <thead>
        <tr>
            <th style="width: 15%;">Fecha</th>
            <th style="width: 22%;">Persona</th>
            <th style="width: 15%;">Etapa</th>
            <th style="width: 14%;">Decisión</th>
            <th>Comentarios</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($approvals as $approval)
            <tr>
                <td style="white-space: nowrap;">{{ $approval->decided_at->format('d/m/Y H:i') }}</td>
                <td class="strong">{{ $approval->approver?->name }}</td>
                <td>{{ $approval->stage->label() }}</td>
                <td @class(['strong', 'tone-'.($toneByDecision[$approval->decision->value] ?? '') => isset($toneByDecision[$approval->decision->value])])>{{ $approval->decision->label() }}</td>
                <td>{{ $approval->comments }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
