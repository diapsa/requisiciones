<x-mail.layout
    :message="$message"
    :title="$title"
    :preview="'Sale el '.$startsOn.'. Llena la revisión antes de salir.'"
    :intro="'Hola, '.$name.'. '.$assigner.' te dejó a cargo de revisar el vehículo de su viaje. Llena la revisión antes de salir, desde la requisición.'"
    action="Abrir la requisición"
    :url="$url"
    note="También la ves en tu panel, entre los vehículos que tienes por revisar."
    :reason="'Recibes este correo porque te asignaron una revisión en '.config('app.name').'.'"
>
    <tr>
        <td class="gutter" style="padding: 16px 36px 0;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border: 1px solid #dbe2ec; border-radius: 10px; border-collapse: separate; background-color: #f5f7fb;">
                <tr>
                    <td style="padding: 14px 18px;">
                        <div style="font-size: 13px; line-height: 19px; color: #5a6880;">Vehículo</div>
                        <div style="font-size: 15px; line-height: 21px; font-weight: 600; color: #1b2638;">{{ $vehicle }}</div>
                        <div style="padding-top: 10px; font-size: 13px; line-height: 19px; color: #5a6880;">Requisición</div>
                        <div style="font-size: 15px; line-height: 21px; font-weight: 600; color: #1b2638;">{{ $folio }}</div>
                        @if ($service)
                            <div style="font-size: 13px; line-height: 19px; color: #5a6880;">{{ $service }}</div>
                        @endif
                        <div style="padding-top: 10px; font-size: 13px; line-height: 19px; color: #5a6880;">Salida</div>
                        <div style="font-size: 15px; line-height: 21px; font-weight: 600; color: #1b2638;">{{ $startsOn }}</div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</x-mail.layout>
