<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuevo lead</title>
</head>
<body style="margin:0;padding:0;background:#f8fafc;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Helvetica,Arial,sans-serif;color:#0f172a;">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;padding:32px 16px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
                <tr>
                    <td style="padding:28px 32px 8px;">
                        <h1 style="margin:0;font-size:20px;font-weight:600;color:#0f172a;">Nuevo lead</h1>
                        <p style="margin:8px 0 0;font-size:14px;color:#475569;">
                            Un cliente solicitó información sobre uno de tus productos.
                        </p>
                    </td>
                </tr>

                <tr>
                    <td style="padding:16px 32px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;">
                            <tr>
                                <td style="padding:10px 14px;font-size:13px;color:#64748b;width:120px;border-bottom:1px solid #e2e8f0;">Nombre</td>
                                <td style="padding:10px 14px;font-size:14px;color:#0f172a;border-bottom:1px solid #e2e8f0;">{{ $lead->name }}</td>
                            </tr>
                            <tr>
                                <td style="padding:10px 14px;font-size:13px;color:#64748b;border-bottom:1px solid #e2e8f0;">Email</td>
                                <td style="padding:10px 14px;font-size:14px;color:#0f172a;border-bottom:1px solid #e2e8f0;font-family:'SFMono-Regular',Consolas,monospace;">
                                    <a href="mailto:{{ $lead->email }}" style="color:#0f172a;">{{ $lead->email }}</a>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding:10px 14px;font-size:13px;color:#64748b;border-bottom:1px solid #e2e8f0;">Teléfono</td>
                                <td style="padding:10px 14px;font-size:14px;color:#0f172a;border-bottom:1px solid #e2e8f0;font-family:'SFMono-Regular',Consolas,monospace;">
                                    <a href="tel:{{ $lead->phone }}" style="color:#0f172a;">{{ $lead->phone }}</a>
                                </td>
                            </tr>
                            @if($lead->product)
                            <tr>
                                <td style="padding:10px 14px;font-size:13px;color:#64748b;border-bottom:1px solid #e2e8f0;">Producto</td>
                                <td style="padding:10px 14px;font-size:14px;color:#0f172a;border-bottom:1px solid #e2e8f0;">
                                    {{ $lead->product->esTranslation?->name ?? $lead->product->slug }}
                                </td>
                            </tr>
                            @endif
                            @if($lead->message)
                            <tr>
                                <td style="padding:10px 14px;font-size:13px;color:#64748b;vertical-align:top;border-bottom:1px solid #e2e8f0;">Mensaje</td>
                                <td style="padding:10px 14px;font-size:14px;color:#0f172a;line-height:1.5;border-bottom:1px solid #e2e8f0;">{{ $lead->message }}</td>
                            </tr>
                            @endif

                            {{-- Atributos dinámicos del lead_type del tenant. --}}
                            @if($lead->leadType && ! empty($lead->attributes))
                                @include('emails._partials.attributes-rows', [
                                    'attributes' => $lead->attributes,
                                    'schema'     => $lead->leadType->attributes_schema ?? [],
                                ])
                            @endif
                        </table>
                    </td>
                </tr>

                <tr>
                    <td style="padding:8px 32px 24px;">
                        <a href="{{ $adminUrl }}"
                           style="display:inline-block;padding:10px 20px;background:#0f172a;color:#fff;text-decoration:none;border-radius:8px;font-size:14px;font-weight:500;">
                            Ver en el admin
                        </a>
                    </td>
                </tr>

                <tr>
                    <td style="padding:16px 32px 24px;border-top:1px solid #f1f5f9;">
                        <p style="margin:0;font-size:11px;color:#94a3b8;line-height:1.5;">
                            Recibido el {{ $lead->created_at->format('d/m/Y H:i') }}.
                            Este aviso se envió a la dirección configurada como remitente del SMTP de tu tenant.
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>

</body>
</html>
