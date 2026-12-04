-- =============================================================================
--  LUMENDEV · SISTEMA DE GIMNASIO — ESQUEMA DE BASE DE DATOS
-- =============================================================================
--  IMPORTANTE: este archivo NO crea la base de datos. En el hosting (Spaceship)
--  la base ya existe:  smsinhbchf_lumendev
--  Estas instrucciones solo crean las TABLAS dentro de esa base.
--
--  CÓMO IMPORTARLO (cPanel / phpMyAdmin):
--    1. Entra a cPanel → phpMyAdmin.
--    2. Selecciona la base de datos  smsinhbchf_lumendev  en la columna izquierda.
--    3. Pestaña "Importar" → "Seleccionar archivo" → elige este gimnasio.sql.
--    4. Pulsa "Importar" (o "Continuar"). Debe decir "Importación finalizada".
--    5. Abre  /gimnasio/instalar.php  en el navegador para comprobar que todo está OK.
--    6. Crea tu primera cuenta de administrador en /gimnasio/crear_admin.php
--       (solo funciona mientras no exista ninguna cuenta). Luego, borra ese archivo.
--
--  Es seguro importarlo más de una vez: usa CREATE TABLE IF NOT EXISTS e
--  INSERT IGNORE, así que no duplica datos ni rompe registros existentes.
--  Para reiniciar la demo a cero, descomenta el bloque DROP del final.
-- =============================================================================

SET NAMES utf8mb4;

