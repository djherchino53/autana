<?php
/** Pruebas del panel. Se ejecutan con: php admin/pruebas/pruebas.php (usan una carpeta temporal). */
PHP_SAPI === 'cli' || exit;
define('PRUEBAS', true);
define('RAIZ', str_replace('\\', '/', sys_get_temp_dir()) . '/autana-pruebas-' . bin2hex(random_bytes(4)));
mkdir(RAIZ . '/admin/datos/respaldos', 0777, true);
$proyecto = dirname(__DIR__, 2);
copy("$proyecto/admin/datos/contenido.json", RAIZ . '/admin/datos/contenido.json');
require "$proyecto/admin/lib.php";
require "$proyecto/admin/correo.php";

$fallos = $total = 0;
function prueba(string $nombre, bool $ok): void
{
    global $fallos, $total;
    $total++;
    if (!$ok) {
        $fallos++;
        echo "FALLA: $nombre\n";
    }
}
/** Mensaje de error de una validación, o '' si pasa. */
function error_de(callable $f): string
{
    try {
        $f();
        return '';
    } catch (InvalidArgumentException|RuntimeException $e) {
        return $e->getMessage();
    }
}
function subida(string $nombre, string $contenido, int $error = UPLOAD_ERR_OK): array
{
    $tmp = tempnam(RAIZ, 'sub');
    file_put_contents($tmp, $contenido);
    return ['name' => $nombre, 'tmp_name' => $tmp, 'error' => $error, 'size' => strlen($contenido)];
}
function imagen(int $w, int $h, string $formato = 'png'): string
{
    ob_start();
    ("image$formato")(imagecreatetruecolor($w, $h));
    return ob_get_clean();
}
$val = fn (string $tipo, string $v, array $mas = []) => fn () => validar_valor(['tipo' => $tipo] + $mas, $v);

/* Valores */
prueba('texto: junta espacios y saltos', validar_valor(['tipo' => 'texto'], "a  b\nc") === 'a b c');
prueba('texto: en el máximo pasa', error_de($val('texto', str_repeat('ñ', 10), ['max' => 10])) === '');
prueba('texto: pasado del máximo avisa', str_contains(error_de($val('texto', str_repeat('ñ', 11), ['max' => 10])), '11 caracteres'));
prueba('limpiar: arreglo y UTF-8 roto quedan vacíos', limpiar_texto(['x']) === '' && limpiar_texto("\xC3\x28") === '');
prueba('limpiar: quita caracteres de control', limpiar_texto(" a\x00b\r\nc ") === "ab\nc");
prueba('correo inválido', error_de($val('correo', 'hola@')) !== '');
prueba('url javascript: se rechaza', error_de($val('url', 'javascript:alert(1)')) !== '' && error_de($val('url', 'https://a.com/x')) === '');
prueba('teléfono sin código de país', error_de($val('telefono', '0414 1140982')) !== '');
prueba('teléfono válido no cambia', validar_valor(['tipo' => 'telefono'], '+58 414 114 0982') === '+58 414 114 0982');
prueba('varios teléfonos, con coma de más', validar_valor(['tipo' => 'telefonos'], '+58 414 114 0982,, +58 212 637 0574,') === '+58 414 114 0982, +58 212 637 0574');
prueba('fecha inexistente', error_de($val('fecha', '2026-02-30')) !== '' && error_de($val('fecha', '2024-02-29')) === '');
prueba('fecha larga', fecha_larga('2013-10-07') === '7 de octubre de 2013');

/* YouTube */
foreach (['https://www.youtube.com/watch?v=QdZaU_PrlO0', 'https://youtu.be/QdZaU_PrlO0?si=abc', 'https://m.youtube.com/watch?list=1&v=QdZaU_PrlO0&t=3', 'youtube.com/shorts/QdZaU_PrlO0', 'QdZaU_PrlO0'] as $u) {
    prueba("youtube: $u", id_youtube($u) === 'QdZaU_PrlO0');
}
foreach (['https://vimeo.com/123', 'https://malo.com/?u=youtube.com/watch?v=QdZaU_PrlO0', 'https://youtu.be/QdZaU_PrlO0demas', ''] as $u) {
    prueba("youtube rechaza: $u", id_youtube($u) === null);
}

