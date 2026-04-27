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
        .code-box { background: #EFF6FF; border: 2px dashed #2E75B6; border-radius: 8px; padding: 20px; text-align: center; margin: 30px 0; }
        .code { font-size: 48px; font-weight: bold; color: #1F4E79; letter-spacing: 12px; }
        .warning { color: #999999; font-size: 13px; }
        .footer { background: #f4f4f4; padding: 20px; text-align: center; color: #aaaaaa; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🌿 Plant Inventory</h1>
        </div>
        <div class="body">
            <h2>Verifica tu cuenta</h2>
            <p>Hola <strong>{{ $user->name }} {{ $user->last_name }}</strong>, usa el siguiente código para verificar tu cuenta:</p>
            <div class="code-box">
                <div class="code">{{ $code }}</div>
            </div>
            <p class="warning">⏱ Este código expira en <strong>15 minutos</strong>. No lo compartas con nadie.</p>
            <p>Si no solicitaste esto, puedes ignorar este correo.</p>
            <br>
            <p>Saludos,<br><strong>Equipo Plant Inventory</strong></p>
        </div>
        <div class="footer">
            © {{ date('Y') }} Plant Inventory — Todos los derechos reservados
        </div>
    </div>
</body>
</html>