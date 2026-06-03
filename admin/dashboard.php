<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head><title>Dashboard - Inmobiliaria JV</title></head>
<body>
    <h1>Panel de administración</h1>
    <p>Bienvenido al panel de Inmobiliaria JV</p>
    <a href="logout.php">Cerrar sesión</a>
</body>
</html>