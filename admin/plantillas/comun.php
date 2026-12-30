<?php
defined('RAIZ') || exit;

// Descargas de canciones: cambia a true para volver a mostrar el enlace
const DESCARGAS = false;

// Dirección pública. Si cambia (por ejemplo, con un dominio propio), actualiza también robots.txt y sitemap.xml
const SITIO = 'https://autana-records.vercel.app/';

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

/** Datos de la empresa y la agrupación en el formato que leen los buscadores (schema.org). */
function datos_buscadores(array $c): string
{
    $contacto = $c['contacto'];
    $empresa = [
        '@type' => 'Organization',
        '@id' => SITIO . '#empresa',
        'name' => rtrim($c['inicio']['marca'], ' ,.'),
        'legalName' => $c['general']['empresa'],
        'url' => SITIO,
        'logo' => SITIO . 'logo.jpg',
        'image' => SITIO . 'img/compartir.jpg',
        'description' => $c['general']['descripcion'],
        'telephone' => $contacto['telefono'],
        'email' => $contacto['correos'][0]['correo'] ?? '',
        'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Ocumare del Tuy', 'addressRegion' => 'Miranda', 'postalCode' => '1209', 'addressCountry' => 'VE'],
        'sameAs' => array_column($contacto['redes'], 'url'),
    ];
    $grafo = [
        ['@type' => 'WebSite', '@id' => SITIO . '#sitio', 'url' => SITIO, 'name' => $empresa['name'], 'alternateName' => $c['general']['empresa'], 'inLanguage' => 'es', 'publisher' => ['@id' => $empresa['@id']]],
        array_filter($empresa),
    ];
    if ($c['quienes']['integrantes']) {
        $grafo[] = [
            '@type' => 'MusicGroup',
            '@id' => SITIO . '#agrupacion',
            'name' => $c['quienes']['agrupacion'],
            'url' => SITIO . '#quienes-somos',
            'image' => SITIO . $c['quienes']['foto'],
            'member' => array_map(static fn (array $x): array => [
                '@type' => 'Person',
                'name' => $x['nombre'],
                'description' => $x['texto'],
                'image' => SITIO . $x['foto'],
            ], array_values($c['quienes']['integrantes'])),
        ];
    }
    // JSON_HEX_TAG impide que un texto del panel cierre la etiqueta <script>
    return json_encode(['@context' => 'https://schema.org', '@graph' => $grafo], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR);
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
  <link rel="canonical" href="<?= $url = SITIO . ($base === '' ? '' : 'trayectoria.html') ?>">
<?php if (!empty($c['general']['verificacion'])): ?>
  <meta name="google-site-verification" content="<?= e($c['general']['verificacion']) ?>">
<?php endif ?>
  <meta name="theme-color" content="#060707">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="es_VE">
  <meta property="og:title" content="<?= e($titulo) ?>">
  <meta property="og:description" content="<?= e($descripcion) ?>">
  <meta property="og:site_name" content="<?= e(rtrim($c['inicio']['marca'], ' ,.')) ?>">
  <meta property="og:url" content="<?= $url ?>">
  <meta property="og:image" content="<?= SITIO ?>img/compartir.jpg">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta property="og:image:alt" content="Logo de <?= e(rtrim($c['inicio']['marca'], ' ,.')) ?>">
  <meta name="twitter:card" content="summary_large_image">
  <link rel="icon" href="img/icono.svg" type="image/svg+xml">
  <link rel="preload" href="fonts/alegreya-sans-800.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="styles.css">
  <script src="script.js" defer></script>
<?php if ($base === ''): ?>
  <script type="application/ld+json"><?= datos_buscadores($c) ?></script>
<?php endif ?>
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
        <a href="<?= $base ?>#<?= ancla($s) ?>" data-texto="<?= $s ?>"><?= $s ?></a>
<?php endforeach ?>
      </nav>
    </div>
  </header>
<?php }

function enlace_whatsapp(string $telefono, string $mensaje): string
{
    return 'https://wa.me/' . solo_digitos($telefono) . ($mensaje === '' ? '' : '?text=' . rawurlencode($mensaje));
}

/** Atributos del enlace de un número: abre WhatsApp, o llama si es un fijo de Venezuela (+58 2…), que no lo tiene. */
function atributos_telefono(string $telefono, string $mensaje): string
{
    if (str_starts_with(solo_digitos($telefono), '582')) {
        return 'href="tel:+' . solo_digitos($telefono) . '"';
    }
    return 'href="' . enlace_whatsapp($telefono, $mensaje) . '" target="_blank" rel="noopener" title="Escribir por WhatsApp"';
}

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
