<?php
session_start();
include "bd_config.php"; 
include "funciones.php";

// Variable para almacenar errores o mensajes de éxito
$error = '';
$mensaje = '';


// Verificamos si se ha enviado el formulario
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['agregar'])) {
    // Recibimos los datos del formulario y los validamos
    $titulo = validarDatos($_POST['titulo']);
    $autor = validarDatos($_POST['autor']);
    $anio_publicacion = validarDatos($_POST['anio_publicacion']);
    $genero = validarDatos($_POST['genero']);
    $cantidad = (int)$_POST['cantidad']; // Convertimos cantidad a un entero

    // Llamamos a la función para agregar el libro a la base de datos
    $resultado = agregarLibro($conn, $titulo, $autor, $anio_publicacion, $genero, $cantidad);

    // Establecemos el mensaje o error según el resultado
    if (strpos($resultado, 'Error') !== false) {
        $error = $resultado;
    } else {
        $mensaje = $resultado;
    }
}

// Verificar si la solicitud es una búsqueda o acción de edición/eliminación
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['buscar'])) {
        // Realizar búsqueda de libros
        $busqueda = $_POST['busqueda'];
        $resultados = buscarLibros($conn, $busqueda);
    } elseif (isset($_POST['editar'])) {
        // Editar libro
        $id_libro = $_POST['id_libro'];
        $titulo = $_POST['titulo'];
        $autor = $_POST['autor'];
        $anio_publicacion = $_POST['anio_publicacion'];
        $genero = $_POST['genero'];
        $cantidad = $_POST['cantidad'];
        $mensaje = editarLibro($conn, $id_libro, $titulo, $autor, $anio_publicacion, $genero, $cantidad);
    } elseif (isset($_POST['eliminar'])) {
        // Eliminar libro
        $id_libro = $_POST['id_libro'];
        $mensaje = eliminarLibro($conn, $id_libro);
    }
}

if (isset($_POST['aceptar_prestamo'])) {
    $id_solicitud = $_POST['id_solicitud'];
    $id_libro = $_POST['id_libro'];
    $nombre_usuario = $_POST['nombre_usuario'];

    // Obtener la fecha de inicio
    $fecha_inicio = date('Y-m-d');

    // Iniciar la transacción
    $conn->begin_transaction();

    try {
        // 1. Eliminar la solicitud de préstamo de la tabla solicitudes_prestamos
        $stmt = $conn->prepare("DELETE FROM solicitudes_prestamos WHERE id = ?");
        $stmt->bind_param("i", $id_solicitud);
        if (!$stmt->execute()) {
            throw new Exception("Error al eliminar la solicitud de préstamo.");
        }

        // 2. Insertar el préstamo en la tabla prestamos
        $stmt = $conn->prepare("INSERT INTO prestamos (usuario_nombre_usuario, libro_id, fecha_inicio, fecha_devolucion, estado) VALUES (?, ?, ?, NULL, 'en posesion')");
        $stmt->bind_param("sis", $nombre_usuario, $id_libro, $fecha_inicio);
        if (!$stmt->execute()) {
            throw new Exception("Error al insertar el préstamo.");
        }

        // 3. Restar 1 unidad al stock del libro
        $stmt = $conn->prepare("UPDATE libros SET stock = stock - 1 WHERE id = ?");
        $stmt->bind_param("i", $id_libro);
        if (!$stmt->execute()) {
            throw new Exception("Error al actualizar el stock del libro.");
        }

        // Si todo fue exitoso, confirmar la transacción
        $conn->commit();
        $mensaje = "Préstamo aprobado";
    } catch (Exception $e) {
        // En caso de error, revertir la transacción
        $conn->rollback();
        $mensaje = "Error: " . $e->getMessage();
    }
}

// Procesar el formulario si se envió
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'guardar_configuracion') {
    $nombre_aplicacion = $_POST['nombre_aplicacion'] ?? '';
    $tema_aplicacion = $_POST['tema_aplicacion'] ?? '';

    // Validación básica
    if (!empty($nombre_aplicacion) && in_array($tema_aplicacion, ['claro', 'oscuro'])) {
        if (guardarConfiguracion($conn, $nombre_aplicacion, $tema_aplicacion)) {
            $mensaje = "Configuración guardada con éxito.";
        } else {
            $mensaje = "Error al guardar la configuración.";
        }
    } else {
        $mensaje = "Por favor, completa todos los campos correctamente.";
    }
}

