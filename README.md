# Luxor Collection — E-commerce Full-Stack para Joyería

[![React](https://img.shields.io/badge/React-18-61DAFB?logo=react&logoColor=white)](https://react.dev/)
[![Vite](https://img.shields.io/badge/Vite-5-646CFF?logo=vite&logoColor=white)](https://vitejs.dev/)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind-3-06B6D4?logo=tailwindcss&logoColor=white)](https://tailwindcss.com/)
[![PHP](https://img.shields.io/badge/PHP-8.2-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-MariaDB-4479A1?logo=mysql&logoColor=white)](https://mariadb.org/)
[![Redis](https://img.shields.io/badge/Redis-opcional-DC382D?logo=redis&logoColor=white)](https://redis.io/)

Plataforma de comercio electrónico para una joyería de lujo (oro, relojes y perfumes), con tienda para clientes, panel administrativo, flujo KYC, logística con pago contra entrega (COD) y actualización dinámica de precios según la cotización del oro.

---

## 📸 Capturas

| Catálogo principal | Inicio de sesión |
|:---:|:---:|
| ![Catálogo principal](docs/screenshots/catalogo.png) | ![Inicio de sesión](docs/screenshots/login.png) |

---

## ✨ Características principales

### Tienda (cliente)
- Catálogo con filtros, búsqueda, paginación y detalle de producto.
- Selector de talla para anillos (14–21 mm) y de largo para cadenas (35–60 cm).
- Carrito, checkout, confirmación de pedido y rastreo de envíos por guía.
- Cuenta de cliente: perfil, historial de pedidos, estado KYC y saldo.
- Indicador de stock con actualización automática cada 5 segundos.
- Accesibilidad: etiquetas `aria-label`, textos alternativos y navegación por teclado.

### Panel administrativo
- **Dashboard** con métricas del negocio.
- **Productos**: crear, editar, eliminar y subir imágenes.
- **Órdenes**: seguimiento y actualización de estados.
- **Clientes**: gestión de cuentas y saldos.
- **Precios**: actualización automática según oro/TRM, historial y proveedores.
- **KYC**: revisión, aprobación y rechazo de solicitudes.
- **Reportes**: rentabilidad por categoría y exportación (CSV/PDF).
- **Conciliación**: recaudos de Coordinadora, discrepancias e importación.

### Backend y lógica de negocio
- **API centralizada** en `backend/public/api/index.php` (40+ acciones) con respuestas JSON consistentes.
- **Autenticación y autorización**: contraseñas con bcrypt (cost 12), sesiones PHP, rate limiting (5 intentos), control de roles (`admin` / `cliente`) y auditoría de acciones.
- **Precios dinámicos**: cálculo con precio internacional del oro y TRM, múltiples proveedores con *fallback* local, margen configurable e historial de cambios.
- **KYC**: carga de documentos, cifrado AES y evaluación por administradores.
- **Logística y COD**: validación de cobertura por ciudad, cálculo de flete/seguro, rastreo de órdenes y conciliación de recaudos. Los modelos de dominio para devoluciones, garantías, checklist de calidad y reservas de inventario viven en `backend/src/Models` con sus pruebas en `backend/tests`.
- **Notificaciones**: cola de correos (confirmación de pedido, KYC, recaudo, alertas de stock) con Symfony Mailer / PHPMailer.
- **Caché y reservas** con Redis (opcional: la app funciona sin Redis).
- **Pagos simulados** (billetera y pasarela de prueba) para el flujo de checkout.

---

## 🧱 Stack tecnológico

| Capa | Tecnologías |
|------|-------------|
| Frontend | React 18, Vite 5, Tailwind CSS 3, React Router 6, lucide-react |
| Backend | PHP 8.2, Composer (PSR-4), PDO, FPDF, Symfony Mailer, PHPMailer |
| Base de datos | MySQL / MariaDB (28 tablas) |
| Caché | Redis / Predis (opcional) |
| Infra local | Docker (Mailpit para correo de pruebas) |

---

## 🏗️ Arquitectura

```
frontend/ (React SPA)
   │  fetch JSON  →  VITE_API_BASE_URL
   ▼
backend/public/api/index.php   ← Hub central (action router)
   │
   ├── AuthMiddleware  → sesión, rol y auditoría
   ├── Models/         → Producto, Orden, KYC, Alerta, Conciliacion, Devolucion, Garantia…
   ├── Services/       → PrecioMercadoService, EmailService
   ├── Jobs/           → actualización de precios, cola de notificaciones
   └── Utils/          → Cifrador, CalculadoraEnvio, Notificador
   ▼
MySQL/MariaDB  +  Redis (opcional)  +  SMTP
```

La API expone un único punto de entrada: `GET|POST /api/index.php?action=<acción>`.

---

## 📁 Estructura del proyecto

```
├── backend/
│   ├── public/
│   │   ├── api/index.php        # Hub central de la API (action router)
│   │   └── storage/productos/   # Imágenes subidas (se crea en runtime)
│   ├── router.php               # Router para el servidor embebido de PHP
│   ├── src/
│   │   ├── Auth/                # Auth + RateLimiter
│   │   ├── Middleware/          # AuthMiddleware (roles)
│   │   ├── Models/              # Lógica de dominio
│   │   ├── Services/            # Precios de mercado, correo
│   │   ├── Jobs/                # Procesos programados
│   │   └── Utils/               # Cifrado, notificaciones, envíos
│   ├── tests/                   # Scripts de prueba (requieren BD)
│   ├── luxor_collection.sql     # Esquema (28 tablas) + datos demo
│   └── simulador_pagos.sql      # Saldos y pagos del simulador
├── frontend/
│   ├── src/
│   │   ├── pages/               # Catálogo, carrito, checkout, admin…
│   │   ├── components/          # UI reutilizable
│   │   ├── contexts/            # Auth y carrito
│   │   └── services/api.js      # Cliente HTTP
│   └── public/images/           # Imágenes del catálogo
├── docker-compose.yml           # Mailpit (correo de pruebas)
└── DOCUMENTACION_SPRINTS.md     # Historias de usuario y criterios de prueba
```

---

## 🚀 Cómo ejecutarlo en local

### Requisitos
- PHP 8.1+ con extensiones `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`
- Composer 2
- Node.js 18+ y npm
- MySQL 8 o MariaDB 10.4+
- Opcionales: Redis (caché) y Docker (Mailpit)

### 1. Base de datos

```bash
mysql -u root -p -e "CREATE DATABASE luxor_collection CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p luxor_collection < backend/luxor_collection.sql
mysql -u root -p luxor_collection < backend/simulador_pagos.sql
```

### 2. Backend

```bash
cd backend
composer install
# Copia .env.example a .env y ajusta DB_USER / DB_PASS
php -S localhost:8000 router.php
```

La API queda disponible en `http://localhost:8000/api/index.php`.

### 3. Frontend

```bash
cd frontend
npm install
# Copia .env.example a .env
npm run dev
```

Abre `http://localhost:5173`.

### 4. Correo de pruebas (opcional)

```bash
docker compose up -d
```

Mailpit levanta SMTP en `localhost:1025` y su interfaz web en `http://localhost:8025`. Con `SMTP_HOST=127.0.0.1` y `SMTP_PORT=1025` en `backend/.env` los correos se capturan ahí sin configuración adicional.

### Cuentas demo

| Rol | Email | Contraseña |
|-----|-------|------------|
| Administrador | `admin@luxor.com` | `Admin1234!` |
| Cliente | `cliente1@luxor.com` | `Cliente1234!` |
| Cliente (extra) | `cliente2@luxor.com` | `Password123!` |
| Cliente (extra) | `cliente3@luxor.com` | `Password123!` |

> Credenciales solo para desarrollo local. Cámbialas antes de cualquier despliegue real.

---

## 🧪 Pruebas

Los scripts de `backend/tests/` validan los flujos principales (autenticación, KYC, precios, reservas, devoluciones, garantías, checklist, notificaciones, entre otros). Se ejecutan contra la base de datos local:

```bash
cd backend
php tests/auth_test.php
php tests/precios_trm_test.php
php tests/kyc_flujo_test.php
```

---

## 📚 Documentación adicional

- [`DOCUMENTACION_SPRINTS.md`](DOCUMENTACION_SPRINTS.md) — historias de usuario y criterios de aceptación.
- [`CREDENCIALES_Y_PRUEBAS.md`](CREDENCIALES_Y_PRUEBAS.md) — guía de prueba de roles y login.
- `backend/luxor_collection.sql` y `backend/simulador_pagos.sql` — esquema y datos demo listos para importar.

---

## ⚠️ Limitaciones conocidas

- La pasarela de pagos es **simulada**; no hay integración con un procesador real.
- La actualización de stock usa **polling** cada 5 segundos, no Server-Sent Events.
- Las notificaciones por correo requieren SMTP operativo (Mailpit en local).
- La autenticación usa sesiones PHP y un token Bearer simplificado pensado para demo local; para producción conviene migrar a tokens firmados (JWT) y cookies `Secure`/`HttpOnly`.
- Las APIs externas de TRM y precio del oro tienen *fallback* local, por lo que la app funciona aunque no haya conexión.
- El checklist de calidad con fotos, devoluciones y garantías están implementados como modelos de dominio con pruebas, pero no tienen pantalla en la SPA.

---

## Autor

**Cristian** — [GitHub](https://github.com/CristianQ-Dev)
