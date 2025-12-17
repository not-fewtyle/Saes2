<?php
/**
 * PLANTILLA DE CONFIGURACIÓN DE AZURE BLOB STORAGE
 * 
 * Instrucciones:
 * 1. Copia este archivo como "config_azure.php"
 * 2. Modifica los valores con tus credenciales de Azure
 * 3. El archivo config_azure.php está en .gitignore y NO se subirá al repositorio
 * 
 * Nota: Esta configuración es opcional. Si no usas Azure Blob Storage,
 * las fotos se guardarán localmente en la carpeta uploads/
 */

// Configuración de Azure Blob Storage
define('AZURE_STORAGE_ACCOUNT', 'tu_cuenta_storage');
define('AZURE_STORAGE_KEY', 'tu_clave_de_acceso');
define('AZURE_STORAGE_CONTAINER', 'saes-fotos');

// URL base para acceder a las imágenes
define('AZURE_BLOB_URL', 'https://' . AZURE_STORAGE_ACCOUNT . '.blob.core.windows.net/' . AZURE_STORAGE_CONTAINER . '/');

// Configurar si se usa Azure o almacenamiento local
define('USE_AZURE_STORAGE', false); // Cambiar a true para usar Azure

?>
