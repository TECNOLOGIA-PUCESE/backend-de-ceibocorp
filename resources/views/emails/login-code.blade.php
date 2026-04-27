<!DOCTYPE html>
<html>
<body style="font-family: Arial, sans-serif; max-width: 480px; margin: 0 auto; padding: 24px;">
    <h2>Código de acceso</h2>
    <p>Hola {{ $user->name }} {{ $user->last_name }},</p>
    <p>Tu código para iniciar sesión es:</p>
    <div style="font-size: 36px; font-weight: bold; letter-spacing: 8px;
                background: #f0f4ff; padding: 16px 24px; border-radius: 8px;
                text-align: center; margin: 24px 0;">
        {{ $code }}
    </div>
    <p style="color: #888;">Este código expira en <strong>15 minutos</strong> y es de uso único.</p>
    <p style="color: #888;">Si no intentaste iniciar sesión, ignora este correo.</p>
</body>
</html>