# Desarrollo

## Instalar en tu computadora (Windows)

1. Instala [Laravel Herd](https://herd.laravel.com/windows). Incluye PHP, Composer y Node.
2. Instala MySQL 8.4 ([MySQL Community Server](https://dev.mysql.com/downloads/mysql/), o la base de datos que trae Herd Pro). Usa la misma versión que producción.
3. Crea la base de datos `volkeo` y un usuario `volkeo` con contraseña.
4. Clona el repositorio con GitHub Desktop en la carpeta de sitios de Herd.
5. En una terminal dentro de la carpeta del proyecto:

```bash
composer install
npm install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run dev
```

6. Abre `http://volkeo.test` en el navegador.

Nunca subas el archivo `.env` a GitHub: contiene contraseñas y llaves. Ya está excluido en `.gitignore`.

## Flujo de trabajo

1. Cada requerimiento de la fase 0 (por ejemplo `CAP-02`) es un issue en GitHub.
2. Se trabaja en una rama: `feature/CAP-02-captura-sin-senal`.
3. Al terminar se abre un pull request. GitHub Actions corre formato, análisis estático y pruebas.
4. Se revisa y, si todo está en verde, se fusiona a `main`.

`main` siempre debe funcionar. Nadie sube cambios directo a `main`.

## Comandos de calidad

| Comando | Qué hace |
| --- | --- |
| `composer format` | Corrige el formato del código (Pint) |
| `composer analyse` | Busca errores sin ejecutar el código (Larastan nivel 8) |
| `composer test` | Corre las pruebas (Pest) |
| `composer check` | Los tres anteriores, como en GitHub Actions |
