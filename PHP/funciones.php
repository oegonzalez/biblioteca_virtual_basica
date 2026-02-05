<?php

// Función para verificar si el libro está en posesión del usuario
function libroEnPosesion($conn, $libro_id, $nombre_usuario) {
    $sql = "
        SELECT 1 
        FROM prestamos p 
        WHERE p.libro_id = ? AND p.usuario_nombre_usuario = ? AND p.estado = 'en posesión' AND p.fecha_devolucion IS NULL
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('is', $libro_id, $nombre_usuario);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->num_rows > 0;  // Retorna true si el libro está en posesión
}

// Función para realizar la búsqueda de libros
function buscarLibros($conn, $busqueda) {
    $sql = "SELECT * FROM libros WHERE nombre LIKE ? OR autor LIKE ? OR anio LIKE ? OR genero LIKE ?";
    $stmt = $conn->prepare($sql);
    $likeBusqueda = "%$busqueda%";
    $stmt->bind_param('ssss', $likeBusqueda, $likeBusqueda, $likeBusqueda, $likeBusqueda);
    $stmt->execute();
    return $stmt->get_result();
}

// Función para obtener el historial de préstamos
function obtenerHistorial($conn, $nombre_usuario) {
    $sql = "
        SELECT 
            l.nombre AS nombre_libro,
            p.fecha_inicio,
            p.fecha_devolucion,
            p.estado
        FROM prestamos p
        JOIN libros l ON p.libro_id = l.id
        WHERE p.usuario_nombre_usuario = ?
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $nombre_usuario);  // Vinculamos el nombre de usuario
    $stmt->execute();
    return $stmt->get_result();
}

// Función para obtener los libros en posesión del usuario
function obtenerLibrosEnPosesion($conn, $nombre_usuario) {
    $sql = "
        SELECT 
            l.id AS libro_id,
            l.nombre AS nombre_libro,
            l.autor,
            l.anio,
            l.genero,
            p.fecha_inicio
        FROM prestamos p
        JOIN libros l ON p.libro_id = l.id
        WHERE p.usuario_nombre_usuario = ? AND p.estado = 'en posesión' AND p.fecha_devolucion IS NULL
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $nombre_usuario);
    $stmt->execute();
    return $stmt->get_result();  // Devolver el resultado
}


// Función para validar y sanitizar los datos del formulario
function validarDatos($data) {
    return htmlspecialchars(trim($data));
}

// Función para agregar el libro a la base de datos
function agregarLibro($conn, $titulo, $autor, $anio_publicacion, $genero, $cantidad) {
    // Preparamos la consulta SQL para agregar el libro
    $sql = "INSERT INTO libros (nombre, autor, anio, genero, stock) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);

    // Verificamos si la preparación de la consulta fue exitosa
    if (!$stmt) {
        return "Error al preparar la consulta: " . $conn->error;
    }

    // Vinculamos los parámetros
    $stmt->bind_param("ssssi", $titulo, $autor, $anio_publicacion, $genero, $cantidad);

    // Ejecutamos la consulta
    if ($stmt->execute()) {
        return "Libro agregado correctamente";
    } else {
        return "Error al agregar el libro: " . $stmt->error;
    }
}

// Función para editar un libro
function editarLibro($conn, $id_libro, $titulo, $autor, $anio_publicacion, $genero, $cantidad) {
    $sql = "UPDATE libros SET nombre = ?, autor = ?, anio = ?, genero = ?, stock = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ssssii', $titulo, $autor, $anio_publicacion, $genero, $cantidad, $id_libro);
    if ($stmt->execute()) {
        return "Libro editado correctamente.";
    } else {
        return "Error al editar el libro: " . $stmt->error;
    }
}

// Función para eliminar un libro
function eliminarLibro($conn, $id_libro) {
    $sql = "DELETE FROM libros WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $id_libro);
    if ($stmt->execute()) {
        return "Libro eliminado correctamente.";
    } else {
        return "Error al eliminar el libro: " . $stmt->error;
    }
}

function obtenerEstadisticasDeUso($conn) {
    $stmt = $conn->prepare("
        SELECT l.nombre, l.autor, COUNT(p.id) AS veces_prestado, 
               (SELECT COUNT(*) FROM reservar r WHERE r.libro_id = l.id) AS veces_reservado,
               l.stock
        FROM libros l
        LEFT JOIN prestamos p ON p.libro_id = l.id
        GROUP BY l.id
    ");
    $stmt->execute();
    return $stmt->get_result();
}


// Obtener configuración actual
function obtenerConfiguracion($conn) {
    $sql = "SELECT clave, valor FROM configuracion";
    $result = $conn->query($sql);

    $config = [];
    while ($row = $result->fetch_assoc()) {
        $config[$row['clave']] = $row['valor'];
    }

    return $config;
}

// Guardar configuración
function guardarConfiguracion($conn, $nombre_aplicacion, $tema_aplicacion) {

    // Actualizar el nombre de la aplicación
    $sql1 = "UPDATE configuracion SET valor = ? WHERE clave = 'nombre_aplicacion'";
    $stmt1 = $conn->prepare($sql1);
    $stmt1->bind_param("s", $nombre_aplicacion);
    $stmt1->execute();

    // Actualizar el tema de la aplicación
    $sql2 = "UPDATE configuracion SET valor = ? WHERE clave = 'tema_aplicacion'";
    $stmt2 = $conn->prepare($sql2);
    $stmt2->bind_param("s", $tema_aplicacion);
    $stmt2->execute();

    $stmt1->close();
    $stmt2->close();

    return true;
}