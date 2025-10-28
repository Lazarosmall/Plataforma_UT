<?php
include_once __DIR__ . "/../../conexion/conexion.php";

class ImagenDocenteController
{
    // Subir imagen
    public static function subirImagen($id_docente, $archivo, $tipo)
    {
        global $conn;

        if (!$conn || $conn->connect_error) return "❌ Error de conexión.";

        $directorio = "uploads/docentes/";
        $rutaAbsoluta = __DIR__ . "/../../" . $directorio;
        if (!is_dir($rutaAbsoluta)) mkdir($rutaAbsoluta, 0777, true);

        $nombreOriginal = basename($archivo["name"]);
        $nombreUnico = uniqid() . "_" . $nombreOriginal;
        $rutaRelativa = $directorio . $nombreUnico;

        if (move_uploaded_file($archivo["tmp_name"], $rutaAbsoluta . $nombreUnico)) {
            $sql = "INSERT INTO img_docente (id_docente, nombre_imagen, ruta_imagen, tipo_imagen)
                    VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("isss", $id_docente, $nombreOriginal, $rutaRelativa, $tipo);
            $stmt->execute();
            $stmt->close();
            return "✅ Imagen subida correctamente.";
        }
        return "❌ Error al subir el archivo.";
    }

    // Obtener imágenes
    public static function obtenerImagenesDocente($id_docente)
    {
        global $conn;
        $imagenes = [];
        $sql = "SELECT id_imagen, nombre_imagen, ruta_imagen, tipo_imagen, es_perfil
        FROM img_docente 
        WHERE id_docente=?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id_docente);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) $imagenes[] = $row;
        $stmt->close();
        return $imagenes;
    }

    // Actualizar tipo
    public static function actualizarTipoImagen($id_imagen, $tipo)
    {
        global $conn;
        $sql = "UPDATE img_docente SET tipo_imagen=? WHERE id_imagen=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $tipo, $id_imagen);
        $stmt->execute();
        $stmt->close();
        return "✅ Tipo de imagen actualizado.";
    }

    // Eliminar imagen
    public static function eliminarImagen($id_imagen)
    {
        global $conn;
        $sqlSelect = "SELECT ruta_imagen FROM img_docente WHERE id_imagen=?";
        $stmt = $conn->prepare($sqlSelect);
        $stmt->bind_param("i", $id_imagen);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($fila = $result->fetch_assoc()) {
            $ruta = __DIR__ . "/../../" . $fila['ruta_imagen'];
            if (file_exists($ruta)) unlink($ruta);
        }
        $stmt->close();

        $sqlDelete = "DELETE FROM img_docente WHERE id_imagen=?";
        $stmtDel = $conn->prepare($sqlDelete);
        $stmtDel->bind_param("i", $id_imagen);
        $stmtDel->execute();
        $stmtDel->close();
        return "✅ Imagen eliminada.";
    }

 public static function marcarComoPerfil($id_docente, $id_imagen)
{
    global $conn;

    // Validar conexión
    if (!$conn || $conn->connect_error) {
        return "❌ Error de conexión a la base de datos.";
    }

    // Validar parámetros
    if (empty($id_docente) || empty($id_imagen)) {
        return "⚠️ Faltan datos: id_docente o id_imagen no proporcionados.";
    }

    // Reiniciar las demás imágenes del docente
    $sqlReset = "UPDATE img_docente SET es_perfil = 0 WHERE id_docente = ?";
    $stmtReset = $conn->prepare($sqlReset);

    if (!$stmtReset) {
        return "❌ Error al preparar la consulta RESET: " . $conn->error;
    }

    $stmtReset->bind_param("i", $id_docente);
    $resetOK = $stmtReset->execute();
    $stmtReset->close();

    if (!$resetOK) {
        return "❌ Error al actualizar imágenes del docente: " . $conn->error;
    }

    // Establecer la imagen seleccionada como perfil
    $sqlSet = "UPDATE img_docente SET es_perfil = 1 WHERE id_imagen = ?";
    $stmtSet = $conn->prepare($sqlSet);

    if (!$stmtSet) {
        return "❌ Error al preparar la consulta SET: " . $conn->error;
    }

    $stmtSet->bind_param("i", $id_imagen);
    $setOK = $stmtSet->execute();
    $stmtSet->close();

    if (!$setOK) {
        return "❌ Error al marcar la imagen como perfil: " . $conn->error;
    }

    // Verificar que el cambio se haya aplicado correctamente
    $verificar = $conn->prepare("SELECT es_perfil FROM img_docente WHERE id_imagen = ?");
    $verificar->bind_param("i", $id_imagen);
    $verificar->execute();
    $resultado = $verificar->get_result()->fetch_assoc();
    $verificar->close();

    if ($resultado && $resultado['es_perfil'] == 1) {
        return "✅ Imagen seleccionada correctamente como perfil.";
    } else {
        return "⚠️ No se pudo confirmar el cambio en la base de datos.";
    }
}

}

$accion = $_POST['accion'] ?? null;

if ($accion === 'eliminar') {
    $id_imagen = $_POST['id_imagen'] ?? null;
    if ($id_imagen) {
        $mensaje = ImagenDocenteController::eliminarImagen($id_imagen);
    }
} elseif ($accion === 'marcar_perfil') {
    $id_imagen = $_POST['id_imagen'] ?? null;
    $id_docente = $_POST['id_docente'] ?? null; // Debes pasar el ID del docente en el formulario
    if ($id_imagen && $id_docente) {
        $mensaje = ImagenDocenteController::marcarComoPerfil($id_docente, $id_imagen);
    }
}

;