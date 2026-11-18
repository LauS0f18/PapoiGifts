-- =====================================================================
-- Esquema de la plataforma de intercambios (PostgreSQL)
-- =====================================================================

CREATE TABLE usuarios (
    id_usuario    INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nombre        VARCHAR(100) NOT NULL,
    correo        VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL
);

CREATE TABLE password_resets (
    id_reset   INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_usuario INT NOT NULL,
    token_hash VARCHAR(64) NOT NULL UNIQUE,
    expira     TIMESTAMPTZ NOT NULL,
    usado      BOOLEAN NOT NULL DEFAULT FALSE,
    CONSTRAINT fk_resets_usuarios FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
);

CREATE TABLE grupos (
    id_grupo     INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_usuario   INT NOT NULL,
    nombre_grupo VARCHAR(100) NOT NULL,
    CONSTRAINT fk_grupos_usuarios FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario),
    CONSTRAINT uq_grupos_usuario_nombre UNIQUE (id_usuario, nombre_grupo)
);

CREATE TABLE participantes (
    id_participante     INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_grupo            INT NOT NULL,
    nombre              VARCHAR(100) NOT NULL,
    correo              VARCHAR(150) NOT NULL,
    correo_confirmado   BOOLEAN NOT NULL DEFAULT FALSE,
    activo              BOOLEAN NOT NULL DEFAULT TRUE,
    token_confirmacion  VARCHAR(64) UNIQUE,
    token_expira        TIMESTAMPTZ,
    CONSTRAINT fk_participantes_grupos FOREIGN KEY (id_grupo) REFERENCES grupos(id_grupo),
    CONSTRAINT uq_participantes_grupo_nombre UNIQUE (id_grupo, nombre),
    CONSTRAINT uq_participantes_grupo_correo UNIQUE (id_grupo, correo)
);

CREATE TABLE intercambios (
    id_intercambio        INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_grupo              INT NOT NULL,
    no_intercambio        INT NOT NULL,
    fecha_evento          TIMESTAMPTZ NOT NULL,
    regla_k               INT NULL,
    tematica              VARCHAR(50) NULL,
    mensaje_personalizado TEXT NULL,
    direccion_texto       VARCHAR(255) NULL,
    url_ubicacion         VARCHAR(500) NULL,
    imagen_tarjeta        VARCHAR(255) NULL,
    estado                VARCHAR(20) NOT NULL,
    CONSTRAINT fk_intercambios_grupos FOREIGN KEY (id_grupo) REFERENCES grupos(id_grupo),
    CONSTRAINT uq_intercambios_grupo_no UNIQUE (id_grupo, no_intercambio),
    CONSTRAINT ck_intercambios_estado CHECK (estado IN ('activo', 'finalizado'))
);

CREATE TABLE asistencia (
    id_asistencia   INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_intercambio  INT NOT NULL,
    id_participante INT NOT NULL,
    asiste          BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT fk_asistencia_intercambios FOREIGN KEY (id_intercambio) REFERENCES intercambios(id_intercambio),
    CONSTRAINT fk_asistencia_participantes FOREIGN KEY (id_participante) REFERENCES participantes(id_participante),
    CONSTRAINT uq_asistencia UNIQUE (id_intercambio, id_participante)
);

CREATE TABLE historial (
    id_historial   INT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    id_intercambio INT NOT NULL,
    id_emisor      INT NOT NULL,
    id_receptor    INT NOT NULL,
    correo_enviado BOOLEAN NOT NULL DEFAULT FALSE,
    CONSTRAINT fk_historial_intercambios FOREIGN KEY (id_intercambio) REFERENCES intercambios(id_intercambio),
    CONSTRAINT fk_historial_emisor FOREIGN KEY (id_emisor) REFERENCES participantes(id_participante),
    CONSTRAINT fk_historial_receptor FOREIGN KEY (id_receptor) REFERENCES participantes(id_participante),
    CONSTRAINT uq_historial_emisor UNIQUE (id_intercambio, id_emisor),
    CONSTRAINT uq_historial_receptor UNIQUE (id_intercambio, id_receptor),
    CONSTRAINT ck_historial_noautoregalo CHECK (id_emisor <> id_receptor)
);

-- Índices
CREATE INDEX idx_asistencia_participante ON asistencia(id_participante);
CREATE INDEX idx_historial_emisor_receptor ON historial(id_emisor, id_receptor);
CREATE INDEX idx_historial_receptor ON historial(id_receptor);

-- =====================================================================
-- SOLO SUPABASE: seguridad (RLS). En localhost no hace falta.
-- =====================================================================
-- ALTER TABLE usuarios        ENABLE ROW LEVEL SECURITY;
-- ALTER TABLE password_resets ENABLE ROW LEVEL SECURITY;
-- ALTER TABLE grupos          ENABLE ROW LEVEL SECURITY;
-- ALTER TABLE participantes   ENABLE ROW LEVEL SECURITY;
-- ALTER TABLE intercambios    ENABLE ROW LEVEL SECURITY;
-- ALTER TABLE asistencia      ENABLE ROW LEVEL SECURITY;
-- ALTER TABLE historial       ENABLE ROW LEVEL SECURITY;
