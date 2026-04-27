<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; margin: 0; padding: 0; }
        .container { max-width: 600px; margin: 40px auto; background: #ffffff; border-radius: 8px; overflow: hidden; }
        .header { background: #1F4E79; padding: 30px; text-align: center; }
        .header h1 { color: #ffffff; margin: 0; font-size: 24px; }
        .body { padding: 40px 30px; }
        .body h2 { color: #1F4E79; }
        .body p { color: #555555; line-height: 1.6; }
        .footer { background: #f4f4f4; padding: 20px; text-align: center; color: #aaaaaa; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🌿 Plant Inventory</h1>
        </div>
        <div class="body">
            <h2>¡Bienvenido, {{ $user->name }} {{ $user->last_name }}!</h2>
            <p>Tu cuenta ha sido creada exitosamente en el sistema de inventario de Plant Inventory.</p>
            <p>Ya puedes ingresar con tu correo <strong>{{ $user->email }}</strong> y la contraseña que te fue asignada.</p>
            <p>Si tienes alguna duda, comunícate con tu administrador.</p>
            <br>
            <p>Saludos,<br><strong>Equipo Plant Inventory</strong></p>
        </div>
        <div class="footer">
            © {{ date('Y') }} Plant Inventory — Todos los derechos reservados
        </div>
    </div>
</body>
</html>