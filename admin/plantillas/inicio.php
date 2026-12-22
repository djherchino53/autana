<?php
defined('RAIZ') || exit;

['inicio' => $inicio, 'quienes' => $quienes, 'musica' => $musica, 'videos' => $videos, 'shows' => $shows, 'contacto' => $contacto] = $c;
$fotos = $c['galeria']['fotos'];
$visibles = secciones_visibles($c);
$ver = static fn (string $s): bool => in_array($s, $visibles, true);
encabezado($c, $c['general']['titulo'], $c['general']['descripcion']);
?>

  <main id="contenido" tabindex="-1">
    <section id="inicio" class="inicio">
      <canvas id="cumbre" class="cumbre" aria-hidden="true"></canvas>
<?php if (!empty($inicio['caras'])): ?>
      <div class="caras" aria-hidden="true" style="--total: <?= count($inicio['caras']) ?>">
<?php foreach (array_values($inicio['caras']) as $i => $x): ?>
        <img src="<?= e($x['foto']) ?>" alt="" <?= medidas($x['foto']) ?> style="--turno: <?= $i ?>">
<?php endforeach ?>
      </div>
<?php endif ?>
      <div class="ancho inicio-texto">
        <h1><span class="nombre"><?= e($inicio['marca']) ?></span> <?= e($inicio['frase']) ?></h1>
        <div>
          <p><?= nl2br(e($inicio['texto']), false) ?></p>
          <div class="botones">
<?php if ($ver('Música')): ?>
            <a class="boton" href="#musica">Escuchar la música</a>
<?php endif ?>
            <a class="enlace" href="#contacto">Contratar</a>
          </div>
        </div>
      </div>
    </section>

    <section id="quienes-somos" class="seccion">
      <div class="ancho">
        <div class="quienes">
          <div>
            <h2>Quiénes somos</h2>
            <p class="entrada"><?= nl2br(e($quienes['entrada']), false) ?></p>
<?php foreach (parrafos($quienes['texto']) as $p): ?>
            <p><?= e($p) ?></p>
<?php endforeach ?>
            <p><a href="trayectoria.html">Leer la trayectoria completa</a></p>
          </div>
          <img class="foto" src="<?= e($quienes['foto']) ?>" alt="<?= e($quienes['foto_texto']) ?>" <?= medidas($quienes['foto']) ?> loading="lazy">
        </div>
<?php if ($quienes['integrantes']): ?>

        <h3 class="subtitulo"><?= e($quienes['agrupacion']) ?></h3>
        <ul class="integrantes">
<?php foreach ($quienes['integrantes'] as $x): ?>
          <li>
            <img src="<?= e($x['foto']) ?>" alt="Retrato de <?= e($x['nombre']) ?>" <?= medidas($x['foto']) ?> loading="lazy">
            <h4><?= e($x['nombre']) ?></h4>
            <p><?= nl2br(e($x['texto']), false) ?></p>
          </li>
<?php endforeach ?>
        </ul>
<?php endif ?>
      </div>
    </section>
<?php if ($ver('Música')): ?>

    <section id="musica" class="seccion oscura">
      <div class="ancho">
        <h2>Música</h2>
<?php foreach (['Canciones' => $musica['canciones'], 'Colaboraciones y remixes' => $musica['colaboraciones']] as $titulo => $canciones): if ($canciones): ?>
        <h3 class="subtitulo"><?= $titulo ?></h3>
<?php lista_canciones($canciones); endif; endforeach ?>
<?php if ($musica['mixtape_titulo']): ?>

        <h3 class="subtitulo"><?= e($musica['mixtape_titulo']) ?></h3>
        <div class="mixtape">
<?php foreach ($musica['mixtape_fotos'] as $x): ?>
          <img src="<?= e($x['foto']) ?>" alt="<?= e($x['texto']) ?>" <?= medidas($x['foto']) ?> loading="lazy">
