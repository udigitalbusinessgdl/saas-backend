<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recibimos tu solicitud de cita</title>
</head>
<body style="margin:0;padding:0;background:#f8fafc;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Helvetica,Arial,sans-serif;color:#0f172a;">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;padding:32px 16px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
                <tr>
                    <td style="padding:28px 32px 8px;">
                        <h1 style="margin:0;font-size:20px;font-weight:600;color:#0f172a;">¡Gracias, {{ $appointment->name }}!</h1>
                        <p style="margin:12px 0 0;font-size:15px;line-height:1.5;color:#475569;">
                            Recibimos tu solicitud de cita en <strong>{{ $tenant->name }}</strong>.
                            Te contactaremos al teléfono o correo que registraste para confirmar
                            la fecha y los detalles.
                        </p>
                    </td>
                </tr>

                <tr>
                    <td style="padding:16px 32px 8px;">
                        <p style="margin:0;font-size:13px;color:#64748b;">Fecha tentativa que propusiste:</p>
                        <p style="margin:4px 0 0;font-size:15px;color:#0f172a;font-weight:500;">
                            {{ $appointment->requested_at->format('d/m/Y H:i') }}
                        </p>
                        @if($appointment->topic)
                            <p style="margin:12px 0 0;font-size:13px;color:#64748b;">Asunto:</p>
                            <p style="margin:4px 0 0;font-size:14px;color:#0f172a;">{{ $appointment->topic }}</p>
                        @endif
                    </td>
                </tr>

                <tr>
                    <td style="padding:20px 32px 28px;border-top:1px solid #f1f5f9;">
                        <p style="margin:0;font-size:11px;color:#94a3b8;line-height:1.5;">
                            Si no enviaste esta solicitud, ignora este correo.
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>

</body>
</html>
