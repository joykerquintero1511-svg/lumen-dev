# Sistema de gimnasio · LumenDev

Módulo de gimnasio dentro de `lumen_dev`, con la misma identidad visual del sitio
principal (navy + cian, Poppins / Space Grotesk) y modo claro/oscuro compartido.

---

## Qué hay en esta carpeta

| Archivo | Para qué sirve |
|---|---|
| `login.php` | Acceso por nombre de socio + selección de rol (socio, entrenador, administrador). |
| `index.php` | Panel del socio: cuota, asistencias, turno, máquinas con QR y avisos. |
| `admin.php` | Panel del administrador (en construcción, ya protegido por rol). |
| `entrenador.php` | Panel del entrenador (en construcción, ya protegido por rol). |
| `instalar.php` | Diagnóstico: conexión MySQL, tablas y SQL listo para importar. |
| `logout.php` | Cierra la sesión. |
| `api/sesion.php` | Sesión, roles, redirecciones y login del socio. |
| `api/datos.php` | Consultas (socios, máquinas, avisos), fechas en español y datos de ejemplo. |
| `config/db.php` | Conexión PDO y comprobación de tablas. Ya no usa `die()`. |
| `partials/` | Cabecera, barra superior y pie reutilizables. |
| `css/gimnasio.css` | Componentes del gimnasio. **No define la identidad**: hereda la paleta y el tema de `../css/styles.css`. |
| `js/gimnasio.js` | Tema persistente, menú móvil, copiar SQL, apariciones. |
| `sql/gimnasio.sql` | Esquema de las 4 tablas + datos demo, listo para phpMyAdmin. |

> **Regla de estilos:** la identidad visual es una sola y vive en
> `lumen_dev/css/styles.css`. El gimnasio carga ese archivo y consume sus
> variables (`--bg-color`, `--card-bg`, `--accent-cyan`, `--border-color`…).
> Si se cambia un color de marca, se cambia **solo ahí** y el gimnasio se
> actualiza automáticamente. No se duplican colores en `gimnasio.css`.
>
> **Regla de alcance:** los cambios de este módulo se limitan a la carpeta
> `gimnasio/`. No se toca `config.php`, `index.php` raíz, `css/styles.css`,
> `.github/` ni `sistemrestaurante/`.

---

## Cómo instalarlo en el hosting (5 minutos)

1. Sube la carpeta `gimnasio/` completa (FTP o el deploy automático de GitHub).
2. Entra a **cPanel → phpMyAdmin** y selecciona la base `smsinhbchf_lumendev`.
3. Pestaña **Importar** → sube `gimnasio/sql/gimnasio.sql` → **Importar**.
   - El archivo no crea la base (ya existe), solo las tablas. Se puede importar
     varias veces sin duplicar datos.
4. Abre `https://lumendev.one/gimnasio/instalar.php` y revisa que todo esté verde.
5. Abre `https://lumendev.one/gimnasio/login.php` y entra con **Socio Demo**.
6. Cuando termines, **borra `gimnasio/instalar.php`** del servidor.

> Importante: el SQL usa `CREATE TABLE IF NOT EXISTS` + `INSERT IGNORE`. Si ya
> habías creado las tablas con la versión anterior, no se rompe nada.

### Probar sin subir nada (local)

Con XAMPP encendido, desde la carpeta del proyecto:

```
C:\xampp\php\php.exe -S 127.0.0.1:8000 -t .
```

y abre `http://127.0.0.1:8000/gimnasio/login.php`.

Si la base de datos no responde, el panel **no muere**: entra en `instalar.php`,
verás qué falta, y el login te deja entrar como **Socio Demo** en modo vista
previa con datos de ejemplo.

---

## Qué cambió respecto a la versión anterior

- **Login por rol arreglado:** antes `administrador` y `entrenador` redirigían a
  `admin.php` / `entrenador.php`, que no existían (error 404). Ya existen y
  están protegidos con `requerirRol()`.
- **index.php exige sesión:** antes cualquiera abría la URL y veía siempre el
  mismo socio (`SELECT * FROM socios LIMIT 1`). Ahora usa el socio de la sesión.
- **Base de datos tolerante:** `config/db.php` ya no termina en `die()`; deja
  `$pdo = null` y la interfaz sigue funcionando en vista previa.
- **`sesiones_series` por fin se usa:** `api/datos.php` lee el avance del día por
  máquina. Cuando el escaneo QR (Paso 2) inserte filas, las tarjetas mostrarán
  las series completadas automáticamente.
- **Seguridad de sesión:** `session_regenerate_id(true)` al entrar y cierre de
  sesión que borra la cookie.

---

## Lo que falta (siguiente paso)

1. **Paso 2 · Escaneo QR real:** leer el código (`camara.js` o lector por URL),
   buscar la máquina por `codigo_qr`, crear la fila en `sesiones_series` y botones
   para sumar series. La base y la interfaz ya están preparadas.
2. **Paso 3 · Paneles:** alta/baja de socios, renovación de cuotas, ABM de
   máquinas y avisos desde `admin.php`; rutinas asignadas en `entrenador.php`.
3. **Cuentas reales:** hoy el login es por nombre y el rol se elige en el formulario
   (demo). Para producción conviene `socios.password_hash` + `socios.email` (la
   columna `email` ya existe en la tabla) y validar el rol contra la base.
4. **Credenciales fuera del repo:** están en claro en `config/db.php` y en el
   `config.php` de la raíz. Al estar el repositorio publicado por git, conviene
   pasarlas a variables de entorno o a un archivo fuera del control de versiones.

---

## Roles

El rol se elige en el login (así se pedía en esta etapa) y se guarda en sesión:

| Rol | Va a | Puede |
|---|---|---|
| `usuario` (socio) | `index.php` | Ver su panel, rutina y avisos. |
| `entrenador` | `entrenador.php` | Panel de entrenamiento (en construcción). |
| `administrador` | `admin.php` | Panel admin + enlace a `instalar.php`. |
