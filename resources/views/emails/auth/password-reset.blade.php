<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablece tu contraseña</title>
</head>
<body style="margin:0;padding:0;background:#f8fafc;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Helvetica,Arial,sans-serif;color:#0f172a;">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;padding:32px 16px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">

                <tr>
                    <td style="padding:28px 32px 8px;">
                        <h1 style="margin:0;font-size:22px;font-weight:600;color:#0f172a;">
                            Restablece tu contraseña
                        </h1>
                        <p style="margin:12px 0 0;font-size:15px;line-height:1.5;color:#475569;">
                            Hola {{ $user->name }}, recibimos una solicitud para restablecer la contraseña de tu cuenta
                            <strong>{{ $user->email }}</strong>.
                        </p>
                    </td>
                </tr>

                <tr>
                    <td style="padding:24px 32px 8px;">
                        <a href="{{ $resetUrl }}"
                           style="display:inline-block;padding:11px 22px;background:#0f172a;color:#fff;text-decoration:none;border-radius:8px;font-size:14px;font-weight:500;">
                            Restablecer contraseña
                        </a>
                        <p style="margin:8px 0 0;font-size:12px;color:#94a3b8;word-break:break-all;">
                            o copia esta URL: <span style="color:#475569;">{{ $resetUrl }}</span>
                        </p>
                    </td>
                </tr>

                <tr>
                    <td style="padding:8px 32px 16px;">
                        <p style="margin:0;font-size:13px;line-height:1.5;color:#64748b;">
                            Este enlace expira en <strong>60 minutos</strong>. Si no solicitaste este cambio,
                            puedes ignorar este correo — tu contraseña actual sigue siendo válida.
                        </p>
                    </td>
                </tr>

                <tr>
                    <td style="padding:20px 32px 28px;border-top:1px solid #f1f5f9;">
                        <p style="margin:0;font-size:11px;color:#94a3b8;line-height:1.5;">
                            Si no esperabas este correo, ignóralo. Por seguridad, nadie podrá cambiar tu contraseña
                            sin acceso a este enlace y sin generar uno nuevo después de la expiración.
                        </p>
                    </td>
                </tr>

            </table>
        </td>
    </tr>
</table>

</body>
</html>
