# Sistema SAES (Sistema de Administración Escolar)

## Descripción
Sistema web de gestión escolar con tres tipos de usuarios: Directivo, Gestión y Alumno. Permite la administración de usuarios, inscripción de alumnos, asignación de materias y registro de calificaciones.

## Estructura del Sistema

### Tipos de Usuario
1. **Directivo**: Administra usuarios de gestión (CRUD completo)
2. **Gestión**: Inscribe alumnos, asigna materias, registra calificaciones
3. **Alumno**: Consulta su boleta de calificaciones

## Requisitos del Sistema

### Software Requerido
- PHP 7.4 o superior
- MySQL 5.7 o superior
- Servidor web (Apache/Nginx)
- Extensión PHP mysqli
- Extensión PHP fileinfo

### Base de Datos

El sistema requiere las siguientes tablas en MySQL:

#### Tabla `usuarios`
```sql
CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    identificador VARCHAR(20) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    rol ENUM('directivo','gestion','alumno') NOT NULL,
    foto_perfil VARCHAR(500) DEFAULT 'https://via.placeholder.com/150',
    cargo VARCHAR(100),
    correo VARCHAR(100),
    edad INT
);
```

#### Tabla `materias`
```sql
CREATE TABLE materias (
    id_materia INT AUTO_INCREMENT PRIMARY KEY,
    identificador VARCHAR(20) NOT NULL UNIQUE,
    nombre_materia VARCHAR(100) NOT NULL
);
```

#### Tabla `kardex`
```sql
CREATE TABLE kardex (
    id_kardex INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    id_materia INT NOT NULL,
    parcial_1 DECIMAL(4,2),
    parcial_2 DECIMAL(4,2),
    parcial_3 DECIMAL(4,2),
    final DECIMAL(4,2) AS ((parcial_1 + parcial_2 + parcial_3) / 3) STORED,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario),
    FOREIGN KEY (id_materia) REFERENCES materias(id_materia)
);
```

## Instalación

### 1. Configurar la Base de Datos

Copia el archivo de ejemplo de conexión:
```bash
cp conexion.example.php conexion.php
```

Edita `conexion.php` con tus credenciales de MySQL:
```php
$servername = "localhost";     // Tu servidor MySQL
$username = "tu_usuario";      // Tu usuario MySQL
$password = "tu_contraseña";   // Tu contraseña MySQL
$dbname = "saes_db";           // Nombre de tu base de datos
```

### 2. Configurar Azure Blob Storage (Opcional)

Si deseas usar Azure Blob Storage para las fotos:
```bash
cp config_azure.example.php config_azure.php
```

Edita `config_azure.php` con tus credenciales de Azure. Si no usas Azure, las fotos se guardarán en la carpeta `uploads/` localmente.

### 3. Permisos de Carpetas

Asegúrate de que la carpeta `uploads/` tenga permisos de escritura:
```bash
chmod 755 uploads/
```

### 4. Crear Usuario Inicial

Ejecuta el siguiente SQL para crear un usuario directivo inicial:
```sql
INSERT INTO usuarios (identificador, password, nombre, rol) 
VALUES ('admin', '$2y$10$ejemplo_hash_aqui', 'Administrador', 'directivo');
```

Para generar el hash de contraseña, puedes usar:
```php
echo password_hash('tu_contraseña', PASSWORD_DEFAULT);
```

## Funcionalidades por Panel

### Panel Directivo (`panel_directivo.php`)
- ✅ Listar usuarios de gestión
- ✅ Crear nuevo usuario de gestión
- ✅ Editar usuario de gestión
- ✅ Eliminar usuario de gestión (con confirmación)
- ✅ Subir foto de perfil para usuarios de gestión
- ✅ Las contraseñas se guardan con `password_hash()`

### Panel Gestión (`panel_gestion.php`)
- ✅ Listar todos los alumnos inscritos
- ✅ Inscribir nuevo alumno con boleta, nombre, edad, contraseña y foto
- ✅ Asignar materias a alumnos
- ✅ Registrar/editar calificaciones por parcial
- ✅ Cambiar foto de perfil propia
- ✅ Crear nuevas materias (clave y nombre)
- ✅ Eliminar materias
- ✅ Calcular calificación final automáticamente

