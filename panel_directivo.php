<?php
session_start();

// Verificar autenticación y rol
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'directivo') {
    header("Location: index.php");
    exit();
}

require_once 'conexion.php';

$usuario_actual = $_SESSION['usuario'];
$mensaje = '';
$tipo_mensaje = '';
$accion = $_GET['accion'] ?? 'listar';
$id_editar = $_GET['id'] ?? null;

// Procesar formularios
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion_post = $_POST['accion'] ?? '';
    
    if ($accion_post === 'crear') {
        $identificador = $_POST['identificador'];
        $nombre = $_POST['nombre'];
        $correo = $_POST['correo'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $cargo = $_POST['cargo'] ?? '';
        
        // Manejar foto de perfil
        $foto_perfil = 'https://via.placeholder.com/150';
        if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
            $extension = pathinfo($_FILES['foto_perfil']['name'], PATHINFO_EXTENSION);
            $nuevo_nombre = 'perfil_' . time() . '_' . rand(1000, 9999) . '.' . $extension;
            $ruta_destino = __DIR__ . '/uploads/' . $nuevo_nombre;
            
            if (move_uploaded_file($_FILES['foto_perfil']['tmp_name'], $ruta_destino)) {
                $foto_perfil = 'uploads/' . $nuevo_nombre;
            }
        }
        
        $stmt = $conn->prepare("INSERT INTO usuarios (identificador, password, nombre, rol, foto_perfil, cargo, correo) 
                VALUES (?, ?, ?, 'gestion', ?, ?, ?)");
        $stmt->bind_param("ssssss", $identificador, $password, $nombre, $foto_perfil, $cargo, $correo);
        
        if ($stmt->execute()) {
            $mensaje = 'Usuario de gestión creado exitosamente';
            $tipo_mensaje = 'success';
        } else {
            $mensaje = 'Error al crear usuario: ' . $stmt->error;
            $tipo_mensaje = 'error';
        }
        $stmt->close();
        
    } elseif ($accion_post === 'editar') {
        $id_usuario = intval($_POST['id_usuario']);
        $identificador = $_POST['identificador'];
        $nombre = $_POST['nombre'];
        $correo = $_POST['correo'];
        $cargo = $_POST['cargo'] ?? '';
        
        // Manejar foto de perfil
        $foto_perfil_nuevo = null;
        if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
            $extension = pathinfo($_FILES['foto_perfil']['name'], PATHINFO_EXTENSION);
            $nuevo_nombre = 'perfil_' . time() . '_' . rand(1000, 9999) . '.' . $extension;
            $ruta_destino = __DIR__ . '/uploads/' . $nuevo_nombre;
            
            if (move_uploaded_file($_FILES['foto_perfil']['tmp_name'], $ruta_destino)) {
                $foto_perfil_nuevo = 'uploads/' . $nuevo_nombre;
            }
        }
        
        // Manejar cambio de contraseña (opcional)
        $password_nuevo = null;
        if (!empty($_POST['password'])) {
            $password_nuevo = password_hash($_POST['password'], PASSWORD_DEFAULT);
        }
        
        // Construir query dinámicamente según lo que se actualiza
        if ($foto_perfil_nuevo && $password_nuevo) {
            $stmt = $conn->prepare("UPDATE usuarios SET identificador = ?, nombre = ?, correo = ?, cargo = ?, foto_perfil = ?, password = ? WHERE id_usuario = ? AND rol = 'gestion'");
            $stmt->bind_param("ssssssi", $identificador, $nombre, $correo, $cargo, $foto_perfil_nuevo, $password_nuevo, $id_usuario);
        } elseif ($foto_perfil_nuevo) {
            $stmt = $conn->prepare("UPDATE usuarios SET identificador = ?, nombre = ?, correo = ?, cargo = ?, foto_perfil = ? WHERE id_usuario = ? AND rol = 'gestion'");
            $stmt->bind_param("sssssi", $identificador, $nombre, $correo, $cargo, $foto_perfil_nuevo, $id_usuario);
        } elseif ($password_nuevo) {
            $stmt = $conn->prepare("UPDATE usuarios SET identificador = ?, nombre = ?, correo = ?, cargo = ?, password = ? WHERE id_usuario = ? AND rol = 'gestion'");
            $stmt->bind_param("ssssi", $identificador, $nombre, $correo, $cargo, $password_nuevo, $id_usuario);
        } else {
            $stmt = $conn->prepare("UPDATE usuarios SET identificador = ?, nombre = ?, correo = ?, cargo = ? WHERE id_usuario = ? AND rol = 'gestion'");
            $stmt->bind_param("ssssi", $identificador, $nombre, $correo, $cargo, $id_usuario);
        }
        
        if ($stmt->execute()) {
            $mensaje = 'Usuario de gestión actualizado exitosamente';
            $tipo_mensaje = 'success';
            $accion = 'listar';
        } else {
            $mensaje = 'Error al actualizar usuario: ' . $stmt->error;
            $tipo_mensaje = 'error';
        }
        $stmt->close();
        
    } elseif ($accion_post === 'eliminar') {
        $id_usuario = intval($_POST['id_usuario']);
        $stmt = $conn->prepare("DELETE FROM usuarios WHERE id_usuario = ? AND rol = 'gestion'");
        $stmt->bind_param("i", $id_usuario);
        
        if ($stmt->execute()) {
            $mensaje = 'Usuario de gestión eliminado exitosamente';
            $tipo_mensaje = 'success';
        } else {
            $mensaje = 'Error al eliminar usuario: ' . $stmt->error;
            $tipo_mensaje = 'error';
        }
        $stmt->close();
    }
}

