<?php
session_start();
include "bd_config.php";
include "funciones.php";

// Verificar si el usuario tiene sesión activa y es administrador
if ((!isset($_SESSION['nombre_usuario']) || !isset($_SESSION['correo_electronico'])) || $_SESSION['tipo'] !== 'lector') {
    header("Location: login.php");
    exit();
}

$mensaje = '';

// Obtener configuraciones globales
$config = obtenerConfiguracion($conn);

// Determinar tema
$tema = isset($config['tema_aplicacion']) && $config['tema_aplicacion'] === 'oscuro' ? 'tema-oscuro' : 'tema-claro';

// Verificación de la solicitud de búsqueda
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['buscar'])) {
    $busqueda = $_POST['busqueda'];
    $result = buscarLibros($conn, $busqueda);
}

// Verificar si el lector ha solicitado un préstamo
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['solicitar_prestamo'])) {
    $id_libro = $_POST['id_libro'];
    $nombre_usuario = $_SESSION['nombre_usuario'];

    // Preparar la consulta para insertar en la tabla solicitudes_prestamos
    $stmt = $conn->prepare("INSERT INTO solicitudes_prestamos (id_libro, nombre_usuario, estado) VALUES (?, ?, 'pendiente')");
    $stmt->bind_param("is", $id_libro, $nombre_usuario);
    if ($stmt->execute()) {
        $mensaje= 'Solicitud de préstamo realizada con éxito. Espera la aprobación del bibliotecario.';
    } else {
        $mensaje= 'Error al realizar la solicitud de préstamo.';
    }
}

// Verificar si el lector ha solicitado una devolución
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['solicitar_devolucion'])) {
    $id_libro = $_POST['id_libro'];
    $nombre_usuario = $_SESSION['nombre_usuario'];
    $fecha_solicitud = date('Y-m-d'); // Fecha actual

    // Iniciar transacción
    $conn->begin_transaction();

    try {
        $stmt = $conn->prepare("INSERT INTO solicitudes_devoluciones (id_libro, nombre_usuario, estado, fecha_solicitud) VALUES (?, ?, 'pendiente', ?)");
        $stmt->bind_param("iss", $id_libro, $nombre_usuario, $fecha_solicitud);
        if (!$stmt->execute()) {
            throw new Exception("Error al registrar la solicitud de devolución.");
        }

        $stmt = $conn->prepare("DELETE FROM prestamos WHERE usuario_nombre_usuario = ? AND libro_id = ?");
        $stmt->bind_param("si", $nombre_usuario, $id_libro);
        if (!$stmt->execute()) {
            throw new Exception("Error al eliminar el préstamo.");
        }

        // Confirmar transacción
        $conn->commit();
        $mensaje = "Solicitud de devolución registrada exitosamente.";
    } catch (Exception $e) {
        // Revertir transacción en caso de error
        $conn->rollback();
        $mensaje = "Error: " . $e->getMessage();
    }
}

// Verificar si el lector ha solicitado una reserva
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['solicitar_reserva'])) {
    $id_libro = $_POST['id_libro'];
    $nombre_usuario = $_SESSION['nombre_usuario'];

    // Validar que el libro no tiene stock
    $stmt = $conn->prepare("SELECT stock FROM libros WHERE id = ?");
    $stmt->bind_param("i", $id_libro);
    $stmt->execute();
    $result = $stmt->get_result();
    $libro = $result->fetch_assoc();

    if (!$libro || $libro['stock'] > 0) {
        $mensaje = "No puedes reservar este libro porque tiene stock disponible.";
        return;
    }

    // Validar que no exista una reserva activa
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM reservar WHERE libro_id = ? AND usuario_id = ?");
    $stmt->bind_param("is", $id_libro, $nombre_usuario);
    $stmt->execute();
    $result = $stmt->get_result();
    $reservaExistente = $result->fetch_assoc();

    if ($reservaExistente['total'] > 0) {
        $mensaje = "Ya tienes una reserva activa para este libro.";
        return;
    }

    // Validar que no exista un préstamo reservado
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM prestamos WHERE libro_id = ? AND usuario_id = ? AND estado = 'reservado'");
    $stmt->bind_param("is", $id_libro, $nombre_usuario);
    $stmt->execute();
    $result = $stmt->get_result();
    $prestamoExistente = $result->fetch_assoc();

    if ($prestamoExistente['total'] > 0) {
        $mensaje = "Ya tienes un préstamo reservado para este libro.";
        return;
    }

    // Iniciar transacción
    $conn->begin_transaction();

    try {
        // Insertar en la tabla 'reservar'
        $stmt = $conn->prepare("INSERT INTO reservar (libro_id, usuario_id) VALUES (?, ?)");
        $stmt->bind_param("is", $id_libro, $nombre_usuario);
        if (!$stmt->execute()) {
            throw new Exception("Error al registrar la reserva.");
        }

        // Insertar en la tabla 'prestamos' con el estado 'reservado'
        $stmt = $conn->prepare("INSERT INTO prestamos (libro_id, usuario_id, estado) VALUES (?, ?, 'reservado')");
        $stmt->bind_param("is", $id_libro, $nombre_usuario);
        if (!$stmt->execute()) {
            throw new Exception("Error al registrar el préstamo con estado 'reservado'.");
        }

        // Confirmar transacción
        $conn->commit();
        $mensaje = "Reserva realizada exitosamente.";
    } catch (Exception $e) {
        // Revertir transacción en caso de error
        $conn->rollback();
        $mensaje = "Error: " . $e->getMessage();
    }
}


