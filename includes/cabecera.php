<?php
/**
 * cabecera.php
 * Parte común de TODAS las páginas: <head>, menú superior y apertura de <main>.
 * Se cierra con pie.php. Así el diseño vive en un solo lugar.
 *
 * Variables que la página define ANTES de incluir este archivo:
 *   $tituloPagina  texto de la pestaña del navegador
 *   $paginaActiva  'inicio' | 'productos' | 'movimientos' (resalta el menú)
 *   $layout        'app' (por defecto, con menú) o 'auth' (login, sin menú)
 */
$tituloPagina = $tituloPagina ?? 'TecnoStock';
$paginaActiva = $paginaActiva ?? '';
$layout       = $layout ?? 'app';
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($tituloPagina) ?> - TecnoStock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/estilos.css?v=<?= (int) @filemtime(__DIR__ . "/../assets/css/estilos.css") ?>" rel="stylesheet">
    <!-- Se carga aquí (y no al final) para aplicar el tema antes de pintar la página y evitar el "parpadeo" -->
    <script src="<?= BASE_URL ?>/assets/js/tema.js?v=<?= (int) @filemtime(__DIR__ . "/../assets/js/tema.js") ?>"></script>
</head>
<body class="<?= $layout === 'auth' ? 'ts-auth' : '' ?>">
<a class="ts-saltar" href="#contenido">Saltar al contenido</a>

<?php if ($layout === 'app') { require __DIR__ . '/navbar.php'; } ?>

<main id="contenido" class="<?= $layout === 'app' ? 'container ts-main' : '' ?>">
