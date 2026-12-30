# 🔐 Credenciales y Pruebas de Autenticación - Luxor Collection

## Roles del Sistema

La aplicación utiliza solo **2 roles**:
- **admin** — Acceso completo al panel administrativo
- **cliente** — Acceso a catálogo, carrito y cuenta personal

## 📋 Credenciales de Prueba

### 👤 Admin
- **Email:** `admin@luxor.com`
- **Contraseña:** `Admin1234!`
- **Redirecciona a:** `/admin` (Panel Administrativo Completo)
- **Permisos:** Acceso total a todas las funcionalidades



### 🛒 Cliente
- **Email:** `cliente1@luxor.com`
- **Contraseña:** `Cliente1234!`
- **Redirecciona a:** `/cuenta` (Panel de Cliente) o página de origen
- **Permisos:**
  - ✅ Ver catálogo
  - ✅ Gestionar carrito
  - ✅ Realizar compras
  - ✅ Ver sus pedidos
  - ✅ Gestionar su perfil

## 🧪 Cómo Probar el Login

### Paso 1: Iniciar la Aplicación
```bash
# Backend (en una terminal)
cd backend
php -S localhost:8000 router.php

# Frontend (en otra terminal)
cd frontend
npm run dev
```

> Las cuentas demo se crean al importar `backend/luxor_collection.sql` y `backend/simulador_pagos.sql`. También existen `cliente2@luxor.com` y `cliente3@luxor.com` con contraseña `Password123!`.

### Paso 2: Probar Cada Rol

1. **Abrir el navegador** en `http://localhost:5173` (o el puerto que indique Vite)

2. **Hacer clic en "Iniciar sesión"** (ícono de usuario en el header)

3. **Ingresar las credenciales** de uno de los usuarios de prueba

4. **Verificar el redireccionamiento:**
   - Admin → Dashboard Administrativo
   - Cliente → Cuenta o catálogo

5. **Probar logout** y volver a login con otro rol

## 🎯 Flujo de Prueba Recomendado

### Prueba 1: Login como Admin
1. Ir a `/login`
2. Ingresar `admin@luxor.com` / `Admin1234!`
3. Verificar que redirige a `/admin`
4. Verificar que en el header dice "Admin"
5. Navegar por las pestañas del admin (Productos, Órdenes, Dashboard, etc.)
6. Hacer logout

### Prueba 2: Login como Cliente
1. Ir a `/login`
2. Ingresar `cliente1@luxor.com` / `Cliente1234!`
3. Verificar que redirige a `/cuenta` (o al catálogo si venía de ahí)
4. Verificar que en el header dice "Cliente"
5. Verificar que NO puede acceder a `/admin` (redirige a home)
6. Hacer logout

## 🔍 Verificación de la Base de Datos

Para verificar que los usuarios están correctamente creados:

```bash
mysql -u root luxor_collection -e "SELECT id, email, nombre, rol FROM usuarios;"
```

Debe mostrar las cuentas demo con roles `admin` y `cliente` únicamente.

## 🚨 Solución de Problemas

### Problema: "Email o contraseña incorrectos"
**Solución:** Verificar que está usando las credenciales exactas (puede copiar y pegar). Las contraseñas son sensibles a mayúsculas.

### Problema: "Cuenta bloqueada temporalmente"
**Solución:** Esperar 30 minutos o limpiar la tabla `rate_limiting` en la base de datos.

### Problema: El frontend no redirige correctamente
**Solución:** 
1. Limpiar caché del navegador
2. Verificar que el backend está corriendo en `http://localhost:8000`
3. Revisar la consola del navegador para errores

### Problema: "Permisos insuficientes"
**Solución:** Esto es esperado para ciertos roles en ciertas secciones. Verificar la tabla de permisos arriba.

## 📝 Notas Importantes

1. **Seguridad:** Estas son contraseñas de prueba. En producción, los usuarios deben cambiar sus contraseñas.

2. **Roles:** Solo existen 2 roles: `cliente` y `admin`

3. **Redireccionamiento:** 
   - Admin → `/admin`
   - Cliente → `/cuenta` o página de origen

4. **Permisos del Backend:** El `AuthMiddleware` controla el acceso a nivel de API, no solo de frontend.

5. **Persistencia:** La sesión se mantiene en localStorage. Para cambiar de usuario, debe hacer logout primero.