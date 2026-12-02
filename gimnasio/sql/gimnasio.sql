CREATE DATABASE IF NOT EXISTS lumendev_gimnasio CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lumendev_gimnasio;

CREATE TABLE IF NOT EXISTS socios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    horario_turno VARCHAR(100) NOT NULL,
    vencimiento_cuota DATE NOT NULL,
    asistencias_mes INT DEFAULT 0
);

CREATE TABLE IF NOT EXISTS maquinas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo_qr VARCHAR(60) NOT NULL UNIQUE,
    nombre VARCHAR(120) NOT NULL,
    funcion TEXT NOT NULL,
    musculos VARCHAR(180) NOT NULL
);

CREATE TABLE IF NOT EXISTS sesiones_series (
    id INT AUTO_INCREMENT PRIMARY KEY,
    socio_id INT NOT NULL,
    maquina_id INT NOT NULL,
    series_total INT NOT NULL DEFAULT 4,
    repeticiones INT NOT NULL DEFAULT 12,
    series_completadas INT NOT NULL DEFAULT 0,
    creado_en DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (socio_id) REFERENCES socios(id) ON DELETE CASCADE,
    FOREIGN KEY (maquina_id) REFERENCES maquinas(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS avisos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo ENUM('pago', 'novedad') NOT NULL DEFAULT 'novedad',
    titulo VARCHAR(140) NOT NULL,
    mensaje TEXT NOT NULL,
    creado_en DATETIME DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO socios (nombre, horario_turno, vencimiento_cuota, asistencias_mes) VALUES
('Socio Demo', 'Lun a Vie - 07:00 AM', DATE_ADD(CURDATE(), INTERVAL 7 DAY), 8);

INSERT INTO maquinas (codigo_qr, nombre, funcion, musculos) VALUES
('QR-PRESS-PECHO', 'Press de Pecho en Máquina', 'Empuje horizontal guiado para fuerza y volumen.', 'Pecho, Tríceps, Hombro frontal'),
('QR-POLEA-ESPALDA', 'Jalón al Pecho en Polea', 'Tracción vertical para trabajar amplitud.', 'Espalda alta, Bíceps');

INSERT INTO avisos (tipo, titulo, mensaje) VALUES
('novedad', 'Nuevo salón de CrossFit', 'Próximamente apertura del área funcional y de CrossFit.'),
('pago', 'Recordatorio de mensualidad', 'Revisa tu fecha de vencimiento de cuota para mantener tu acceso.');