<?php
session_start();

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
require_once 'conexion.php';

// 4. VERIFICACIÓN CRÍTICA DEL ID
if (empty($id_usuario) || !is_numeric($id_usuario)) {
    // Si el ID es nulo o inválido, muere con un mensaje claro
    die("Error Crítico de Sesión: No se pudo obtener un ID de usuario válido de la sesión. ID: " . $id_usuario);
}

// 5. CONSULTA SQL usando prepared statement
$stmt = $conn->prepare("
    SELECT 
        m.nombre_materia, 
        k.parcial_1, 
        k.parcial_2, 
        k.parcial_3, 
        k.final
    FROM kardex k
    JOIN materias m ON k.id_materia = m.id_materia
    WHERE k.id_usuario = ?
");
$stmt->bind_param("i", $id_usuario);
$stmt->execute();
$result_kardex = $stmt->get_result();

// 6. MANEJO DE ERROR DE CONSULTA SQL
if (!$result_kardex) {
    die("Error en la consulta SQL: " . $stmt->error . 
        "<br>Verifique si la columna 'final' en 'kardex' o 'id_usuario' en 'kardex' existen.");
}


// --- 7. RENDERIZADO DEL HTML ---
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Alumno - SAES</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container { 
            max-width: 1000px; 
            margin: 0 auto; 
            background-color: white; 
            padding: 30px; 
            border-radius: 10px; 
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #667eea;
        }
        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .profile-photo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #667eea;
            cursor: pointer;
        }
        .user-details h1 {
            color: #333;
            font-size: 24px;
            margin-bottom: 5px;
        }
        .user-details p {
            color: #666;
            margin: 3px 0;
        }
        .badge {
            display: inline-block;
            background: #667eea;
            color: white;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        .logout {
            background-color: #f44336;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
        }
        .logout:hover { background-color: #d32f2f; }
        
        .section {
            margin: 30px 0;
        }
        .section h2 {
            color: #333;
            margin-bottom: 20px;
            font-size: 22px;
            border-left: 4px solid #667eea;
            padding-left: 10px;
        }
        
        .boleta-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .boleta-table thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .boleta-table th, .boleta-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        .boleta-table th {
            font-weight: bold;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 1px;
        }
        .boleta-table tbody tr:hover {
            background-color: #f5f5f5;
        }
        .boleta-table td:last-child {
            font-weight: bold;
            color: #667eea;
            font-size: 16px;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #999;
        }
        .empty-state i {
            font-size: 48px;
            margin-bottom: 20px;
            display: block;
        }
        
        .upload-form {
            margin-top: 15px;
        }
        #foto-input {
            display: none;
        }
        .upload-btn {
            display: inline-block;
            background: #4CAF50;
            color: white;
            padding: 8px 16px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            margin-top: 10px;
        }
        .upload-btn:hover {
            background: #45a049;
        }
        .message {
            padding: 10px;
            margin: 10px 0;
            border-radius: 5px;
            display: none;
        }
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="user-info">
                <img src="<?php echo htmlspecialchars($usuario_actual['foto_perfil'] ?? 'https://via.placeholder.com/150'); ?>" 
                     alt="Foto de perfil" 
                     class="profile-photo" 
                     id="foto-perfil"
                     title="Click para cambiar foto">
                <div class="user-details">
                    <h1><?php echo htmlspecialchars($usuario_actual['nombre']); ?></h1>
                    <p><strong>Boleta:</strong> <?php echo htmlspecialchars($usuario_actual['identificador']); ?></p>
                    <?php if (!empty($usuario_actual['edad'])): ?>
                        <p><strong>Edad:</strong> <?php echo htmlspecialchars($usuario_actual['edad']); ?> años</p>
                    <?php endif; ?>
                    <span class="badge">ALUMNO</span>
                </div>
            </div>
            <a href="logout.php" class="logout">Cerrar Sesión</a>
        </div>

        <div id="message" class="message"></div>

        <div class="upload-form">
            <form id="foto-form" enctype="multipart/form-data">
                <input type="file" id="foto-input" name="foto_perfil" accept="image/*">
                <label for="foto-input" class="upload-btn">📷 Cambiar Foto de Perfil</label>
            </form>
        </div>

        <div class="section">
            <h2>📚 Boleta de Calificaciones</h2>
            
            <?php if ($result_kardex->num_rows > 0): ?>
                <table class="boleta-table">
                    <thead>
                        <tr>
                            <th>Materia</th>
                            <th>Parcial 1</th>
                            <th>Parcial 2</th>
                            <th>Parcial 3</th>
                            <th>Calificación Final</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $result_kardex->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['nombre_materia']); ?></td>
                            <td><?php echo $row['parcial_1'] !== null ? number_format($row['parcial_1'], 2) : 'N/A'; ?></td>
                            <td><?php echo $row['parcial_2'] !== null ? number_format($row['parcial_2'], 2) : 'N/A'; ?></td>
                            <td><?php echo $row['parcial_3'] !== null ? number_format($row['parcial_3'], 2) : 'N/A'; ?></td>
                            <td><?php echo $row['final'] !== null ? number_format($row['final'], 2) : 'N/A'; ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <span style="font-size: 48px;">📋</span>
                    <p>Aún no tienes materias asignadas.</p>
                    <p>Contacta al personal de gestión para inscribirte en materias.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Manejo de subida de foto
        document.getElementById('foto-input').addEventListener('change', function(e) {
            if (this.files.length > 0) {
                const formData = new FormData();
                formData.append('foto_perfil', this.files[0]);
                
                fetch('upload_foto.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    const messageDiv = document.getElementById('message');
                    messageDiv.textContent = data.message;
                    messageDiv.className = 'message ' + (data.success ? 'success' : 'error');
                    messageDiv.style.display = 'block';
                    
                    if (data.success) {
                        document.getElementById('foto-perfil').src = data.foto_url;
                    }
                    
                    setTimeout(() => {
                        messageDiv.style.display = 'none';
                    }, 5000);
                })
                .catch(error => {
                    const messageDiv = document.getElementById('message');
                    messageDiv.textContent = 'Error al subir la foto';
                    messageDiv.className = 'message error';
                    messageDiv.style.display = 'block';
                });
            }
        });

        // Click en la foto para abrir selector de archivos
        document.getElementById('foto-perfil').addEventListener('click', function() {
            document.getElementById('foto-input').click();
        });
    </script>
</body>
</html>

<?php
// 8. Cerrar la conexión
$stmt->close();
$conn->close();
?>
