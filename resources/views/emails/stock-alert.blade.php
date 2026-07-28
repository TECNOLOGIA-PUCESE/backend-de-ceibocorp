<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; margin: 0; padding: 0; }
        .container { max-width: 500px; margin: 40px auto; background: #ffffff; border-radius: 8px; overflow: hidden; }
        .header { padding: 24px; text-align: center; }
        .header.critica { background: #c0392b; }
        .header.alta    { background: #e67e22; }
        .header.media   { background: #f1c40f; color: #333; }
        .header h1 { margin: 0; font-size: 20px; }
        .header .badge { display: inline-block; padding: 4px 12px; border-radius: 12px; font-size: 12px; font-weight: 700; margin-top: 8px; }
        .header.critica .badge { background: rgba(255,255,255,0.25); color: #fff; }
        .header.alta .badge    { background: rgba(255,255,255,0.25); color: #fff; }
        .header.media .badge   { background: rgba(0,0,0,0.1); color: #333; }
        .body { padding: 24px; color: #333; line-height: 1.6; font-size: 14px; }
        .body h2 { font-size: 16px; color: #333; margin-top: 0; }
        .detail-row { display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid #eee; }
        .detail-row:last-child { border-bottom: none; }
        .detail-label { color: #888; }
        .detail-value { font-weight: 600; }
        .detail-value.danger { color: #c0392b; }
        .detail-value.warning { color: #e67e22; }
        .cta { display: block; text-align: center; background: #22793D; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 6px; font-weight: 700; margin: 20px 0 8px; }
        .footer { background: #f9f9f9; padding: 16px 24px; text-align: center; color: #aaa; font-size: 11px; border-top: 1px dashed #eee; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header {{ strtolower($severity) }}">
            <h1 style="color: inherit;">⚠ Alerta de Stock Bajo</h1>
            <div class="badge">Severidad: {{ $severity }}</div>
        </div>

        <div class="body">
            <h2>{{ $user->name }}, hay stock bajo en tu inventario</h2>

            <div class="detail-row">
                <span class="detail-label">Planta</span>
                <span class="detail-value">{{ $plantName }}{{ $sizeName ? " — {$sizeName}" : '' }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Sede</span>
                <span class="detail-value">{{ $hqName }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Cantidad actual</span>
                <span class="detail-value {{ $quantity <= $min / 2 ? 'danger' : 'warning' }}">{{ $quantity }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Umbral mínimo</span>
                <span class="detail-value">{{ $min }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Fecha de alerta</span>
                <span class="detail-value">{{ $alert->created_at->format('d/m/Y H:i') }}</span>
            </div>

            <a href="#" class="cta">Ver en el panel de Alertas</a>

            <p style="text-align:center; font-size:12px; color:#999; margin-top:8px;">
                Esta notificación se generó automáticamente por el sistema de inventario.
            </p>
        </div>

        <div class="footer">
            © {{ date('Y') }} Ceibo Corp — Todos los derechos reservados
        </div>
    </div>
</body>
</html>
