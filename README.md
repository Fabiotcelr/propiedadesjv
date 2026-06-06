# Inmobiliaria JV

## Login de administración (MySQL)

1. Copia `.env.example` a `.env` y configura `DB_HOST`, `DB_NAME`, `DB_USER` y `DB_PASS`.
2. En phpMyAdmin (o MySQL), ejecuta el script `database/schema.sql` sobre tu base de datos.
3. Crea el usuario administrador:

```bash
php scripts/crear_admin.php
```

4. Abre `http://localhost/inmobijv/inmobijv-/admin/login.php` e inicia sesión.

Credenciales por defecto del script (cámbialas después):

- Email: `admin@inmobiliariajv.com`
- Contraseña: `Admin123!`
