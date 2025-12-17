<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'directivo') {
    header("Location: index.php");
    exit();
}
$usuario_actual = $_SESSION['usuario'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel Directivo</title>
    <style>body { font-family: Arial, sans-serif; background-color: #222; color: #fff; text-align: center; }</style>
</head>
<body>
    <h1>Bienvenido, Director General: <?php echo htmlspecialchars($usuario_actual['nombre']); ?></h1>
    <h2>Rol: DIRECTIVO (Aquí iría la administración de usuarios de gestión)</h2>
    <a href="logout.php">Cerrar Sesión</a>
</body>
</html>