// Obtener el nombre del usuario para el historial
$nombre_usuario = isset($_SESSION['nombre_usuario']) ? $_SESSION['nombre_usuario'] : '';
$historial = $nombre_usuario ? obtenerHistorial($conn, $nombre_usuario) : null;
$librosEnPosesion = $nombre_usuario ? obtenerLibrosEnPosesion($conn, $nombre_usuario) : null;
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($config['nombre_aplicacion'] ?? 'Biblioteca Virtual'); ?> - Lector Registrado</title>
    <link rel="stylesheet" href="../css/lector_Registrado.css"> <!-- Archivo CSS para estilos -->
</head>
<body class="<?php echo $tema; ?>">
    <header>
        <h1 id="inicio"><?php echo htmlspecialchars($config['nombre_aplicacion'] ?? 'Biblioteca Virtual'); ?></h1>
        <nav>
            <ul>
                <li><a href="#busqueda">Préstamos y Reservas</a></li>
                <li><a href="#devoluciones">Devoluciones</a></li>
                <li><a href="#historico">Historial</a></li>
                <li><a id="cerrar-sesion" onclick="confirmarCerrarSesion()">Cerrar Sesión</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <section id="bienvenida">
            <h2>Bienvenido, Lector Registrado</h2>
            <p>Accede a todas las funciones de la biblioteca como lector registrado.</p>
        </section>

        <section id="busqueda">
            <h2>Búsqueda de Libros</h2>
            <?php if ($mensaje): ?>
                <div class="mensaje"><?php echo $mensaje; ?></div>
            <?php endif; ?>
            <form method="POST" action="">
                <input type="text" name="busqueda" placeholder="Buscar por nombre, autor, año o género" required>
                <button type="submit" name="buscar">Buscar</button>
            </form>

            <?php if (isset($result)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Autor</th>
                            <th>Año</th>
                            <th>Género</th>
                            <th>Disponibilidad</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['nombre']) ?></td>
                                <td><?= htmlspecialchars($row['autor']) ?></td>
                                <td><?= htmlspecialchars($row['anio']) ?></td>
                                <td><?= htmlspecialchars($row['genero']) ?></td>
                                <td><?= $row['stock'] > 0 ? 'Disponible' : 'No Disponible' ?></td>
                                <td>
                                    <?php
                                    // Verificar si el libro está en posesión
                                    $libroEnPosesion = libroEnPosesion($conn, $row['id'], $nombre_usuario);
                                    if ($libroEnPosesion): ?>
                                        <button type="button" disabled>Ya lo tienes</button>
                                        <?php else: ?>
                                            <?php if ($row['stock'] > 0): ?>
                                                <!-- Solicitar Préstamo -->
                                                <form method="POST" action="">
                                                    <input type="hidden" name="id_libro" value="<?= $row['id'] ?>">
                                                    <button type="submit" name="solicitar_prestamo">Solicitar Préstamo</button>
                                                </form>
                                            <?php else: ?>
                                                <form method="POST" action="">
                                                    <input type="hidden" name="id_libro" value="<?= $row['id'] ?>">
                                                    <button type="submit" name="solicitar_reserva">Solicitar Reserva</button>
                                                </form>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>

        <section id="devoluciones">
            <h2>Devoluciones de Libros</h2>
            <p>Libros en posesión:</p>
            <?php if ($librosEnPosesion && $librosEnPosesion->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Nombre del Libro</th>
                            <th>Autor</th>
                            <th>Año</th>
                            <th>Género</th>
                            <th>Fecha de Inicio</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $librosEnPosesion->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['nombre_libro']) ?></td>
                                <td><?= htmlspecialchars($row['autor']) ?></td>
                                <td><?= htmlspecialchars($row['anio']) ?></td>
                                <td><?= htmlspecialchars($row['genero']) ?></td>
                                <td><?= htmlspecialchars($row['fecha_inicio']) ?></td>
                                <td>
                                    <!-- Solicitar Devolución -->
                                    <form method="POST" action="">
                                        <input type="hidden" name="id_libro" value="<?= $row['libro_id'] ?>">
                                        <button type="submit" name="solicitar_devolucion">Solicitar Devolución</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No tienes libros en posesión para devolver.</p>
            <?php endif; ?>
        </section>

        <section id="historico"> 
            <h2>Historial de Préstamos</h2>
            <table>
                <thead>
                    <tr>
                        <th>Nombre del Libro</th>
                        <th>Fecha de Inicio</th>
                        <th>Fecha de Devolución</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($historial): ?>
                        <?php while ($row = $historial->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['nombre_libro']) ?></td>
                                <td>
                                    <?= !$row['fecha_inicio'] ? 'N/A' : $row['fecha_inicio'] ?>
                                </td>
                                <td>
                                    <?= $row['fecha_inicio'] && !$row['fecha_devolucion'] && $row['estado'] == 'en posesión' ? 'En posesión' : ($row['fecha_devolucion'] ?: 'N/A') ?>
                                </td>
                                <td><?= htmlspecialchars($row['estado']) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4">No hay historial de préstamos disponibles.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>

    <a href="#inicio">
        <img src="../imagenes/flecha.webp" alt="Ir a Inicio" class="boton-fijo">
    </a>    

    <footer>
        <p>&copy; 2024 Biblioteca Virtual. Todos los derechos reservados.</p>
    </footer>

    <script>
        function confirmarCerrarSesion() {
            const confirmacion = confirm("¿Estás seguro de que deseas cerrar sesión?");
            if (confirmacion) {
                window.location.href = "logout.php";
            }
        }
    </script>
</body>
</html>
