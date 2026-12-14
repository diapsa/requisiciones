<x-mail.layout
    :message="$message"
    :title="$title"
    :preview="'El enlace vence en '.$expiresInMinutes.' minutos.'"
    :intro="'Hola, '.$name.'. Recibimos una solicitud para cambiar la contraseña de tu cuenta '.$email.'.'"
    action="Cambiar mi contraseña"
    :url="$url"
    :note="'El enlace vence en '.$expiresInMinutes.' minutos. Si vence, vuelve a pedirlo desde la pantalla de inicio de sesión.'"
    reason="Si no pediste este cambio, ignora este correo: tu contraseña sigue igual."
/>
