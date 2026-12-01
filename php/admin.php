<?php
//Declarar el uso estricto de tipos
declare(strict_types=1);
//Cargar controladorAdmin.php
require_once 'controladorAdmin.php';
//Crear instancia de la clase ControladorAdmin
$controlador = new ControladorAdmin();
//Invocar al metodo para obtener el contenido completo que se incorpora a <main> de Admin
$contenidoMain = $controlador->obtenerContenidoMain();
?>
<!DOCTYPE HTML>

<html lang="es">
<head>
    <!-- Datos que describen el documento -->
    <meta charset="UTF-8" />
    <title>LaVuelta2026: Administración</title>

    <meta name="author" content="David González" />
    <meta name="description" content="Documento admin.php del proyecto LaVuelta2026: administración de la base de datos" />

    <meta name ="viewport" content ="width=device-width, initial-scale=1.0" />

    <script defer src="../js/menu.js"></script>
    <script defer src="../js/buscador.js"></script>

    <!--Enlace a las hojas de estilo-->
    <link rel="stylesheet" type="text/css" href="../estilo/estilo.css" />
    <link rel="stylesheet" type="text/css" href="../estilo/layout.css" />
    <link rel="icon" href="../multimedia/favicon.ico" />
</head>

<body>
    <!-- contenido de admin.php  -->
    <header>
        <h1><a href="../index.html">LaVuelta2026</a></h1>
        <button type="button" aria-label="Abrir menú de navegación" aria-expanded="false">☰</button>
        <nav>
            <a href="../index.html" title="Menú de inicio">Inicio</a>
            <a href="../ciclista.html" title="Información sobre el ciclista">Ciclista</a>
            <a href="../equipo.html" title="Información sobre el equipo">Equipo</a>
            <a href="../etapa.html" title="Información sobre la etapa">Etapa</a>
            <a href="../meteorologia.html" title="Información sobre la meteorología">Meteorología</a>
            <a href="../clasificaciones.php" title="Información sobre las clasificaciones">Clasificaciones</a>
            <a href="../juegos.html" title="Juegos relacionados">Juegos</a>
            <a href="../ayuda.html" title="Ayuda de la página">Ayuda</a>
        </nav>
    </header>

    <!-- Herramientas -->
    <div>
        <search aria-label="Buscador">
            <label for="busqueda"><img src="../multimedia/buscador.png" alt="icono lupa" width="16" height="16"/></label>
            <input type="search" id="busqueda" aria-label="Buscar" placeholder="Buscar..." />
        </search>

        <a aria-current="page" href="admin.php" title="Acceso al área de administración"><img src="../multimedia/admin.png" alt="icono admin" width="16" height="16"/>Admin</a>
    </div>

    <nav aria-label="migas">
        <ol>
            <li><a href="../index.html">Inicio</a></li>
            <li>>></li>
            <li>Admin</li>
        </ol>
    </nav>

    <main>
        <?= $contenidoMain ?>
    </main>

    <footer>
        <p>David González González</p>
        <address><a href="mailto:UO291047@uniovi.es">UO291047@uniovi.es</a></address>
    </footer>
</body>
</html>
