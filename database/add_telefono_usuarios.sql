-- Teléfono en el registro público (tabla usuarios).
ALTER TABLE usuarios
    ADD COLUMN telefono VARCHAR(30) NULL AFTER email;
