<?php
session_start();

// Verificar que el usuario esté autenticado
if (!isset($_SESSION['usuario'])) {
    die(json_encode(['success' => false, 'message' => 'No autorizado']));
}

require_once 'conexion.php';

// Verificar que se haya enviado un archivo
if (!isset($_FILES['foto_perfil']) || $_FILES['foto_perfil']['error'] !== UPLOAD_ERR_OK) {
    die(json_encode(['success' => false, 'message' => 'Error al subir el archivo']));
}

$file = $_FILES['foto_perfil'];
$usuario = $_SESSION['usuario'];
$id_usuario = $usuario['id_usuario'];

// Validar tipo de archivo
$allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime_type = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mime_type, $allowed_types)) {
    die(json_encode(['success' => false, 'message' => 'Tipo de archivo no permitido. Solo JPG, PNG y GIF.']));
}

// Validar tamaño (máximo 5MB)
if ($file['size'] > 5 * 1024 * 1024) {
    die(json_encode(['success' => false, 'message' => 'El archivo es muy grande. Máximo 5MB.']));
}

// Generar nombre único para el archivo
$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$nuevo_nombre = 'perfil_' . $id_usuario . '_' . time() . '.' . $extension;
$ruta_destino = __DIR__ . '/uploads/' . $nuevo_nombre;

// Mover el archivo
if (!move_uploaded_file($file['tmp_name'], $ruta_destino)) {
    die(json_encode(['success' => false, 'message' => 'Error al guardar el archivo']));
}

// Actualizar la base de datos
$foto_url = 'uploads/' . $nuevo_nombre;
$stmt = $conn->prepare("UPDATE usuarios SET foto_perfil = ? WHERE id_usuario = ?");
$stmt->bind_param("si", $foto_url, $id_usuario);

if ($stmt->execute()) {
    // Actualizar la sesión
    $_SESSION['usuario']['foto_perfil'] = $foto_url;
    
    echo json_encode([
        'success' => true, 
        'message' => 'Foto actualizada correctamente',
        'foto_url' => $foto_url
    ]);
} else {
    // Si falla la BD, eliminar el archivo subido
    unlink($ruta_destino);
    echo json_encode(['success' => false, 'message' => 'Error al actualizar la base de datos']);
}

$stmt->close();
$conn->close();
?>
