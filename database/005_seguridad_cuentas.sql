CREATE TABLE IF NOT EXISTS credenciales_cuenta (
    participante_id INTEGER PRIMARY KEY
        REFERENCES participantes(id) ON DELETE CASCADE,
    debe_cambiar_clave INTEGER NOT NULL DEFAULT 0
        CHECK (debe_cambiar_clave IN (0, 1))
);
