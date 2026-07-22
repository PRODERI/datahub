<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Te diste de baja') }} — {{ config('app.name') }}</title>
</head>
<body style="margin:0; padding:0; background-color:#F7F5F1; font-family:'Space Grotesk', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; display:flex; align-items:center; justify-content:center; min-height:100vh;">
    <div style="max-width:420px; margin:24px; padding:32px; background-color:#ffffff; border-radius:8px; text-align:center;">
        <h1 style="margin:0 0 12px; font-size:20px; color:#1C1B19;">{{ __('Listo, te diste de baja') }}</h1>
        <p style="margin:0; font-size:14px; color:#726F65; line-height:1.5;">
            {{ __('No volverás a recibir correos masivos de :empresa. Esto no afecta comunicaciones directas de tu comercial.', ['empresa' => $company->nombre]) }}
        </p>
    </div>
</body>
</html>
