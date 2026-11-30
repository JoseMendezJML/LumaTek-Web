@php
    $version = config('legal.terms_version');
    $contact = config('subscriptions.quote_contact_email');
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Términos y Condiciones | LumaTek</title>
    @include('partials.favicon')
    <style>
        body {
            margin: 0;
            padding: 32px 20px 56px;
            background: #f4f7f5;
            color: #17201b;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            line-height: 1.65;
        }

        .terms {
            box-sizing: border-box;
            width: min(820px, 100%);
            margin: 0 auto;
            padding: 36px 32px;
            border: 1px solid #dfe6e1;
            border-radius: 18px;
            background: #ffffff;
        }

        .terms-logo img {
            width: 170px;
            height: auto;
        }

        h1 {
            margin: 20px 0 6px;
            font-size: 28px;
            color: #12562c;
        }

        h2 {
            margin: 30px 0 8px;
            font-size: 18px;
            color: #12562c;
        }

        p, li {
            font-size: 15px;
        }

        .terms-meta {
            margin: 0 0 18px;
            color: #5b6b61;
            font-size: 14px;
        }

        .terms-draft {
            padding: 12px 16px;
            border-radius: 10px;
            background: #fff6e0;
            color: #7a5200;
            font-size: 14px;
        }

        .terms-back {
            display: inline-block;
            margin-top: 30px;
            color: #12562c;
            font-weight: 600;
        }

        @media (max-width: 560px) {
            .terms {
                padding: 26px 20px;
            }

            h1 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>

<main class="terms">

    <a class="terms-logo" href="{{ route('landing') }}" aria-label="Volver a la página principal de LumaTek">
        <img src="{{ asset('images/lumatek-logo.png') }}" alt="LumaTek">
    </a>

    <h1>Términos y Condiciones</h1>

    <p class="terms-meta">Versión {{ $version }} · Vigentes desde el {{ \Illuminate\Support\Carbon::parse($version)->locale('es')->isoFormat('D [de] MMMM [de] YYYY') }}</p>

    <p class="terms-draft">Borrador sujeto a revisión legal.</p>

    <h2>1. Aceptación</h2>
    <p>
        Al crear una cuenta en LumaTek, desde la web o desde la aplicación móvil,
        aceptas estos Términos y Condiciones. Si no estás de acuerdo con ellos,
        no crees una cuenta ni uses el servicio. Quien registra una empresa declara
        que tiene autorización para aceptarlos en nombre de esa empresa.
    </p>

    <h2>2. El servicio</h2>
    <p>
        LumaTek es una plataforma para monitorear y gestionar invernaderos. Permite
        registrar invernaderos y zonas, vincular dispositivos IoT (como placas ESP32
        con sensores), consultar lecturas de temperatura, humedad y otras variables,
        programar o activar riego, recibir alertas y generar historiales y reportes.
    </p>

    <h2>3. Cuentas y empresas</h2>
    <ul>
        <li>Cada cuenta pertenece a una empresa. La información de cada empresa se mantiene separada de la de las demás.</li>
        <li>La persona que registra la empresa es su administrador principal y es responsable de las cuentas de empleados que cree, de los permisos que les otorgue y de mantenerlas al día.</li>
        <li>Debes proporcionar información verdadera y mantener tu contraseña en secreto. Eres responsable de la actividad realizada con tu cuenta.</li>
        <li>Si inicias sesión con Google, también aplican las condiciones de Google para esa cuenta.</li>
    </ul>

    <h2>4. Uso aceptable</h2>
    <p>No está permitido:</p>
    <ul>
        <li>Intentar acceder a información de otras empresas o a funciones para las que no tienes permiso.</li>
        <li>Enviar lecturas falsas, saturar el servicio o interferir con su funcionamiento.</li>
        <li>Usar LumaTek para actividades ilegales o que dañen a terceros.</li>
    </ul>

    <h2>5. Dispositivos IoT, lecturas y riego</h2>
    <ul>
        <li>Las lecturas dependen de los sensores, su instalación, su calibración y la conexión a internet. LumaTek no garantiza que sean exactas ni que lleguen sin interrupciones.</li>
        <li>El riego automático y las alertas son herramientas de apoyo y no sustituyen la supervisión de una persona. Revisa periódicamente el estado de tus cultivos y equipos.</li>
        <li>Eres responsable de la instalación eléctrica e hidráulica de tus dispositivos y de usarlos de forma segura.</li>
    </ul>

    <h2>6. Luma, el asistente con inteligencia artificial</h2>
    <ul>
        <li>Luma responde preguntas usando la información de tu empresa y un modelo de inteligencia artificial de un proveedor externo. Para responder, el mensaje, el contexto necesario y las fotos que adjuntes se envían a ese proveedor.</li>
        <li>Sus respuestas son orientativas y pueden contener errores. Verifica las recomendaciones importantes antes de actuar.</li>
        <li>El uso de Luma tiene límites diarios y por minuto que pueden cambiar.</li>
    </ul>

    <h2>7. Planes y pagos</h2>
    <ul>
        <li>LumaTek ofrece un plan Gratis y un plan Pro, con los límites publicados en la página principal.</li>
        <li>LumaTek no procesa pagos. La contratación de Pro requiere una cotización y la verificación manual de un pago externo.</li>
        <li>No hay cobros ni renovaciones automáticas. Al terminar el periodo contratado, la empresa vuelve a las condiciones del plan Gratis y puede ver limitadas algunas funciones o recursos.</li>
        <li>Las condiciones de una cotización confirmada se conservan durante su periodo.</li>
    </ul>

    <h2>8. Datos e información</h2>
    <ul>
        <li>LumaTek guarda los datos de tu cuenta y de tu empresa (nombres, correos, invernaderos, dispositivos, lecturas, riegos y alertas) para operar el servicio.</li>
        <li>Esa información no se vende. Solo se comparte con los proveedores necesarios para que el servicio funcione (por ejemplo, alojamiento, correo electrónico, inicio de sesión con Google y el asistente Luma).</li>
        <li>Guardamos la fecha y la versión de estos términos que aceptaste.</li>
    </ul>

    <h2>9. Disponibilidad y responsabilidad</h2>
    <p>
        Trabajamos para que LumaTek esté disponible, pero el servicio se ofrece
        "tal cual" y puede tener interrupciones por mantenimiento, fallas o causas
        ajenas. En la medida permitida por la ley, LumaTek no es responsable de
        pérdidas de cultivos, daños a equipos o pérdidas económicas derivadas de
        lecturas incorrectas, alertas no recibidas, riego no ejecutado o
        interrupciones del servicio.
    </p>

    <h2>10. Suspensión y baja</h2>
    <p>
        Podemos suspender cuentas o empresas que incumplan estos términos o que
        pongan en riesgo el servicio. Puedes dejar de usar LumaTek en cualquier
        momento y solicitar la baja de tu empresa.
    </p>

    <h2>11. Cambios a estos términos</h2>
    <p>
        Podemos actualizar estos términos. Cada versión se identifica con su fecha
        en la parte superior de esta página. Si los cambios son importantes, te lo
        avisaremos por los medios de contacto de tu cuenta.
    </p>

    <h2>12. Contacto</h2>
    <p>
        @if (filled($contact))
            Para dudas sobre estos términos, escribe a <a href="mailto:{{ $contact }}">{{ $contact }}</a>.
        @else
            Para dudas sobre estos términos, contacta al equipo de LumaTek por los canales de soporte.
        @endif
    </p>

    <a class="terms-back" href="{{ route('landing') }}">← Volver a LumaTek</a>

</main>

</body>
</html>