<?php endforeach ?>
          <p><?= nl2br(e($musica['mixtape_texto']), false) ?></p>
        </div>
<?php endif ?>
      </div>
    </section>
<?php endif ?>
<?php if ($ver('Servicios')): ?>

    <section id="servicios" class="seccion seccion-servicios">
      <div class="ancho">
        <h2>Servicios</h2>
        <div class="servicios">
<?php foreach ($c['servicios']['lista'] as $x): ?>
          <article>
            <h3><?= e($x['titulo']) ?></h3>
            <p><?= nl2br(e($x['texto']), false) ?></p>
          </article>
<?php endforeach ?>
        </div>
      </div>
    </section>
<?php endif ?>
<?php if ($ver('Videos')): ?>

    <section id="videos" class="seccion">
      <div class="ancho">
        <h2>Videos</h2>
        <ul class="videos">
<?php foreach ($videos['lista'] as $x): ?>
          <li>
            <a class="video" href="https://www.youtube.com/watch?v=<?= e($x['video']) ?>" data-video="<?= e($x['video']) ?>" target="_blank" rel="noopener" aria-label="Ver video: <?= e($x['titulo']) ?>">
              <img src="img/videos/<?= e($x['video']) ?>.webp" alt="" width="480" height="270" loading="lazy">
            </a>
            <h3><?= e($x['titulo']) ?></h3>
<?php if ($x['texto']): ?>
            <p><?= e($x['texto']) ?></p>
<?php endif ?>
          </li>
<?php endforeach ?>
        </ul>
<?php if ($videos['canal']): ?>
        <p class="mas"><a href="<?= e($videos['canal']) ?>" target="_blank" rel="noopener">Ver el canal de YouTube</a></p>
<?php endif ?>
      </div>
    </section>
<?php endif ?>
<?php if ($ver('Shows')): ?>

    <section id="shows" class="seccion seccion-servicios">
      <div class="ancho preguntas">
        <div>
          <h2>Shows</h2>
          <p class="entrada"><?= nl2br(e($shows['intro']), false) ?></p>
<?php if ($shows['apoyo']): ?>
          <p><?= nl2br(e($shows['apoyo']), false) ?></p>
<?php endif ?>
        </div>
        <ol class="shows">
<?php foreach ($shows['lista'] as $x): ?>
          <li>
<?php if ($x['fecha']): ?>
            <time datetime="<?= e($x['fecha']) ?>"><?= fecha_larga($x['fecha']) ?></time>
<?php else: ?>
            <span class="fecha"><?= e($x['fecha_texto']) ?></span>
<?php endif ?>
            <div><h3><?= e($x['lugar']) ?></h3><?php if ($x['texto']): ?><p><?= nl2br(e($x['texto']), false) ?></p><?php endif ?></div>
          </li>
<?php endforeach ?>
        </ol>
      </div>
    </section>
<?php endif ?>
<?php if ($ver('Galería')): ?>

    <section id="galeria" class="seccion">
      <div class="ancho">
        <h2>Galería</h2>
        <ul class="galeria" id="fotos">
<?php foreach ($fotos as $x): $mini = miniatura($x['foto']); ?>
          <li><a href="<?= e($x['foto']) ?>"><img src="<?= e($mini) ?>" alt="<?= e($x['texto']) ?>" <?= medidas($mini) ?> loading="lazy"></a></li>
<?php endforeach ?>
        </ul>
        <button class="ver-mas" type="button" hidden aria-controls="fotos">Ver las <?= count($fotos) ?> fotos</button>
      </div>
    </section>
<?php endif ?>
<?php if ($ver('Preguntas')): ?>

    <section id="preguntas" class="seccion seccion-preguntas">
      <div class="ancho preguntas">
        <h2>Preguntas frecuentes</h2>
        <div>
<?php foreach ($c['preguntas']['lista'] as $i => $x): ?>
          <details<?= $i === 0 ? ' open' : '' ?>>
            <summary><?= e($x['pregunta']) ?></summary>
            <p><?= nl2br(e($x['respuesta']), false) ?></p>
          </details>
