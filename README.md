# 📦 OptiStock Celulares (PHP puro)

Versión sin framework de OptiStock: **PHP nativo + HTML + CSS + JavaScript (fetch/AJAX)**, pensada para desplegarse en Render con el mínimo de piezas posibles (sin Composer, sin Node, sin build).

## Estructura

```
optistock-vanilla/
├── Dockerfile              # imagen mínima: php:8.2-cli + pdo_pgsql
├── render.yaml              # Blueprint: crea el web service + Postgres juntos
├── migrate.php               # crea las tablas y siembra datos de demo al arrancar
├── config/
│   └── db.php                # conexión PDO (lee DB_URL)
└── public/                   # document root
    ├── index.html             # SPA: login/registro + inventario + historial
    ├── assets/
    │   ├── css/style.css
    │   └── js/app.js           # toda la lógica del frontend (fetch a /api/*)
    └── api/
        ├── _bootstrap.php      # sesión + helpers comunes
        ├── register.php
        ├── login.php
        ├── logout.php
        ├── session.php
        ├── celulares.php       # CRUD (GET/POST/PUT/DELETE)
        └── cambios.php         # historial de auditoría
```

## Cómo funciona

- **Sin frameworks**: cada endpoint es un archivo `.php` plano que responde JSON. El frontend es una sola página (`index.html`) con JavaScript vanilla que consume esos endpoints con `fetch`.
- **Autenticación**: sesiones nativas de PHP (`session_start()`), contraseñas con `password_hash`/`password_verify`.
- **Base de datos**: PostgreSQL vía PDO. Se conecta usando la variable `DB_URL` (formato `postgres://user:pass@host:port/db`), que Render inyecta automáticamente si enlazas una base de datos al servicio.
- **Migraciones**: no hay sistema de migraciones; `migrate.php` corre `CREATE TABLE IF NOT EXISTS` para las 3 tablas (`usuarios`, `celulares`, `cambios_celulares`) cada vez que arranca el contenedor. Es idempotente: si ya existen, no hace nada.
- **Datos de demo**: si `SEED_DEMO_DATA=true` y la tabla `celulares` está vacía, inserta 14 celulares de ejemplo.

## 🚀 Desplegar en Render

### Opción A — Blueprint (recomendado)

1. Sube esta carpeta a tu repositorio de GitHub.
2. En Render: **New → Blueprint** → selecciona tu repo. Detecta `render.yaml` y crea el servicio web + la base de datos Postgres automáticamente, ya enlazados.
3. **Apply**. Listo — no hay variables manuales que configurar (a diferencia de la versión Laravel, aquí no existe `APP_KEY`).

### Opción B — Manual

1. **New → PostgreSQL** → crea la base, copia el "Internal Connection String".
2. **New → Web Service** → conecta tu repo → Runtime: **Docker**.
3. Variable de entorno: `DB_URL` = el connection string copiado. Opcional: `DB_SSLMODE=require`, `SEED_DEMO_DATA=true`.
4. Deploy.

## Uso local (opcional, sin Docker)

Si tienes PHP 8+ instalado localmente con la extensión `pdo_pgsql`:

```bash
export DB_URL="postgres://usuario:password@localhost:5432/optistock"
php migrate.php
php -S localhost:8000 -t public
```

Abre `http://localhost:8000`.

## Notas

- No hay build step ni dependencias externas (ni Composer ni npm) — por diseño, para que el despliegue en Render sea lo más simple y rápido posible.
- El servidor embebido de PHP (`php -S`) es apto para pruebas/demos, no para tráfico alto en producción real.