/* Imágenes */
$campo_foto = ['tipo' => 'imagen', 'carpeta' => 'galeria', 'ancho' => 1600, 'mini' => true];
$ruta = procesar_archivo($campo_foto, '', subida('Mi Canción Ñ.PNG', imagen(2000, 1000)));
$m = getimagesize(RAIZ . "/$ruta");
prueba('imagen: se reduce y pasa a WebP', $m[0] === 1600 && $m[1] === 800 && $m[2] === IMAGETYPE_WEBP);
prueba('imagen: nombre limpio', (bool) preg_match('~^img/galeria/mi-cancion-n-[0-9a-f]{6}\.webp$~', $ruta));
prueba('imagen: miniatura cuadrada', getimagesize(RAIZ . '/' . miniatura($ruta))[0] === 480);
$chica = procesar_archivo(['mini' => false] + $campo_foto, '', subida('a.jpg', imagen(300, 200, 'jpeg')));
prueba('imagen: una pequeña no se agranda', getimagesize(RAIZ . "/$chica")[0] === 300 && miniatura($chica) === $chica);
prueba('imagen: PHP disfrazado se rechaza', str_contains(error_de(fn () => procesar_archivo($campo_foto, '', subida('a.jpg', '<?php echo 1;'))), 'no es una imagen'));
prueba('imagen: cortada se rechaza', str_contains(error_de(fn () => procesar_archivo($campo_foto, '', subida('a.png', substr(imagen(300, 300), 0, 60)))), 'dañada'));
$grande = error_de(fn () => procesar_archivo($campo_foto, '', subida('a.jpg', '', UPLOAD_ERR_INI_SIZE)));
prueba('archivo grande: dice el límite real', $grande === 'El archivo es demasiado grande (máx. ' . peso_legible(limite_archivo()) . ').');
prueba('sin archivo nuevo conserva el actual', procesar_archivo($campo_foto, $ruta, subida('', '', UPLOAD_ERR_NO_FILE)) === $ruta);
foreach (['../admin/datos/usuario.php', 'img/../admin/x.webp', 'https://malo.com/a.webp', 'img/galeria/no-existe.webp'] as $r) {
    prueba("ruta rechazada: $r", error_de(fn () => ruta_valida($campo_foto, $r)) !== '');
}

/* Audio */
$campo_audio = ['tipo' => 'audio'];
$a = procesar_archivo($campo_audio, '', subida('../../Tema.php.mp3', "ID3\x03resto"));
prueba('audio: se guarda en audio/ como .mp3', (bool) preg_match('~^audio/tema-php-[0-9a-f]{6}\.mp3$~', $a) && is_file(RAIZ . "/$a"));
prueba('audio: sin etiqueta ID3 también vale', error_de(fn () => procesar_archivo($campo_audio, '', subida('a.mp3', "\xFF\xFB\x90\x00"))) === '');
prueba('audio: otro formato se rechaza', str_contains(error_de(fn () => procesar_archivo($campo_audio, '', subida('a.mp3', 'RIFF....WAVE'))), 'no es un MP3'));
prueba('límites de php.ini', bytes_ini('40M') === 41943040 && bytes_ini('2G') === 2147483648 && bytes_ini('512') === 512 && peso_legible(41943040) === '40 MB');

prueba('límite por guardado: 100 MB con 101M, y 0 si no hay límite', peso_legible(limite_envio('101M')) === '100 MB' && limite_envio('0') === 0);

