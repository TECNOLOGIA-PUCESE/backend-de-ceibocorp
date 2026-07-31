<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; margin: 0; padding: 0; }
        .container { max-width: 500px; margin: 40px auto; background: #ffffff; border-radius: 8px; overflow: hidden; }
        .header { background: #22793D; padding: 20px 24px; }
        .header h1 { color: #ffffff; margin: 0; font-size: 20px; letter-spacing: 1px; }
        .header .ruc { color: rgba(255,255,255,0.8); font-size: 12px; margin-top: 4px; }
        .body { padding: 20px 24px; color: #444; font-size: 14px; line-height: 1.6; }
        .body p { margin: 0 0 12px; }
        .btn { display: inline-block; background: #22793D; color: #ffffff !important; text-decoration: none; padding: 10px 18px; border-radius: 6px; font-size: 13px; font-weight: 700; }
        .footer { background: #f9f9f9; padding: 14px 24px; text-align: center; color: #aaa; font-size: 11px; border-top: 1px solid #eee; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>CEIBO CORP</h1>
            <div class="ruc">RUC: 0999999999001</div>
        </div>

        <div class="body">
            <p>Hola{{ $sale->customer_name ? ', ' . $sale->customer_name : '' }}:</p>
            <p>Adjuntamos el <strong>recibo de su compra</strong> correspondiente a la venta
                <strong>#{{ $sale->id }}</strong> realizada el
                {{ $sale->created_at->format('d/m/Y H:i') }}
                @if($headquarter)
                    en <strong>{{ $headquarter->name }}</strong>
                @endif
                por un total de <strong>${{ number_format($sale->total, 2) }}</strong>.
            </p>
            <p>¡Gracias por su preferencia!</p>
        </div>

        <div class="footer">
            Comprobante interno de venta — sin validez ante el SRI<br>
            © {{ date('Y') }} Ceibo Corp — Todos los derechos reservados
        </div>
    </div>
</body>
</html>
