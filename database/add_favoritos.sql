-- Favoritos por usuario (dashboard / perfil).
CREATE TABLE IF NOT EXISTS favoritos (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id INT UNSIGNED NOT NULL,
    propiedad_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_favorito_usuario_propiedad (usuario_id, propiedad_id),
    KEY idx_favoritos_usuario (usuario_id),
    KEY idx_favoritos_propiedad (propiedad_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
