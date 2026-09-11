-- Permite el rol de usuario público (sin panel).
ALTER TABLE usuarios
    MODIFY rol VARCHAR(20) NOT NULL DEFAULT 'usuario';
