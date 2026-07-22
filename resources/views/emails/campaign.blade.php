<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin:0; padding:0; background-color:#F7F5F1; font-family:'Space Grotesk', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#F7F5F1; padding:24px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="background-color:#ffffff; border-radius:8px; overflow:hidden;">
                    <tr>
                        <td style="padding:32px; color:#1C1B19; font-size:15px; line-height:1.5;">
                            {{--
                                $contenido ya viene con las variables de personalización
                                reemplazadas (y escapadas vía e()) por CampaignMail::replaceVariables().
                                Es la única vista del proyecto que usa {!! !!} — el HTML crudo
                                lo escribe un admin de la empresa vía el RichEditor del panel,
                                no un usuario externo, así que no hay riesgo de XSS aquí.
                            --}}
                            {!! $contenido !!}
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 32px; background-color:#F7F5F1; border-top:1px solid #E4E0D8;">
                            <p style="margin:0; font-size:12px; color:#726F65;">
                                Si no deseas recibir más correos de este tipo,
                                <a href="{{ $unsubscribeUrl }}" style="color:#1B3A5C;">haz clic aquí para darte de baja</a>.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
