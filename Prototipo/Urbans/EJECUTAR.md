# Urbans

## Preparación local

Requisitos: PHP 8.3 o posterior, Composer y Node.js compatible con Vite 8.

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan db:seed --class=DemoSeeder
npm ci
npm run build
php artisan serve --host=127.0.0.1 --port=8017
```

Acceso: http://127.0.0.1:8017

| Perfil de demostración | Correo | Contraseña local |
|---|---|---|
| Administrador | admin@urbans.local | UrbansLocal2026! |
| Cajero | cajero@urbans.local | UrbansLocal2026! |

Los datos son de demostración. DemoSeeder únicamente admite entorno local o de pruebas. La base no contiene datos de producción.

## Verificación

```sh
php artisan test
npm run build
```

CRUD completos: rutas, clientes y unidades. Ventas de boletos: perfil cajero con turno abierto.

Para conservar los registros HTTP y de persistencia de los tres CRUD durante la prueba:

```sh
EVIDENCIA_ENTREGA_DIR="$(pwd)/storage/logs/evidencias-crud" php artisan test --colors=never
```

Los archivos ruta.json, cliente.json y urban.json se generan únicamente cuando se define esa variable. Las solicitudes y consultas utilizan la base SQLite en memoria configurada para pruebas.
