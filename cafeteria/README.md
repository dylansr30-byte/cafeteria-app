# ☕ ITSCO Cafetería — Sistema PWA
## Guía de instalación completa con XAMPP

---

## 📁 ESTRUCTURA DE ARCHIVOS

```
htdocs/
└── cafeteria/
    ├── index.html          ← App principal (PWA)
    ├── manifest.json       ← Configuración de app instalable
    ├── sw.js               ← Service Worker (modo offline)
    ├── README.md           ← Este archivo
    ├── api/
    │   ├── config.php      ← Conexión a BD y funciones base
    │   ├── auth.php        ← Login, registro
    │   ├── menu.php        ← CRUD del menú
    │   ├── pedidos.php     ← Crear y gestionar pedidos
    │   ├── saldo.php       ← Recargas y movimientos
    │   └── mensajes.php    ← Sistema de ayuda
    └── db/
        └── cafeteria.sql   ← Base de datos lista para importar
```

---

## 🚀 INSTALACIÓN PASO A PASO

### 1. Copiar archivos
- Copia toda la carpeta `cafeteria/` a:  
  `C:\xampp\htdocs\cafeteria\`

### 2. Iniciar XAMPP
- Abre el panel de XAMPP
- Inicia **Apache** y **MySQL**

### 3. Importar la base de datos
- Abre tu navegador y ve a: `http://localhost/phpmyadmin`
- Clic en **"Nueva"** (izquierda)
- O ve a **Importar** y selecciona: `db/cafeteria.sql`
- Clic en **Continuar**

### 4. Acceder a la app
- En tu PC: `http://localhost/cafeteria/`
- En tu celular (misma red WiFi): `http://[IP-de-tu-PC]/cafeteria/`
  - Para conocer tu IP: abre CMD y escribe `ipconfig`
  - Busca "Dirección IPv4" (ej: 192.168.1.100)

---

## 📱 INSTALAR COMO APP EN EL CELULAR

### Android (Chrome):
1. Abre la app en Chrome
2. Aparecerá un banner "Agregar a pantalla de inicio"
3. O ve al menú (⋮) → "Instalar aplicación"

### iPhone (Safari):
1. Abre la app en Safari
2. Toca el botón compartir (□↑)
3. Selecciona "Añadir a pantalla de inicio"

---

## 👤 USUARIOS DE PRUEBA

| Correo | Contraseña | Rol |
|--------|-----------|-----|
| admin@itsco.edu.mx | password | Admin |
| juan.perez@itsco.edu.mx | password | Alumno |
| maria.lopez@itsco.edu.mx | password | Maestro |

---

## ⚙️ CONFIGURACIÓN

### Cambiar datos de la base de datos
Edita `api/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');      // Tu usuario MySQL
define('DB_PASS', '');           // Tu contraseña MySQL  
define('DB_NAME', 'itsco_cafeteria');
```

### Cambiar nombre de la institución
Busca en `index.html`: `ITSCO Cafetería` y reemplaza con tu nombre

---

## 🔐 ROLES Y FUNCIONES

### Alumnos y Maestros:
- ✅ Ver menú del día
- ✅ Hacer pedidos con saldo ITSCO
- ✅ Ver historial de pedidos y estado en tiempo real
- ✅ Solicitar recarga de saldo
- ✅ Ver movimientos de saldo
- ✅ Enviar mensajes al administrador

### Admin:
- ✅ Ver y gestionar TODOS los pedidos
- ✅ Cambiar estado de pedidos (Pendiente → Preparando → Listo → Entregado)
- ✅ Aprobar o rechazar solicitudes de recarga
- ✅ Recargar saldo directamente a cualquier usuario
- ✅ Agregar, editar y ocultar productos del menú
- ✅ Responder mensajes de ayuda
- ✅ Ver listado de usuarios y sus saldos

---

## 🛠️ SOLUCIÓN DE PROBLEMAS

### "Error de conexión a base de datos"
- Verifica que MySQL esté corriendo en XAMPP
- Revisa usuario/contraseña en `api/config.php`
- Asegúrate de haber importado `cafeteria.sql`

### "No se puede acceder desde el celular"
- Verifica que el celular y la PC estén en la misma red WiFi
- Desactiva el firewall de Windows temporalmente
- Usa la IP correcta (no localhost)

### "Las contraseñas no funcionan"
Las contraseñas de prueba son: `password`
Para crear nuevos usuarios usa el formulario de registro en la app.

---

## 📊 FLUJO DE PEDIDO

```
Usuario hace pedido
        ↓
Saldo suficiente? → NO → "Saldo insuficiente"
        ↓ SÍ
Se descuenta saldo
        ↓
Estado: PENDIENTE
        ↓ (Admin)
Estado: PREPARANDO
        ↓ (Admin)
Estado: LISTO (usuario es notificado visualmente)
        ↓ (Admin)
Estado: ENTREGADO
```

---

Desarrollado para ITSCO · Sistema de Cafetería Digital