### Panel Alumno (`panel_alumno.php`)
- ✅ Ver foto de perfil
- ✅ Cambiar foto de perfil
- ✅ Ver boleta de calificaciones con diseño mejorado
- ✅ Mostrar datos personales (nombre, boleta, edad)
- ✅ Ver calificaciones por parcial y final

## Estructura de Archivos

```
/var/www/html/
├── index.php                      # Página de login
├── logout.php                     # Cerrar sesión
├── panel.php                      # Router de paneles según rol
├── panel_directivo.php           # Panel para usuarios directivos
├── panel_gestion.php             # Panel para usuarios de gestión
├── panel_alumno.php              # Panel para alumnos
├── conexion.php                  # Configuración de BD (gitignored)
├── conexion.example.php          # Plantilla de configuración BD
├── config_azure.example.php      # Plantilla configuración Azure
├── upload_foto.php               # API para subir fotos de perfil
├── uploads/                      # Carpeta para fotos (gitignored)
│   └── .gitkeep                 # Mantener carpeta en git
└── .gitignore                    # Archivos ignorados por git
```

## Seguridad

### Contraseñas
- ✅ Todas las contraseñas se guardan con `password_hash()` (bcrypt)
- ✅ Verificación con `password_verify()`

### Sesiones
- ✅ Verificación de sesión en cada panel
- ✅ Verificación de rol apropiado
- ✅ Redirección automática si no está autorizado

### SQL Injection
- ✅ Uso de prepared statements con parameter binding
- ✅ Protección contra inyección SQL en todas las consultas

### Subida de Archivos
- ✅ Validación de tipo MIME
- ✅ Límite de tamaño (5MB)
- ✅ Solo imágenes permitidas (JPG, PNG, GIF)
- ✅ Nombres de archivo únicos con timestamp

## Uso del Sistema

### 1. Inicio de Sesión
Accede a `index.php` e ingresa tu identificador y contraseña.

### 2. Como Directivo
1. Crea usuarios de gestión con sus credenciales
2. Asigna roles y permisos
3. Gestiona el equipo administrativo

### 3. Como Gestión
1. Inscribe nuevos alumnos con su boleta
2. Crea materias nuevas en el catálogo
3. Asigna materias a cada alumno
4. Registra calificaciones por parcial
5. La calificación final se calcula automáticamente

### 4. Como Alumno
1. Consulta tu boleta de calificaciones
2. Ve tus datos personales
3. Cambia tu foto de perfil

## Características Técnicas

- **PHP Puro**: Sin frameworks, código nativo
- **MySQL**: Base de datos relacional
- **Responsive**: Diseño adaptable a diferentes pantallas
- **Ajax**: Subida de fotos sin recargar página
- **Modal**: Confirmaciones para acciones destructivas
- **Gradientes CSS**: Diseño moderno y atractivo

## Soporte y Mantenimiento

### Logs
Los errores de PHP se pueden revisar en los logs del servidor web.

### Backup
Se recomienda hacer backup periódico de:
- Base de datos MySQL
- Carpeta `uploads/` con las fotos

### Actualización de Contraseña
Para resetear la contraseña de un usuario manualmente:
```sql
UPDATE usuarios 
SET password = '$2y$10$nuevo_hash_aqui' 
WHERE identificador = 'usuario';
```

## Problemas Comunes

### "Error de Conexión a la DB"
- Verifica las credenciales en `conexion.php`
- Asegúrate de que el servidor MySQL esté corriendo
- Verifica que la extensión mysqli esté instalada

### "Error al subir archivo"
- Verifica permisos de la carpeta `uploads/` (755)
- Revisa el límite de tamaño en `php.ini` (upload_max_filesize)
- Verifica que la extensión fileinfo esté habilitada

### "Sesión no iniciada"
- Asegúrate de que las sesiones PHP estén habilitadas
- Verifica permisos de la carpeta de sesiones

## Licencia

Este proyecto es de código abierto. Puedes modificarlo según tus necesidades.

## Créditos

Desarrollado como sistema de gestión escolar con PHP y MySQL.
