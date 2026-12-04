# Sistema de gimnasio · LumenDev

Módulo de gimnasio dentro de `lumen_dev`, con la identidad visual del sitio
principal (que se hereda de `../css/styles.css`) y **Paso 2 terminado**:
escaneo de QR y registro de series.

---

## Reglas del proyecto

1. **Alcance:** todos los cambios viven dentro de `gimnasio/` y sus subcarpetas.
   No se toca `config.php`, `index.php` raíz, `css/styles.css`, `.github/` ni
   `sistemrestaurante/`.
2. **Estilos:** la identidad es una sola y está en `lumen_dev/css/styles.css`.
   El gimnasio carga ese archivo y consume sus variables (`--bg-color`,
   `--card-bg`, `--accent-cyan`, `--border-color`…). Si cambia la marca, cambia
   una vez en el sitio y el gimnasio se actualiza solo.

---

## Qué hay en esta carpeta

### Pantallas
| Archivo | Para qué sirve |
|---|---|
| `login.php` | Acceso por nombre de socio + selección de rol. |
| `index.php` | Panel del socio: cuota, asistencias, turno, máquinas con QR, avisos. |
| `escanear.php` | **Paso 2.** Escanear QR con la cámara, escribir el código o elegir la máquina. |
| `rutina.php` | **Paso 2.** Tracker de series de la máquina (marcar, deshacer, reiniciar). |
| `admin.php` | **Paso 3.** Panel del administrador: socios, cuotas, máquinas y avisos. |
| `entrenador.php` | **Paso 3.** Panel del entrenador: seguimiento del día (solo lectura). |
| `etiqueta.php` | **Paso 3.** Etiquetas QR imprimibles para pegar en las máquinas. |
| `crear_admin.php` | **Paso 4.** Crea la primera cuenta de administrador (se autodesactiva). |
| `instalar.php` | Diagnóstico: conexión MySQL, tablas y SQL listo para importar. |
| `logout.php` | Cierra la sesión. |

### Backend
| Archivo | Para qué sirve |
|---|---|
| `api/sesion.php` | Sesión, roles, redirecciones, login del socio y CSRF. |
| `api/datos.php` | Consultas, fechas en español, rutina/sesiones del día y datos demo. |
| `api/entrenamiento.php` | **Paso 2.** API JSON: iniciar rutina y marcar series. |
| `config/db.php` | Conexión PDO y comprobación de tablas. **Sin credenciales escritas.** |
| `config/local.example.php` | **Paso 4.** Plantilla de credenciales. Copiar a `config/local.php` (ignorado por git). |
| `.gitignore` | **Paso 4.** Excluye `config/local.php` y temporales del repositorio. |

### Recursos
| Archivo | Para qué sirve |
|---|---|
| `partials/` | Cabecera (con meta CSRF), barra superior y pie reutilizables. |
| `partials/admin/` | **Paso 3.** Secciones del panel admin: resumen, socios, máquinas y avisos. |
| `css/gimnasio.css` | Componentes del gimnasio (tema claro/oscuro heredado). |
| `js/gimnasio.js` | Tema persistente, menú móvil, copiar SQL, apariciones. |
| `js/escanear.js` | **Paso 2.** Cámara + lector QR (BarcodeDetector → jsQR). |
| `js/rutina.js` | **Paso 2.** Marcar series contra el API sin recargar. |
| `sql/gimnasio.sql` | Esquema de las 4 tablas + datos demo, listo para phpMyAdmin. |

---

## Cómo instalarlo en el hosting

1. Sube la carpeta `gimnasio/` completa (FTP o deploy de GitHub).
2. **Crea las credenciales locales:** copia `gimnasio/config/local.example.php` a
   `gimnasio/config/local.php` y completa host, base, usuario y contraseña de MySQL.
   Ese archivo está **excluido por git** (`gimnasio/.gitignore`).
   Alternativa: variables de entorno `GYM_DB_HOST`, `GYM_DB_NAME`, `GYM_DB_USER`,
   `GYM_DB_PASS` (tienen prioridad sobre el archivo local).
3. En **cPanel → phpMyAdmin**, selecciona la base `smsinhbchf_lumendev`.
4. Pestaña **Importar** → sube `gimnasio/sql/gimnasio.sql` → **Importar**.
   Crea las 5 tablas, incluida `usuariosGim` (cuentas de acceso).
5. Abre `https://lumendev.one/gimnasio/instalar.php` y revisa que todo esté verde.
6. Crea la primera cuenta con `https://lumendev.one/gimnasio/crear_admin.php`
   (se autodesactiva al existir una cuenta). **Bórralo después de usarlo.**
7. Entra con tu correo y contraseña. Desde **Socios** puedes dar acceso a cada
   socio (correo + contraseña) para que entre a su panel.
8. Cuando termine la puesta a punto, **borra `gimnasio/instalar.php`**.

> El SQL usa `CREATE TABLE IF NOT EXISTS` + `INSERT IGNORE`: se puede importar
> más de una vez sin duplicar datos. En la carpeta hay un bloque comentado para
> reiniciar la demo desde cero.