/* Formulario completo */
$campos = esquema()['preguntas']['campos'];
$err = [];
$r = procesar($campos, ['lista' => ['b' => ['pregunta' => 'Dos', 'respuesta' => 'x'], 'a' => ['pregunta' => '', 'respuesta' => 'y'], 'c' => 'basura']], [], $err);
prueba('lista: error en el campo correcto', array_keys($err) === ['lista.a.pregunta']);
prueba('lista: conserva lo escrito y el orden', array_keys($r['lista']) === ['b', 'a'] && $r['lista']['a']['respuesta'] === 'y');
prueba('lista: se guarda numerada', array_keys(numerar($campos, $r)['lista']) === [0, 1]);
$err = [];
prueba('lista: sin elementos queda vacía', procesar($campos, [], [], $err) === ['lista' => []] && !$err);
$err = [];
$r = procesar($campos, ['otro' => 'x', 'lista' => [['pregunta' => 'P', 'respuesta' => 'R', 'extra' => 'x']]], [], $err);
prueba('lista: descarta campos que no existen', $r === ['lista' => [['pregunta' => 'P', 'respuesta' => 'R']]]);

/* Capítulos dentro de cada biografía */
$campos = ['personas' => esquema()['trayectoria']['campos']['personas']];
$persona = ['nombre' => 'Anthony', 'texto' => 'Hola', 'foto' => $ruta];
$err = [];
$r = numerar($campos, procesar($campos, ['personas' => ['x1' => $persona + ['temas' => ['x3' => ['titulo' => 'B', 'texto' => ''], 'x2' => ['titulo' => 'A', 'texto' => 'Sí']]]]], [], $err));
prueba('capítulos: vacíos se aceptan, en orden y numerados', !$err && $r['personas'][0]['temas'] === [['titulo' => 'B', 'texto' => ''], ['titulo' => 'A', 'texto' => 'Sí']]);
$err = [];
procesar($campos, ['personas' => ['x1' => $persona + ['temas' => ['x2' => ['titulo' => '', 'texto' => 'algo']]]]], [], $err);
prueba('capítulos: sin título avisa en su campo', array_keys($err) === ['personas.x1.temas.x2.titulo']);
$err = [];
prueba('biografía sin capítulos: queda lista vacía', numerar($campos, procesar($campos, ['personas' => [$persona]], [], $err))['personas'][0]['temas'] === [] && !$err);
$prueba_c = leer_contenido();
$prueba_c['trayectoria']['personas'] = [['nombre' => 'Antigua', 'texto' => 'T', 'foto' => $ruta], $r['personas'][0]];
$html = generar_paginas($prueba_c)['trayectoria.html'];
prueba('trayectoria: el capítulo vacío dice Próximamente, el escrito no, y admite copias antiguas', (bool) preg_match('~<h3>B</h3></summary>\s*<p>Próximamente\.</p>\s*</details>~', $html) && substr_count($html, 'Próximamente') === 1 && str_contains($html, '<p>Sí</p>') && str_contains($html, '<h2>Antigua</h2>'));

/* Varias fotos a la vez */
$f1 = subida('En_tarima-2026.png', imagen(500, 500));
$f2 = subida('nota.txt', 'hola');
$archivos = [];
foreach (['name', 'tmp_name', 'error', 'size'] as $k) {
    $archivos[$k] = ['nuevas' => [$f1[$k], $f2[$k]]];
}
$err = [];
$r = procesar(esquema()['galeria']['campos'], ['fotos' => [['texto' => 'Vieja', 'foto' => $ruta]]], $archivos, $err);
prueba('galería: la nueva va primero y toma el nombre del archivo', array_column($r['fotos'], 'texto') === ['En tarima 2026', 'Vieja']);
prueba('galería: el error nombra el archivo', str_starts_with($err['fotos'] ?? '', 'nota.txt: Ese archivo no es una imagen'));

