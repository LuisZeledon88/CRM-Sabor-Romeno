# Sabor Romeño — CRM de Clientes VIP

Sistema web full-stack para la gestión de programas de lealtad y tarjetas VIP en restaurantes. Permite registrar clientes (de forma interna o mediante auto-registro público con QR), gestionar tarjetas con código de barras, registrar compras, enviar felicitaciones de cumpleaños por WhatsApp y visualizar métricas de ventas en tiempo real.

> **Nota:** *Sabor Romeño* es una marca ficticia y todos los datos incluidos en `database/seed_demo.sql` son de demostración.

---

## Características principales

- **Autenticación y roles** (`Propietario`, `Desarrollador`, `Salonero`) con sesiones PHP (`$_SESSION`), cookies `HttpOnly` / `SameSite=Lax` y contraseñas hasheadas con `password_hash()`.
- **Panel de control (Dashboard)** con clientes nuevos, próximos cumpleaños, clientes frecuentes, ganancias del día/semana/mes y gráficos interactivos con Chart.js.
- **Gestión de clientes VIP**:
  - Alta, edición, búsqueda en vivo y eliminación.
  - Registro de alergias múltiples y gustos especiales.
  - Generación de **código de barras CODE128** (`JsBarcode`), impresión de etiqueta y exportación a PDF (`jsPDF`).
  - **Reasignación de tarjeta VIP** mediante transacciones MySQL con historial auditable de cambios.
- **Auto-registro externo** (`RegistroClienteExterno.html`) pensado para clientes que escanean el código QR en mesa, con asignación automática de número de tarjeta.
- **Módulo de salón y compras** (`tarjetas.html`): búsqueda por tarjeta o lector de código de barras, alerta visual de cumpleaños de la semana y CRUD de compras.
- **Felicitación por WhatsApp** desde el modal de cumpleaños en el dashboard (abre WhatsApp Web en escritorio o la app en móvil).
- **Historial de ventas** (`HistorialVentas.html`) con totales y resúmenes por día, semana y año.
- **Página informativa VIP** (`informativa.html`) con beneficios, condiciones y acceso al formulario público.

---

## Tecnologías utilizadas

- **Frontend:** HTML5, CSS3, JavaScript (Vanilla ES6+), Chart.js, JsBarcode, jsPDF, Font Awesome 6.
- **Backend:** PHP 8+ (MySQLi con consultas preparadas y excepciones).
- **Base de datos:** MySQL / MariaDB (`utf8mb4`).
- **CI:** GitHub Actions (`php -l` y `node --check`).

---

## Estructura del proyecto

```text
├── .github/workflows/ci.yml      # Verificación automática de sintaxis PHP y JS
├── conexion/
│   ├── conexion.php              # Conexión MySQLi y manejo de errores
│   └── global.example.php        # Plantilla de configuración (copiar a global.php)
├── css/                          # Hojas de estilo por módulo
├── database/
│   ├── schema.sql                # Estructura de base de datos
│   └── seed_demo.sql             # Datos y usuarios ficticios de prueba
├── img/
│   ├── logo-sabor-romeno.jpg    # Logo de Sabor Romeño Restaurante
│   └── qr-demo.svg               # Código QR de demostración
├── js/                           # Lógica frontend por pantalla
├── php/
│   ├── auth.php                  # Middleware de sesiones y autorización por rol
│   ├── buscarClientes.php        # Búsqueda de clientes por tarjeta
│   ├── chart-data.php            # Datos para gráficos de ganancias
│   ├── clientes.php              # CRUD de clientes VIP y reasignación de tarjetas
│   ├── compras.php               # CRUD de compras por cliente
│   ├── dashboard.php             # Métricas y listas del panel principal
│   ├── gestionarUsuarios.php     # Administración de usuarios (solo admins)
│   ├── historialVentas.php       # Historial y resúmenes de ventas
│   └── usuarios.php              # Login, logout, sesión actual y edición de perfil
├── autenticacion.html            # Inicio de sesión
├── CrearUsuarios.html            # Registro de usuarios (Propietario / Desarrollador)
├── EditarPerfil.html             # Edición de perfil propio (sin cambio de rol)
├── HistorialVentas.html          # Reporte histórico de ventas
├── informativa.html              # Página informativa del Club VIP
├── manualTecnico.html            # Manual técnico interactivo
├── manualUsuario.html            # Manual de usuario interactivo
├── MenuPrincipal.html            # Dashboard principal
├── RegistrarClientes.html        # Gestión de clientes VIP y etiquetas
├── RegistroClienteExterno.html   # Auto-registro público por QR
└── tarjetas.html                 # Consulta de tarjetas VIP y compras (Salonero)
```

