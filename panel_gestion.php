<?php
session_start();

// Verificar autenticación y rol
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['rol'] !== 'gestion') {
    header("Location: index.php");
    exit();
}

require_once 'conexion.php';

$usuario_actual = $_SESSION['usuario'];
$mensaje = '';
$tipo_mensaje = '';
$seccion = $_GET['seccion'] ?? 'alumnos';
$accion = $_GET['accion'] ?? 'listar';
$id_param = $_GET['id'] ?? null;

// ==================== PROCESAR FORMULARIOS ====================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion_post = $_POST['accion'] ?? '';
    
    // ===== ALUMNOS =====
    if ($accion_post === 'crear_alumno') {
        $identificador = $_POST['identificador'];
        $nombre = $_POST['nombre'];
        $edad = intval($_POST['edad']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        
        $foto_perfil = 'https://via.placeholder.com/150';
        if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] === UPLOAD_ERR_OK) {
            $extension = pathinfo($_FILES['foto_perfil']['name'], PATHINFO_EXTENSION);
            $nuevo_nombre = 'perfil_' . time() . '_' . rand(1000, 9999) . '.' . $extension;
            $ruta_destino = __DIR__ . '/uploads/' . $nuevo_nombre;
            
            if (move_uploaded_file($_FILES['foto_perfil']['tmp_name'], $ruta_destino)) {
                $foto_perfil = 'uploads/' . $nuevo_nombre;
            }
        }
        
        $stmt = $conn->prepare("INSERT INTO usuarios (identificador, password, nombre, rol, foto_perfil, edad) 
                VALUES (?, ?, ?, 'alumno', ?, ?)");
        $stmt->bind_param("ssssi", $identificador, $password, $nombre, $foto_perfil, $edad);
        
        if ($stmt->execute()) {
            $mensaje = 'Alumno inscrito exitosamente';
            $tipo_mensaje = 'success';
        } else {
            $mensaje = 'Error al inscribir alumno: ' . $stmt->error;
            $tipo_mensaje = 'error';
        }
        $stmt->close();
        
    } elseif ($accion_post === 'eliminar_alumno') {
        $id_usuario = intval($_POST['id_usuario']);
        // Primero eliminar registros relacionados en kardex
        $stmt = $conn->prepare("DELETE FROM kardex WHERE id_usuario = ?");
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();
        $stmt->close();
        
        // Luego eliminar el alumno
        $stmt = $conn->prepare("DELETE FROM usuarios WHERE id_usuario = ? AND rol = 'alumno'");
        $stmt->bind_param("i", $id_usuario);
        
        if ($stmt->execute()) {
            $mensaje = 'Alumno eliminado exitosamente';
            $tipo_mensaje = 'success';
        } else {
            $mensaje = 'Error al eliminar alumno: ' . $stmt->error;
            $tipo_mensaje = 'error';
        }
        $stmt->close();
    
    // ===== ASIGNAR MATERIAS =====
    } elseif ($accion_post === 'asignar_materia') {
        $id_usuario = intval($_POST['id_usuario']);
        $id_materia = intval($_POST['id_materia']);
        
        // Verificar si ya existe la asignación
        $stmt = $conn->prepare("SELECT * FROM kardex WHERE id_usuario = ? AND id_materia = ?");
        $stmt->bind_param("ii", $id_usuario, $id_materia);
        $stmt->execute();
        $check = $stmt->get_result();
        
        if ($check->num_rows > 0) {
            $mensaje = 'Esta materia ya está asignada a este alumno';
            $tipo_mensaje = 'error';
        } else {
            $stmt->close();
            $stmt = $conn->prepare("INSERT INTO kardex (id_usuario, id_materia) VALUES (?, ?)");
            $stmt->bind_param("ii", $id_usuario, $id_materia);
            
            if ($stmt->execute()) {
                $mensaje = 'Materia asignada exitosamente';
                $tipo_mensaje = 'success';
            } else {
                $mensaje = 'Error al asignar materia: ' . $stmt->error;
                $tipo_mensaje = 'error';
            }
        }
        $stmt->close();
    
    // ===== CALIFICACIONES =====
    } elseif ($accion_post === 'guardar_calificaciones') {
        $id_kardex = intval($_POST['id_kardex']);
        $parcial_1 = !empty($_POST['parcial_1']) ? floatval($_POST['parcial_1']) : null;
        $parcial_2 = !empty($_POST['parcial_2']) ? floatval($_POST['parcial_2']) : null;
        $parcial_3 = !empty($_POST['parcial_3']) ? floatval($_POST['parcial_3']) : null;
        
        $stmt = $conn->prepare("UPDATE kardex SET parcial_1 = ?, parcial_2 = ?, parcial_3 = ? WHERE id_kardex = ?");
        $stmt->bind_param("dddi", $parcial_1, $parcial_2, $parcial_3, $id_kardex);
        
        if ($stmt->execute()) {
            $mensaje = 'Calificaciones guardadas exitosamente';
            $tipo_mensaje = 'success';
        } else {
            $mensaje = 'Error al guardar calificaciones: ' . $stmt->error;
            $tipo_mensaje = 'error';
        }
        $stmt->close();
    
    // ===== MATERIAS =====
    } elseif ($accion_post === 'crear_materia') {
        $identificador = $_POST['identificador'];
        $nombre_materia = $_POST['nombre_materia'];
        
        $stmt = $conn->prepare("INSERT INTO materias (identificador, nombre_materia) VALUES (?, ?)");
        $stmt->bind_param("ss", $identificador, $nombre_materia);
        
        if ($stmt->execute()) {
            $mensaje = 'Materia creada exitosamente';
            $tipo_mensaje = 'success';
        } else {
            $mensaje = 'Error al crear materia: ' . $stmt->error;
            $tipo_mensaje = 'error';
        }
        $stmt->close();
        
    } elseif ($accion_post === 'eliminar_materia') {
        $id_materia = intval($_POST['id_materia']);
        // Primero eliminar registros relacionados en kardex
        $stmt = $conn->prepare("DELETE FROM kardex WHERE id_materia = ?");
        $stmt->bind_param("i", $id_materia);
        $stmt->execute();
        $stmt->close();
        
        // Luego eliminar la materia
        $stmt = $conn->prepare("DELETE FROM materias WHERE id_materia = ?");
        $stmt->bind_param("i", $id_materia);
        
        if ($stmt->execute()) {
            $mensaje = 'Materia eliminada exitosamente';
            $tipo_mensaje = 'success';
        } else {
            $mensaje = 'Error al eliminar materia: ' . $stmt->error;
            $tipo_mensaje = 'error';
        }
        $stmt->close();
    }
}

