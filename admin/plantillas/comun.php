<?php
defined('RAIZ') || exit;

// Descargas de canciones: cambia a true para volver a mostrar el enlace
const DESCARGAS = false;

/** Secciones que tienen contenido: solo esas salen en la página y en el menú. */
function secciones_visibles(array $c): array
{
    return array_keys(array_filter([
        'Quiénes somos' => true,
        'Música' => $c['musica']['canciones'] || $c['musica']['colaboraciones'],
        'Servicios' => $c['servicios']['lista'],
        'Videos' => $c['videos']['lista'],
        'Shows' => $c['shows']['lista'],
        'Galería' => $c['galeria']['fotos'],
        'Preguntas' => $c['preguntas']['lista'],
        'Contacto' => true,
    ]));
}

function ancla(string $seccion): string
{
    return strtr(mb_strtolower($seccion), ['é' => 'e', 'ú' => 'u', 'í' => 'i', ' ' => '-']);
}

function encabezado(array $c, string $titulo, string $descripcion, string $base = ''): void
{ ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo) ?></title>
  <meta name="description" content="<?= e($descripcion) ?>">
  <meta name="theme-color" content="#060707">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="es_VE">
  <meta property="og:title" content="<?= e($titulo) ?>">
  <meta property="og:description" content="<?= e($descripcion) ?>">
  <link rel="icon" href="img/icono.svg" type="image/svg+xml">
  <link rel="preload" href="fonts/alegreya-sans-800.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="styles.css">
  <script src="script.js" defer></script>
</head>
<!-- Página generada por el panel (admin/). Los cambios hechos a mano aquí se pierden al guardar. -->
<body>
  <a class="saltar" href="#contenido">Saltar al contenido</a>

  <header class="cabecera">
    <div class="ancho cabecera-fila">
      <a class="marca" href="<?= $base ?>#inicio">
        <img src="logo.jpg" alt="<?= e(rtrim($c['inicio']['marca'], ' ,.')) ?>, ir al inicio" width="2000" height="1547">
      </a>
<?php if ($base === '' && in_array('Música', secciones_visibles($c), true)): ?>
      <div class="reproductor" role="region" aria-label="Reproductor de música" hidden>
        <button class="reproductor-boton" type="button"></button>
        <div class="reproductor-datos">
          <p class="reproductor-titulo" aria-live="polite"></p>
          <input class="reproductor-avance" type="range" min="0" max="100" value="0" step="1" aria-label="Avance de la canción" disabled>
        </div>
        <audio preload="none"></audio>
      </div>
<?php endif ?>
      <button class="menu-boton" type="button" aria-expanded="false" aria-controls="menu">Menú</button>
      <nav id="menu" class="menu" aria-label="Principal">
<?php foreach (secciones_visibles($c) as $s): ?>
        <a href="<?= $base ?>#<?= ancla($s) ?>"><?= $s ?></a>
<?php endforeach ?>
      </nav>
    </div>
  </header>
<?php }

function pie_pagina(array $c, string $enlace, string $texto): void
{ ?>
        <footer class="ancho pie">
          <p>© <span id="anio"><?= date('Y') ?></span> <?= e($c['general']['empresa']) ?></p>
          <a href="<?= $enlace ?>"><?= $texto ?></a>
        </footer>
<?php }

function lista_canciones(array $canciones): void
{ ?>
        <ul class="canciones">
<?php foreach ($canciones as $x): $portada = $x['portada'] ?: 'img/portadas/logo.webp'; ?>
          <li>
            <img src="<?= e($portada) ?>" alt="" <?= medidas($portada) ?> loading="lazy">
            <div><h4><?= e($x['titulo']) ?></h4><?php if ($x['credito']): ?><p><?= e($x['credito']) ?></p><?php endif ?></div>
            <button class="tocar" type="button" data-audio="<?= e($x['audio']) ?>" data-titulo="<?= e($x['titulo']) ?>" aria-label="Escuchar <?= e($x['titulo']) ?>"></button>
<?php if (DESCARGAS): ?>
            <a href="<?= e($x['audio']) ?>" download aria-label="Descargar <?= e($x['titulo']) ?>">Descargar</a>
<?php endif ?>
          </li>
<?php endforeach ?>
        </ul>
<?php }

/** Capítulos plegables de una biografía. Los que no tienen texto avisan que falta. */
function capitulos(array $temas): void
{
    if (!$temas) {
        return;
    } ?>
          <div class="capitulos">
<?php foreach ($temas as $x): ?>
            <details>
              <summary><h3><?= e($x['titulo']) ?></h3></summary>
<?php foreach (parrafos($x['texto']) ?: ['Próximamente.'] as $p): ?>
              <p><?= e($p) ?></p>
<?php endforeach ?>
            </details>
<?php endforeach ?>
          </div>
<?php }