// Obtener configuración actual para mostrar en el formulario
$config = obtenerConfiguracion($conn);

$estadisticas = obtenerEstadisticasDeUso($conn);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel del Administrador</title>
    <link rel="stylesheet" href="../css/bibliotecario.css"> <!-- Archivo CSS para estilos -->
</head>
<body>
    <header>
        <h1 id="inicio">Biblioteca Virtual</h1>
        <nav>
        <ul>
                <li><a href="#gestion-inventario">Gestión de Inventario</a></li>
                <li><a href="#aceptar-prestamos">Confirmar Préstamos</a></li>
                <li><a href="#confirmarDevoluciones">Confirmar Devoluciones</a></li>
                <li><a href="#estadisticas-uso">Estadísticas</a></li>
                <li><a href="#configuracion">Configuración</a></li>
                <li><a href="#gestion-usuarios">Gestión Usuarios</a></li>
                <li><a id="cerrar-sesion" onclick="confirmarCerrarSesion()">Cerrar Sesión</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <section id="bienvenida">
            <h2>Bienvenido Administrador</h2>
            <p>Accede a todas las funciones de la biblioteca como Admin.</p>
        </section>

        <!-- Gestión de Inventario de Libros -->
        <section id="gestion-inventario">
            <h2>Gestión de Inventario</h2>
        
            <!-- Formulario para agregar libro -->
            <div id="agregar-libro-form" class="formulario-inventario">
                <h3>Agregar Libro</h3>
                    <!-- Mostrar mensaje de éxito o error -->
                    <?php if ($mensaje): ?>
                        <div class="mensaje-exito"><?= htmlspecialchars($mensaje) ?></div>
                    <?php endif; ?>
                    <?php if ($error): ?>
                        <div class="mensaje-error"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                <form method="POST" action="agregar">
                    <div class="campo">
                        <label for="titulo-agregar">Título</label>
                        <input type="text" id="titulo-agregar" name="titulo" placeholder="Título del libro" required>
                    </div>
                    <div class="campo">
                        <label for="autor-agregar">Autores</label>
                        <input type="text" id="autor-agregar" name="autor" placeholder="Autor o autores" required>
                    </div>
                    <div class="campo">
                        <label for="anio-publicacion">Año de Publicación</label>
                        <input type="text" id="anio-publicacion" name="anio_publicacion" placeholder="Año de publicación" required>
                    </div>
                    <div class="campo">
                        <label for="genero">Género</label>
                        <input type="text" id="genero" name="genero" placeholder="Género" required>
                    </div>
                    <div class="campo">
                        <label for="cantidad-agregar">Cantidad</label>
                        <input type="number" id="cantidad-agregar" name="cantidad" placeholder="Cantidad en stock" required>
                    </div>
                    <button type="submit" class="btn-accion">Agregar</button>
                </form>
            </div>

            
            <div id="editar-eliminar-libro" class="formulario-inventario">
               <h3>Editar y Eliminar Libro</h3> 
            <!-- Formulario de búsqueda -->
            <form method="POST" action="">
                <input type="hidden" name="accion" value="editar">
                <input type="hidden" name="id_libro" value="<?= $libro['id'] ?>">
                <input type="text" name="busqueda" placeholder="Buscar libro..." required>
                <button type="submit" name="buscar">Buscar</button>
            </form>

            <!-- Resultados de búsqueda -->
            <?php if (isset($resultados)): ?>
                <h3>Resultados de la búsqueda</h3>
                <ul>
                    <?php while ($libro = $resultados->fetch_assoc()): ?>
                        <li>
                            <span><?php echo $libro['nombre']; ?> - <?php echo $libro['autor']; ?></span>

                            <!-- Div que contiene editar y eliminar dentro de un solo div -->
                            <div id="editar-libro-form" class="formulario-inventario">
                                <!-- Botones de Editar y Eliminar -->
                                <button class="btn-accion editar" onclick="editarLibro(<?php echo $libro['id']; ?>, '<?php echo $libro['nombre']; ?>', '<?php echo $libro['autor']; ?>', '<?php echo $libro['anio']; ?>', '<?php echo $libro['genero']; ?>', <?php echo $libro['stock']; ?>)">Editar</button>
                                <button class="btn-accion eliminar" onclick="confirmarEliminar(<?php echo $libro['id']; ?>)">Eliminar</button>

                                <!-- Formulario para editar libro -->
                                <div id="form-editar-libro-<?php echo $libro['id']; ?>" class="formulario-editar" style="display:none;">
                                    <h3>Editar Libro</h3>
                                    <form method="POST" action="">
                                        <div class="campo">
                                            <label for="titulo-editar-<?php echo $libro['id']; ?>">Título</label>
                                            <input type="text" id="titulo-editar-<?php echo $libro['id']; ?>" name="titulo" value="<?php echo $libro['nombre']; ?>" required>
                                        </div>
                                        <div class="campo">
                                            <label for="autor-editar-<?php echo $libro['id']; ?>">Autor(es)</label>
                                            <input type="text" id="autor-editar-<?php echo $libro['id']; ?>" name="autor" value="<?php echo $libro['autor']; ?>" required>
                                        </div>
                                        <div class="campo">
                                            <label for="anio-publicacion-<?php echo $libro['id']; ?>">Año de Publicación</label>
                                            <input type="text" id="anio-publicacion-<?php echo $libro['id']; ?>" name="anio_publicacion" value="<?php echo $libro['anio']; ?>" required>
                                        </div>
                                        <div class="campo">
                                            <label for="genero-<?php echo $libro['id']; ?>">Género</label>
                                            <input type="text" id="genero-<?php echo $libro['id']; ?>" name="genero" value="<?php echo $libro['genero']; ?>" required>
                                        </div>
                                        <div class="campo">
                                            <label for="cantidad-editar-<?php echo $libro['id']; ?>">Cantidad</label>
                                            <input type="number" id="cantidad-editar-<?php echo $libro['id']; ?>" name="cantidad" value="<?php echo $libro['stock']; ?>" required>
                                        </div>
                                        <input type="hidden" name="id_libro" value="<?php echo $libro['id']; ?>">
                                        <button type="submit" name="editar">Guardar Cambios</button>
                                    </form>
                                </div>
                            </div>
                        </li>
                        <?php endwhile; ?>
                    </ul>
                    <?php endif; ?>
                </div>
        </section> <!-- gestion-inventario -->
            
            
        <section id="aceptar-prestamos">
            <h2>Confirmar Préstamos</h2>
                
            <?php
            // Obtener todas las solicitudes de préstamo pendientes
            $stmt = $conn->prepare("SELECT sp.id, sp.nombre_usuario, sp.id_libro, sp.fecha_solicitud, l.nombre AS nombre_libro 
                            FROM solicitudes_prestamos sp 
                            JOIN libros l ON sp.id_libro = l.id 
                            WHERE sp.estado = 'pendiente'");
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Usuario</th>
                        <th>Libro</th>
                        <th>Fecha de Solicitud</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['nombre_usuario']) ?></td>
                        <td><?= htmlspecialchars($row['nombre_libro']) ?></td>
                        <td><?= htmlspecialchars($row['fecha_solicitud']) ?></td>
                        <td>
                            <!-- Botón Aceptar -->
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="id_solicitud" value="<?= $row['id'] ?>">
                                <input type="hidden" name="id_libro" value="<?= $row['id_libro'] ?>">
                                <input type="hidden" name="nombre_usuario" value="<?= $row['nombre_usuario'] ?>">
                                <button type="submit" name="aceptar_prestamo">Aceptar</button>
                            </form>
                            
                            <!-- Botón Denegar -->
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="id_solicitud" value="<?= $row['id'] ?>">
                                <button type="submit" name="denegar_prestamo" style="background-color: red;">Denegar</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
                <p>No hay solicitudes de préstamo pendientes.</p>
                <?php endif; ?>
                
            <?php
            // Procesar botón Denegar
            if (isset($_POST['denegar_prestamo'])) {
            
                // Eliminar solicitud de la tabla solicitudes_prestamos
                $id_solicitud = $_POST['id_solicitud'];
                $stmt = $conn->prepare("DELETE FROM solicitudes_prestamos WHERE id = ?");
                $stmt->bind_param("i", $id_solicitud);
            
                    if ($stmt->execute()) {
                        $mensaje = "Solicitud de préstamo denegada correctamente.";
                    } else {
                        $mensaje = "Error al denegar la solicitud.";
                    }
            }
            ?>
        </section>
        
        
        <section id="confirmarDevoluciones">
            <h2>Confirmar Devoluciones</h2>
            
            <?php
            // Obtener todas las solicitudes de devolución pendientes
            $stmt = $conn->prepare("SELECT sd.id, sd.nombre_usuario, sd.id_libro, sd.fecha_solicitud, l.nombre AS nombre_libro 
                        FROM solicitudes_devoluciones sd
                        JOIN libros l ON sd.id_libro = l.id");
            $stmt->execute();
            $result = $stmt->get_result();

            
            if ($result->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Usuario</th>
                            <th>Libro</th>
                            <th>Fecha de Solicitud</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['nombre_usuario']) ?></td>
                            <td><?= htmlspecialchars($row['nombre_libro']) ?></td>
                            <td><?= htmlspecialchars($row['fecha_solicitud']) ?></td>
                            <td>
                                <!-- Botón Aceptar -->
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="id_solicitud" value="<?= $row['id'] ?>">
                                    <input type="hidden" name="id_libro" value="<?= $row['id_libro'] ?>">
                                    <input type="hidden" name="nombre_usuario" value="<?= $row['nombre_usuario'] ?>">
                                    <button type="submit" name="aceptar_devolucion">Aceptar</button>
                                </form>

                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="id_solicitud" value="<?= $row['id'] ?>">
                                    <button type="submit" name="denegar_devolucion" style="background-color: red;">Denegar</button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p>No hay solicitudes de devolución pendientes.</p>
            <?php endif; ?>
                                                        
                <?php
                // Procesar aceptar devolución
                    if (isset($_POST['aceptar_devolucion'])) {
                        $id_solicitud = $_POST['id_solicitud'];
                        $id_libro = $_POST['id_libro'];
                        $nombre_usuario = $_POST['nombre_usuario'];

                        // Iniciar transacción
                        $conn->begin_transaction();
                        try {
                            // Eliminar la solicitud de devolución
                            $stmt = $conn->prepare("DELETE FROM solicitudes_devoluciones WHERE id = ?");
                            $stmt->bind_param("i", $id_solicitud);
                            if (!$stmt->execute()) {
                                throw new Exception("Error al eliminar la solicitud de devolución.");
                            }

                            // Actualizar el préstamo a devuelto
                            $fecha_devolucion = date('Y-m-d');
                            $stmt = $conn->prepare("UPDATE prestamos SET estado = 'devuelto', fecha_devolucion = ? 
                                WHERE libro_id = ? AND usuario_nombre_usuario = ? AND estado = 'prestado'");
                            $stmt->bind_param("sis", $fecha_devolucion, $id_libro, $nombre_usuario);
                            if (!$stmt->execute()) {
                                throw new Exception("Error al actualizar el préstamo.");
                            }

                            // Incrementar el stock del libro
                            $stmt = $conn->prepare("UPDATE libros SET stock = stock + 1 WHERE id = ?");
                            $stmt->bind_param("i", $id_libro);
                            if (!$stmt->execute()) {
                                throw new Exception("Error al actualizar el stock del libro.");
                            }

                            // Confirmar transacción
                            $conn->commit();
                            $mensaje = "Devolución aceptada correctamente.";
                        } catch (Exception $e) {
                            // Revertir en caso de error
                            $conn->rollback();
                            $mensaje = "Error: " . $e->getMessage();
                        }
                    }

                    // Procesar denegar devolución
                    if (isset($_POST['denegar_devolucion'])) {
                        $id_solicitud = $_POST['id_solicitud'];

                        // Eliminar la solicitud de devolución
                        $stmt = $conn->prepare("DELETE FROM solicitudes_devoluciones WHERE id = ?");
                        $stmt->bind_param("i", $id_solicitud);

                        if ($stmt->execute()) {
                            $mensaje = "Solicitud de devolución denegada correctamente.";
                        } else {
                            $mensaje = "Error al denegar la solicitud de devolución.";
                        }
                    }
                ?>
        </section>


        <section id="estadisticas-uso">
            <h2>Estadísticas de Uso de Libros</h2>

            <?php if ($estadisticas->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Autor</th>
                            <th>Veces Prestado</th>
                            <th>Veces Reservado</th>
                            <th>Stock</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($libro = $estadisticas->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($libro['nombre']) ?></td>
                            <td><?= htmlspecialchars($libro['autor']) ?></td>
                            <td><?= htmlspecialchars($libro['veces_prestado']) ?></td>
                            <td><?= htmlspecialchars($libro['veces_reservado']) ?></td>
                            <td><?= htmlspecialchars($libro['stock']) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No se encontraron estadísticas de uso.</p>
            <?php endif; ?>
        </section>

         <!-- Configuración de la Aplicación -->
        <section id="configuracion">
            <h2>Configuración de la Aplicación</h2>
        
            <!-- Mensaje de éxito o error -->
            <?php if (isset($mensaje)): ?>
                <p style="color: green;"><?php echo htmlspecialchars($mensaje); ?></p>
            <?php endif; ?>
        
            <form method="POST">
                <!-- Campo oculto para identificar la acción -->
                <input type="hidden" name="accion" value="guardar_configuracion">
            
                <div class="campo">
                    <label for="nombre-aplicacion">Nombre de la Aplicación</label>
                    <input 
                        type="text" 
                        id="nombre-aplicacion" 
                        name="nombre_aplicacion" 
                        value="<?php echo htmlspecialchars($config['nombre_aplicacion']); ?>" 
                    >
                </div>
                <div class="campo">
                    <label for="tema-aplicacion">Tema de la Aplicación</label>
                    <select id="tema-aplicacion" name="tema_aplicacion">
                        <option value="claro" <?php echo $config['tema_aplicacion'] === 'claro' ? 'selected' : ''; ?>>Claro</option>
                        <option value="oscuro" <?php echo $config['tema_aplicacion'] === 'oscuro' ? 'selected' : ''; ?>>Oscuro</option>
                    </select>
                </div>
                <button type="submit">Guardar Cambios</button>
            </form>
        </section>

        <!-- Gestión de Usuarios -->
        <section id="gestion-usuarios">
            <h2>Gestión de Usuarios</h2>
            
            <!-- Gestión de Lectores -->
            <div id="lectores">
                <h3>Lectores</h3>
                <ul>
                    <li>Juan Pérez - juan.perez@example.com 
                        <div class="acciones">
                            <button class="btn-accion aceptar">Editar</button>
                            <button class="btn-accion denegar">Eliminar</button>
                        </div>
                    </li>
                    <li>María López - maria.lopez@example.com 
                        <div class="acciones">
                            <button class="btn-accion aceptar">Editar</button>
                            <button class="btn-accion denegar">Eliminar</button>
                        </div>
                    </li>
                </ul>
            </div>
            
            <!-- Gestión de Bibliotecarios -->
            <div id="bibliotecarios">
                <h3>Bibliotecarios</h3>
                <ul>
                    <li>Pedro García - pedro.garcia@example.com 
                        <div class="acciones">
                            <button class="btn-accion aceptar">Editar</button>
                            <button class="btn-accion denegar">Eliminar</button>
                        </div>
                    </li>
                </ul>
            </div>
            
            <div class="boton-login">
                <a href="login.html" class="btn">Crea Nuevo Usuario</a>
            </div>
        </section>
        
    </main>

    <a href="#inicio">
        <img src="../imagenes/flecha.webp" alt="Ir a Inicio" class="boton-fijo">
    </a>   

    <footer>
        <p>&copy; 2024 Biblioteca Virtual. Todos los derechos reservados.</p>
    </footer>

    <script>
        // Función para llenar el formulario de edición y mostrarlo
        function editarLibro(id, titulo, autor, anio, genero, cantidad) {
            document.getElementById('form-editar-libro-' + id).style.display = 'block';  // Mostrar el formulario de edición
        }

        // Confirmación de eliminación
        function confirmarEliminar(id) {
            const confirmacion = confirm("¿Estás seguro de que deseas eliminar este libro?");
            if (confirmacion) {
                // Si la confirmación es correcta, enviamos el formulario para eliminar el libro
                let form = document.createElement('form');
                form.method = 'POST';
                form.action = '';
                let input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'id_libro';
                input.value = id;
                form.appendChild(input);
                let inputEliminar = document.createElement('input');
                inputEliminar.type = 'hidden';
                inputEliminar.name = 'eliminar';
                form.appendChild(inputEliminar);
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>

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