/* Guardar, publicar y restaurar */
$c = leer_contenido();
guardar_contenido($c);
prueba('guardar sin cambios no crea copia', respaldos() === []);
$original = $c['inicio']['frase'];
$c['inicio']['frase'] = '<script>alert("1")</script>';
guardar_contenido($c);
$html = file_get_contents(RAIZ . '/index.html');
prueba('publicar: escapa el HTML', !str_contains($html, '<script>alert') && str_contains($html, '&lt;script&gt;'));
prueba('guardar: deja una copia', count(respaldos()) === 1);
restaurar_respaldo(respaldos()[0]);
prueba('restaurar: vuelve lo anterior y lo publica', leer_contenido()['inicio']['frase'] === $original && str_contains(file_get_contents(RAIZ . '/index.html'), $original));
prueba('restaurar: rechaza rutas ajenas', error_de(fn () => restaurar_respaldo('../contenido.json')) !== '');
for ($i = 0; $i < RESPALDOS_MAX + 3; $i++) {
    $c['inicio']['frase'] = "v$i";
    guardar_contenido($c);
}
prueba('copias: no pasan del máximo', count(respaldos()) === RESPALDOS_MAX);
foreach (['servicios' => 'lista', 'videos' => 'lista', 'shows' => 'lista', 'galeria' => 'fotos', 'preguntas' => 'lista'] as $s => $l) {
    $c[$s][$l] = [];
}
$c['musica']['canciones'] = $c['musica']['colaboraciones'] = [];
$html = generar_paginas($c)['index.html'];
prueba('secciones vacías no salen ni en el menú', !preg_match('/#(musica|servicios|videos|shows|galeria|preguntas)"/', $html) && str_contains($html, '#contacto"'));

foreach (generar_paginas($c) as $archivo => $html) {
    prueba("$archivo: icono y tipografía bien enlazados", (bool) preg_match('~<link rel="icon" href="img/icono\.svg"[^<>]*>\s*<link rel="preload"[^<>]*>~', $html));
}

$con_coma = $c;
$con_coma['inicio']['marca'] = 'Autana Records,';
prueba('logo: el nombre con coma no la repite', str_contains(generar_paginas($con_coma)['index.html'], 'alt="Autana Records, ir al inicio"'));

$con_cancion = $c;
$con_cancion['musica']['canciones'] = [['titulo' => 'Tema', 'credito' => '', 'audio' => $a, 'portada' => '']];
$html = generar_paginas($con_cancion)['index.html'];
prueba('música: se escucha, y la descarga depende de DESCARGAS', str_contains($html, 'data-audio="' . $a . '"') && preg_match('~<a [^>]*\bdownload\b~', $html) === (int) DESCARGAS);
prueba('reproductor: solo en la portada y si hay canciones', str_contains($html, 'class="reproductor"') && !str_contains(generar_paginas($con_cancion)['trayectoria.html'], 'class="reproductor"') && !str_contains(generar_paginas($c)['index.html'], 'class="reproductor"'));

/* Caras de la portada */
$c['inicio']['caras'] = [['nombre' => 'Ana', 'foto' => $ruta]];
$html = generar_paginas($c)['index.html'];
prueba('portada: muestra las caras como adorno', substr_count($html, 'class="caras" aria-hidden="true" style="--total: 1"') === 1 && str_contains($html, '<img src="' . $ruta . '" alt=""'));
unset($c['inicio']['caras']);
prueba('portada: sin caras, o con una copia antigua, no deja el bloque', !str_contains(generar_paginas($c)['index.html'], 'class="caras"'));

