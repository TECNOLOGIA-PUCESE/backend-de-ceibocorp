<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; margin: 0; padding: 0; }
        .container { max-width: 500px; margin: 40px auto; background: #ffffff; border-radius: 8px; overflow: hidden; }
        .header { background: #22793D; padding: 24px; text-align: center; }
        .header h1 { color: #ffffff; margin: 0; font-size: 22px; letter-spacing: 1px; }
        .header .ruc { color: rgba(255,255,255,0.8); font-size: 13px; margin-top: 4px; }
        .header .sede { color: rgba(255,255,255,0.7); font-size: 12px; margin-top: 2px; }
        .disclaimer { text-align: center; font-size: 10px; color: #999; font-style: italic; padding: 12px 24px 0; }
        .body { padding: 20px 24px; }
        .info-grid { display: flex; flex-wrap: wrap; gap: 4px 24px; font-size: 13px; color: #555; margin-bottom: 16px; }
        .info-grid .label { color: #888; }
        .info-grid .value { font-weight: 600; color: #333; }
        hr { border: none; border-top: 1px dashed #ddd; margin: 16px 0; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        thead th { text-align: left; font-size: 11px; color: #888; padding-bottom: 8px; font-weight: 700; }
        thead th:nth-child(2),
        thead th:nth-child(3),
        thead th:nth-child(4) { text-align: right; }
        tbody td { padding: 8px 0; color: #333; }
        tbody td:nth-child(2),
        tbody td:nth-child(3),
        tbody td:nth-child(4) { text-align: right; font-variant-numeric: tabular-nums; }
        tbody td:first-child { font-weight: 600; max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .total-row { display: flex; justify-content: flex-end; padding: 8px 0; }
        .total-amount { font-size: 22px; font-weight: 900; color: #22793D; }
        .footer { background: #f9f9f9; padding: 16px 24px; text-align: center; color: #aaa; font-size: 11px; border-top: 1px dashed #eee; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>CEIBO CORP</h1>
            <div class="ruc">RUC: 0999999999001</div>
            @if($headquarter)
                <div class="sede">{{ $headquarter->name }}</div>
            @endif
        </div>

        <div class="disclaimer">
            Documento sin validez tributaria, no reemplaza factura electrónica.
        </div>

        <div class="body">
            <div class="info-grid">
                <div>
                    <span class="label">N.° de nota: </span>
                    <span class="value">{{ $sale->id }}</span>
                </div>
                <div>
                    <span class="label">Fecha: </span>
                    <span class="value">{{ $sale->created_at->format('d/m/Y H:i') }}</span>
                </div>
                @if($seller)
                <div>
                    <span class="label">Vendedor: </span>
                    <span class="value">{{ $seller->name }} {{ $seller->last_name }}</span>
                </div>
                @endif
                <div>
                    <span class="label">Cliente: </span>
                    <span class="value">{{ $sale->customer_name ?: 'Consumidor Final' }}</span>
                </div>
            </div>

            <hr>

            <table>
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Cant.</th>
                        <th>P.unit.</th>
                        <th>Subt.</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($details as $detail)
                        @php
                            $plantName = $detail->plantSize?->plant?->name ?? 'Planta';
                            $sizeName  = $detail->plantSize?->size_name ?? '';
                            $fullName  = trim($plantName . ' — ' . $sizeName);
                        @endphp
                        <tr>
                            <td>{{ $fullName }}</td>
                            <td>{{ $detail->quantity }}</td>
                            <td>${{ number_format($detail->price, 2) }}</td>
                            <td>${{ number_format($detail->subtotal, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <hr>

            <div class="total-row">
                <span class="total-amount">${{ number_format($sale->total, 2) }}</span>
            </div>
        </div>

        <div class="footer">
            Comprobante interno de venta — sin validez ante el SRI<br>
            © {{ date('Y') }} Ceibo Corp — Todos los derechos reservados
        </div>
    </div>
</body>
</html>
