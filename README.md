# Mi Lonchera API Mock (Laravel + SQLite + Docker)

Mini backend REST en Laravel con SQLite embebido para pruebas dinámicas de la app móvil **Mi Lonchera** (Expo / React Native), preparado para desplegar en **Render** mediante Docker (`render.yaml`).

## Cuentas demo (contraseña: `123456`)

| Rol | Usuario | Correo |
| --- | --- | --- |
| Estudiante | `estudiante` | `estudiante@milonchera.edu.co` |
| Estudiante | `sofia` | `sofia@milonchera.edu.co` |
| Tutor / Padre | `tutor` | `tutor@milonchera.edu.co` |
| Cajero / POS | `cajero` | `cajero@milonchera.edu.co` |
| Operador Bar | `operador` | `operador@milonchera.edu.co` |
| Administrador | `admin` | `admin@milonchera.edu.co` |

## Endpoints principales

### Públicos
- `GET /up` — Healthcheck de Render
- `GET /api/health` — Estado del servicio
- `POST /api/auth/login` — Body: `{ "identifier": "estudiante", "password": "123456" }`
- `GET /api/catalog` — Catálogo completo, categorías, combo destacado y bares (`?bar_id=bar-central&category=Combos&q=pollo`)
- `GET /api/bars` — Lista de bares escolares

### Protegidos (`Authorization: Bearer <token>`)
- `GET /api/auth/me` — Usuario autenticado
- `POST /api/auth/logout` — Cierra sesión y revoca token
- `GET /api/student/orders` — Pedidos del estudiante
- `POST /api/student/orders` — Crear pedido (`pickupSlot`, `paymentMethod`, `items: [{ productId, quantity }]`)
- `GET /api/student/orders/{id}` — Detalle y QR de retiro
- `GET /api/guardian/overview` — Resumen de dependientes
- `PATCH /api/guardian/students/{id}/controls` — Actualizar saldo, tope diario, estado y restricciones
- `GET /api/bar/queue` — Cola de pedidos del bar
- `PATCH /api/bar/orders/{id}/status` — Cambiar estado (`pending`, `preparing`, `ready`, `delivered`, `cancelled`)
- `POST /api/bar/validate-qr` — Validar y entregar pedido por código QR
- `PATCH /api/bar/products/{id}/availability` — Activar/desactivar disponibilidad de producto
- `GET /api/pos/overview` — Resumen de caja
- `GET /api/pos/students` — Búsqueda de estudiantes (`?q=`)
- `POST /api/pos/sales` — Registrar venta rápida en caja
- `GET /api/admin/overview` — Métricas globales

## Desarrollo local

```bash
composer install
php artisan migrate:fresh --seed
php artisan serve --host=127.0.0.1 --port=8000
```

## Despliegue en Render

1. En [Render](https://render.com), selecciona **New → Blueprint**.
2. Conecta este repositorio (`mi-lonchera-api-mock`).
3. Render detectará automáticamente `render.yaml` y `Dockerfile`, creará la base SQLite y ejecutará `migrate` + `db:seed` al iniciar.
4. Copia la URL pública (`https://mi-lonchera-api-mock.onrender.com`) en `.env.local` de la app móvil:

```env
EXPO_PUBLIC_API_URL=https://mi-lonchera-api-mock.onrender.com/api
```