// Obtener datos para edición
$usuario_editar = null;
if ($accion === 'editar' && $id_editar) {
    $id_editar = intval($id_editar);
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE id_usuario = ? AND rol = 'gestion'");
    $stmt->bind_param("i", $id_editar);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $usuario_editar = $result->fetch_assoc();
    }
    $stmt->close();
}

// Obtener lista de usuarios gestión
$sql_gestion = "SELECT * FROM usuarios WHERE rol = 'gestion' ORDER BY nombre";
$result_gestion = $conn->query($sql_gestion);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Directivo - SAES</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container { 
            max-width: 1200px; 
            margin: 0 auto; 
            background-color: white; 
            padding: 30px; 
            border-radius: 10px; 
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 3px solid #1e3c72;
        }
        h1 { color: #1e3c72; font-size: 28px; }
        .badge { 
            background: #1e3c72; 
            color: white; 
            padding: 5px 15px; 
            border-radius: 15px; 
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
        
        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        .btn-primary { background: #1e3c72; color: white; }
        .btn-primary:hover { background: #2a5298; }
        .btn-success { background: #4CAF50; color: white; }
        .btn-success:hover { background: #45a049; }
        .btn-danger { background: #f44336; color: white; }
        .btn-danger:hover { background: #d32f2f; }
        .btn-secondary { background: #757575; color: white; }
        .btn-secondary:hover { background: #616161; }
        .btn-small { padding: 5px 10px; font-size: 12px; margin: 0 3px; }
        
        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            font-weight: bold;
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
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        thead {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        tbody tr:hover {
            background-color: #f5f5f5;
        }
        .foto-mini {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .form-container {
            background: #f9f9f9;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        .form-group input:focus {
            outline: none;
            border-color: #1e3c72;
        }
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        .modal-content {
            background-color: white;
            margin: 15% auto;
            padding: 20px;
            border-radius: 8px;
            width: 400px;
            text-align: center;
        }
        .modal-buttons {
            margin-top: 20px;
            display: flex;
            gap: 10px;
            justify-content: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div>
                <h1>Panel Directivo</h1>
                <p>Director: <?php echo htmlspecialchars($usuario_actual['nombre']); ?> <span class="badge">DIRECTIVO</span></p>
            </div>
            <a href="logout.php" class="logout">Cerrar Sesión</a>
        </div>

        <?php if ($mensaje): ?>
            <div class="message <?php echo $tipo_mensaje; ?>">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>

        <?php if ($accion === 'crear' || $accion === 'editar'): ?>
            <div class="form-container">
                <h2><?php echo $accion === 'crear' ? '➕ Crear Nuevo Usuario de Gestión' : '✏️ Editar Usuario de Gestión'; ?></h2>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="accion" value="<?php echo $accion; ?>">
                    <?php if ($accion === 'editar' && $usuario_editar): ?>
                        <input type="hidden" name="id_usuario" value="<?php echo $usuario_editar['id_usuario']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label for="identificador">Identificador / Usuario *</label>
                        <input type="text" id="identificador" name="identificador" 
                               value="<?php echo $usuario_editar['identificador'] ?? ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="nombre">Nombre Completo *</label>
                        <input type="text" id="nombre" name="nombre" 
                               value="<?php echo $usuario_editar['nombre'] ?? ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="correo">Correo Electrónico *</label>
                        <input type="email" id="correo" name="correo" 
                               value="<?php echo $usuario_editar['correo'] ?? ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="cargo">Cargo</label>
                        <input type="text" id="cargo" name="cargo" 
                               value="<?php echo $usuario_editar['cargo'] ?? ''; ?>" 
                               placeholder="Ej: Coordinador Académico">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Contraseña <?php echo $accion === 'editar' ? '(dejar en blanco para no cambiar)' : '*'; ?></label>
                        <input type="password" id="password" name="password" 
                               <?php echo $accion === 'crear' ? 'required' : ''; ?>>
                    </div>
                    
                    <div class="form-group">
                        <label for="foto_perfil">Foto de Perfil</label>
                        <input type="file" id="foto_perfil" name="foto_perfil" accept="image/*">
                        <?php if ($accion === 'editar' && $usuario_editar): ?>
                            <img src="<?php echo htmlspecialchars($usuario_editar['foto_perfil']); ?>" 
                                 alt="Foto actual" style="width: 80px; height: 80px; border-radius: 50%; margin-top: 10px;">
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-success">
                            <?php echo $accion === 'crear' ? '✓ Crear Usuario' : '✓ Guardar Cambios'; ?>
                        </button>
                        <a href="?accion=listar" class="btn btn-secondary">✕ Cancelar</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <?php if ($accion === 'listar'): ?>
            <div class="toolbar">
                <h2>👥 Usuarios de Gestión</h2>
                <a href="?accion=crear" class="btn btn-primary">➕ Nuevo Usuario</a>
            </div>

            <?php if ($result_gestion && $result_gestion->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>Identificador</th>
                            <th>Nombre</th>
                            <th>Correo</th>
                            <th>Cargo</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($usuario = $result_gestion->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <img src="<?php echo htmlspecialchars($usuario['foto_perfil']); ?>" 
                                     alt="Foto" class="foto-mini">
                            </td>
                            <td><?php echo htmlspecialchars($usuario['identificador']); ?></td>
                            <td><?php echo htmlspecialchars($usuario['nombre']); ?></td>
                            <td><?php echo htmlspecialchars($usuario['correo']); ?></td>
                            <td><?php echo htmlspecialchars($usuario['cargo'] ?? 'N/A'); ?></td>
                            <td>
                                <a href="?accion=editar&id=<?php echo $usuario['id_usuario']; ?>" 
                                   class="btn btn-primary btn-small">✏️ Editar</a>
                                <button onclick="confirmarEliminar(<?php echo $usuario['id_usuario']; ?>, '<?php echo htmlspecialchars($usuario['nombre']); ?>')" 
                                        class="btn btn-danger btn-small">🗑️ Eliminar</button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="text-align: center; padding: 40px; color: #999;">
                    No hay usuarios de gestión registrados. Crea uno usando el botón "Nuevo Usuario".
                </p>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Modal de confirmación de eliminación -->
    <div id="modalEliminar" class="modal">
        <div class="modal-content">
            <h3>⚠️ Confirmar Eliminación</h3>
            <p id="mensajeEliminar"></p>
            <form method="POST" id="formEliminar">
                <input type="hidden" name="accion" value="eliminar">
                <input type="hidden" name="id_usuario" id="idEliminar">
                <div class="modal-buttons">
                    <button type="submit" class="btn btn-danger">Sí, Eliminar</button>
                    <button type="button" onclick="cerrarModal()" class="btn btn-secondary">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function confirmarEliminar(id, nombre) {
            document.getElementById('modalEliminar').style.display = 'block';
            document.getElementById('idEliminar').value = id;
            document.getElementById('mensajeEliminar').textContent = 
                '¿Estás seguro que deseas eliminar al usuario "' + nombre + '"?';
        }
        
        function cerrarModal() {
            document.getElementById('modalEliminar').style.display = 'none';
        }
        
        window.onclick = function(event) {
            const modal = document.getElementById('modalEliminar');
            if (event.target == modal) {
                cerrarModal();
            }
        }
    </script>
</body>
</html>

<?php
$conn->close();
?>