/* Acceso */
prueba('usuario: clave corta', isset(guardar_usuario('hernan', 'h@a.com', '123456789', '123456789')['clave']) && !leer_usuario());
prueba('usuario: claves distintas', isset(guardar_usuario('hernan', 'h@a.com', '1234567890', '1234567891')['repetida']));
prueba('usuario: se crea', guardar_usuario('hernan', 'h@a.com', "clave'segura\\1", "clave'segura\\1") === [] && leer_usuario()['usuario'] === 'hernan');
prueba('usuario: la clave no queda legible', !str_contains(file_get_contents(DATOS . '/usuario.php'), 'segura'));
$t = 1000000;
prueba('acceso correcto', intentar_acceso('hernan', "clave'segura\\1", '1.1.1.1', $t) === null);
prueba('usuario errado: mismo mensaje que clave errada', intentar_acceso('otro', "clave'segura\\1", '1.1.1.1', $t) === intentar_acceso('hernan', 'mala', '1.1.1.1', $t));
intentar_acceso('hernan', "clave'segura\\1", '1.1.1.1', $t);
for ($i = 0; $i < INTENTOS_MAX; $i++) {
    $ultimo = intentar_acceso('hernan', 'mala', '1.1.1.1', $t);
}
prueba('acceso: el quinto fallo aún dice clave incorrecta', str_contains($ultimo, 'no son correctos'));
prueba('acceso: después se bloquea, incluso con la clave buena', str_contains((string) intentar_acceso('hernan', "clave'segura\\1", '1.1.1.1', $t + 1), 'Espera 15 min'));
prueba('acceso: otra conexión no queda bloqueada', intentar_acceso('hernan', "clave'segura\\1", '2.2.2.2', $t + 1) === null);
prueba('acceso: el bloqueo termina', intentar_acceso('hernan', "clave'segura\\1", '1.1.1.1', $t + BLOQUEO_SEGUNDOS) === null);
prueba('local: solo esta computadora', es_local(['REMOTE_ADDR' => '127.0.0.1']) && !es_local(['REMOTE_ADDR' => '8.8.8.8']) && !es_local(['REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => '8.8.8.8']));

/* Correo de recuperación */
$u = leer_usuario();
prueba('usuario: correo inválido', isset(guardar_usuario('hernan', 'nada', '', '', $u)['correo']));
prueba('usuario: clave en blanco conserva la actual', guardar_usuario('hernan', 'nuevo@a.com', '', '', $u) === [] && leer_usuario()['clave'] === $u['clave'] && leer_usuario()['correo'] === 'nuevo@a.com');
prueba('usuario nuevo: clave en blanco no vale', isset(guardar_usuario('hernan', 'h@a.com', '', '')['clave']));
prueba('usuario: solo repetida avisa', guardar_usuario('hernan', 'h@a.com', '', 'algo', $u) !== []);
escribir_privado('usuario.php', ['usuario' => 'yo@a.com', 'clave' => 'x']);
prueba('acceso antiguo: el usuario sirve de correo', leer_usuario()['correo'] === 'yo@a.com');
escribir_privado('usuario.php', ['usuario' => 'hernan', 'clave' => 'x']);
prueba('acceso antiguo sin correo queda vacío', leer_usuario()['correo'] === '');

$form = ['cuenta' => 'a@gmail.com', 'clave_correo' => 'abcd efgh ijkl mnop', 'servidor' => 'smtp.gmail.com', 'puerto' => '465'];
[$cfg, $err] = validar_correo($form, null);
prueba('correo: quita los espacios de la clave de Google', !$err && $cfg['clave'] === 'abcdefghijklmnop' && $cfg['puerto'] === 465);
prueba('correo: clave en blanco conserva la guardada', validar_correo(['clave_correo' => ''] + $form, $cfg)[0]['clave'] === $cfg['clave']);
prueba('correo: no reutiliza la clave en otro servidor', isset(validar_correo(['clave_correo' => '', 'servidor' => 'smtp.malo.com'] + $form, $cfg)[1]['clave_correo']));
prueba('correo: servidor y puerto inválidos', array_keys(validar_correo(['servidor' => 'http://x', 'puerto' => '25'] + $form, null)[1]) === ['servidor', 'puerto']);

/** Conversa con respuestas preparadas y devuelve [lo enviado, error]. */
function smtp_falso(array $config, string $respuestas): array
{
    [$cliente, $servidor] = stream_socket_pair(DIRECTORY_SEPARATOR === '\\' ? STREAM_PF_INET : STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);
    fwrite($servidor, $respuestas);
    stream_socket_shutdown($servidor, STREAM_SHUT_WR);
    $error = error_de(fn () => dialogo_smtp($cliente, $config, 'para@a.com', armar_correo($config['cuenta'], 'para@a.com', 'Código ñ', "Hola\n.\nfin"), false));
    fclose($cliente);
    return [stream_get_contents($servidor), $error];
}
$saludo = "220 hola\r\n250-uno\r\n250 dos\r\n334 u\r\n334 c\r\n";
[$enviado, $error] = smtp_falso($cfg, $saludo . "235 ok\r\n250 ok\r\n250 ok\r\n354 va\r\n250 listo\r\n");
prueba('smtp: envío completo', $error === '' && str_contains($enviado, "RCPT TO:<para@a.com>\r\n") && str_contains($enviado, base64_encode("Hola\n.\nfin") . "\r\n.\r\nQUIT"));
prueba('smtp: clave rechazada lo explica', str_contains(smtp_falso($cfg, $saludo . "535 no\r\n")[1], 'clave de aplicación'));
prueba('smtp: corte a mitad', str_contains(smtp_falso($cfg, $saludo)[1], 'dejó de responder'));

$u = ['clave' => 'hash1'];
[$codigo, $g] = crear_codigo($u, $t);
prueba('código: 8 dígitos y no se guarda legible', (bool) preg_match('/^\d{8}$/', $codigo) && !in_array($codigo, $g, true));
prueba('código: sirve hasta el último segundo', revisar_codigo($g, " $codigo ", $u, $t + 899) === null);
prueba('código: vence', str_contains((string) revisar_codigo($g, $codigo, $u, $t + 900), 'venció'));
prueba('código: no sirve si la contraseña ya cambió', str_contains((string) revisar_codigo($g, $codigo, ['clave' => 'hash2'], $t), 'venció'));
for ($i = 0; $i < CODIGO_FALLOS_MAX; $i++) {
    revisar_codigo($g, 'malo', $u, $t);
}
prueba('código: se anula tras varios fallos', str_contains((string) revisar_codigo($g, $codigo, $u, $t), 'Demasiados'));
for ($i = 0; $i < CODIGOS_POR_HORA; $i++) {
    registrar_envio($t);
}
prueba('envíos: tope por hora', str_contains(error_de(fn () => registrar_envio($t + 60)), 'Espera 59 min'));
prueba('envíos: el tope termina', error_de(fn () => registrar_envio($t + 3600)) === '');

/* Presentación del fundador */
$f = json_decode(file_get_contents("$proyecto/admin/datos/contenido.json"), true);
$f['trayectoria']['texto'] = "Uno & dos\nTres";
prueba('fundador: la presentación sale en párrafos', (bool) preg_match('~<p>Uno &amp; dos</p>\s*<p>Tres</p>\s*<div class="capitulos">~', generar_paginas($f)['trayectoria.html']));
unset($f['trayectoria']['texto']);
prueba('fundador: sin presentación, o con una copia antigua, no deja párrafos vacíos', (bool) preg_match('~<h2>' . preg_quote(e($f['trayectoria']['nombre']), '~') . '</h2>\s*<div class="capitulos">~', generar_paginas($f)['trayectoria.html']));

/* Fotos que rotan en la trayectoria */
$foto_r = ['nombre' => 'Ana', 'foto' => $ruta];
$f['trayectoria']['fotos'] = [3 => $foto_r, 5 => $foto_r];
$html = generar_paginas($f)['trayectoria.html'];
prueba('banner: solo la primera foto empieza visible y se puede pausar', substr_count($html, '<img class="activa"') === 1 && substr_count($html, 'fetchpriority="low"') === 1 && str_contains($html, 'rotativas-pausa'));
$f['trayectoria']['fotos'] = [$foto_r];
$html = generar_paginas($f)['trayectoria.html'];
prueba('banner: con una sola foto no hay botón', str_contains($html, 'class="rotativas"') && !str_contains($html, 'rotativas-pausa'));
unset($f['trayectoria']['fotos']);
$html = generar_paginas($f)['trayectoria.html'];
prueba('banner: sin fotos, o con una copia antigua, queda el título solo', str_contains($html, 'class="portada-interna"') && !str_contains($html, 'rotativas'));

/* Números de contacto */
prueba('número: el celular abre WhatsApp con el mensaje', str_contains(atributos_telefono('+58 412-309 4409', 'Hola, ¿qué tal?'), 'href="https://wa.me/584123094409?text=Hola%2C%20%C2%BFqu%C3%A9%20tal%3F" target="_blank" rel="noopener"'));
prueba('número: sin mensaje no deja el texto vacío', str_contains(atributos_telefono('+58 412 309 4409', ''), 'href="https://wa.me/584123094409"'));
prueba('número: el fijo de Venezuela llama', atributos_telefono('+58 212 637 0574', 'Hola') === 'href="tel:+582126370574"');
prueba('número: el de otro país abre WhatsApp', str_contains(atributos_telefono('+34 612 345 678', ''), 'wa.me/34612345678'));

/* Buscadores */
$codigo_g = 'abcDEF_123-abcDEF_123-abcDEF_123-abcDEF_123';
prueba('verificación: etiqueta completa', codigo_verificacion('<meta name="google-site-verification" content="' . $codigo_g . '" />') === $codigo_g);
prueba('verificación: código solo', codigo_verificacion(" $codigo_g ") === $codigo_g);
prueba('verificación: rechaza otra etiqueta, el archivo HTML y textos sueltos', codigo_verificacion('<meta name="description" content="' . $codigo_g . '">') === null && codigo_verificacion('google1234567890abcdef.html') === null && codigo_verificacion('hola') === null);
$campo_v = esquema()['general']['campos']['verificacion'];
prueba('verificación: puede quedar vacía y explica el error', validar_valor($campo_v, '') === '' && str_contains(error_de(fn () => validar_valor($campo_v, 'hola')), 'Etiqueta HTML'));

$b = json_decode(file_get_contents("$proyecto/admin/datos/contenido.json"), true);
unset($b['general']['verificacion']);
$b['quienes']['integrantes'][0]['texto'] = 'malo </script><b>';
$pag = generar_paginas($b);
prueba('buscadores: sin código, o con una copia antigua, no hay etiqueta', !str_contains($pag['index.html'], 'google-site-verification'));
prueba('buscadores: cada página tiene su dirección', str_contains($pag['index.html'], 'rel="canonical" href="' . SITIO . '"') && str_contains($pag['trayectoria.html'], 'rel="canonical" href="' . SITIO . 'trayectoria.html"'));
preg_match('~ld\+json">(.*?)</script>~s', $pag['index.html'], $m);
$datos = json_decode($m[1] ?? '', true);
prueba('buscadores: los datos son válidos aunque un texto traiga etiquetas', ($datos['@graph'][2]['member'][0]['description'] ?? '') === 'malo </script><b>');
$b['quienes']['integrantes'] = $b['contacto']['correos'] = $b['contacto']['redes'] = [];
$b['general']['verificacion'] = $codigo_g;
$pag = generar_paginas($b);
preg_match('~ld\+json">(.*?)</script>~s', $pag['index.html'], $m);
$datos = json_decode($m[1] ?? '', true);
prueba('buscadores: sin integrantes, correos ni redes no deja datos vacíos', count($datos['@graph'] ?? []) === 2 && !isset($datos['@graph'][1]['email'], $datos['@graph'][1]['sameAs']) && !array_intersect_key($datos['@graph'][1], ['email' => 1, 'sameAs' => 1]));
prueba('buscadores: el código sale en las dos páginas', str_contains($pag['index.html'], $codigo_g) && str_contains($pag['trayectoria.html'], $codigo_g));
$mapa = file_get_contents("$proyecto/sitemap.xml");
prueba('buscadores: el mapa y robots.txt usan la misma dirección', substr_count($mapa, '<loc>') === count($pag) && str_contains($mapa, '<loc>' . SITIO . '</loc>') && str_contains($mapa, '<loc>' . SITIO . 'trayectoria.html</loc>') && str_contains(file_get_contents("$proyecto/robots.txt"), 'Sitemap: ' . SITIO . 'sitemap.xml'));

/* Limpieza: solo la carpeta temporal creada arriba */
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(RAIZ, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
foreach ($it as $f) {
    $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
}
rmdir(RAIZ);

echo $fallos ? "\n$fallos de $total pruebas fallaron\n" : "$total pruebas correctas\n";
exit($fallos ? 1 : 0);
