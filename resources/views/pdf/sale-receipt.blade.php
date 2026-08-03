<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 14mm; }
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; color: #222; font-size: 11px; margin: 0; padding: 0; }

        .receipt { width: 100%; border: 1px solid #e2e2e2; border-radius: 8px; }

        .header { background: #22793D; color: #fff; text-align: center; padding: 16px 0; border-radius: 8px 8px 0 0; }
        .header h1 { margin: 0; font-size: 20px; letter-spacing: 2px; }
        .header .ruc { font-size: 11px; color: #d7f0e0; margin-top: 2px; }
        .header .sede { font-size: 10px; color: #b8dfc8; margin-top: 1px; }

        .disclaimer { text-align: center; font-size: 8px; color: #999; font-style: italic; padding: 8px 0 2px; }

        .body { padding: 10px 16px 14px; }

        .info-table { width: 100%; border-collapse: collapse; font-size: 10px; color: #555; }
        .info-table td { padding: 1px 0; }
        .info-table .label { color: #888; padding-right: 6px; }
        .info-table .value { font-weight: bold; color: #333; }

        hr.sep { border: none; border-top: 1px dashed #ddd; margin: 10px 0; }

        table.items { width: 100%; border-collapse: collapse; font-size: 10px; }
        table.items thead th { text-align: left; font-size: 9px; color: #888; padding-bottom: 6px; border-bottom: 1px solid #eee; }
        table.items thead th.right,
        table.items tbody td.right { text-align: right; }
        table.items tbody td { padding: 6px 0; border-bottom: 1px solid #f5f5f5; }
        table.items tbody td.name { font-weight: bold; color: #333; }

        .total-row { text-align: right; margin-top: 6px; }
        .total-row .total-label { font-size: 11px; color: #777; }
        .total-row .total-amount { font-size: 18px; font-weight: 900; color: #22793D; }

        .footer { text-align: center; font-size: 8px; color: #aaa; border-top: 1px dashed #eee; padding: 8px 0; margin-top: 8px; }
    </style>
</head>
<body>
    <div class="receipt">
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
            <table class="info-table">
                <tr>
                    <td class="label">N.° de nota:</td>
                    <td class="value">{{ $sale->id }}</td>
                    <td class="label">Fecha:</td>
                    <td class="value">{{ $sale->created_at->format('d/m/Y H:i') }}</td>
                </tr>
                @if($seller)
                <tr>
                    <td class="label">Vendedor:</td>
                    <td class="value">{{ $seller->name }} {{ $seller->last_name }}</td>
                    <td class="label">Tipo:</td>
                    <td class="value">{{ ucfirst($sale->sale_type ?? 'retail') }}</td>
                </tr>
                @endif
                <tr>
                    <td class="label">Cliente:</td>
                    <td class="value" colspan="3">{{ $sale->customer_name ?: 'Consumidor Final' }}</td>
                </tr>
            </table>

            <hr class="sep">

            <table class="items">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th class="right">Cant.</th>
                        <th class="right">P.unit.</th>
                        <th class="right">Subt.</th>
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
                            <td class="name">{{ $fullName }}</td>
                            <td class="right">{{ $detail->quantity }}</td>
                            <td class="right">${{ number_format($detail->price, 2) }}</td>
                            <td class="right">${{ number_format($detail->subtotal, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="total-row">
                <span class="total-label">TOTAL:&nbsp;</span>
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
