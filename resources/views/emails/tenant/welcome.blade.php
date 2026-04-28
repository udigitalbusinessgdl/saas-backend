<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bienvenido</title>
</head>
<body style="margin:0;padding:0;background:#f8fafc;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Helvetica,Arial,sans-serif;color:#0f172a;">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;padding:32px 16px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">

                <tr>
                    <td style="padding:28px 32px 8px;">
                        <h1 style="margin:0;font-size:22px;font-weight:600;color:#0f172a;">
                            ¡Bienvenido, {{ $adminUser->name }}!
                        </h1>
                        <p style="margin:12px 0 0;font-size:15px;line-height:1.5;color:#475569;">
                            Tu cuenta de administrador para <strong>{{ $tenant->name }}</strong> está lista.
                        </p>
                    </td>
                </tr>

                <tr>
                    <td style="padding:24px 32px 8px;">
                        <a href="{{ $loginUrl }}"
                           style="display:inline-block;padding:11px 22px;background:#0f172a;color:#fff;text-decoration:none;border-radius:8px;font-size:14px;font-weight:500;">
                            Acceder al panel
                        </a>
                        <p style="margin:8px 0 0;font-size:12px;color:#94a3b8;word-break:break-all;">
                            o copia esta URL: <span style="color:#475569;">{{ $loginUrl }}</span>
                        </p>
                    </td>
                </tr>

                <tr>
                    <td style="padding:24px 32px 8px;">
                        <h3 style="margin:0 0 12px;font-size:14px;font-weight:600;color:#475569;text-transform:uppercase;letter-spacing:0.04em;">
                            Tus credenciales
                        </h3>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;">
                            <tr>
                                <td style="padding:12px 16px;font-size:13px;color:#64748b;width:130px;border-bottom:1px solid #e2e8f0;">Email</td>
                                <td style="padding:12px 16px;font-size:14px;font-family:'SFMono-Regular',Consolas,monospace;color:#0f172a;border-bottom:1px solid #e2e8f0;">
                                    {{ $adminUser->email }}
                                </td>
                            </tr>
                            @if($generatedPassword)
                            <tr>
                                <td style="padding:12px 16px;font-size:13px;color:#64748b;">Password temporal</td>
                                <td style="padding:12px 16px;font-size:14px;font-family:'SFMono-Regular',Consolas,monospace;color:#0f172a;">
                                    {{ $generatedPassword }}
                                </td>
                            </tr>
                            @endif
                        </table>
                    </td>
                </tr>

                @if($generatedPassword)
                <tr>
                    <td style="padding:8px 32px 16px;">
                        <div style="background:#fef3c7;border-left:3px solid #f59e0b;padding:14px 16px;border-radius:4px;font-size:13px;line-height:1.5;color:#78350f;">
                            <strong>Cambia tu contraseña al iniciar sesión.</strong>
                            Esta password fue generada automáticamente. Por seguridad, reemplázala por una personal cuanto antes desde tu perfil.
                        </div>
                    </td>
                </tr>
                @else
                <tr>
                    <td style="padding:8px 32px 16px;">
                        <p style="margin:0;font-size:13px;color:#64748b;line-height:1.5;">
                            La contraseña inicial te la entregó la persona que creó tu cuenta.
                            Si no la tienes, contáctala directamente.
                        </p>
                    </td>
                </tr>
                @endif

                <tr>
                    <td style="padding:20px 32px 28px;border-top:1px solid #f1f5f9;">
                        <p style="margin:0;font-size:11px;color:#94a3b8;line-height:1.5;">
                            Si no esperabas este correo, ignóralo. Nadie podrá acceder a tu cuenta sin la contraseña.
                        </p>
                    </td>
                </tr>

            </table>
        </td>
    </tr>
</table>

</body>
</html>