// ==================== CONSULTAS ====================

// Obtener alumnos
$sql_alumnos = "SELECT * FROM usuarios WHERE rol = 'alumno' ORDER BY nombre";
$result_alumnos = $conn->query($sql_alumnos);

// Obtener materias
$sql_materias = "SELECT * FROM materias ORDER BY nombre_materia";
$result_materias = $conn->query($sql_materias);

// Si estamos en modo de asignar materias o calificaciones
$alumno_seleccionado = null;
if (($accion === 'asignar' || $accion === 'calificaciones') && $id_param) {
    $id_param_safe = intval($id_param);
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE id_usuario = ? AND rol = 'alumno'");
    $stmt->bind_param("i", $id_param_safe);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $alumno_seleccionado = $result->fetch_assoc();
    }
    $stmt->close();
}

// Obtener kardex del alumno seleccionado
$result_kardex = null;
if ($alumno_seleccionado) {
    $id_alumno = $alumno_seleccionado['id_usuario'];
    $stmt = $conn->prepare("SELECT k.*, m.nombre_materia, m.identificador as materia_id 
                   FROM kardex k 
                   JOIN materias m ON k.id_materia = m.id_materia 
                   WHERE k.id_usuario = ? 
                   ORDER BY m.nombre_materia");
    $stmt->bind_param("i", $id_alumno);
    $stmt->execute();
    $result_kardex = $stmt->get_result();
    $stmt->close();
}

// Obtener materias no asignadas al alumno
$materias_no_asignadas = null;
if ($alumno_seleccionado) {
    $id_alumno = $alumno_seleccionado['id_usuario'];
    $stmt = $conn->prepare("SELECT * FROM materias 
                         WHERE id_materia NOT IN (
                             SELECT id_materia FROM kardex WHERE id_usuario = ?
                         )
                         ORDER BY nombre_materia");
    $stmt->bind_param("i", $id_alumno);
    $stmt->execute();
    $materias_no_asignadas = $stmt->get_result();
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Gestión - SAES</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container { 
            max-width: 1400px; 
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
            border-bottom: 3px solid #11998e;
        }
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .profile-photo-small {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #11998e;
        }
        h1 { color: #11998e; font-size: 28px; }
        .badge { 
            background: #11998e; 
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
        
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            border-bottom: 2px solid #ddd;
        }
        .tab {
            padding: 12px 25px;
            background: #f5f5f5;
            border: none;
            border-radius: 5px 5px 0 0;
            cursor: pointer;
            font-weight: bold;
            text-decoration: none;
            color: #666;
            transition: all 0.3s;
        }
        .tab.active {
            background: #11998e;
            color: white;
        }
        .tab:hover {
            background: #38ef7d;
            color: white;
        }
        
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
        .btn-primary { background: #11998e; color: white; }
        .btn-primary:hover { background: #0d7a6f; }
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
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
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
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group.full-width {
            grid-column: 1 / -1;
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
        .form-group input[type="number"] {
            width: 100px;
        }
        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #11998e;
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
        
        .calificacion-input {
            width: 80px;
            padding: 5px;
            text-align: center;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }
        .empty-state-icon {
            font-size: 64px;
            margin-bottom: 20px;
        }
        
        .info-box {
            background: #e3f2fd;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin: 20px 0;
            border-radius: 5px;
        }
        .info-box strong {
            color: #1976D2;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="user-info">
                <img src="<?php echo htmlspecialchars($usuario_actual['foto_perfil']); ?>" 
                     alt="Foto" class="profile-photo-small">
                <div>
                    <h1>Panel de Gestión</h1>
                    <p><?php echo htmlspecialchars($usuario_actual['nombre']); ?> <span class="badge">GESTIÓN</span></p>
                </div>
            </div>
            <div>
                <label for="foto-input-gestion" class="btn btn-success" style="cursor: pointer;">📷 Cambiar Foto</label>
                <input type="file" id="foto-input-gestion" style="display: none;" accept="image/*">
                <a href="logout.php" class="logout">Cerrar Sesión</a>
            </div>
        </div>

        <div id="message" class="message" style="display: none;"></div>

        <?php if ($mensaje): ?>
            <div class="message <?php echo $tipo_mensaje; ?>">
                <?php echo htmlspecialchars($mensaje); ?>
            </div>
        <?php endif; ?>

        <div class="tabs">
            <a href="?seccion=alumnos" class="tab <?php echo $seccion === 'alumnos' ? 'active' : ''; ?>">
                👨‍🎓 Alumnos
            </a>
            <a href="?seccion=materias" class="tab <?php echo $seccion === 'materias' ? 'active' : ''; ?>">
                📚 Materias
            </a>
        </div>

        <!-- ========== SECCIÓN ALUMNOS ========== -->
        <?php if ($seccion === 'alumnos'): ?>
            
            <?php if ($accion === 'listar'): ?>
                <div class="toolbar">
                    <h2>👨‍🎓 Lista de Alumnos</h2>
                    <a href="?seccion=alumnos&accion=crear" class="btn btn-primary">➕ Inscribir Nuevo Alumno</a>
                </div>

                <?php if ($result_alumnos && $result_alumnos->num_rows > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Foto</th>
                                <th>Boleta</th>
                                <th>Nombre</th>
                                <th>Edad</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $result_alumnos->data_seek(0);
                            while($alumno = $result_alumnos->fetch_assoc()): 
                            ?>
                            <tr>
                                <td>
                                    <img src="<?php echo htmlspecialchars($alumno['foto_perfil']); ?>" 
                                         alt="Foto" class="foto-mini">
                                </td>
                                <td><?php echo htmlspecialchars($alumno['identificador']); ?></td>
                                <td><?php echo htmlspecialchars($alumno['nombre']); ?></td>
                                <td><?php echo htmlspecialchars($alumno['edad'] ?? 'N/A'); ?></td>
                                <td>
                                    <a href="?seccion=alumnos&accion=asignar&id=<?php echo $alumno['id_usuario']; ?>" 
                                       class="btn btn-primary btn-small">📋 Asignar Materias</a>
                                    <a href="?seccion=alumnos&accion=calificaciones&id=<?php echo $alumno['id_usuario']; ?>" 
                                       class="btn btn-success btn-small">✏️ Calificaciones</a>
                                    <button onclick="confirmarEliminarAlumno(<?php echo $alumno['id_usuario']; ?>, '<?php echo htmlspecialchars($alumno['nombre']); ?>')" 
                                            class="btn btn-danger btn-small">🗑️</button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">👨‍🎓</div>
                        <p><strong>No hay alumnos inscritos</strong></p>
                        <p>Comienza inscribiendo un nuevo alumno usando el botón "Inscribir Nuevo Alumno".</p>
                    </div>
                <?php endif; ?>

            <?php elseif ($accion === 'crear'): ?>
                <div class="form-container">
                    <h2>➕ Inscribir Nuevo Alumno</h2>
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="accion" value="crear_alumno">
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="identificador">Número de Boleta *</label>
                                <input type="text" id="identificador" name="identificador" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="edad">Edad *</label>
                                <input type="number" id="edad" name="edad" min="15" max="100" required>
                            </div>
                            
                            <div class="form-group full-width">
                                <label for="nombre">Nombre Completo *</label>
                                <input type="text" id="nombre" name="nombre" required>
                            </div>
                            
                            <div class="form-group full-width">
                                <label for="password">Contraseña *</label>
                                <input type="password" id="password" name="password" required>
                            </div>
                            
                            <div class="form-group full-width">
                                <label for="foto_perfil">Foto de Perfil</label>
                                <input type="file" id="foto_perfil" name="foto_perfil" accept="image/*">
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-success">✓ Inscribir Alumno</button>
                            <a href="?seccion=alumnos&accion=listar" class="btn btn-secondary">✕ Cancelar</a>
                        </div>
                    </form>
                </div>

            <?php elseif ($accion === 'asignar' && $alumno_seleccionado): ?>
                <div class="info-box">
                    <strong>Alumno:</strong> <?php echo htmlspecialchars($alumno_seleccionado['nombre']); ?> 
                    (<?php echo htmlspecialchars($alumno_seleccionado['identificador']); ?>)
                </div>

                <h2>📋 Materias Asignadas</h2>
                
                <?php if ($result_kardex && $result_kardex->num_rows > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Clave</th>
                                <th>Materia</th>
                                <th>P1</th>
                                <th>P2</th>
                                <th>P3</th>
                                <th>Final</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($kardex = $result_kardex->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($kardex['materia_id']); ?></td>
                                <td><?php echo htmlspecialchars($kardex['nombre_materia']); ?></td>
                                <td><?php echo $kardex['parcial_1'] !== null ? number_format($kardex['parcial_1'], 2) : '-'; ?></td>
                                <td><?php echo $kardex['parcial_2'] !== null ? number_format($kardex['parcial_2'], 2) : '-'; ?></td>
                                <td><?php echo $kardex['parcial_3'] !== null ? number_format($kardex['parcial_3'], 2) : '-'; ?></td>
                                <td><?php echo $kardex['final'] !== null ? number_format($kardex['final'], 2) : '-'; ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="padding: 20px; text-align: center; color: #999;">No tiene materias asignadas todavía.</p>
                <?php endif; ?>

                <div class="form-container" style="margin-top: 30px;">
                    <h3>➕ Asignar Nueva Materia</h3>
                    
                    <?php if ($materias_no_asignadas && $materias_no_asignadas->num_rows > 0): ?>
                        <form method="POST">
                            <input type="hidden" name="accion" value="asignar_materia">
                            <input type="hidden" name="id_usuario" value="<?php echo $alumno_seleccionado['id_usuario']; ?>">
                            
                            <div class="form-group">
                                <label for="id_materia">Seleccionar Materia</label>
                                <select id="id_materia" name="id_materia" required>
                                    <option value="">-- Seleccione una materia --</option>
                                    <?php while($materia = $materias_no_asignadas->fetch_assoc()): ?>
                                        <option value="<?php echo $materia['id_materia']; ?>">
                                            <?php echo htmlspecialchars($materia['identificador'] . ' - ' . $materia['nombre_materia']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn btn-success">✓ Asignar Materia</button>
                                <a href="?seccion=alumnos&accion=listar" class="btn btn-secondary">← Volver a Lista</a>
                            </div>
                        </form>
                    <?php else: ?>
                        <p style="color: #999; text-align: center;">
                            Todas las materias disponibles ya han sido asignadas a este alumno.
                        </p>
                        <div class="form-actions">
                            <a href="?seccion=alumnos&accion=listar" class="btn btn-secondary">← Volver a Lista</a>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($accion === 'calificaciones' && $alumno_seleccionado): ?>
                <div class="info-box">
                    <strong>Alumno:</strong> <?php echo htmlspecialchars($alumno_seleccionado['nombre']); ?> 
                    (<?php echo htmlspecialchars($alumno_seleccionado['identificador']); ?>)
                </div>

                <h2>✏️ Registrar Calificaciones</h2>
                
                <?php if ($result_kardex && $result_kardex->num_rows > 0): ?>
                    <?php while($kardex = $result_kardex->fetch_assoc()): ?>
                        <div class="form-container">
                            <h3><?php echo htmlspecialchars($kardex['nombre_materia']); ?></h3>
                            <form method="POST">
                                <input type="hidden" name="accion" value="guardar_calificaciones">
                                <input type="hidden" name="id_kardex" value="<?php echo $kardex['id_kardex']; ?>">
                                
                                <div style="display: flex; gap: 20px; align-items: center;">
                                    <div class="form-group">
                                        <label for="p1_<?php echo $kardex['id_kardex']; ?>">Parcial 1</label>
                                        <input type="number" 
                                               id="p1_<?php echo $kardex['id_kardex']; ?>"
                                               name="parcial_1" 
                                               class="calificacion-input"
                                               step="0.01" 
                                               min="0" 
                                               max="10"
                                               value="<?php echo $kardex['parcial_1'] ?? ''; ?>">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="p2_<?php echo $kardex['id_kardex']; ?>">Parcial 2</label>
                                        <input type="number" 
                                               id="p2_<?php echo $kardex['id_kardex']; ?>"
                                               name="parcial_2" 
                                               class="calificacion-input"
                                               step="0.01" 
                                               min="0" 
                                               max="10"
                                               value="<?php echo $kardex['parcial_2'] ?? ''; ?>">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="p3_<?php echo $kardex['id_kardex']; ?>">Parcial 3</label>
                                        <input type="number" 
                                               id="p3_<?php echo $kardex['id_kardex']; ?>"
                                               name="parcial_3" 
                                               class="calificacion-input"
                                               step="0.01" 
                                               min="0" 
                                               max="10"
                                               value="<?php echo $kardex['parcial_3'] ?? ''; ?>">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Final (Auto)</label>
                                        <input type="text" 
                                               class="calificacion-input"
                                               value="<?php echo $kardex['final'] !== null ? number_format($kardex['final'], 2) : '-'; ?>"
                                               disabled 
                                               style="background: #f0f0f0;">
                                    </div>
                                    
                                    <button type="submit" class="btn btn-success">💾 Guardar</button>
                                </div>
                            </form>
                        </div>
                    <?php endwhile; ?>
                    
                    <div class="form-actions" style="margin-top: 20px;">
                        <a href="?seccion=alumnos&accion=listar" class="btn btn-secondary">← Volver a Lista</a>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📋</div>
                        <p><strong>Este alumno no tiene materias asignadas</strong></p>
                        <p>Primero debes asignar materias antes de poder registrar calificaciones.</p>
                        <div style="margin-top: 20px;">
                            <a href="?seccion=alumnos&accion=asignar&id=<?php echo $alumno_seleccionado['id_usuario']; ?>" 
                               class="btn btn-primary">Asignar Materias</a>
                            <a href="?seccion=alumnos&accion=listar" class="btn btn-secondary">← Volver a Lista</a>
                        </div>
                    </div>
                <?php endif; ?>

            <?php endif; ?>

        <!-- ========== SECCIÓN MATERIAS ========== -->
        <?php elseif ($seccion === 'materias'): ?>
            
            <?php if ($accion === 'listar'): ?>
                <div class="toolbar">
                    <h2>📚 Catálogo de Materias</h2>
                    <a href="?seccion=materias&accion=crear" class="btn btn-primary">➕ Nueva Materia</a>
                </div>

                <?php 
                $result_materias->data_seek(0);
                if ($result_materias && $result_materias->num_rows > 0): 
                ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Clave</th>
                                <th>Nombre de la Materia</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($materia = $result_materias->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($materia['identificador']); ?></td>
                                <td><?php echo htmlspecialchars($materia['nombre_materia']); ?></td>
                                <td>
                                    <button onclick="confirmarEliminarMateria(<?php echo $materia['id_materia']; ?>, '<?php echo htmlspecialchars($materia['nombre_materia']); ?>')" 
                                            class="btn btn-danger btn-small">🗑️ Eliminar</button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📚</div>
                        <p><strong>No hay materias registradas</strong></p>
                        <p>Comienza creando una nueva materia usando el botón "Nueva Materia".</p>
                    </div>
                <?php endif; ?>

            <?php elseif ($accion === 'crear'): ?>
                <div class="form-container">
                    <h2>➕ Crear Nueva Materia</h2>
                    <form method="POST">
                        <input type="hidden" name="accion" value="crear_materia">
                        
                        <div class="form-group">
                            <label for="identificador">Clave de Materia *</label>
                            <input type="text" id="identificador" name="identificador" 
                                   placeholder="Ej: MAT101" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="nombre_materia">Nombre de la Materia *</label>
                            <input type="text" id="nombre_materia" name="nombre_materia" 
                                   placeholder="Ej: Matemáticas Avanzadas" required>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-success">✓ Crear Materia</button>
                            <a href="?seccion=materias&accion=listar" class="btn btn-secondary">✕ Cancelar</a>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

        <?php endif; ?>
    </div>

    <!-- Modal para eliminar alumno -->
    <div id="modalEliminarAlumno" class="modal">
        <div class="modal-content">
            <h3>⚠️ Confirmar Eliminación</h3>
            <p id="mensajeEliminarAlumno"></p>
            <form method="POST" id="formEliminarAlumno">
                <input type="hidden" name="accion" value="eliminar_alumno">
                <input type="hidden" name="id_usuario" id="idEliminarAlumno">
                <div class="modal-buttons">
                    <button type="submit" class="btn btn-danger">Sí, Eliminar</button>
                    <button type="button" onclick="cerrarModalAlumno()" class="btn btn-secondary">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal para eliminar materia -->
    <div id="modalEliminarMateria" class="modal">
        <div class="modal-content">
            <h3>⚠️ Confirmar Eliminación</h3>
            <p id="mensajeEliminarMateria"></p>
            <p style="color: #f44336; margin-top: 10px; font-size: 14px;">
                <strong>Advertencia:</strong> Se eliminarán todas las calificaciones asociadas a esta materia.
            </p>
            <form method="POST" id="formEliminarMateria">
                <input type="hidden" name="accion" value="eliminar_materia">
                <input type="hidden" name="id_materia" id="idEliminarMateria">
                <div class="modal-buttons">
                    <button type="submit" class="btn btn-danger">Sí, Eliminar</button>
                    <button type="button" onclick="cerrarModalMateria()" class="btn btn-secondary">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Eliminar alumno
        function confirmarEliminarAlumno(id, nombre) {
            document.getElementById('modalEliminarAlumno').style.display = 'block';
            document.getElementById('idEliminarAlumno').value = id;
            document.getElementById('mensajeEliminarAlumno').textContent = 
                '¿Estás seguro que deseas eliminar al alumno "' + nombre + '"? Se eliminarán también todas sus calificaciones.';
        }
        
        function cerrarModalAlumno() {
            document.getElementById('modalEliminarAlumno').style.display = 'none';
        }

        // Eliminar materia
        function confirmarEliminarMateria(id, nombre) {
            document.getElementById('modalEliminarMateria').style.display = 'block';
            document.getElementById('idEliminarMateria').value = id;
            document.getElementById('mensajeEliminarMateria').textContent = 
                '¿Estás seguro que deseas eliminar la materia "' + nombre + '"?';
        }
        
        function cerrarModalMateria() {
            document.getElementById('modalEliminarMateria').style.display = 'none';
        }

        // Cerrar modal al hacer clic fuera
        window.onclick = function(event) {
            const modalAlumno = document.getElementById('modalEliminarAlumno');
            const modalMateria = document.getElementById('modalEliminarMateria');
            if (event.target == modalAlumno) {
                cerrarModalAlumno();
            }
            if (event.target == modalMateria) {
                cerrarModalMateria();
            }
        }

        // Manejo de subida de foto del usuario de gestión
        document.getElementById('foto-input-gestion').addEventListener('change', function(e) {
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
                        location.reload();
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
    </script>
</body>
</html>

<?php
$conn->close();
?>

