<?php
session_start();


// 🔹 Controladores
include_once __DIR__ . "/../../controladores/docentes/ImagenDocenteController.php";
include_once __DIR__ . "/../../controladores/docentes/DocenteController.php";

// 🔹 Validación de sesión
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'docente') {
  header('Location: /Plataforma_UT/inicio.php');
  exit;
}

// 🔹 Variables de sesión
$rolUsuario = $_SESSION['rol'];
$usuario = $_SESSION['usuario'] ?? [
  'id_docente' => null,
  'nombre' => 'Docente',
  'apellido_paterno' => '',
  'apellido_materno' => ''
];

$id_docente = $_SESSION['id_docente'] ?? $usuario['id_docente'] ?? null;
$nombre = $usuario['nombre'];
$apellido = $usuario['apellido_paterno'];
$usuarioNombre = $nombre . ' ' . $apellido;
$iniciales = strtoupper(substr($nombre, 0, 1) . substr($apellido, 0, 1));

// 🔹 Subida de imagen
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['imagen'])) {
    $tipo = $_POST['tipo_imagen'] ?? 'Perfil';
    $mensaje = ImagenDocenteController::subirImagen($id_docente, $_FILES['imagen'], $tipo);
    echo "<p>$mensaje</p>";
}

// 🔹 Imagen de perfil actual
$imagenes = ImagenDocenteController::obtenerImagenesDocente($id_docente);
// 🔹 Obtener la imagen marcada como perfil
include_once __DIR__ . "/../../conexion/conexion.php";
$rutaFoto = null;

if ($id_docente) {
    $sql = "SELECT ruta_imagen FROM img_docente WHERE id_docente = ? AND es_perfil = 1 LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_docente);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $rutaFoto = "../../" . $row['ruta_imagen'] . '?v=' . time();
    }
    $stmt->close();
}

// Procesar acción 'marcar_perfil' si fue enviada desde un formulario
$accion = $_POST['accion'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'marcar_perfil') {
    $id_imagen = $_POST['id_imagen'] ?? null;
    if ($id_imagen) {
        $mensaje = ImagenDocenteController::marcarComoPerfil($id_docente, $id_imagen);

        // Mostrar confirmación y recargar para que se vea la nueva foto de perfil
        echo "<script>
                alert('✅ Imagen seleccionada correctamente como perfil.');
          
              </script>";
        // opcional: exit; // si quieres detener el resto del script inmediatamente
    } else {
        // opcional: manejar el error si no llega id_imagen
        echo "<script>alert('⚠️ No se recibió la imagen para marcar como perfil.');</script>";
    }
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>UT Panel | Docente</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css" />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../../css/styleD.css">
  <link rel="stylesheet" href="../../css/docentes/dashboard_docente.css">
  <link rel="stylesheet" href="../../css/docentes/crud.docente.css">
  <link rel="icon" href="../../img/ut_logo.png" sizes="32x32" type="image/png">

</head>
<body class="bg-light">
</head>

<body>
  <div class="container">
    <!-- SIDEBAR -->
    <div class="sidebar" id="sidebar">
      <div class="overlay" id="overlay"></div>
      <div class="logo"><h1>UT<span>Panel</span></h1></div>
      <div class="nav-menu" id="menu"><div class="menu-heading">Menú</div></div>
    </div>

    

    <!-- HEADER -->
    <div class="header">
      <div class="search-bar">
        <i class="fas fa-search"></i>
        <input type="text" placeholder="Buscar..." />
      </div>
      <div class="header-actions">
        <div class="notification"><i class="fas fa-bell"></i><div class="badge">3</div></div>
        <div class="notification"><i class="fas fa-envelope"></i><div class="badge">5</div></div>
        <div class="user-profile">
          <div class="profile-img">
            <?php if ($rutaFoto): ?>
              <img src="<?= htmlspecialchars($rutaFoto) ?>" alt="Foto de perfil"
                   style="width:40px;height:40px;border-radius:50%;object-fit:cover;">
            <?php else: ?>
              <?= htmlspecialchars($iniciales) ?>
            <?php endif; ?>
          </div>
          <div class="user-info">
            <div class="user-name"><?= htmlspecialchars($usuarioNombre) ?></div>
            <div class="user-role">Docente</div>
          </div>
        </div>
      </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
      <div class="page-title">
        <div class="title">Dashboard Docente</div>
      </div>
   
      <!-- ===== SECCIÓN SUBIR / ACTUALIZAR IMAGEN ===== -->
<section class="imagen-crud">
  <h3 class="titulo-seccion">Subir / actualizar imagen</h3>
  <?php if(isset($mensaje)) echo "<p class='mensaje'>$mensaje</p>"; ?>
  <form method="POST" enctype="multipart/form-data" class="form-imagen">
    <input type="file" name="imagen" required class="input-file">
    <select name="tipo_imagen" class="select-tipo">
        <option value="Perfil">Perfil</option>
        <option value="Documento">Documento</option>
        <option value="Otro">Otro</option>
    </select>
    <button type="submit" class="btn-subir">Subir</button>
  </form>
</section>

<!-- ===== LISTA DE IMÁGENES ===== -->
<div class="lista-imagenes">
  <?php foreach($imagenes as $img): ?>
    <div class="imagen-item">
      <img src="../../<?= htmlspecialchars($img['ruta_imagen']) ?>" alt="<?= htmlspecialchars($img['nombre_imagen']) ?>" class="img-docente">
      <p class="tipo-imagen">Tipo: <?= htmlspecialchars($img['tipo_imagen']) ?> <?= $img['es_perfil'] == 1 ? "(Perfil)" : "" ?></p>
      <form method="POST" class="form-acciones">
        <input type="hidden" name="id_imagen" value="<?= $img['id_imagen'] ?>">
        <input type="hidden" name="id_docente" value="<?= $id_docente ?>">
        <button type="submit" name="accion" value="marcar_perfil" class="btn-accion">Usar como perfil</button>
        <button type="submit" name="accion" value="eliminar" class="btn-accion">Eliminar</button>
      </form>
    </div>
  <?php endforeach; ?>
</div>

<!-- ===== SECCIÓN CAMBIO DE CONTRASEÑA ===== -->
<section class="cambio-password">
  <h3 class="titulo-seccion">Cambiar contraseña</h3>
  <form method="POST" action="/Plataforma_UT/controladores/docentes/DocenteController.php" class="form-cambio-password">
    <input type="hidden" name="accion" value="cambiar_password">
    <input type="password" name="nueva_password" placeholder="Nueva contraseña" required class="input-password">
    <button type="submit" class="btn-actualizar">Actualizar</button>
  </form>
</section>


 <script>
    window.rolUsuarioPHP = "<?= htmlspecialchars($rolUsuario, ENT_QUOTES, 'UTF-8'); ?>";
  </script>
  <script src="/Plataforma_UT/js/Dashboard_Inicio.js"></script>
</body>
</html>
