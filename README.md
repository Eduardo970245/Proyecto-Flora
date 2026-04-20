# 🌸 FloraB2B — Instalación en XAMPP

## Requisitos
- XAMPP con PHP 7.4+ y MySQL/MariaDB
- Navegador moderno

---

## Instalación paso a paso

### 1. Copiar archivos
Copia la carpeta `florab2b` dentro de:
```
C:\xampp\htdocs\florab2b\     (Windows)
/opt/lampp/htdocs/florab2b/   (Linux)
/Applications/XAMPP/htdocs/florab2b/  (Mac)
```

### 2. Crear la base de datos
Abre **phpMyAdmin** (http://localhost/phpmyadmin) y ejecuta en orden:

1. `db/schema.sql` — crea las tablas
2. `db/seed.sql`   — inserta datos de ejemplo

O desde terminal:
```bash
mysql -u root -p < db/schema.sql
mysql -u root -p florab2b < db/seed.sql
```

### 3. Configurar conexión
Edita `config/database.php` si tu MySQL tiene contraseña:
```php
define('DB_USER', 'root');
define('DB_PASS', 'tu_contraseña');  // vacío por defecto en XAMPP
```

### 4. Activar contraseñas correctas
Visita una vez desde localhost para generar el hash correcto:
```
http://localhost/florab2b/api/auth.php?action=setup
```
Esto actualiza el hash de contraseña de los usuarios demo.

### 5. Abrir la aplicación
```
http://localhost/florab2b/
```

---

## Cuenta demo
| Campo | Valor |
|-------|-------|
| Correo | admin@florab2b.mx |
| Contraseña | Admin1234! |

También disponible: operador@florab2b.mx / Admin1234!

---

## Roles
| Rol | Acceso |
|-----|--------|
| admin | Todo, incluyendo crear usuarios y desactivar clientes |
| operador | Crear y editar pedidos y clientes |
| repartidor | Ver pedidos y actualizar estados |

---

## Estructura de archivos
```
florab2b/
├── db/
│   ├── schema.sql          ← Tablas MySQL
│   └── seed.sql            ← Datos demo
├── config/
│   └── database.php        ← Conexión + helpers
├── api/
│   ├── auth.php            ← Login, logout, crear usuario
│   ├── dashboard.php       ← KPIs y estadísticas
│   ├── clientes.php        ← CRUD clientes
│   ├── pedidos.php         ← CRUD pedidos con transacciones
│   └── inventario.php      ← Stock, lotes, alertas, catálogo
├── pages/
│   ├── dashboard.php       ← Vista principal
│   ├── pedidos.php         ← Gestión de pedidos
│   ├── clientes.php        ← Directorio de clientes
│   └── inventario.php      ← Stock e inventario
├── includes/
│   ├── layout.php          ← Header + sidebar (inicio)
│   └── layout_end.php      ← Cierre de layout
├── assets/
│   ├── css/main.css        ← Todos los estilos
│   └── js/app.js           ← Cliente API + helpers + chart
├── login.php               ← Pantalla de acceso
└── index.php               ← Redirección a login
```

---

## Notas técnicas
- **Sin frameworks**: solo PHP nativo, HTML, CSS y JS vanilla
- **Sesiones PHP**: la autenticación usa `$_SESSION` (no JWT)
- **PDO**: todas las consultas usan prepared statements
- **Sin dependencias npm**: no hace falta Node.js ni nada extra
- **Chart**: gráfica de barras dibujada con Canvas API (sin librerías)