### Credenciales: lo que NO se sube al repositorio

- `config/local.php` está en `gimnasio/.gitignore`: no lo subas ni lo pegues en
  issues o chats.
- Si el proyecto ya estuvo publicado con contraseñas en `config/db.php` o en el
  `config.php` de la raíz, **rota la contraseña de MySQL en cPanel** y actualiza
  `config/local.php`. La contraseña anterior debe considerarse comprometida.
- El `config.php` de la raíz es ajeno a esta carpeta: si tiene credenciales en
  claro, hay que limpiarlo aparte (acción manual, fuera del alcance de `gimnasio/`).

### Probar en local (XAMPP)

```
C:\xampp\php\php.exe -S 127.0.0.1:8000 -t .
```

y abre `http://127.0.0.1:8000/gimnasio/login.php`.

Sin base de datos, el módulo entra en **modo vista previa**: muestra el diseño
con datos de ejemplo y avisa de que hay que importar el SQL. El escaneo y el
registro de series se desactivan hasta que existan las tablas.

---

## Paso 2 · Cómo funciona el escaneo y las series

### Tres formas de abrir una rutina

1. **Cámara:** `escanear.php` → «Activar cámara» → apuntar al QR.
   Usa la API nativa `BarcodeDetector` cuando existe y si no carga `jsQR` desde
   CDN (jsdelivr y unpkg como respaldo). Requiere **HTTPS** (o `localhost`).
2. **QR físico con URL:** el QR que imprime el sistema codifica
   `https://lumendev.one/gimnasio/escanear.php?qr=QR-PRESS-PECHO`.
   Escaneado con la cámara del teléfono abre la rutina directamente, sin entrar
   a la app.
3. **Código manual o lista:** escribir el texto del QR (`QR-PRESS-PECHO`) o tocar
   la máquina en la lista. Funciona incluso con el lector QR bloqueado.

> Si ya tenías pegatinas impresas con el código plano, **siguen sirviendo** en la
> cámara del sistema y en la entrada manual. Solo la cámara nativa del teléfono
> necesita el QR con URL; para imprimir de nuevo usa los QR del panel (ya salen
> con URL).

### Reglas de negocio

- Cada máquina tiene **una sesión por socio por día** (se reutiliza si ya existe).
- La **primera sesión del día** suma **+1 asistencia** al mes del socio (una
  visita diaria como máximo).
- Series y repeticiones por defecto: **4 × 12**, guardadas en `sesiones_series`.
- Estados: `completar` (+1), `deshacer` (−1), `reiniciar` (0), `fijar` (n).
  Nunca se salen del rango `0..series_total`.
- El «hoy» se calcula en hora de Venezuela (`America/Caracas`) desde PHP, no con
  `CURDATE()`, para que el hosting en UTC no desfase las sesiones.

### API (`api/entrenamiento.php`)

Todo por `POST`, con `csrf_token` (o cabecera `X-CSRF-Token`) y sesión iniciada:

| `accion` | Campos | Respuesta |
|---|---|---|
| `iniciar` | `codigo_qr` o `maquina_id` | `sesion`, `nueva`, `maquina`, `rutina` |
| `completar` | `sesion_id` | `sesion` actualizada |
| `deshacer` | `sesion_id` | `sesion` actualizada |
| `reiniciar` | `sesion_id` | `sesion` actualizada |
| `fijar` | `sesion_id`, `valor` | `sesion` actualizada |

Códigos: `401` sin sesión · `403` CSRF inválido · `404` máquina/sesión inexistente
o ajena · `405` método incorrecto · `409` base de datos sin instalar.

---

## Seguridad implementada

- Login con `session_regenerate_id(true)` y cierre de sesión que borra la cookie.
- **Autenticación real** contra `usuariosGim` con `password_hash()` /
  `password_verify()`; el rol y la ficha de socio se leen de la base, no del
  formulario. Rehash transparente si cambia el algoritmo de PHP.
- **Credenciales de MySQL fuera del repositorio**: se leen de variables de
  entorno o de `config/local.php` (ignorado por git). No hay secretos en el
  código ni plantillas con valores reales.
- `requerirLogin()` / `requerirRol()` en todas las pantallas; `admin.php` solo
  para administradores y `entrenador.php` para entrenador o administrador.
  El panel de socio y el escaneo QR son solo para rol `usuario`.
- **CSRF** en formularios y en el API (`hash_equals`).
- Una sesión de entrenamiento solo se puede modificar por **su dueño** y **el
  mismo día**; cualquier otro caso responde 404 sin filtrar datos.
- Consultas con `prepare()` y enteros casteados; salida escapada con `e()`.
- Mensaje de login genérico (no revela si el correo existe).
- `instalar.php` no muestra contraseñas y recuerda borrarse en producción.

---

## Paso 3 · Administración, entrenador y etiquetas QR

### Panel del administrador (`admin.php`)

Con pestañas por sección y patrón POST → Redirect → GET (mensajes flash):

