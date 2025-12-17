<?php
session_start();

// 1. AUTENTICACIÓN: Si no hay sesión, regresa al login (Requisito de Autenticación)
if (!isset($_SESSION['usuario'])) {
    header("Location: index.php");
    exit();
}

$usuario = $_SESSION['usuario'];
$rol = $usuario['rol'];

// 2. AUTORIZACIÓN: Redirige según el Rol (Requisito de Autorización)
switch ($rol) {
    case 'alumno':
        header("Location: panel_alumno.php");
        break;
    case 'gestion':
        header("Location: panel_gestion.php");
        break;
    case 'directivo':
        header("Location: panel_directivo.php");
        break;
    default:
        // Si el rol no es válido, destruye la sesión y redirige al login
        session_destroy();
        header("Location: index.php");
        break;
}

exit();
?>