-- -----------------------------------------------------------------------------
-- 1. SOCIOS: datos de la persona que entra al sistema.
--    `nombre` es UNIQUE porque el login del socio busca por nombre exacto.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS socios (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    nombre              VARCHAR(120) NOT NULL,
    email               VARCHAR(180) DEFAULT NULL,
    telefono            VARCHAR(30)  DEFAULT NULL,
    horario_turno       VARCHAR(100) NOT NULL,
    vencimiento_cuota   DATE NOT NULL,
    asistencias_mes     INT NOT NULL DEFAULT 0,
    activo              TINYINT(1) NOT NULL DEFAULT 1,
    creado_en           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_socios_nombre (nombre),
    KEY idx_socios_vencimiento (vencimiento_cuota)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. MÁQUINAS: cada equipo del salón tiene su código QR físico pegado.
--    `codigo_qr` es el texto que se escanea (ej. QR-PRESS-PECHO).
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS maquinas (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    codigo_qr   VARCHAR(60)  NOT NULL,
    nombre      VARCHAR(120) NOT NULL,
    funcion     TEXT         NOT NULL,
    musculos    VARCHAR(180) NOT NULL,
    zona        VARCHAR(80)  NOT NULL DEFAULT 'Salón principal',
    activo      TINYINT(1)   NOT NULL DEFAULT 1,
    creado_en   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_maquinas_qr (codigo_qr)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. SESIONES_SERIES: la rutina que el socio va completando máquina por máquina.
--    Se llena cuando el socio escanea un QR (Paso 2 del módulo).
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sesiones_series (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    socio_id           INT NOT NULL,
    maquina_id         INT NOT NULL,
    series_total       INT NOT NULL DEFAULT 4,
    repeticiones       INT NOT NULL DEFAULT 12,
    series_completadas INT NOT NULL DEFAULT 0,
    creado_en          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_series_socio (socio_id, creado_en),
    KEY idx_series_maquina (maquina_id),
    CONSTRAINT fk_series_socio   FOREIGN KEY (socio_id)   REFERENCES socios(id)   ON DELETE CASCADE,
    CONSTRAINT fk_series_maquina FOREIGN KEY (maquina_id) REFERENCES maquinas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4. AVISOS: recordatorios de pago y novedades del gimnasio.
--    tipo: 'pago' (recordatorio de mensualidad) | 'novedad' (noticias).
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS avisos (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    tipo      ENUM('pago','novedad') NOT NULL DEFAULT 'novedad',
    titulo    VARCHAR(140) NOT NULL,
    mensaje   TEXT         NOT NULL,
    fijado    TINYINT(1)   NOT NULL DEFAULT 0,
    activo    TINYINT(1)   NOT NULL DEFAULT 1,
    creado_en DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_avisos_creado (creado_en),
    KEY idx_avisos_tipo (tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 5. USUARIOS GIM: cuentas de acceso con correo y contraseña (login real).
--    rol: administrador | entrenador | usuario (socio).
--    socio_id enlaza la cuenta con su ficha de `socios` (obligatorio para rol usuario).
--    La contraseña se guarda SIEMPRE con password_hash() desde PHP, nunca en texto plano.
--    La primera cuenta de administrador se crea con /gimnasio/crear_admin.php
--    (no se insertan usuarios de ejemplo por seguridad).
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuariosGim (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    email         VARCHAR(180) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    nombre        VARCHAR(120) NOT NULL,
    rol           ENUM('administrador','entrenador','usuario') NOT NULL DEFAULT 'usuario',
    socio_id      INT DEFAULT NULL,
    activo        TINYINT(1) NOT NULL DEFAULT 1,
    creado_en     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ultimo_acceso DATETIME DEFAULT NULL,
    UNIQUE KEY uq_usuarios_gim_email (email),
    KEY idx_usuarios_gim_socio (socio_id),
    CONSTRAINT fk_usuarios_gim_socio FOREIGN KEY (socio_id) REFERENCES socios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
--  DATOS DEMO
--  Puedes borrarlos cuando el gimnasio cargue socios reales.
-- =============================================================================

-- Socios: el vencimiento se calcula desde hoy para que la demo siempre se vea
-- vigente. El login del socio del sistema es: "Socio Demo".
INSERT IGNORE INTO socios
    (nombre, email, telefono, horario_turno, vencimiento_cuota, asistencias_mes)
VALUES
    ('Socio Demo', 'socio.demo@lumendev.one', '0412-0000000', 'Lun a Vie · 07:00 AM',
     DATE_ADD(CURDATE(), INTERVAL 7 DAY), 8),
    ('María Fernández', 'maria@lumendev.one', '0414-1112233', 'Lun, Mié y Vie · 05:00 PM',
     DATE_ADD(CURDATE(), INTERVAL 21 DAY), 14);

-- Máquinas del salón (el codigo_qr es el texto del QR físico).
INSERT IGNORE INTO maquinas (codigo_qr, nombre, funcion, musculos, zona) VALUES
    ('QR-PRESS-PECHO', 'Press de Pecho en Máquina',
     'Empuje horizontal guiado para fuerza y volumen del tren superior.',
     'Pecho, Tríceps, Hombro frontal', 'Zona de empuje'),
    ('QR-POLEA-ESPALDA', 'Jalón al Pecho en Polea',
     'Tracción vertical para trabajar la amplitud de la espalda.',
     'Espalda alta, Bíceps', 'Zona de tracción'),
    ('QR-PRENSA-PIERNA', 'Prensa de Piernas 45°',
     'Empuje de tren inferior con carga guiada, ideal para fuerza máxima.',
     'Cuádriceps, Glúteos, Isquiotibiales', 'Zona de piernas'),
    ('QR-CAMINADORA', 'Caminadora Profesional',
     'Trabajo cardiovascular de bajo impacto, con control de inclinación.',
     'Corazón, Piernas, Core', 'Zona cardio');

-- Avisos del tablero.
INSERT IGNORE INTO avisos (tipo, titulo, mensaje, fijado) VALUES
    ('pago', 'Recordatorio de mensualidad',
     'Revisa tu fecha de vencimiento de cuota para mantener tu acceso al salón sin interrupciones.', 1),
    ('novedad', 'Nuevo salón de CrossFit',
     'Próximamente abrimos el área funcional y de CrossFit. Pregunta en recepción por los horarios.', 0),
    ('novedad', 'Entrenadores disponibles',
     'Lunes a sábado de 6:00 AM a 8:00 PM puedes pedir asesoría gratuita de rutina con un entrenador.', 0);

-- =============================================================================
--  (OPCIONAL) REINICIO DE LA DEMO
--  Descomenta estas líneas solo si quieres borrar todo y volver a empezar.
-- =============================================================================
-- DROP TABLE IF EXISTS sesiones_series;
-- DROP TABLE IF EXISTS avisos;
-- DROP TABLE IF EXISTS maquinas;
-- DROP TABLE IF EXISTS socios;