- **Resumen:** socios activos, cuotas vencidas y por vencer (7 días), asistencias
  del mes, sesiones/series de hoy, tabla de vencimientos con botón **+30 días**
  y uso de máquinas de los últimos 30 días.
- **Socios:** búsqueda, alta/edición, renovar cuota (suma desde el vencimiento
  actual o desde hoy), activar/desactivar y eliminar. Un socio desactivado **no
  puede iniciar sesión** ("Tu cuenta está inactiva").
- **Máquinas:** CRUD, activar/ocultar y previsualización del QR. El código se
  normaliza a mayúsculas (`qr-test-e2e` → `QR-TEST-E2E`) y no se repite.
- **Avisos:** publicar/editar, fijar arriba, ocultar y eliminar.

Todas las acciones validan campos, usan `prepare()` y respetan el CSRF. Borrar un
socio o máquina elimina también su historial de rutinas (por las claves foráneas
`ON DELETE CASCADE`); conviene preferir desactivar.

### Etiquetas QR imprimibles (`etiqueta.php`)

- `etiqueta.php?id=3` → una etiqueta; `etiqueta.php?todas=1` → todas las activas.
- Formato A4, una por página, listas para imprimir y pegar en cada máquina.
- El QR codifica la URL de escaneo: sirve tanto con la cámara nativa del teléfono
  como con la cámara interna de `escanear.php`.

### Panel del entrenador (`entrenador.php`)

Solo lectura: socios activos, series completadas hoy, sesiones de rutina, máquinas
en uso, y una tabla con el avance de cada socio (series del día, cuota, asistencias).
No puede editar datos: eso es exclusivo del administrador.

---

## Paso 4 · Acceso real con correo y contraseña

### Tabla `usuariosGim`

Cuentas de acceso (`id`, `email`, `password_hash`, `nombre`, `rol`, `socio_id`,
`activo`, `creado_en`, `ultimo_acceso`). La crea `sql/gimnasio.sql`:

- `rol`: `administrador`, `entrenador` o `usuario` (socio). **El rol lo define la
  cuenta**, nunca el formulario.
- `socio_id`: enlaza la cuenta con su ficha de `socios` (obligatorio para rol
  `usuario`; así el panel y la rutina funcionan con la sesión correcta).
- La contraseña se guarda con `password_hash()` (bcrypt) y se verifica con
  `password_verify()`.

### Primera cuenta (bootstrap)

`crear_admin.php` crea la primera cuenta de administrador. Solo funciona mientras
no exista ninguna cuenta y luego se autodesactiva. **Bórralo del servidor después
de usarlo.** Las cuentas de los socios se crean desde el panel de administración
(campo «Correo de acceso» + «Contraseña de acceso» en el formulario de socio).

### Cómo entra cada rol

| Rol | Acceso | Va a |
|---|---|---|
| `usuario` (socio) | Correo + contraseña | `index.php` (escanea QR y registra series). |
| `entrenador` | Correo + contraseña | `entrenador.php` (seguimiento, solo lectura). |
| `administrador` | Correo + contraseña | `admin.php` (gestión completa). |

El entrenador y el administrador **no** registran series (el API responde 403):
esas cuentas no tienen ficha de socio. Si un socio queda inactivo o sin ficha
vinculada, el login se rechaza con un mensaje claro.

### Modo vista previa

Si no hay credenciales o MySQL no responde, el módulo sigue mostrando el diseño
con datos de ejemplo y el login demo por nombre + rol (solo en ese modo). En
cuanto la base está instalada, el acceso demo queda **cerrado**.

---

## Lo que falta (siguiente iteración)

1. **Puesta a punto (pendiente de esta iteración):** documentar y probar la
   impresión real de etiquetas (dónde ajustar las medidas), borrar `instalar.php`
   y `crear_admin.php` en producción, y validar cámara/QR desde un teléfono real
   con HTTPS (no se pudo probar en desarrollo).
2. **Reportes por período:** historial mensual de asistencia y comparativas
   (hoy hay vencimientos próximos y uso de máquinas de 30 días).
3. **Rutinas por socio/objetivo:** plantillas de entrenamiento por socio
   (hoy todas las máquinas arrancan en 4×12).
4. **Gestión de cuentas de staff:** falta un panel para crear/editar entrenadores
   y administradores y para recuperar contraseñas olvidadas (hoy solo existe el
   creador de la primera cuenta).
5. **Acción manual de seguridad:** rotar la contraseña de MySQL que estuvo
   expuesta en el repositorio y limpiar credenciales del `config.php` de la raíz.

> Estado de esta iteración: los puntos de **credenciales fuera del repositorio**
> y **cuentas reales con contraseña** quedaron implementados y probados. El
> listado de arriba es lo que sigue pendiente.

---

## Roles

| Rol | Va a | Puede |
|---|---|---|
| `usuario` (socio) | `index.php` | Ver su panel, escanear QR y registrar sus series. |
| `entrenador` | `entrenador.php` | Ver el avance del día (solo lectura). |
| `administrador` | `admin.php` | Gestionar socios, cuotas, máquinas, avisos y etiquetas QR. |
