<?php
/** Lógica del panel: contenido, validación, archivos, publicación y acceso. */
defined('RAIZ') || define('RAIZ', str_replace('\\', '/', dirname(__DIR__)));
date_default_timezone_set('America/Caracas');
const DATOS = RAIZ . '/admin/datos';
const RESPALDOS_MAX = 30;
const INTENTOS_MAX = 5;
const BLOQUEO_SEGUNDOS = 900;
const CLAVE_MIN = 10;
const PIXELES_MAX = 50000000;

function e(?string $t): string
{
    return htmlspecialchars((string) $t, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function esquema(): array
{
    static $esquema;
    return $esquema ??= require __DIR__ . '/esquema.php';
}

/* ---------- Contenido ---------- */

function escribir(string $ruta, string $texto): void
{
    $temporal = $ruta . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($temporal, $texto) !== strlen($texto) || !@rename($temporal, $ruta)) {
        @unlink($temporal);
        throw new RuntimeException('No se pudo escribir ' . basename($ruta) . '. Revisa que el servidor tenga permiso de escritura en la carpeta del sitio.');
    }
}

function leer_contenido(): array
{
    $datos = json_decode((string) @file_get_contents(DATOS . '/contenido.json'), true);
    if (!is_array($datos)) {
        throw new RuntimeException('No se pudo leer admin/datos/contenido.json. Restaura una copia de admin/datos/respaldos.');
    }
    return $datos;
}

/** Guarda el contenido, conserva la versión anterior y publica las páginas. */
function guardar_contenido(array $contenido): void
{
    // Si una plantilla falla, no se toca nada
    $paginas = generar_paginas($contenido);
    $json = json_encode($contenido, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);

    $actual = DATOS . '/contenido.json';
    if (is_file($actual) && file_get_contents($actual) !== $json) {
        preparar_carpeta('admin/datos/respaldos');
        $copia = DATOS . '/respaldos/' . date('Y-m-d_H-i-s') . '_' . bin2hex(random_bytes(2)) . '.json';
        if (!@copy($actual, $copia)) {
            throw new RuntimeException('No se pudo crear la copia de respaldo, así que no se guardó nada. Revisa los permisos de admin/datos/respaldos.');
        }
        foreach (array_slice(respaldos(), RESPALDOS_MAX) as $viejo) {
            @unlink(DATOS . '/respaldos/' . $viejo);
        }
    }
    escribir($actual, $json);
    foreach ($paginas as $archivo => $html) {
        escribir(RAIZ . '/' . $archivo, $html);
    }
}

/** Ejecuta una tarea sin que otra pestaña guarde al mismo tiempo. */
function con_bloqueo(callable $tarea): mixed
{
    $f = fopen(DATOS . '/bloqueo', 'c');
    if (!$f || !flock($f, LOCK_EX)) {
        throw new RuntimeException('No se pudo escribir en admin/datos. Revisa los permisos de esa carpeta.');
    }
    try {
        return $tarea();
    } finally {
        flock($f, LOCK_UN);
        fclose($f);
    }
}

/** Nombres de las copias, de la más nueva a la más vieja. */
function respaldos(): array
{
    $lista = array_map('basename', glob(DATOS . '/respaldos/*.json') ?: []);
    rsort($lista);
    return $lista;
}

function restaurar_respaldo(string $nombre): void
{
    if (!in_array($nombre, respaldos(), true)) {
        throw new RuntimeException('Esa copia ya no existe.');
    }
    $datos = json_decode((string) file_get_contents(DATOS . '/respaldos/' . $nombre), true);
    if (!is_array($datos)) {
        throw new RuntimeException('Esa copia está dañada y no se puede restaurar.');
    }
    guardar_contenido($datos);
}

/* ---------- Publicación ---------- */

function generar_paginas(array $c): array
{
    $paginas = [];
    foreach (['index.html' => 'inicio', 'trayectoria.html' => 'trayectoria'] as $archivo => $plantilla) {
        ob_start();
        try {
            (static function (string $_plantilla, array $c): void {
                require_once __DIR__ . '/plantillas/comun.php';
                require __DIR__ . '/plantillas/' . $_plantilla . '.php';
            })($plantilla, $c);
        } finally {
            $paginas[$archivo] = ob_get_clean();
        }
    }
    return $paginas;
}

/** Atributos width y height, para que la página no salte al cargar. */
function medidas(string $ruta): string
{
    $m = is_file(RAIZ . '/' . $ruta) ? @getimagesize(RAIZ . '/' . $ruta) : false;
    return $m ? $m[3] : '';
}

function parrafos(string $texto): array
{
    return array_values(array_filter(array_map('trim', explode("\n", $texto)), 'strlen'));
}

function miniatura(string $ruta): string
{
    $mini = preg_replace('/\.webp$/', '-mini.webp', $ruta);
    return is_file(RAIZ . '/' . $mini) ? $mini : $ruta;
}

function fecha_larga(string $fecha): string
{
    $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    [$a, $m, $d] = array_map('intval', explode('-', $fecha));
    return "$d de {$meses[$m - 1]} de $a";
}

function solo_digitos(string $t): string
{
    return preg_replace('/\D/', '', $t);
}

/* ---------- Validación ---------- */

/**
 * Valida lo enviado contra el esquema. Los errores quedan en $errores con la
 * ruta del campo («canciones.3.titulo»). Devuelve los valores ya limpios.
 */
function procesar(array $campos, array $enviado, array $archivos, array &$errores, array $ruta = []): array
{
    $limpio = [];
    foreach ($campos as $clave => $campo) {
        $aqui = [...$ruta, $clave];
        if ($campo['tipo'] === 'lista') {
            $limpio[$clave] = procesar_lista($campo, $enviado[$clave] ?? [], $archivos, $errores, $aqui);
            continue;
        }
        try {
            $valor = limpiar_texto($enviado[$clave] ?? '');
            $limpio[$clave] = $valor;
            $limpio[$clave] = match ($campo['tipo']) {
                'imagen', 'audio' => procesar_archivo($campo, $valor, archivo_en($archivos, $aqui)),
                default => validar_valor($campo, $valor),
            };
            if ($limpio[$clave] === '' && empty($campo['opcional'])) {
                throw new InvalidArgumentException(match ($campo['tipo']) {
                    'imagen' => 'Falta la imagen. Elige un archivo.',
                    'audio' => 'Falta la canción. Elige un archivo MP3.',
                    default => 'Este campo no puede quedar vacío.',
                });
            }
        } catch (InvalidArgumentException $ex) {
            $errores[implode('.', $aqui)] = $ex->getMessage();
        }
    }
    return $limpio;
}

function procesar_lista(array $campo, mixed $enviado, array $archivos, array &$errores, array $ruta): array
{
    $limpio = [];
    foreach (is_array($enviado) ? $enviado : [] as $i => $item) {
        if (is_array($item)) {
            $limpio[$i] = procesar($campo['campos'], $item, $archivos, $errores, [...$ruta, $i]);
        }
    }
    if (empty($campo['subida_multiple'])) {
        return $limpio;
    }

    // Fotos nuevas elegidas de una sola vez: van al comienzo
    $nuevas = [];
    $destino = $campo['subida_multiple'];
    $total = count((array) ($archivos['name']['nuevas'] ?? []));
    for ($i = 0; $i < $total; $i++) {
        $archivo = archivo_en($archivos, ['nuevas', $i]);
        try {
            $foto = procesar_archivo($campo['campos'][$destino], '', $archivo);
            if ($foto !== '') {
                $texto = trim(preg_replace('/[_\-\s]+/', ' ', pathinfo($archivo['name'], PATHINFO_FILENAME)));
                $nuevas['n' . bin2hex(random_bytes(4))] = [$destino => $foto, 'texto' => mb_substr(limpiar_texto($texto), 0, 200)];
            }
        } catch (InvalidArgumentException $ex) {
            $clave = implode('.', $ruta);
            $errores[$clave] = trim(($errores[$clave] ?? '') . ' ' . limpiar_texto($archivo['name']) . ': ' . $ex->getMessage());
        }
    }
    return $nuevas + $limpio;
}

/** Quita las claves temporales del formulario: las listas, también las internas, se guardan numeradas. */
function numerar(array $campos, array $valores): array
{
    foreach ($campos as $clave => $campo) {
        if ($campo['tipo'] === 'lista') {
            $valores[$clave] = array_map(static fn (array $x) => numerar($campo['campos'], $x), array_values($valores[$clave]));
        }
    }
    return $valores;
}

function limpiar_texto(mixed $t): string
{
    if (!is_string($t) || !mb_check_encoding($t, 'UTF-8')) {
        return '';
    }
    $t = str_replace(["\r\n", "\r"], "\n", $t);
    return trim(preg_replace('/[\x00-\x08\x0B-\x1F\x7F]/', '', $t));
}

function validar_valor(array $campo, string $v): string
{
    if ($v === '') {
        return '';
    }
    $max = $campo['max'] ?? ($campo['tipo'] === 'parrafo' ? 6000 : 200);
    if (mb_strlen($v) > $max) {
        throw new InvalidArgumentException("Es demasiado largo: tiene " . mb_strlen($v) . " caracteres y el máximo es $max.");
    }
    switch ($campo['tipo']) {
        case 'parrafo':
            return $v;
        case 'correo':
            return filter_var($v, FILTER_VALIDATE_EMAIL) ?: throw new InvalidArgumentException('Escribe un correo completo, como nombre@gmail.com.');
        case 'url':
            if (!preg_match('~^https?://~i', $v) || !filter_var($v, FILTER_VALIDATE_URL)) {
                throw new InvalidArgumentException('Escribe el enlace completo, empezando por https://');
            }
            return $v;
        case 'telefono':
            return validar_telefono($v);
        case 'telefonos':
            $lista = array_filter(array_map('trim', explode(',', $v)), 'strlen');
            return implode(', ', array_map('validar_telefono', $lista));
        case 'fecha':
            $f = DateTime::createFromFormat('!Y-m-d', $v);
            if (!$f || $f->format('Y-m-d') !== $v) {
                throw new InvalidArgumentException('Esa fecha no existe. Elígela en el calendario.');
            }
            return $v;
        case 'youtube':
            $id = id_youtube($v) ?? throw new InvalidArgumentException('No parece un enlace de YouTube. Cópialo desde el botón Compartir del video.');
            asegurar_miniatura_video($id);
            return $id;
        case 'verificacion':
            return codigo_verificacion($v) ?? throw new InvalidArgumentException('No parece el código de Google. En Search Console elige «Etiqueta HTML» y copia la etiqueta completa.');
        default:
            return preg_replace('/\s+/u', ' ', $v);
    }
}

/** Código de Search Console, a partir de la etiqueta completa o del código solo. */
function codigo_verificacion(string $v): ?string
{
    if (str_contains($v, '<')) {
        if (!str_contains($v, 'google-site-verification') || !preg_match('/content\s*=\s*["\']([^"\']+)["\']/i', $v, $m)) {
            return null;
        }
        $v = $m[1];
    }
    return preg_match('/^[\w-]{20,100}$/D', trim($v)) ? trim($v) : null;
}

function validar_telefono(string $v): string
{
    $n = strlen(solo_digitos($v));
    if (!preg_match('/^\+[\d ().\-]+$/', $v) || $n < 8 || $n > 15) {
        throw new InvalidArgumentException('Escribe el teléfono con código de país, como +58 414 000 0000.');
    }
    return $v;
}

function id_youtube(string $v): ?string
{
    if (preg_match('/^[\w-]{11}$/', $v)) {
        return $v;
    }
    $patron = '~^(?:https?://)?(?:www\.|m\.|music\.)?(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:[^#\s]*&)?v=|embed/|shorts/|live/)|youtu\.be/)([\w-]{11})(?![\w-])~i';
    return preg_match($patron, $v, $m) ? $m[1] : null;
}

function asegurar_miniatura_video(string $id): void
{
    $destino = RAIZ . "/img/videos/$id.webp";
    if (is_file($destino)) {
        return;
    }
    $contexto = stream_context_create(['http' => ['timeout' => 10]]);
    $datos = @file_get_contents("https://i.ytimg.com/vi/$id/hqdefault.jpg", false, $contexto);
    $imagen = $datos ? @imagecreatefromstring($datos) : false;
    if (!$imagen) {
        throw new InvalidArgumentException('No se pudo bajar la miniatura. Comprueba que el video sea público y que haya conexión a internet, y guarda de nuevo.');
    }
    guardar_webp(recortar($imagen, 480, 270), $destino);
}

/* ---------- Archivos ---------- */

/** Saca un archivo de $_FILES['archivo'] siguiendo la ruta del campo. */
function archivo_en(array $archivos, array $ruta): ?array
{
    $r = [];
    foreach (['name', 'tmp_name', 'error', 'size'] as $dato) {
        $nodo = $archivos[$dato] ?? null;
        foreach ($ruta as $paso) {
            $nodo = is_array($nodo) ? ($nodo[$paso] ?? null) : null;
        }
        if ($nodo === null || is_array($nodo)) {
            return null;
        }
        $r[$dato] = $nodo;
    }
    return $r;
}

function bytes_ini(string $v): int
{
    $n = (int) $v;
    return match (strtolower(substr(trim($v), -1))) {
        'g' => $n * 1024 ** 3,
        'm' => $n * 1024 ** 2,
        'k' => $n * 1024,
        default => $n,
    };
}

/** Peso total de archivos que admite un guardado; deja 1 MB para los textos. 0 = sin límite. */
function limite_envio(?string $ini = null): int
{
    return max(0, bytes_ini($ini ?? ini_get('post_max_size')) - 1048576);
}

/** Peso máximo de un archivo según la configuración del servidor. */
function limite_archivo(): int
{
    $envio = bytes_ini(ini_get('post_max_size')) ?: PHP_INT_MAX; // 0 = sin límite
    return min(bytes_ini(ini_get('upload_max_filesize')), $envio);
}

function peso_legible(int $bytes): string
{
    return $bytes >= 1024 ** 2 ? floor($bytes / 1024 ** 2) . ' MB' : floor($bytes / 1024) . ' KB';
}

function procesar_archivo(array $campo, string $actual, ?array $archivo): string
{
    if (!$archivo || $archivo['error'] === UPLOAD_ERR_NO_FILE) {
        return ruta_valida($campo, $actual);
    }
    if (in_array($archivo['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        throw new InvalidArgumentException('El archivo es demasiado grande (máx. ' . peso_legible(limite_archivo()) . ').');
    }
    if ($archivo['error'] === UPLOAD_ERR_PARTIAL) {
        throw new InvalidArgumentException('El archivo llegó incompleto. Revisa tu conexión y súbelo de nuevo.');
    }
    if ($archivo['error'] !== UPLOAD_ERR_OK || !(is_uploaded_file($archivo['tmp_name']) || defined('PRUEBAS'))) {
        throw new InvalidArgumentException('El servidor no pudo recibir el archivo (código ' . $archivo['error'] . '). Inténtalo de nuevo.');
    }
    return $campo['tipo'] === 'audio' ? guardar_audio($archivo) : guardar_imagen($campo, $archivo);
}

/** Acepta solo archivos que ya están en las carpetas del sitio. */
function ruta_valida(array $campo, string $ruta): string
{
    if ($ruta === '') {
        return '';
    }
    $patron = $campo['tipo'] === 'audio' ? '~^audio/[\w-]+\.mp3$~' : '~^img/[\w-]+/[\w-]+\.webp$~';
    if (!preg_match($patron, $ruta) || !is_file(RAIZ . '/' . $ruta)) {
        throw new InvalidArgumentException('El archivo guardado ya no está en el sitio. Súbelo de nuevo.');
    }
    return $ruta;
}

function nombre_libre(string $original): string
{
    $base = strtr(mb_strtolower(pathinfo($original, PATHINFO_FILENAME)), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
    $base = trim(substr(preg_replace('/[^a-z0-9]+/', '-', $base), 0, 50), '-') ?: 'archivo';
    return $base . '-' . bin2hex(random_bytes(3));
}

function preparar_carpeta(string $carpeta): string
{
    $ruta = RAIZ . '/' . $carpeta;
    if (!is_dir($ruta) && !@mkdir($ruta, 0755, true)) {
        throw new RuntimeException("No se pudo crear la carpeta $carpeta. Revisa los permisos del sitio.");
    }
    return $carpeta;
}

function guardar_audio(array $archivo): string
{
    // Se mira el contenido, no solo el nombre: etiqueta ID3 o inicio de cuadro MPEG
    $inicio = (string) file_get_contents($archivo['tmp_name'], false, null, 0, 3);
    $es_mp3 = $inicio === 'ID3' || (strlen($inicio) > 1 && $inicio[0] === "\xFF" && (ord($inicio[1]) & 0xE6) === 0xE2);
    if (!$es_mp3) {
        throw new InvalidArgumentException('Ese archivo no es un MP3. Conviértelo a MP3 y súbelo de nuevo.');
    }
    $ruta = preparar_carpeta('audio') . '/' . nombre_libre($archivo['name']) . '.mp3';
    if (!copy($archivo['tmp_name'], RAIZ . '/' . $ruta)) {
        throw new RuntimeException('No se pudo guardar la canción. Revisa el espacio y los permisos de la carpeta audio.');
    }
    return $ruta;
}

function guardar_imagen(array $campo, array $archivo): string
{
    $info = @getimagesize($archivo['tmp_name']);
    $leer = match ($info[2] ?? null) {
        IMAGETYPE_JPEG => 'imagecreatefromjpeg',
        IMAGETYPE_PNG => 'imagecreatefrompng',
        IMAGETYPE_WEBP => 'imagecreatefromwebp',
        default => throw new InvalidArgumentException('Ese archivo no es una imagen JPG, PNG o WebP.'),
    };
    if ($info[0] * $info[1] > PIXELES_MAX) {
        throw new InvalidArgumentException("La imagen es demasiado grande ({$info[0]} × {$info[1]} píxeles). Redúcela a menos de 50 megapíxeles.");
    }
    @ini_set('memory_limit', '512M');
    $imagen = @$leer($archivo['tmp_name']) ?: throw new InvalidArgumentException('La imagen está dañada. Ábrela y guárdala de nuevo antes de subirla.');

    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $giro = [3 => 180, 6 => -90, 8 => 90][@exif_read_data($archivo['tmp_name'])['Orientation'] ?? 0] ?? 0;
        $imagen = $giro ? imagerotate($imagen, $giro, 0) : $imagen;
    }

    $ruta = preparar_carpeta('img/' . $campo['carpeta']) . '/' . nombre_libre($archivo['name']);
    $ancho = $campo['ancho'];
    guardar_webp(empty($campo['cuadrada']) ? reducir($imagen, $ancho) : recortar($imagen, $ancho, $ancho), RAIZ . "/$ruta.webp");
    if (!empty($campo['mini'])) {
        guardar_webp(recortar($imagen, 480, 480), RAIZ . "/$ruta-mini.webp");
    }
    return "$ruta.webp";
}

function lienzo(int $w, int $h): GdImage
{
    $l = imagecreatetruecolor($w, $h);
    imagealphablending($l, false);
    imagesavealpha($l, true);
    return $l;
}

/** Reduce para que ningún lado pase de $max. Nunca agranda. */
function reducir(GdImage $o, int $max): GdImage
{
    [$w, $h] = [imagesx($o), imagesy($o)];
    $f = min(1, $max / max($w, $h));
    $d = lienzo(max(1, (int) round($w * $f)), max(1, (int) round($h * $f)));
    imagecopyresampled($d, $o, 0, 0, 0, 0, imagesx($d), imagesy($d), $w, $h);
    return $d;
}

/** Recorta al centro, un poco hacia arriba para no cortar caras. */
function recortar(GdImage $o, int $w, int $h): GdImage
{
    [$ow, $oh] = [imagesx($o), imagesy($o)];
    $f = min($ow / $w, $oh / $h);
    [$cw, $ch] = [(int) round($w * $f), (int) round($h * $f)];
    $d = lienzo($w, $h);
    imagecopyresampled($d, $o, 0, 0, intdiv($ow - $cw, 2), (int) (($oh - $ch) * 0.35), $w, $h, $cw, $ch);
    return $d;
}

function guardar_webp(GdImage $i, string $destino): void
{
    preparar_carpeta(substr(dirname($destino), strlen(RAIZ) + 1));
    if (!@imagewebp($i, $destino, 82)) {
        throw new RuntimeException('No se pudo guardar la imagen. Revisa el espacio y los permisos de la carpeta img.');
    }
}

/* ---------- Acceso ---------- */

function leer_usuario(): ?array
{
    $ruta = DATOS . '/usuario.php';
    if (!is_file($ruta)) {
        return null;
    }
    $u = require $ruta;
    // Accesos creados antes de la recuperación: si el usuario es un correo, sirve
    $u['correo'] ??= filter_var($u['usuario'], FILTER_VALIDATE_EMAIL) ?: '';
    return $u;
}

/** Guarda un arreglo como archivo PHP: si alguien lo abre en el navegador, no muestra nada. */
function escribir_privado(string $nombre, array $datos): void
{
    $ruta = DATOS . '/' . $nombre;
    escribir($ruta, "<?php\nreturn " . var_export($datos, true) . ";\n");
    if (function_exists('opcache_invalidate')) {
        @opcache_invalidate($ruta, true);
    }
}

/**
 * Devuelve los errores por campo; si no hay, el usuario queda guardado.
 * Con $actual, la clave en blanco conserva la que ya tenía.
 */
function guardar_usuario(string $usuario, string $correo, string $clave, string $repetida, ?array $actual = null): array
{
    $errores = [];
    $usuario = limpiar_texto($usuario);
    $correo = limpiar_texto($correo);
    $conservar = $actual && $clave === '' && $repetida === '';
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $errores['correo'] = 'Escribe un correo completo, como nombre@gmail.com.';
    }
    if (!preg_match('/^[\w.@-]{3,60}$/', $usuario)) {
        $errores['usuario'] = 'Usa de 3 a 60 letras o números, sin espacios ni acentos.';
    }
    if ($conservar) {
        // no se toca la contraseña
    } elseif (mb_strlen($clave) < CLAVE_MIN) {
        $errores['clave'] = 'La contraseña debe tener al menos ' . CLAVE_MIN . ' caracteres.';
    } elseif (strlen($clave) > 72) {
        $errores['clave'] = 'La contraseña es demasiado larga (máx. 72 caracteres).';
    } elseif ($clave !== $repetida) {
        $errores['repetida'] = 'Las contraseñas no coinciden.';
    }
    if (!$errores) {
        escribir_privado('usuario.php', [
            'usuario' => $usuario,
            'correo' => $correo,
            'clave' => $conservar ? $actual['clave'] : password_hash($clave, PASSWORD_BCRYPT),
        ]);
    }
    return $errores;
}

/** Devuelve null si puede entrar, o el motivo si no. */
function intentar_acceso(string $usuario, string $clave, string $ip, ?int $ahora = null): ?string
{
    $ahora ??= time();
    return con_bloqueo(function () use ($usuario, $clave, $ip, $ahora): ?string {
        $archivo = DATOS . '/intentos.json';
        $intentos = json_decode((string) @file_get_contents($archivo), true) ?: [];
        $intentos = array_filter($intentos, fn ($i) => $ahora - $i['hora'] < BLOQUEO_SEGUNDOS);
        $quien = hash('sha256', $ip);

        if (($intentos[$quien]['veces'] ?? 0) >= INTENTOS_MAX) {
            $minutos = (int) ceil((BLOQUEO_SEGUNDOS - ($ahora - $intentos[$quien]['hora'])) / 60);
            return "Demasiados intentos. Espera $minutos min y vuelve a probar.";
        }
        $u = leer_usuario();
        $clave_ok = $u && password_verify($clave, $u['clave']);
        if ($clave_ok && hash_equals($u['usuario'], trim($usuario))) {
            unset($intentos[$quien]);
            escribir($archivo, json_encode($intentos));
            return null;
        }
        $intentos[$quien] = ['veces' => ($intentos[$quien]['veces'] ?? 0) + 1, 'hora' => $ahora];
        escribir($archivo, json_encode($intentos));
        return 'El usuario o la contraseña no son correctos.';
    });
}

/** El primer usuario solo se crea desde la misma computadora del servidor. */
function es_local(array $servidor): bool
{
    return in_array($servidor['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
        && empty($servidor['HTTP_X_FORWARDED_FOR']) && empty($servidor['HTTP_FORWARDED']);
}
