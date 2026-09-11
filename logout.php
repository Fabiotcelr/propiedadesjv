<?php
require_once __DIR__ . '/includes/web-session.php';

cerrarSesionWeb();

$next = urlRedireccionSegura($_GET['next'] ?? 'index.php');
header('Location: ' . $next);
exit;
