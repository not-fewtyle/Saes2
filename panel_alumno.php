<?php
session_start();

// --- CONFIGURACIÓN DE CONEXIÓN A LA BASE DE DATOS ---
$servername = "10.0.2.5";      // IP PRIVADA de tu VM-MySQL-DB
$username = "saes_app_user";   // Usuario de la aplicación
$password = "123456.Hpc";         // Contraseña de la aplicación
$dbname = "saes_db";

// 1. AUTORIZACIÓN: Verifica que la sesión exista y que el rol sea 'alumno'
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'alumno') {
    header("Location: index.php");
    exit();
}

$usuario_actual = $_SESSION['usuario'];

// 2. LÓGICA ROBUSTA PARA OBTENER EL ID DE USUARIO (Manejando claves antiguas 'id')
$id_usuario = null;
if (isset($usuario_actual['id_usuario'])) {
    $id_usuario = $usuario_actual['id_usuario'];
} elseif (isset($usuario_actual['id'])) {
    // Si la sesión aún usa la clave antigua ('id')
    $id_usuario = $usuario_actual['id']; 
}

// 3. CONEXIÓN A LA BASE DE DATOS (Con manejo de errores explícito)
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Error de Conexión a la DB: " . $conn->connect_error . ". Revise credenciales y la extensión mysqli.");
}

// 4. VERIFICACIÓN CRÍTICA DEL ID
if (empty($id_usuario) || !is_numeric($id_usuario)) {
    // Si el ID es nulo o inválido, muere con un mensaje claro
    die("Error Crítico de Sesión: No se pudo obtener un ID de usuario válido de la sesión. ID: " . $id_usuario);
}

// 5. CONSULTA SQL
$sql_kardex = "
    SELECT 
        m.nombre_materia, 
        k.parcial_1, 
        k.parcial_2, 
        k.parcial_3, 
        k.final
    FROM kardex k
    JOIN materias m ON k.id_materia = m.id_materia
    WHERE k.id_usuario = $id_usuario
";

$result_kardex = $conn->query($sql_kardex);

// 6. MANEJO DE ERROR DE CONSULTA SQL
if (!$result_kardex) {
    die("Error en la consulta SQL: " . $conn->error . 
        "<br>Verifique si la columna 'final' en 'kardex' o 'id_usuario' en 'kardex' existen.");
}


// --- 7. RENDERIZADO DEL HTML ---
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel de Alumno</title>
    <style>
        /* Estilos omitidos por brevedad */
    </style>
</head>
<body>
    <div class="container">
        <h1>Bienvenido, Alumno: <?php echo htmlspecialchars($usuario_actual['nombre']); ?></h1>
        <p>Boleta: <?php echo htmlspecialchars($usuario_actual['identificador']); ?></p>
        <p>Rol: **ALUMNO**</p>
        
        <h2>Tus Calificaciones (Kardex)</h2>
        
        <?php if ($result_kardex->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Materia</th>
                        <th>P1</th>
                        <th>P2</th>
                        <th>P3</th>
                        <th>Final</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result_kardex->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['nombre_materia']); ?></td>
                        <td><?php echo htmlspecialchars($row['parcial_1']); ?></td>
                        <td><?php echo htmlspecialchars($row['parcial_2']); ?></td>
                        <td><?php echo htmlspecialchars($row['parcial_3']); ?></td>
                        <td>**<?php echo number_format($row['final'], 2); ?>**</td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Aún no tienes materias asignadas o el ID de usuario es incorrecto.</p>
        <?php endif; ?>

        <a href="logout.php" class="logout">Cerrar Sesión</a>
    </div>
</body>
</html>

<?php
// 8. Cerrar la conexión
$conn->close();
?>
