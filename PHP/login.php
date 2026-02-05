<?php
session_start();
include "bd_config.php";
include "funciones.php";

$mensaje_error = '';

// Obtener configuraciones globales
$config = obtenerConfiguracion($conn);

// Determinar tema
$tema = isset($config['tema_aplicacion']) && $config['tema_aplicacion'] === 'oscuro' ? 'tema-oscuro' : 'tema-claro';

// Manejo de la validación al enviar el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo_electronico = $_POST['correoUsuario'] ?? '';
    $contrasena = $_POST['contrasena'] ?? '';

    // Consultar en la base de datos si existe el usuario con el correo y la contrasena
    $sql = "SELECT * FROM usuarios WHERE correo_electronico = ? OR nombre_usuario = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $correo_electronico, $correo_electronico);
    $stmt->execute();
    $resultado = $stmt->get_result();

    // Verificar si el correo existe en la base de datos
    if ($resultado->num_rows > 0) {
        $usuario = $resultado->fetch_assoc();
        // Verificar si la contrasena coincide 
        if ($contrasena === $usuario['contrasena']) {
            // Iniciar sesión y redirigir al administrador si las credenciales son correctas
            $_SESSION['nombre_usuario'] = $usuario['nombre_usuario'];  // Guardamos el nombre de usuario en la sesión
            $_SESSION['correo_electronico'] = $usuario['correo_electronico'];  
            $_SESSION['tipo'] = $usuario['tipo'];

            // Redirigir según el tipo de usuario
            if ($usuario['tipo'] === 'lector') {
                header("Location: registrado.php");
            } elseif ($usuario['tipo'] === 'bibliotecario') {
                header("Location: bibliotecario.php");
            } elseif ($usuario['tipo'] === 'admin') {
                header("Location: admin.php");
            }

            exit;
        } else {
            $mensaje_error = 'contrasena incorrecta. Inténtalo de nuevo.';
        }
    } else {
        $mensaje_error = 'Correo electrónico o nombre de usuario no encontrado. Inténtalo de nuevo.';
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio de Sesión - <?php echo htmlspecialchars($config['nombre_aplicacion'] ?? 'Biblioteca Virtual'); ?></title>
    <link rel="stylesheet" href="../css/registro.css">
</head>
<body class="<?php echo $tema; ?>">
    <header>
        <h1>Inicia Sesión en la <?php echo htmlspecialchars($config['nombre_aplicacion'] ?? 'Biblioteca Virtual'); ?></h1>
    </header>

    <main>
        <section id="formulario-registro">
            <h2>Accede a tu cuenta</h2>

            <?php if ($mensaje_error): ?>
                <div class="mensaje_error"><?php echo $mensaje_error; ?></div>
            <?php endif; ?>

            <form action="login.php" method="POST">
                <div class="campo">
                    <label for="correoUsuario">Correo electrónico o nombre de usuario:</label>
                    <input type="text" id="correoUsuario" name="correoUsuario" required>
                </div>
                <div class="campo">
                    <label for="contrasena1">contrasena:</label>
                    <input type="password" id="contrasena1" name="contrasena" required>
                    <button type="button" id="togglePassword">Mostrar</button>
                </div>
                <div class="campo">
                    <label for="contrasena2">Repetir contrasena:</label>
                    <input type="password" id="contrasena2" name="contrasena" required>
                    <button type="button" id="toggleRepeatPassword">Mostrar</button>
                </div>
                
                <div class="boton-login">
                     <button type="submit" class="btn">Iniciar Sesión</button>
                </div>

                 <div class="botones">
                                   <p>¿No tienes cuenta? <a href="../PHP/registro.php">Regístrate aquí</a></p>
                                   <p><a href="../index.php">Inicio</a></p>
                               </div>
            </form>
        </section>
    </main>

    <footer>
        <p>&copy; 2024 Biblioteca Virtual. Todos los derechos reservados.</p>
    </footer>

    <script>
        // Script para mostrar u ocultar la contrasena
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordField = document.getElementById('contrasena');
            const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordField.setAttribute('type', type);
            this.textContent = type === 'password' ? 'Mostrar' : 'Ocultar';
        });
    </script>
    
    <script>
        // Script para mostrar u ocultar la contrasena
        document.getElementById('toggleRepeatPassword').addEventListener('click', function() {
            const passwordField = document.getElementById('contrasena');
            const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordField.setAttribute('type', type);
            this.textContent = type === 'password' ? 'Mostrar' : 'Ocultar';
        });
    </script>
</body>
</html>
