<?php
/** Panel de Autana Records: entrada, formularios y cuenta. */
require __DIR__ . '/lib.php';
require __DIR__ . '/correo.php';

header("Content-Security-Policy: default-src 'self'; img-src 'self' blob: data:; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

const SESION_SEGUNDOS = 7200;
ini_set('session.gc_maxlifetime', (string) SESION_SEGUNDOS);
ini_set('session.use_strict_mode', '1');
session_name('autana_panel');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Strict',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();
$_SESSION['ficha'] ??= bin2hex(random_bytes(32));

$metodo_post = $_SERVER['REQUEST_METHOD'] === 'POST';
$esquema = esquema();
$ver = is_string($_GET['ver'] ?? null) ? $_GET['ver'] : 'inicio';
$errores = [];
$aviso = '';

function ir(string $a = ''): never
{
    header('Location: index.php' . ($a ? "?ver=$a" : ''));
    exit;
}

function avisar(string $texto): void
{
    $_SESSION['listo'] = $texto;
}

/** Texto enviado por formulario; ignora arreglos. */
function campo_post(string $nombre): string
{
    return is_string($_POST[$nombre] ?? null) ? $_POST[$nombre] : '';
}

/* ---------- Sesión ---------- */

$usuario = leer_usuario();
$dentro = $usuario
    && hash_equals($usuario['clave'], $_SESSION['clave'] ?? '')
    && time() - ($_SESSION['visto'] ?? 0) < SESION_SEGUNDOS;
if ($dentro) {
    $_SESSION['visto'] = time();
}
if (isset($_GET['latido'])) { // mantiene la sesión mientras se edita
    http_response_code($dentro ? 204 : 401);
    exit;
}

function abrir_sesion(array $usuario): void
{
    session_regenerate_id(true);
    $_SESSION['clave'] = $usuario['clave'];
    $_SESSION['visto'] = time();
    $_SESSION['ficha'] = bin2hex(random_bytes(32));
}

/* ---------- Acciones ---------- */

if ($metodo_post) {
    // Si el envío supera el máximo del servidor, PHP descarta todo el formulario
    $demasiado = !$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
    if ($demasiado) {
        $aviso = 'No se guardó nada: los archivos juntos pesan demasiado (máx. ' . peso_legible(bytes_ini(ini_get('post_max_size'))) . ' por vez). Súbelos en partes.';
    } elseif (!hash_equals($_SESSION['ficha'], campo_post('ficha'))) {
        $aviso = 'La página estuvo abierta demasiado tiempo y no se guardó nada. Inténtalo de nuevo.';
    } else {
        try {
            $accion = campo_post('accion');
            if (!$dentro) {
                if ($accion === 'crear' && !$usuario && es_local($_SERVER)) {
                    $errores = guardar_usuario(campo_post('usuario'), campo_post('correo'), campo_post('clave'), campo_post('repetida'));
                    if (!$errores) {
                        abrir_sesion(leer_usuario());
                        avisar('Usuario creado. Ya puedes editar el sitio.');
                        ir();
                    }
                } elseif ($accion === 'entrar' && $usuario) {
                    $aviso = intentar_acceso(campo_post('usuario'), campo_post('clave'), $_SERVER['REMOTE_ADDR'] ?? '') ?? '';
                    if ($aviso === '') {
                        abrir_sesion($usuario);
                        ir(isset($esquema[$ver]) || $ver === 'cuenta' ? $ver : '');
                    }
                } elseif ($accion === 'pedir_codigo' && $usuario) {
                    $config = leer_correo();
                    if (!$config || !$usuario['correo']) {
                        ir('recuperar');
                    }
                    registrar_envio();
                    [$codigo, $guardado] = crear_codigo($usuario);
                    enviar_correo($config, $usuario['correo'], 'Código para entrar al panel',
                        "Tu código para crear una contraseña nueva es:\n\n$codigo\n\nVence en " . CODIGO_MINUTOS . " minutos. Escríbelo en la misma ventana donde lo pediste.\n\nSi no lo pediste tú, ignora este correo: tu contraseña sigue igual. No compartas el código con nadie.\n");
                    $_SESSION['recuperar'] = $guardado;
                    avisar('Código enviado al correo de recuperación. Puede tardar un par de minutos; revisa también el correo no deseado.');
                    ir('recuperar');
                } elseif ($accion === 'usar_codigo' && $usuario && isset($_SESSION['recuperar'])) {
                    $motivo = revisar_codigo($_SESSION['recuperar'], campo_post('codigo'), $usuario);
                    if ($motivo) {
                        $errores['codigo'] = $motivo;
                    } else {
                        $errores = guardar_usuario($usuario['usuario'], $usuario['correo'], campo_post('clave'), campo_post('repetida'));
                        if (!$errores) {
                            unset($_SESSION['recuperar']);
                            abrir_sesion(leer_usuario());
                            avisar('Contraseña cambiada. Ya estás dentro del panel.');
                            ir();
                        }
                    }
                } else {
                    $aviso = 'Tu sesión se cerró y no se guardó nada. Entra de nuevo.';
                }
            } elseif ($accion === 'salir') {
                $_SESSION = [];
                session_regenerate_id(true);
                ir();
            } elseif ($accion === 'clave') {
                if (!password_verify(campo_post('actual'), $usuario['clave'])) {
                    $errores['actual'] = 'La contraseña actual no es correcta.';
                } else {
                    $errores = guardar_usuario(campo_post('usuario'), campo_post('correo'), campo_post('clave'), campo_post('repetida'), $usuario);
                    if (!$errores) {
                        abrir_sesion(leer_usuario());
                        avisar('Datos de acceso actualizados.');
                        ir('cuenta');
                    }
                }
            } elseif ($accion === 'correo') {
                // Pide la contraseña: quien controle este servidor recibe los códigos
                [$config, $errores] = validar_correo($_POST, leer_correo());
                if (!password_verify(campo_post('actual_correo'), $usuario['clave'])) {
                    $errores['actual_correo'] = 'La contraseña del panel no es correcta.';
                } elseif (!$usuario['correo']) {
                    $aviso = 'Primero guarda tu correo de recuperación, arriba en Usuario y contraseña.';
                } elseif (!$errores) {
                    enviar_correo($config, $usuario['correo'], 'Prueba del panel de Autana Records',
                        "Este correo confirma que la recuperación de contraseña está funcionando.\n\nSi olvidas tu contraseña, pulsa «Olvidé mi contraseña» en la entrada del panel y recibirás un código aquí.\n");
                    escribir_privado('correo.php', $config);
                    avisar('Recuperación activada. Enviamos un correo de prueba a ' . $usuario['correo'] . '.');
                    ir('cuenta');
                }
            } elseif ($accion === 'restaurar') {
                con_bloqueo(fn () => restaurar_respaldo(campo_post('copia')));
                avisar('Copia restaurada y publicada.');
                ir('cuenta');
            } elseif ($accion === 'guardar' && isset($esquema[$ver])) {
                $campos = $esquema[$ver]['campos'];
                // «fin» es el último campo: si falta, el servidor recortó el formulario
                if (campo_post('fin') !== '1') {
                    throw new RuntimeException('El formulario llegó incompleto y no se guardó nada. El servidor debe permitir más campos (max_input_vars en php.ini).');
                }
                $enviado = is_array($_POST['datos'] ?? null) ? $_POST['datos'] : [];
                $valores = procesar($campos, $enviado, $_FILES['archivo'] ?? [], $errores);
                if (!$errores) {
                    con_bloqueo(function () use ($ver, $campos, $valores): void {
                        $todo = leer_contenido();
                        $todo[$ver] = numerar($campos, $valores);
                        guardar_contenido($todo);
                    });
                    avisar('Cambios guardados y publicados.');
                    ir($ver);
                }
                $aviso = count($errores) === 1 ? 'No se guardó: hay un dato por corregir.' : 'No se guardó: hay ' . count($errores) . ' datos por corregir.';
            }
        } catch (RuntimeException $ex) {
            $aviso = $ex->getMessage();
        }
    }
}

$listo = $_SESSION['listo'] ?? '';
unset($_SESSION['listo']);

/* ---------- Piezas de la página ---------- */

function ficha(string $accion): void
{ ?>
    <input type="hidden" name="ficha" value="<?= e($_SESSION['ficha']) ?>">
    <input type="hidden" name="accion" value="<?= $accion ?>">
<?php }

function error_campo(string $id, ?string $error): void
{
    if ($error) { ?>
      <p class="error" id="<?= $id ?>-error"><?= e($error) ?></p>
<?php }
}

function campo_acceso(string $nombre, string $texto, string $tipo, string $autocompletar, array $errores, string $valor = '', string $ayuda = '', bool $requerido = true): void
{ ?>
    <div class="campo">
      <label for="<?= $nombre ?>"><?= $texto ?></label>
<?php if ($ayuda): ?>
      <p class="ayuda" id="<?= $nombre ?>-ayuda"><?= $ayuda ?></p>
<?php endif ?>
      <input id="<?= $nombre ?>" name="<?= $nombre ?>" type="<?= $tipo ?>" value="<?= e($valor) ?>" autocomplete="<?= $autocompletar ?>"<?= $requerido ? ' required' : '' ?><?= isset($errores[$nombre]) ? ' aria-invalid="true"' : '' ?> aria-describedby="<?= $nombre ?>-ayuda <?= $nombre ?>-error">
<?php error_campo($nombre, $errores[$nombre] ?? null) ?>
    </div>
<?php }

/** Dibuja un campo del esquema. $ruta es su posición: ['canciones', 3, 'titulo']. */
function dibujar_campo(array $campo, array $ruta, mixed $valor, array $errores): void
{
    $id = 'c-' . implode('-', $ruta);
    $nombre = '[' . implode('][', $ruta) . ']';
    $error = $errores[implode('.', $ruta)] ?? null;
    if ($campo['tipo'] === 'lista') {
        dibujar_lista($campo, $ruta, $valor, $errores);
        return;
    }
    $valor = (string) $valor;
    $describe = 'id="' . $id . '" aria-describedby="' . $id . '-ayuda ' . $id . '-error"' . ($error ? ' aria-invalid="true"' : '');
    $ayuda = $campo['ayuda'] ?? '';
    if (in_array($campo['tipo'], ['imagen', 'audio'], true)) {
        $formato = $campo['tipo'] === 'audio' ? 'MP3' : 'JPG, PNG o WebP';
        $ayuda = trim("$ayuda $formato, máx. " . peso_legible(limite_archivo()) . '.');
    }
    $max = $campo['max'] ?? ($campo['tipo'] === 'parrafo' ? 6000 : 200); ?>
    <div class="campo">
      <label for="<?= $id ?>"><?= e($campo['nombre']) ?><?php if (!empty($campo['opcional'])): ?> <span class="opcional">(opcional)</span><?php endif ?></label>
<?php if ($ayuda): ?>
      <p class="ayuda" id="<?= $id ?>-ayuda"><?= e($ayuda) ?></p>
<?php endif ?>
<?php if ($campo['tipo'] === 'parrafo'): ?>
      <textarea <?= $describe ?> name="datos<?= $nombre ?>" maxlength="<?= $max ?>" rows="<?= min(12, max(3, (int) ceil(mb_strlen($valor) / 80) + 1)) ?>"><?= "\n" . e($valor) ?></textarea>
<?php elseif ($campo['tipo'] === 'imagen'): ?>
      <div class="archivo">
        <img class="vista" src="<?= $valor ? '../' . e(miniatura($valor)) : '' ?>" alt="" loading="lazy"<?= $valor ? '' : ' hidden' ?>>
        <input type="hidden" name="datos<?= $nombre ?>" value="<?= e($valor) ?>">
        <input <?= $describe ?> type="file" name="archivo<?= $nombre ?>" accept="image/jpeg,image/png,image/webp">
      </div>
<?php elseif ($campo['tipo'] === 'audio'): ?>
      <div class="archivo">
<?php if ($valor): ?>
        <audio controls preload="none" src="../<?= e($valor) ?>"></audio>
<?php endif ?>
        <input type="hidden" name="datos<?= $nombre ?>" value="<?= e($valor) ?>">
        <input <?= $describe ?> type="file" name="archivo<?= $nombre ?>" accept=".mp3,audio/mpeg">
      </div>
<?php else:
    $tipo = ['correo' => 'email', 'telefono' => 'tel', 'fecha' => 'date', 'url' => 'url'][$campo['tipo']] ?? 'text';
    if ($campo['tipo'] === 'youtube' && preg_match('/^[\w-]{11}$/', $valor)) {
        $valor = "https://www.youtube.com/watch?v=$valor";
    } ?>
      <input <?= $describe ?> type="<?= $tipo ?>" name="datos<?= $nombre ?>" value="<?= e($valor) ?>"<?= $tipo === 'date' ? '' : " maxlength=\"$max\"" ?>>
<?php endif ?>
<?php error_campo($id, $error) ?>
    </div>
<?php }

function dibujar_lista(array $campo, array $ruta, mixed $items, array $errores): void
{
    $id = 'c-' . implode('-', $ruta);
    $clave = implode('.', $ruta);
    $h = count($ruta) > 1 ? 'h3' : 'h2';
    // Cada nivel usa su propia marca, para no numerar a la vez una lista y la que lleva dentro
    $marca = '__N' . count($ruta) . '__'; ?>
    <section class="lista" id="<?= $id ?>" aria-labelledby="<?= $id ?>-titulo">
      <<?= $h ?> id="<?= $id ?>-titulo"><?= e($campo['nombre']) ?></<?= $h ?>>
<?php if (!empty($campo['ayuda'])): ?>
      <p class="ayuda"><?= e($campo['ayuda']) ?></p>
<?php endif ?>
<?php if (!empty($campo['subida_multiple'])): ?>
      <div class="campo">
        <label for="<?= $id ?>-nuevas">Agregar fotos</label>
        <p class="ayuda" id="<?= $id ?>-nuevas-ayuda">Puedes elegir hasta <?= (int) ini_get('max_file_uploads') ?> a la vez, <?= peso_legible(bytes_ini(ini_get('post_max_size')) ?: limite_archivo()) ?> en total. JPG, PNG o WebP. Quedan al comienzo.</p>
        <input id="<?= $id ?>-nuevas" type="file" name="archivo[nuevas][]" multiple accept="image/jpeg,image/png,image/webp" aria-describedby="<?= $id ?>-nuevas-ayuda <?= $id ?>-error">
<?php error_campo($id, $errores[$clave] ?? null) ?>
      </div>
<?php else: ?>
      <button type="button" class="boton secundario agregar" data-inicio="<?= empty($campo['al_inicio']) ? '' : '1' ?>"><?= e($campo['agregar']) ?></button>
<?php endif ?>
      <ol class="items">
<?php foreach (is_array($items) ? $items : [] as $i => $item) {
    dibujar_item($campo, [...$ruta, $i], $item, $errores);
} ?>
      </ol>
      <template data-marca="<?= $marca ?>"><?php dibujar_item($campo, [...$ruta, $marca], [], []) ?></template>
    </section>
<?php }

function dibujar_item(array $campo, array $ruta, array $item, array $errores): void
{
    $primero = array_key_first($campo['campos']);
    $titulo = (string) ($item[$primero] ?? '');
    $prefijo = implode('.', $ruta) . '.';
    $con_error = (bool) array_filter(array_keys($errores), static fn ($k) => str_starts_with($k, $prefijo));
    $abierto = $con_error || !$item;
    $id = 'i-' . implode('-', $ruta);
    $imagen = array_key_first(array_filter($campo['campos'], static fn ($c) => $c['tipo'] === 'imagen'));
    $video = $item['video'] ?? '';
    $mini = $imagen && !empty($item[$imagen]) ? miniatura($item[$imagen]) : (preg_match('/^[\w-]{11}$/', $video) ? "img/videos/$video.webp" : ''); ?>
        <li class="item<?= $con_error ? ' con-error' : '' ?>">
          <div class="item-barra">
            <button type="button" class="item-abrir" aria-expanded="<?= $abierto ? 'true' : 'false' ?>" aria-controls="<?= $id ?>">
              <?php if ($mini): ?><img src="../<?= e($mini) ?>" alt="" loading="lazy"><?php endif ?><span class="item-titulo"><?= $titulo !== '' ? e($titulo) : 'Sin título' ?></span>
            </button>
<?php if (isset($campo['pendiente'])): ?>
            <span class="item-pendiente" data-campo="c-<?= implode('-', [...$ruta, $campo['pendiente']]) ?>"<?= trim((string) ($item[$campo['pendiente']] ?? '')) === '' ? '' : ' hidden' ?>>Sin escribir</span>
<?php endif ?>
            <div class="item-acciones">
              <button type="button" class="subir">Subir</button>
              <button type="button" class="bajar">Bajar</button>
              <button type="button" class="eliminar">Eliminar</button>
            </div>
          </div>
          <div class="item-cuerpo" id="<?= $id ?>"<?= $abierto ? '' : ' hidden' ?>>
<?php foreach ($campo['campos'] as $clave => $sub) {
    dibujar_campo($sub, [...$ruta, $clave], $item[$clave] ?? '', $errores);
} ?>
          </div>
        </li>
<?php }

/* ---------- Página ---------- */

$titulos = array_map(static fn ($s) => $s['nombre'], $esquema) + ['cuenta' => 'Acceso y copias'];
if (!isset($titulos[$ver])) {
    $ver = 'inicio';
}
$recuperar = !$dentro && $usuario && ($_GET['ver'] ?? '') === 'recuperar';
$titulo = $dentro ? $titulos[$ver] : ($recuperar ? 'Recuperar la contraseña' : ($usuario ? 'Entrar' : 'Crear tu acceso'));
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($titulo) ?> | Panel de Autana Records</title>
  <link rel="stylesheet" href="admin.css?v=<?= filemtime(__DIR__ . '/admin.css') ?>">
  <script src="admin.js?v=<?= filemtime(__DIR__ . '/admin.js') ?>" defer></script>
</head>
<body class="<?= $dentro ? 'panel' : 'acceso' ?>">
<?php if (!$dentro): ?>
  <main class="tarjeta">
    <img class="logo" src="../logo.jpg" alt="Autana Records" width="2000" height="1547">
    <h1><?= e($titulo) ?></h1>
<?php if ($aviso): ?>
    <p class="aviso malo" role="alert"><?= e($aviso) ?></p>
<?php endif ?>
<?php if ($listo): ?>
    <p class="aviso bueno" role="status"><?= e($listo) ?></p>
<?php endif ?>
<?php if ($recuperar): $listo_correo = leer_correo() && $usuario['correo']; $pedido = isset($_SESSION['recuperar']); ?>
<?php if (!$listo_correo): ?>
    <p>La recuperación por correo todavía no está activada. Se activa dentro del panel, en <strong>Acceso y copias</strong>.</p>
    <p class="separado">Si no puedes entrar, borra el archivo <strong>admin/datos/usuario.php</strong> en la computadora donde está el sitio, abre el panel en <strong>localhost</strong> y crea tu acceso de nuevo. El contenido del sitio no se pierde.</p>
<?php else: ?>
<?php if ($pedido): ?>
    <form method="post">
<?php ficha('usar_codigo') ?>
<?php campo_acceso('codigo', 'Código de 8 dígitos', 'text', 'one-time-code', $errores, campo_post('codigo'), 'Vence a los ' . CODIGO_MINUTOS . ' minutos.');
campo_acceso('clave', 'Contraseña nueva', 'password', 'new-password', $errores, '', 'Al menos ' . CLAVE_MIN . ' caracteres.');
campo_acceso('repetida', 'Repite la contraseña nueva', 'password', 'new-password', $errores) ?>
      <button class="boton">Cambiar contraseña</button>
    </form>
<?php else: ?>
    <p>Te enviaremos un código al correo de recuperación que guardaste en el panel. Con él podrás crear una contraseña nueva.</p>
<?php endif ?>
    <form method="post" action="?ver=recuperar">
<?php ficha('pedir_codigo') ?>
      <button class="boton<?= $pedido ? ' secundario' : '' ?>"><?= $pedido ? 'Enviar otro código' : 'Enviar código' ?></button>
    </form>
<?php endif ?>
    <p class="separado"><a href="index.php">Volver a la entrada</a></p>
<?php elseif ($usuario): ?>
    <form method="post">
<?php ficha('entrar');
campo_acceso('usuario', 'Usuario', 'text', 'username', [], campo_post('usuario'));
campo_acceso('clave', 'Contraseña', 'password', 'current-password', []) ?>
      <button class="boton">Entrar</button>
    </form>
    <p class="separado"><a href="?ver=recuperar">Olvidé mi contraseña</a></p>
<?php elseif (es_local($_SERVER)): ?>
    <p>Elige el usuario y la contraseña con los que vas a editar el sitio.</p>
    <form method="post">
<?php ficha('crear');
campo_acceso('usuario', 'Usuario', 'text', 'username', $errores, campo_post('usuario'));
campo_acceso('correo', 'Correo de recuperación', 'email', 'email', $errores, campo_post('correo'), 'Ahí recibirás un código si olvidas la contraseña.');
campo_acceso('clave', 'Contraseña', 'password', 'new-password', $errores, '', 'Al menos ' . CLAVE_MIN . ' caracteres.');
campo_acceso('repetida', 'Repite la contraseña', 'password', 'new-password', $errores) ?>
      <button class="boton">Crear acceso</button>
    </form>
<?php else: ?>
    <p>Por seguridad, el primer usuario se crea desde la computadora donde está instalado el sitio. Ábrelo allí en <strong>localhost</strong>, crea tu acceso y sube también el archivo <strong>admin/datos/usuario.php</strong> a tu hosting.</p>
<?php endif ?>
  </main>
<?php else: ?>
  <a class="saltar" href="#contenido">Saltar al contenido</a>
  <header class="lateral">
    <img class="logo" src="../logo.jpg" alt="Autana Records" width="2000" height="1547">
    <nav aria-label="Secciones del sitio">
<?php foreach ($titulos as $clave => $texto): ?>
      <a href="?ver=<?= $clave ?>"<?= $clave === $ver ? ' aria-current="page"' : '' ?>><?= e($texto) ?></a>
<?php endforeach ?>
    </nav>
    <div class="lateral-pie">
      <a href="../index.html" target="_blank" rel="noopener">Ver el sitio</a>
      <form method="post">
<?php ficha('salir') ?>
        <button>Cerrar sesión</button>
      </form>
    </div>
  </header>
  <main id="contenido" tabindex="-1">
    <h1><?= e($titulo) ?></h1>
<?php if ($listo): ?>
    <p class="aviso bueno" role="status"><?= e($listo) ?></p>
<?php endif ?>
<?php if ($aviso): ?>
    <p class="aviso malo" role="alert"><?= e($aviso) ?></p>
<?php endif ?>
<?php if ($ver === 'cuenta'): ?>
    <form method="post" class="bloque">
      <h2>Usuario y contraseña</h2>
<?php ficha('clave');
campo_acceso('usuario', 'Usuario', 'text', 'username', $errores, campo_post('usuario') ?: $usuario['usuario']);
campo_acceso('correo', 'Correo de recuperación', 'email', 'email', $errores, campo_post('correo') ?: $usuario['correo'], 'Ahí recibirás un código si olvidas la contraseña.');
campo_acceso('actual', 'Contraseña actual', 'password', 'current-password', $errores);
campo_acceso('clave', 'Contraseña nueva', 'password', 'new-password', $errores, '', 'Al menos ' . CLAVE_MIN . ' caracteres. Déjala en blanco para conservar la actual.', false);
campo_acceso('repetida', 'Repite la contraseña nueva', 'password', 'new-password', $errores, '', '', false) ?>
      <button class="boton">Cambiar datos de acceso</button>
    </form>
<?php $envio = leer_correo(); $viejo = static fn (string $n, string $guardado): string => campo_post('accion') === 'correo' ? campo_post($n) : $guardado; ?>
    <form method="post" class="bloque" id="recuperacion">
      <h2>Recuperación por correo</h2>
      <p class="separado"><?= $envio ? 'Está activada.' : 'Todavía no está activada.' ?> Indica la cuenta desde la que el panel enviará los códigos.</p>
      <p class="separado">Con Gmail necesitas una clave de aplicación: activa la verificación en dos pasos de esa cuenta y créala en <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener">myaccount.google.com/apppasswords</a>. Es una clave de 16 letras, distinta de tu contraseña.</p>
<?php ficha('correo');
campo_acceso('cuenta', 'Cuenta que envía', 'email', 'off', $errores, $viejo('cuenta', $envio['cuenta'] ?? $usuario['correo']));
campo_acceso('clave_correo', 'Clave de aplicación', 'password', 'off', $errores, '', $envio ? 'Déjala en blanco para conservar la guardada.' : 'Las 16 letras que te da Google.', !$envio);
campo_acceso('servidor', 'Servidor de correo', 'text', 'off', $errores, $viejo('servidor', $envio['servidor'] ?? 'smtp.gmail.com'), 'Para Gmail, déjalo como está.');
campo_acceso('puerto', 'Puerto', 'text', 'off', $errores, $viejo('puerto', (string) ($envio['puerto'] ?? 465)), '465 o 587.');
campo_acceso('actual_correo', 'Contraseña del panel', 'password', 'current-password', $errores, '', 'Para confirmar que eres tú.') ?>
      <button class="boton">Guardar y enviar correo de prueba</button>
    </form>
    <section class="bloque">
      <h2>Copias anteriores</h2>
      <p>Cada vez que guardas, queda una copia de cómo estaba el sitio. Se conservan las últimas <?= RESPALDOS_MAX ?>.</p>
<?php $copias = respaldos(); if (!$copias): ?>
      <p>Todavía no hay copias. La primera aparece cuando guardes un cambio.</p>
<?php else: ?>
      <ul class="copias">
<?php foreach ($copias as $copia): $fecha = DateTime::createFromFormat('Y-m-d_H-i-s', substr($copia, 0, 19)); ?>
        <li>
          <span><?= $fecha ? fecha_larga($fecha->format('Y-m-d')) . ', ' . $fecha->format('H:i:s') : e($copia) ?></span>
          <form method="post" data-confirmar="¿Restaurar esta copia? El sitio volverá a como estaba en ese momento. El contenido actual también quedará guardado como copia.">
<?php ficha('restaurar') ?>
            <input type="hidden" name="copia" value="<?= e($copia) ?>">
            <button class="boton secundario">Restaurar</button>
          </form>
        </li>
<?php endforeach ?>
      </ul>
<?php endif ?>
    </section>
<?php else:
    $valores ??= null;
    $fallo = '';
    if ($valores === null) {
        try {
            $valores = leer_contenido()[$ver] ?? [];
        } catch (RuntimeException $ex) {
            $fallo = $ex->getMessage();
        }
    }
    if ($fallo): ?>
    <p class="aviso malo" role="alert"><?= e($fallo) ?></p>
<?php else: ?>
    <form method="post" action="?ver=<?= $ver ?>" enctype="multipart/form-data" class="editor" novalidate
      data-max-envio="<?= bytes_ini(ini_get('post_max_size')) ?>" data-max-archivo="<?= limite_archivo() ?>" data-max-archivos="<?= (int) ini_get('max_file_uploads') ?>">
<?php ficha('guardar');
foreach ($esquema[$ver]['campos'] as $clave => $campo) {
    dibujar_campo($campo, [$clave], $valores[$clave] ?? ($campo['tipo'] === 'lista' ? [] : ''), $errores);
} ?>
      <div class="guardar">
        <button class="boton">Guardar y publicar</button>
        <p class="estado" role="status"></p>
      </div>
      <input type="hidden" name="fin" value="1">
    </form>
<?php endif; endif ?>
  </main>
<?php endif ?>
</body>
</html>
