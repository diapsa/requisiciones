{!! $title !!}

Hola, {!! $name !!}. Te dieron de alta en el sistema de requisiciones y comprobación de viáticos. Para entrar, primero configura tu contraseña.

Tu correo para entrar: {!! $email !!}
@if ($role)
Tu rol: {!! $role !!}
@endif

Configurar mi contraseña: {!! $url !!}

El enlace vence en {!! $expiresInHours !!} horas. Si vence, pide al administrador que te reenvíe la invitación.

Si no esperabas este correo, puedes ignorarlo.

{!! config('app.name') !!}
