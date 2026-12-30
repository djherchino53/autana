<?php
defined('RAIZ') || exit;

$t = $c['trayectoria'];
encabezado($c, $c['general']['titulo_trayectoria'], $c['general']['descripcion_trayectoria'], 'index.html');
?>

  <main id="contenido" tabindex="-1">
    <div id="inicio" class="portada-interna">
      <div class="ancho">
        <h1><?= e($t['titulo']) ?></h1>
<?php if ($t['intro']): ?>
        <p><?= nl2br(e($t['intro']), false) ?></p>
<?php endif ?>
      </div>
    </div>

    <article class="seccion">
      <div class="ancho relato">
        <img src="<?= e($t['foto']) ?>" alt="Retrato de <?= e($t['nombre']) ?>" <?= medidas($t['foto']) ?>>
        <div>
          <h2><?= e($t['nombre']) ?></h2>
<?php foreach (parrafos($t['texto'] ?? '') as $p): ?>
          <p><?= e($p) ?></p>
<?php endforeach ?>
<?php capitulos($t['temas']) ?>
        </div>
      </div>
    </article>
<?php foreach ($t['personas'] as $i => $x): ?>

    <article class="seccion<?= $i % 2 ? '' : ' seccion-servicios' ?>">
      <div class="ancho relato">
        <img src="<?= e($x['foto']) ?>" alt="Retrato de <?= e($x['nombre']) ?>" <?= medidas($x['foto']) ?> loading="lazy">
        <div>
          <h2><?= e($x['nombre']) ?></h2>
<?php foreach (parrafos($x['texto']) as $p): ?>
          <p><?= e($p) ?></p>
<?php endforeach ?>
<?php capitulos($x['temas'] ?? []) ?>
        </div>
      </div>
    </article>
<?php endforeach ?>
  </main>

  <div class="contacto-fondo">
<?php pie_pagina($c, 'index.html#contacto', 'Ir a contacto') ?>
  </div>
</body>
</html>
