<x-mail.layout
    :message="$message"
    :title="$title"
    preview="Configura tu contraseña para entrar."
    :intro="'Hola, '.$name.'. Te dieron de alta en el sistema de requisiciones y comprobación de viáticos. Para entrar, primero configura tu contraseña.'"
    action="Configurar mi contraseña"
    :url="$url"
    :note="'El enlace vence en '.$expiresInHours.' horas. Si vence, pide al administrador que te reenvíe la invitación.'"
    reason="Si no esperabas este correo, puedes ignorarlo."
>
    <tr>
        <td class="gutter" style="padding: 16px 36px 0;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border: 1px solid #dbe2ec; border-radius: 10px; border-collapse: separate; background-color: #f5f7fb;">
                <tr>
                    <td style="padding: 14px 18px;">
                        <div style="font-size: 13px; line-height: 19px; color: #5a6880;">Tu correo para entrar</div>
                        <div style="font-size: 15px; line-height: 21px; font-weight: 600; color: #1b2638; word-break: break-all;">{{ $email }}</div>
                        @if ($role)
                            <div style="padding-top: 10px; font-size: 13px; line-height: 19px; color: #5a6880;">Tu rol</div>
                            <div style="font-size: 15px; line-height: 21px; font-weight: 600; color: #1b2638;">{{ $role }}</div>
                        @endif
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</x-mail.layout>
