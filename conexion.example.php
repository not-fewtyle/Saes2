<?php
/**
 * PLANTILLA DE CONFIGURACIÓN DE CONEXIÓN A BASE DE DATOS
 * 
 * Instrucciones:
 * 1. Copia este archivo como "conexion.php"
 * 2. Modifica los valores con tus credenciales reales
 * 3. El archivo conexion.php está en .gitignore y NO se subirá al repositorio
 */

// Configuración de la base de datos
$servername = "localhost";           // Dirección del servidor MySQL (ej: localhost, 10.0.2.5)
$username = "tu_usuario";            // Usuario de MySQL
$password = "tu_contraseña";         // Contraseña de MySQL
$dbname = "saes_db";                 // Nombre de la base de datos

// Crear conexión
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    die("Error de Conexión a la DB: " . $conn->connect_error);
}

// Configurar charset a UTF-8
$conn->set_charset("utf8mb4");
?>