---

## Instalación local (XAMPP / Apache + MySQL)

1. **Clonar el repositorio** dentro de `htdocs`:
   ```bash
   git clone https://github.com/LuisZeledon88/CRM-Sabor-Romeno.git
   ```
2. **Crear la base de datos** importando el esquema (y opcionalmente los datos de prueba) desde phpMyAdmin o consola MySQL:
   ```sql
   SOURCE database/schema.sql;
   SOURCE database/seed_demo.sql;
   ```
3. **Configurar la conexión**:
   Copiar `conexion/global.example.php` como `conexion/global.php` y ajustar `DB_HOST`, `DB_NAME`, `DB_USERNAME` y `DB_PASSWORD`.
4. **Iniciar Apache y MySQL** y abrir:
   - Login del personal: `http://localhost/CRM-Sabor-Romeno/autenticacion.html`
   - Registro público de clientes: `http://localhost/CRM-Sabor-Romeno/RegistroClienteExterno.html`
   - Página informativa VIP: `http://localhost/CRM-Sabor-Romeno/informativa.html`

---

## Credenciales de demostración

Disponibles tras importar `database/seed_demo.sql` (contraseña para todos: **`Demo1234!`**):

| Rol | Correo | Contraseña |
| :--- | :--- | :--- |
| Propietario | `admin@sabor-romeno.example` | `Demo1234!` |
| Salonero | `salonero@sabor-romeno.example` | `Demo1234!` |
| Desarrollador | `dev@sabor-romeno.example` | `Demo1234!` |

> Antes de usar en producción, cambia o elimina estos usuarios y utiliza HTTPS.

---

## Prácticas de seguridad implementadas

- Consultas preparadas (`prepare` / `bind_param`) en todo el backend para prevenir inyección SQL.
- Autenticación del lado servidor con `$_SESSION`, `session_regenerate_id(true)` y verificación de rol en endpoints administrativos.
- Contraseñas almacenadas con `password_hash()` y verificadas con `password_verify()` (con soporte de `password_needs_rehash`).
- Escape de salida en el frontend para mitigar XSS en tablas, modales y notificaciones.
- Transacciones MySQL con `rollback()` efectivo en operaciones críticas (registro y reasignación de tarjetas).
- Sin exposición de errores SQL, credenciales ni archivos de depuración en producción.

---

## Capturas de pantalla

Guarda tus capturas en `docs/screenshots/` con estos nombres; los enlaces quedarán activos cuando agregues las imágenes:

- Dashboard: `docs/screenshots/dashboard.png`
- Gestión de clientes: `docs/screenshots/clientes.png`
- Tarjetas VIP y compras: `docs/screenshots/tarjetas-compras.png`
- Registro externo: `docs/screenshots/registro-externo.png`

![Dashboard de Sabor Romeño CRM](docs/screenshots/dashboard.png)
![Gestión de clientes](docs/screenshots/clientes.png)
![Tarjetas VIP y compras](docs/screenshots/tarjetas-compras.png)
![Registro externo](docs/screenshots/registro-externo.png)

---

## Licencia

Distribuido bajo la licencia [MIT](LICENSE).