<?php endforeach ?>
        </div>
      </div>
    </section>
<?php endif ?>

    <section id="contacto" class="contacto">
      <svg class="contacto-cerro" viewBox="0 0 2000 910" aria-hidden="true" focusable="false">
        <path
          d="M0 910L85 903 175 835 210 675 240 590 270 535 300 435 330 295 337 85 410 30 480 15 540 0 580 25 650 45 800 43 840 75 880 185 910 190 975 220 1030 160 1080 155 1100 190 1150 215 1180 260 1240 290 1330 320 1490 317 1590 340 1680 445 1720 545 1775 695 1800 745 1880 795 1940 850 2000 910Z" />
      </svg>
      <div class="contacto-fondo">
        <div class="ancho contacto-fila">
          <div>
            <h2>Contacto</h2>
            <p><?= nl2br(e($contacto['intro']), false) ?></p>
<?php if ($contacto['direccion']): ?>
            <p class="direccion"><?= str_replace("\n", '', nl2br(e($contacto['direccion']), false)) ?></p>
<?php endif ?>
<?php if ($contacto['redes']): ?>
            <p class="redes">
<?php foreach ($contacto['redes'] as $x): ?>
              <a href="<?= e($x['url']) ?>" target="_blank" rel="noopener"><?= e($x['nombre']) ?></a>
<?php endforeach ?>
            </p>
<?php endif ?>
          </div>
          <div>
            <address>
<?php if ($contacto['whatsapp']): ?>
              <a href="https://wa.me/<?= solo_digitos($contacto['whatsapp']) ?><?= $contacto['whatsapp_mensaje'] ? '?text=' . rawurlencode($contacto['whatsapp_mensaje']) : '' ?>" target="_blank" rel="noopener"><span>WhatsApp</span> Enviar un mensaje</a>
<?php endif ?>
<?php if ($contacto['telefono']): ?>
              <a href="tel:+<?= solo_digitos($contacto['telefono']) ?>"><span>Teléfono</span> <?= e($contacto['telefono']) ?></a>
<?php endif ?>
<?php foreach ($contacto['correos'] as $i => $x): ?>
              <a href="mailto:<?= e($x['correo']) ?>"><span>Correo<?= $i ? ' ' . ($i + 1) : '' ?></span> <?= e($x['correo']) ?></a>
<?php endforeach ?>
            </address>
<?php if ($contacto['promotores']): ?>
            <h3 class="subtitulo">Promotores autorizados</h3>
            <dl class="promotores">
<?php foreach ($contacto['promotores'] as $x): ?>
              <div><dt><?= e($x['zona']) ?></dt><dd><?= e($x['nombre']) ?>: <?= implode(', ', array_map(static fn ($t) => '<a href="tel:+' . solo_digitos($t) . '">' . e($t) . '</a>', explode(', ', $x['telefonos']))) ?></dd></div>
<?php endforeach ?>
            </dl>
<?php endif ?>
          </div>
        </div>
<?php pie_pagina($c, '#inicio', 'Volver al inicio') ?>
      </div>
    </section>
  </main>

  <div class="reproductor" role="region" aria-label="Reproductor de música" hidden>
    <div class="ancho">
      <p class="reproductor-titulo" aria-live="polite"></p>
      <audio controls<?= DESCARGAS ? '' : ' controlslist="nodownload"' ?> preload="none"></audio>
      <button class="reproductor-cerrar" type="button">Cerrar</button>
    </div>
  </div>

  <dialog class="visor" aria-label="Foto ampliada">
    <img src="data:," alt="">
    <p class="visor-pie" aria-live="polite"></p>
    <div class="visor-botones">
      <button type="button" data-paso="-1">Anterior</button>
      <button type="button" data-paso="1">Siguiente</button>
      <button type="button" data-cerrar>Cerrar</button>
    </div>
  </dialog>
</body>
</html>
