# Invernadero Inteligente

Panel hecho con Filament. Muestra datos simulados o los reales de Supabase, según `INVERNADERO_FUENTE`. Con `DB_CONNECTION=invernadero`, las tablas de Laravel (sesión, caché y colas) también están en Supabase.

## Puesta en marcha

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

Antes de `migrate`, escribe en `.env` las credenciales de Supabase (ver "Datos reales"). Para probar sin Supabase, usa `DB_CONNECTION=sqlite` y `php artisan migrate --seed`.

Cuenta de demostración, solo con datos simulados y en entorno `local` o `testing`: `ana.villalobos@uteq.edu.mx` / `invernadero`.

El estilo está en `resources/css/filament/invernadero.css` y no necesita Node. Después de editarlo, ejecuta `php artisan filament:assets`.

## Datos reales

```
ESP32 --HTTP--> FastAPI (backend/) --> Supabase <-- Laravel / Filament
```

1. En `.env`, escribe `INVERNADERO_FUENTE=real` y las credenciales del *Session pooler* de Supabase (`DATABASE_URL`, o `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASS`). FastAPI lee el mismo archivo.
2. Ejecuta `backend/supabase_03_integracion.sql` y `backend/supabase_04_seguridad_rls.sql` en el editor SQL de Supabase. El primero solo agrega elementos; el segundo cierra el acceso con la clave pública. Se pueden repetir.
3. Asigna una contraseña a una cuenta existente: `php artisan invernadero:contrasena correo@ejemplo.com`.
4. Publica el FastAPI de `backend/` donde recibe las lecturas. Sin esta versión, el modo Automático no emite órdenes.

**No ejecutes `backend/supabase_02_seed_data.sql` sobre una base con datos reales: empieza borrando todas las tablas.**

- Las pantallas usan las interfaces de `app/Contracts/Invernadero`. Las implementaciones están en `app/Support/Reales` y `app/Support/Simulados`.
- `php artisan migrate` crea en Supabase las tablas de Laravel, las protege con RLS y une las zonas en un solo invernadero. `migrate:fresh`, `migrate:rollback` y similares están bloqueados con esa conexión. El esquema del invernadero está en `backend/supabase_0*.sql`. Si cambia, actualiza también `tests/ConDatosReales.php`.
- Sin lecturas durante 3 intervalos del dispositivo (mínimo 2 minutos), la app muestra "No hay información disponible".
- Las reglas del modo Automático están en `backend/app/automation.py`. El ESP32 debe respetar `duracion_seg`, que limita el tiempo encendido.

Pruebas: `php artisan test --compact` y `python -m unittest discover -s backend/tests -t backend`.

Todavía no hay recuperación de contraseña por correo ni instalación como app.

---

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
