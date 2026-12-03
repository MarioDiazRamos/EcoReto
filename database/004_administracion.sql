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
