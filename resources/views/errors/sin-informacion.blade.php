<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>No hay información disponible</title>
        <style>
            body { display: grid; min-height: 100vh; margin: 0; place-content: center; gap: 12px; padding: 24px; background: #f8fae6; color: #33432b; font-family: Inter, system-ui, sans-serif; text-align: center; }
            h1 { margin: 0; font-size: 24px; }
            p { margin: 0; }
            a { color: #556f30; font-weight: 600; }
        </style>
    </head>
    <body>
        <h1>No hay información disponible</h1>
        <p>No pudimos conectar con la base de datos del invernadero.</p>
        <a href="{{ url()->current() }}">Intentar de nuevo</a>
    </body>
</html>
