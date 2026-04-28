<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Confirmación de pedido</title>
</head>
<body style="font-family: Arial, sans-serif; background:#f8fafc; padding:20px; margin:0;">
<div style="max-width:560px; margin:0 auto; background:#ffffff; border-radius:12px; overflow:hidden; border:1px solid #e2e8f0;">
    <div style="background:{{ $tenant->primary_color ?? '#0f172a' }}; padding:20px 24px;">
        <h1 style="color:#ffffff; font-size:18px; margin:0;">{{ $tenant->name }}</h1>
    </div>

    <div style="padding:24px;">
        <h2 style="color:#0f172a; font-size:20px; margin:0 0 8px;">¡Gracias por tu pedido, {{ $order->customer_name }}!</h2>
        <p style="color:#475569; font-size:14px; margin:0 0 20px;">
            Recibimos tu pedido <strong>{{ $order->order_number }}</strong>.
            Cuando esté listo te enviaremos otro correo.
        </p>

        <div style="background:#f1f5f9; border:1px dashed #cbd5e1; border-radius:8px; padding:16px; text-align:center; margin-bottom:24px;">
            <p style="font-size:11px; color:#64748b; text-transform:uppercase; letter-spacing:1px; margin:0 0 4px;">Código para recoger</p>
            <p style="font-size:32px; font-weight:bold; letter-spacing:4px; color:{{ $tenant->primary_color ?? '#0f172a' }}; margin:0; font-family: monospace;">{{ $order->pickup_code }}</p>
        </div>

        <table style="width:100%; border-collapse:collapse; margin-bottom:20px;">
            <tr>
                <td style="padding:6px 0; color:#64748b; font-size:13px;">Sucursal:</td>
                <td style="padding:6px 0; color:#0f172a; font-size:13px; text-align:right;">{{ $location->esTranslation?->name ?? $location->slug }}</td>
            </tr>
            <tr>
                <td style="padding:6px 0; color:#64748b; font-size:13px;">Dirección:</td>
                <td style="padding:6px 0; color:#0f172a; font-size:13px; text-align:right;">{{ $location->address }}</td>
            </tr>
            <tr>
                <td style="padding:6px 0; color:#64748b; font-size:13px;">Recolección:</td>
                <td style="padding:6px 0; color:#0f172a; font-size:13px; text-align:right;">{{ $order->pickup_at->format('d/m/Y H:i') }}</td>
            </tr>
        </table>

        <h3 style="font-size:14px; color:#0f172a; margin:0 0 8px;">Detalle</h3>
        <table style="width:100%; border-collapse:collapse; margin-bottom:16px;">
            @foreach($order->items as $item)
                <tr style="border-top:1px solid #e2e8f0;">
                    <td style="padding:8px 0; color:#0f172a; font-size:13px;">{{ $item->product_name_snapshot }} <span style="color:#94a3b8;">× {{ $item->quantity }}</span></td>
                    <td style="padding:8px 0; color:#0f172a; font-size:13px; text-align:right;">${{ number_format($item->line_total_cents / 100, 2) }}</td>
                </tr>
            @endforeach
            <tr style="border-top:2px solid #0f172a;">
                <td style="padding:10px 0; font-weight:bold; font-size:14px;">Total (IVA incluido)</td>
                <td style="padding:10px 0; font-weight:bold; font-size:14px; text-align:right;">${{ number_format($order->total_cents / 100, 2) }} {{ $order->currency }}</td>
            </tr>
        </table>

        @if($order->notes)
            <p style="font-size:12px; color:#64748b; padding:12px; background:#f8fafc; border-radius:6px; margin:0 0 12px;">
                <strong>Notas:</strong> {{ $order->notes }}
            </p>
        @endif

        <p style="font-size:12px; color:#94a3b8; margin:24px 0 0; text-align:center;">
            Presenta este código y tu nombre al recoger.<br>
            ¿Dudas? Responde a este correo.
        </p>
    </div>
</div>
</body>
</html>
