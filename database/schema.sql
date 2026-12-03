-- Esquema completo de EcoReto para una base SQLite nueva.

-- Mantener sincronizado con las migraciones numeradas.

PRAGMA foreign_keys = ON;

-- 001_identidad.sql
PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

CREATE TABLE IF NOT EXISTS grupos (
    id INTEGER PRIMARY KEY,
    nombre TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS participantes (
    id INTEGER PRIMARY KEY,
    usuario TEXT NOT NULL COLLATE NOCASE UNIQUE,
    nombre_visible TEXT NOT NULL,
    grupo_id INTEGER REFERENCES grupos(id),
    rol TEXT NOT NULL DEFAULT 'participante'
        CHECK (rol IN ('participante', 'moderador')),
    password_hash TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS retos (
    id INTEGER PRIMARY KEY,
    titulo TEXT NOT NULL,
    descripcion TEXT NOT NULL,
    categoria TEXT NOT NULL,
    fecha_inicio TEXT NOT NULL,
    fecha_fin TEXT NOT NULL,
    puntos INTEGER NOT NULL CHECK (puntos > 0),
    evidencia TEXT NOT NULL,
    activo INTEGER NOT NULL DEFAULT 1 CHECK (activo IN (0, 1))
);

COMMIT;

-- 002_participaciones.sql
-- HU-02: Registro de participaciones

CREATE TABLE IF NOT EXISTS participaciones (
    id INTEGER PRIMARY KEY,

    -- Reto al que pertenece la participación
    reto_id INTEGER NOT NULL,

    -- Usuario que registra la participación
    participante_id INTEGER NOT NULL,

    -- Descripción de la evidencia presentada
    evidencia_textual TEXT NOT NULL
        CHECK (
            length(trim(evidencia_textual))
            BETWEEN 10 AND 1000
        ),

    -- Estado inicial de la participación
    estado TEXT NOT NULL DEFAULT 'pendiente'
        CHECK (
            estado IN (
                'pendiente',
                'aprobada',
                'rechazada'
            )
        ),

    -- Fecha y hora del registro
    creada_en TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    -- Relaciones con las tablas existentes
    FOREIGN KEY (reto_id) REFERENCES retos(id),
    FOREIGN KEY (participante_id)
        REFERENCES participantes(id),

    -- Un usuario solo puede participar una vez
    -- en cada reto
    UNIQUE (reto_id, participante_id)
);

-- Índice para consultar participaciones por usuario
CREATE INDEX IF NOT EXISTS
    idx_participaciones_participante_fecha
ON participaciones (participante_id, creada_en);

-- 003_moderacion.sql
CREATE TABLE IF NOT EXISTS validaciones (
    id INTEGER PRIMARY KEY,
    participacion_id INTEGER NOT NULL UNIQUE REFERENCES participaciones(id),
    moderador_id INTEGER NOT NULL REFERENCES participantes(id),
    decision TEXT NOT NULL CHECK (decision IN ('aprobada', 'rechazada')),
    motivo TEXT NOT NULL DEFAULT '',
    validada_en TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS puntos (
    id INTEGER PRIMARY KEY,
    participacion_id INTEGER NOT NULL UNIQUE REFERENCES participaciones(id),
    participante_id INTEGER NOT NULL REFERENCES participantes(id),
    valor INTEGER NOT NULL CHECK (valor > 0),
    otorgados_en TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- 004_administracion.sql
-- HU-04: Administración de retos
-- Marca de inicialización para no volver a sembrar retos
-- después de que un moderador los elimine.

CREATE TABLE IF NOT EXISTS ajustes (
    clave TEXT PRIMARY KEY,
    valor TEXT NOT NULL
);

-- Acelera el catálogo y la administración por estado.
CREATE INDEX IF NOT EXISTS idx_retos_activo
ON retos (activo, id);

-- 005_seguridad_cuentas.sql
CREATE TABLE IF NOT EXISTS credenciales_cuenta (
    participante_id INTEGER PRIMARY KEY
        REFERENCES participantes(id) ON DELETE CASCADE,
    debe_cambiar_clave INTEGER NOT NULL DEFAULT 0
        CHECK (debe_cambiar_clave IN (0, 1))
);
