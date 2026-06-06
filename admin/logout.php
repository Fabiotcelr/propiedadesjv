<?php
require_once __DIR__ . '/includes/bootstrap.php';
adminCerrarSesion();
header('Location: login.php');
exit;
