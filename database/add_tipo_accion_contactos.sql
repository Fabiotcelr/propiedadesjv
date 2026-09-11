-- Distingue notificaciones Llamar vs Hablar en el tablero (tabla contactos).
ALTER TABLE contactos
    ADD COLUMN tipo_accion VARCHAR(20) NOT NULL DEFAULT 'contactar' AFTER origen;
