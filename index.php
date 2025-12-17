<?php
ob_start();
session_start();

// --- CONFIGURACIÓN DE CONEXIÓN A LA BASE DE DATOS ---
$servername = "10.0.2.5";      // IP PRIVADA de tu VM-MySQL-DB
$username = "saes_app_user";   // Usuario de la aplicación
$password = "123456.Hpc";         // Contraseña de la aplicación
$dbname = "saes_db";

// Si la sesión ya está iniciada, redirige al panel de control
if (isset($_SESSION['usuario'])) {
    header("Location: panel.php");
    exit();
}

$error_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Conexión a la base de datos
    $conn = new mysqli($servername, $username, $password, $dbname);

    if ($conn->connect_error) {
        // En un entorno real, solo mostraríamos un mensaje genérico.
        // Aquí mostramos el error para debug.
        die("Error de Conexión a la DB: " . $conn->connect_error);
    }

    $identificador = $conn->real_escape_string($_POST['identificador']);
    $password = $_POST['password'];

    // 1. Consulta SQL CORREGIDA: Incluye 'id_usuario' y todas las columnas necesarias.
    $sql = "SELECT id_usuario, identificador, password, nombre, rol, foto_perfil, cargo, correo, edad 
            FROM usuarios 
            WHERE identificador = '$identificador'";

    $result = $conn->query($sql);
    
    if (!$result) {
        $error_message = "Error en la consulta de usuario: " . $conn->error;
    } elseif ($result->num_rows == 1) {
        // Usuario encontrado, verificar contraseña
        $usuario = $result->fetch_assoc();
        
        // 2. Verificación Segura de Contraseña
        if (password_verify($password, $usuario['password'])) {
            // Contraseña correcta, iniciar sesión
            
            // *** PUNTO CRÍTICO: El array $usuario ahora contiene 'id_usuario' ***
            $_SESSION['usuario'] = $usuario; 
            
            // Redirigir al panel
            header("Location: panel.php");
            exit();
        } else {
            $error_message = "Identificador o Contraseña incorrectos.";
        }
    } else {
        $error_message = "Identificador o Contraseña incorrectos.";
    }

    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Sistema SAES - Iniciar Sesión</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-container { background-color: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 0 10px rgba(0, 0, 0, 0.1); width: 300px; }
        h2 { text-align: center; color: #333; }
        input[type="text"], input[type="password"] { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        button { width: 100%; background-color: #5cb85c; color: white; padding: 10px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; }
        button:hover { background-color: #4cae4c; }
        .error { color: #d9534f; text-align: center; margin-bottom: 15px; }
    </style>
</head>
<body>

<div class="login-container">
    <h2>Inicio de Sesión SAES</h2>
    
    <?php if ($error_message): ?>
        <p class="error"><?php echo htmlspecialchars($error_message); ?></p>
    <?php endif; ?>

    <form method="post" action="index.php">
        <label for="identificador">Identificador (Boleta/ID):</label>
        <input type="text" id="identificador" name="identificador" required>
        
        <label for="password">Contraseña:</label>
        <input type="password" id="password" name="password" required>
        
        <button type="submit">Entrar</button>
    </form>
</div>

</body>
</html>
