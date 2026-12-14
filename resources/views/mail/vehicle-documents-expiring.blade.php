<x-mail.layout
    :message="$message"
    :title="$title"
    :preview="$vehicles[0]['documents'][0]['name'].': '.$vehicles[0]['documents'][0]['due']"
    :intro="'Hola, '.$name.'. '.$summary"
    :action="$action"
    :url="$url"
    note="Cuando se renueve, actualiza la fecha en el vehículo para que la cuenta vuelva a empezar."
    :reason="'Recibes este aviso porque atiendes los vehículos en '.config('app.name').'.'"
>
    @foreach ($vehicles as $vehicle)
        <tr>
            <td class="gutter" style="padding: 16px 36px 0;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border: 1px solid #dbe2ec; border-radius: 10px; border-collapse: separate; overflow: hidden;">
                    <tr>
                        <td colspan="2" bgcolor="#f5f7fb" style="padding: 12px 18px; background-color: #f5f7fb; border-bottom: 1px solid #dbe2ec; font-size: 16px; line-height: 22px; font-weight: 700; color: #0f2447;">
                            {{ $vehicle['model'] }}
                            @if ($vehicle['plate_number'])
                                <span style="font-size: 13px; font-weight: 400; color: #5a6880;">&nbsp;{{ $vehicle['plate_number'] }}</span>
                            @endif
                        </td>
                    </tr>
                    @foreach ($vehicle['documents'] as $document)
                        @php($border = $loop->last ? '0' : '1px solid #e8edf4')
                        <tr>
                            <td class="stack stack-name" valign="middle" style="padding: 14px 18px; border-bottom: {{ $border }};">
                                <div style="font-size: 15px; line-height: 21px; font-weight: 600; color: #1b2638;">{{ $document['name'] }}</div>
                                <div style="font-size: 13px; line-height: 19px; color: #5a6880;">{{ $document['target'] }}</div>
                            </td>
                            <td class="stack stack-due" align="right" valign="middle" style="padding: 14px 18px; border-bottom: {{ $border }};">
                                <span style="display: inline-block; padding: 4px 12px; border-radius: 14px; font-size: 13px; line-height: 19px; font-weight: 600; {{ $document['is_overdue'] ? 'background-color: #fde8e8; color: #a61b1b;' : 'background-color: #fef1d8; color: #8a4b00;' }}">{{ $document['due'] }}</span>
                            </td>
                        </tr>
                    @endforeach
                </table>
            </td>
        </tr>
    @endforeach
</x-mail.layout>
