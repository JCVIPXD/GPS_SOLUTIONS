-- ERP GPS EMPRESARIAL - ESQUEMA BASE MYSQL 8+
-- Proyecto: GPS_SOLUTIONS (Laravel 13 + Inertia + React)
-- Fecha: 2026-05-31
--
-- Objetivo:
-- 1. Crear la base relacional inicial para los modulos ya migrados.
-- 2. Reemplazar los mocks actuales por tablas reales sin redisenar el dominio.
-- 3. Sembrar los datos que hoy ya existen en routes/web.php.
--
-- Prerrequisito recomendado:
-- - Ejecutar primero las migraciones base de Laravel para disponer de `users`, `cache` y `jobs`.
-- - Seleccionar previamente la base de datos destino.
--
-- Ejemplo:
--   CREATE DATABASE gps_solutions CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
--   USE gps_solutions;
--   SOURCE database/erp_gps_base_mysql8.sql;

SET NAMES utf8mb4;
SET time_zone = '+00:00';

START TRANSACTION;

CREATE TABLE IF NOT EXISTS empresas (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    razon_social VARCHAR(160) NOT NULL,
    nombre_comercial VARCHAR(160) DEFAULT NULL,
    ruc CHAR(11) NOT NULL,
    telefono VARCHAR(30) DEFAULT NULL,
    correo VARCHAR(120) DEFAULT NULL,
    direccion VARCHAR(200) DEFAULT NULL,
    estado VARCHAR(30) NOT NULL DEFAULT 'activo',
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_empresas_ruc (ruc),
    KEY idx_empresas_estado (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS clientes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    empresa_id BIGINT UNSIGNED NOT NULL,
    tipo_documento VARCHAR(20) NOT NULL,
    numero_documento VARCHAR(20) NOT NULL,
    razon_social VARCHAR(160) NOT NULL,
    nombre_comercial VARCHAR(160) DEFAULT NULL,
    direccion VARCHAR(200) DEFAULT NULL,
    telefono VARCHAR(30) DEFAULT NULL,
    correo VARCHAR(120) DEFAULT NULL,
    contacto_pagos VARCHAR(120) DEFAULT NULL,
    estado VARCHAR(30) NOT NULL DEFAULT 'activo',
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_clientes_empresa_documento (empresa_id, numero_documento),
    KEY idx_clientes_estado (estado),
    CONSTRAINT fk_clientes_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vehiculos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    empresa_id BIGINT UNSIGNED NOT NULL,
    cliente_id BIGINT UNSIGNED NOT NULL,
    placa VARCHAR(15) NOT NULL,
    marca VARCHAR(80) NOT NULL,
    modelo VARCHAR(80) NOT NULL,
    anio SMALLINT UNSIGNED DEFAULT NULL,
    color VARCHAR(40) DEFAULT NULL,
    vin VARCHAR(40) DEFAULT NULL,
    motor VARCHAR(40) DEFAULT NULL,
    estado_servicio VARCHAR(30) NOT NULL DEFAULT 'activo',
    tiene_videovigilancia TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uk_vehiculos_empresa_placa (empresa_id, placa),
    UNIQUE KEY uk_vehiculos_vin (vin),
    KEY idx_vehiculos_cliente (cliente_id),
    KEY idx_vehiculos_estado_servicio (estado_servicio),
    CONSTRAINT fk_vehiculos_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id),
    CONSTRAINT fk_vehiculos_cliente FOREIGN KEY (cliente_id) REFERENCES clientes (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS gps_instalaciones (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    empresa_id BIGINT UNSIGNED NOT NULL,
    vehiculo_id BIGINT UNSIGNED NOT NULL,
    imei VARCHAR(30) NOT NULL,
    sim VARCHAR(30) DEFAULT NULL,
    operador VARCHAR(30) DEFAULT NULL,
    tecnologia VARCHAR(20) DEFAULT NULL,
    fecha_instalacion DATE DEFAULT NULL,
    tipo_vigencia VARCHAR(20) NOT NULL DEFAULT 'personalizado',
    periodo_meses SMALLINT UNSIGNED DEFAULT NULL,
    fecha_vencimiento DATE NOT NULL,
    precio_instalacion DECIMAL(10,2) DEFAULT NULL,
    precio_renovacion DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    monto_mensual DECIMAL(10,2) DEFAULT NULL,
    monto_anual DECIMAL(10,2) DEFAULT NULL,
    descuento DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    cortesia DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    tipo_contrato VARCHAR(30) NOT NULL DEFAULT 'servicio_gps',
    observaciones_comerciales TEXT DEFAULT NULL,
    es_activa TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_gps_instalaciones_vehiculo (vehiculo_id),
    UNIQUE KEY uk_gps_instalaciones_imei (imei),
    KEY idx_gps_instalaciones_vencimiento (fecha_vencimiento),
    CONSTRAINT fk_gps_instalaciones_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id),
    CONSTRAINT fk_gps_instalaciones_vehiculo FOREIGN KEY (vehiculo_id) REFERENCES vehiculos (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS videovigilancias (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    empresa_id BIGINT UNSIGNED NOT NULL,
    vehiculo_id BIGINT UNSIGNED NOT NULL,
    modelo_mdvr VARCHAR(60) DEFAULT NULL,
    cantidad_camaras TINYINT UNSIGNED DEFAULT NULL,
    tipo_almacenamiento VARCHAR(30) DEFAULT NULL,
    capacidad_almacenamiento INT UNSIGNED DEFAULT NULL,
    sim_video VARCHAR(30) DEFAULT NULL,
    operador_video VARCHAR(30) DEFAULT NULL,
    costo_adicional_mensual DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_videovigilancias_vehiculo (vehiculo_id),
    CONSTRAINT fk_videovigilancias_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id),
    CONSTRAINT fk_videovigilancias_vehiculo FOREIGN KEY (vehiculo_id) REFERENCES vehiculos (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pagos (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    empresa_id BIGINT UNSIGNED NOT NULL,
    vehiculo_id BIGINT UNSIGNED NOT NULL,
    cliente_id BIGINT UNSIGNED NOT NULL,
    tipo_pago VARCHAR(30) NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    banco VARCHAR(80) NOT NULL,
    metodo_pago VARCHAR(80) NOT NULL,
    numero_operacion VARCHAR(120) DEFAULT NULL,
    mes_cobertura DATE DEFAULT NULL,
    observacion VARCHAR(500) DEFAULT NULL,
    fecha_pago DATE NOT NULL,
    estado_registro VARCHAR(20) NOT NULL DEFAULT 'registrado',
    user_id BIGINT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_pagos_vehiculo (vehiculo_id),
    KEY idx_pagos_cliente (cliente_id),
    KEY idx_pagos_fecha_pago (fecha_pago),
    KEY idx_pagos_mes_cobertura (mes_cobertura),
    CONSTRAINT fk_pagos_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id),
    CONSTRAINT fk_pagos_vehiculo FOREIGN KEY (vehiculo_id) REFERENCES vehiculos (id),
    CONSTRAINT fk_pagos_cliente FOREIGN KEY (cliente_id) REFERENCES clientes (id),
    CONSTRAINT fk_pagos_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS renovaciones (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    empresa_id BIGINT UNSIGNED NOT NULL,
    vehiculo_id BIGINT UNSIGNED NOT NULL,
    pago_id BIGINT UNSIGNED DEFAULT NULL,
    fecha_anterior DATE NOT NULL,
    fecha_nueva DATE NOT NULL,
    periodo_meses SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    monto_base DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    monto_videovigilancia DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    descuento DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    cortesia DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    monto_final DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    observacion VARCHAR(500) DEFAULT NULL,
    user_id BIGINT UNSIGNED DEFAULT NULL,
    ip_registro VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_renovaciones_vehiculo (vehiculo_id),
    KEY idx_renovaciones_fecha_nueva (fecha_nueva),
    CONSTRAINT fk_renovaciones_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id),
    CONSTRAINT fk_renovaciones_vehiculo FOREIGN KEY (vehiculo_id) REFERENCES vehiculos (id),
    CONSTRAINT fk_renovaciones_pago FOREIGN KEY (pago_id) REFERENCES pagos (id),
    CONSTRAINT fk_renovaciones_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS incidencias (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    empresa_id BIGINT UNSIGNED NOT NULL,
    vehiculo_id BIGINT UNSIGNED NOT NULL,
    descripcion VARCHAR(255) NOT NULL,
    tecnico_responsable VARCHAR(120) DEFAULT NULL,
    fecha_reporte DATE NOT NULL,
    estado VARCHAR(30) NOT NULL DEFAULT 'pendiente',
    fecha_cierre DATE DEFAULT NULL,
    observacion VARCHAR(500) DEFAULT NULL,
    user_id BIGINT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_incidencias_vehiculo (vehiculo_id),
    KEY idx_incidencias_estado (estado),
    CONSTRAINT fk_incidencias_empresa FOREIGN KEY (empresa_id) REFERENCES empresas (id),
    CONSTRAINT fk_incidencias_vehiculo FOREIGN KEY (vehiculo_id) REFERENCES vehiculos (id),
    CONSTRAINT fk_incidencias_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO empresas (
    id,
    razon_social,
    nombre_comercial,
    ruc,
    telefono,
    correo,
    direccion,
    estado,
    created_at,
    updated_at
) VALUES
    (
        1,
        'GPS SOLUTIONS S.A.C.',
        'GPS Solutions ERP',
        '20609999991',
        '+51 900 000 000',
        'operaciones@gpssolutions.pe',
        'Lima, Peru',
        'activo',
        '2026-05-31 00:00:00',
        '2026-05-31 00:00:00'
    )
ON DUPLICATE KEY UPDATE
    razon_social = VALUES(razon_social),
    nombre_comercial = VALUES(nombre_comercial),
    telefono = VALUES(telefono),
    correo = VALUES(correo),
    direccion = VALUES(direccion),
    estado = VALUES(estado),
    updated_at = VALUES(updated_at);

INSERT INTO clientes (
    id,
    empresa_id,
    tipo_documento,
    numero_documento,
    razon_social,
    nombre_comercial,
    direccion,
    telefono,
    correo,
    contacto_pagos,
    estado,
    created_at,
    updated_at
) VALUES
    (1, 1, 'RUC', '20601234567', 'TRANSPORTES XYZ SAC', NULL, 'Av. Principal 123, Lima', '+51 987 654 321', 'cliente_xyz@corp.pe', 'Juan Perez', 'activo', '2023-01-15 00:00:00', '2026-05-31 00:00:00'),
    (2, 1, 'RUC', '20459871234', 'LOGISTICA CENTRAL E.I.R.L.', NULL, 'Calle Los Andes 456, Arequipa', '+51 912 345 678', 'contacto@logistica.com', 'Maria Lopez', 'moroso', '2023-03-20 00:00:00', '2026-05-31 00:00:00'),
    (3, 1, 'DNI', '10456789', 'JUAN MANUEL PEREZ', NULL, 'Av. Los Pinos 789, Trujillo', '+51 955 888 222', 'juan.perez@email.com', 'Juan Perez', 'inactivo', '2024-01-10 00:00:00', '2026-05-31 00:00:00'),
    (4, 1, 'RUC', '20104050607', 'GRUPO FERREYROS', NULL, 'Calle Comercio 100, Piura', '+51 900 100 200', 'contacto@grupoferreyros.com', 'Carlos Ferreyros', 'activo', '2022-06-01 00:00:00', '2026-05-31 00:00:00'),
    (5, 1, 'RUC', '20888777666', 'AGRO MERCURIO', NULL, 'Carretera Panamericana Km 50, Ica', '+51 933 444 555', 'admin@agromercurio.com', 'Ana Mercurio', 'suspendido', '2023-08-15 00:00:00', '2026-05-31 00:00:00')
ON DUPLICATE KEY UPDATE
    razon_social = VALUES(razon_social),
    direccion = VALUES(direccion),
    telefono = VALUES(telefono),
    correo = VALUES(correo),
    contacto_pagos = VALUES(contacto_pagos),
    estado = VALUES(estado),
    updated_at = VALUES(updated_at);

INSERT INTO vehiculos (
    id,
    empresa_id,
    cliente_id,
    placa,
    marca,
    modelo,
    anio,
    color,
    vin,
    motor,
    estado_servicio,
    tiene_videovigilancia,
    created_at,
    updated_at
) VALUES
    (1, 1, 1, 'ABC-123', 'Toyota', 'Hilux', 2022, 'Blanco', 'JTEBU3FJX0K123456', '2KD-1234567', 'activo', 1, '2026-05-31 00:00:00', '2026-05-31 00:00:00'),
    (2, 1, 1, 'XYZ-987', 'Mercedes', 'Actros', 2023, 'Negro', 'WDB1234567890ABCD', 'OM471-123456', 'por_vencer', 0, '2026-05-31 00:00:00', '2026-05-31 00:00:00'),
    (3, 1, 2, 'FUS-456', 'Mitsubishi', 'Fuso Canter', 2021, 'Azul', 'JMB1234567890EFGH', '4M50-123456', 'vencido', 0, '2026-05-31 00:00:00', '2026-05-31 00:00:00'),
    (4, 1, 4, 'GRU-789', 'Volvo', 'FH500', 2023, 'Rojo', 'YV2ASG0A123456789', 'D13K-123456', 'activo', 1, '2026-05-31 00:00:00', '2026-05-31 00:00:00')
ON DUPLICATE KEY UPDATE
    cliente_id = VALUES(cliente_id),
    marca = VALUES(marca),
    modelo = VALUES(modelo),
    anio = VALUES(anio),
    color = VALUES(color),
    vin = VALUES(vin),
    motor = VALUES(motor),
    estado_servicio = VALUES(estado_servicio),
    tiene_videovigilancia = VALUES(tiene_videovigilancia),
    updated_at = VALUES(updated_at);

INSERT INTO gps_instalaciones (
    id,
    empresa_id,
    vehiculo_id,
    imei,
    sim,
    operador,
    tecnologia,
    fecha_instalacion,
    tipo_vigencia,
    periodo_meses,
    fecha_vencimiento,
    precio_renovacion,
    tipo_contrato,
    observaciones_comerciales,
    es_activa,
    created_at,
    updated_at
) VALUES
    (1, 1, 1, '862736042736024', '8943021000001234567', 'CLARO', '4G', '2023-03-15', 'personalizado', NULL, '2027-05-15', 280.00, 'servicio_gps', NULL, 1, '2026-05-31 00:00:00', '2026-05-31 00:00:00'),
    (2, 1, 2, '862736042736025', '8943021000001234568', 'MOVISTAR', '4G', '2024-01-10', 'personalizado', NULL, '2027-01-10', 350.00, 'servicio_gps', NULL, 1, '2026-05-31 00:00:00', '2026-05-31 00:00:00'),
    (3, 1, 3, '862736042736026', '8943021000001234569', 'BITEL', '2G', '2021-06-20', 'personalizado', NULL, '2024-06-20', 250.00, 'servicio_gps', NULL, 1, '2026-05-31 00:00:00', '2026-05-31 00:00:00'),
    (4, 1, 4, '862736042736027', '8943021000001234570', 'CLARO', '4G', '2023-12-01', 'personalizado', NULL, '2027-12-01', 400.00, 'servicio_gps', NULL, 1, '2026-05-31 00:00:00', '2026-05-31 00:00:00')
ON DUPLICATE KEY UPDATE
    sim = VALUES(sim),
    operador = VALUES(operador),
    tecnologia = VALUES(tecnologia),
    fecha_instalacion = VALUES(fecha_instalacion),
    fecha_vencimiento = VALUES(fecha_vencimiento),
    precio_renovacion = VALUES(precio_renovacion),
    updated_at = VALUES(updated_at);

INSERT INTO videovigilancias (
    id,
    empresa_id,
    vehiculo_id,
    modelo_mdvr,
    cantidad_camaras,
    tipo_almacenamiento,
    capacidad_almacenamiento,
    sim_video,
    operador_video,
    costo_adicional_mensual,
    created_at,
    updated_at
) VALUES
    (1, 1, 1, 'MDVR-4G-PRO', 4, 'SSD', 512, '8943021000007654321', 'CLARO', 45.00, '2026-05-31 00:00:00', '2026-05-31 00:00:00'),
    (2, 1, 4, 'MDVR-4G-ADV', 6, 'SSD', 1024, '8943021000007654322', 'CLARO', 60.00, '2026-05-31 00:00:00', '2026-05-31 00:00:00')
ON DUPLICATE KEY UPDATE
    modelo_mdvr = VALUES(modelo_mdvr),
    cantidad_camaras = VALUES(cantidad_camaras),
    tipo_almacenamiento = VALUES(tipo_almacenamiento),
    capacidad_almacenamiento = VALUES(capacidad_almacenamiento),
    sim_video = VALUES(sim_video),
    operador_video = VALUES(operador_video),
    costo_adicional_mensual = VALUES(costo_adicional_mensual),
    updated_at = VALUES(updated_at);

INSERT INTO pagos (
    id,
    empresa_id,
    vehiculo_id,
    cliente_id,
    tipo_pago,
    monto,
    banco,
    metodo_pago,
    numero_operacion,
    mes_cobertura,
    observacion,
    fecha_pago,
    estado_registro,
    user_id,
    created_at,
    updated_at
) VALUES
    (101, 1, 1, 1, 'renovacion', 280.00, 'BCP', 'Transferencia', NULL, '2026-05-01', NULL, '2026-05-10', 'registrado', NULL, '2026-05-10 00:00:00', '2026-05-10 00:00:00')
ON DUPLICATE KEY UPDATE
    monto = VALUES(monto),
    banco = VALUES(banco),
    metodo_pago = VALUES(metodo_pago),
    numero_operacion = VALUES(numero_operacion),
    mes_cobertura = VALUES(mes_cobertura),
    observacion = VALUES(observacion),
    fecha_pago = VALUES(fecha_pago),
    estado_registro = VALUES(estado_registro),
    updated_at = VALUES(updated_at);

INSERT INTO incidencias (
    id,
    empresa_id,
    vehiculo_id,
    descripcion,
    tecnico_responsable,
    fecha_reporte,
    estado,
    fecha_cierre,
    observacion,
    user_id,
    created_at,
    updated_at
) VALUES
    (201, 1, 1, 'Desconexion GPS intermitente', 'Juan Tecnico', '2026-05-20', 'pendiente', NULL, NULL, NULL, '2026-05-20 00:00:00', '2026-05-20 00:00:00'),
    (202, 1, 3, 'Mantenimiento preventivo de GPS', 'Maria Tecnica', '2026-05-15', 'solucionado', '2026-05-15', NULL, NULL, '2026-05-15 00:00:00', '2026-05-15 00:00:00')
ON DUPLICATE KEY UPDATE
    descripcion = VALUES(descripcion),
    tecnico_responsable = VALUES(tecnico_responsable),
    fecha_reporte = VALUES(fecha_reporte),
    estado = VALUES(estado),
    fecha_cierre = VALUES(fecha_cierre),
    observacion = VALUES(observacion),
    updated_at = VALUES(updated_at);

ALTER TABLE empresas AUTO_INCREMENT = 10;
ALTER TABLE clientes AUTO_INCREMENT = 10;
ALTER TABLE vehiculos AUTO_INCREMENT = 10;
ALTER TABLE gps_instalaciones AUTO_INCREMENT = 10;
ALTER TABLE videovigilancias AUTO_INCREMENT = 10;
ALTER TABLE pagos AUTO_INCREMENT = 1000;
ALTER TABLE renovaciones AUTO_INCREMENT = 1000;
ALTER TABLE incidencias AUTO_INCREMENT = 1000;

COMMIT;