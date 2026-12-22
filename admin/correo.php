<?php
/** Envío de correo por SMTP y códigos para recuperar la contraseña. */
defined('RAIZ') || exit;

const CODIGO_MINUTOS = 15;
const CODIGO_FALLOS_MAX = 5;
const CODIGOS_POR_HORA = 5;

function leer_correo(): ?array
{
    $ruta = DATOS . '/correo.php';
    return is_file($ruta) ? require $ruta : null;
}

/**
 * Valida la cuenta que envía los correos. La clave en blanco conserva la anterior.
 * Devuelve [configuración, errores por campo].
 */
function validar_correo(array $d, ?array $anterior): array
{
    $c = [
        'cuenta' => limpiar_texto($d['cuenta'] ?? ''),
        'clave' => (string) ($d['clave_correo'] ?? ''),
        'servidor' => strtolower(limpiar_texto($d['servidor'] ?? '')),
        'puerto' => (int) ($d['puerto'] ?? 0),
    ];
    $errores = [];
    if (!filter_var($c['cuenta'], FILTER_VALIDATE_EMAIL)) {
        $errores['cuenta'] = 'Escribe un correo completo, como nombre@gmail.com.';
    }
    if (!preg_match('/^(?=.{4,100}$)[a-z0-9-]+(\.[a-z0-9-]+)+$/', $c['servidor'])) {
        $errores['servidor'] = 'Escribe solo el nombre del servidor, como smtp.gmail.com.';
    }
    if (!in_array($c['puerto'], [465, 587], true)) {
        $errores['puerto'] = 'El puerto debe ser 465 o 587.';
    }
    // Google muestra la clave de aplicación en cuatro grupos separados por espacios
    if (preg_match('/^\s*[a-z]{4}(\s[a-z]{4}){3}\s*$/', $c['clave'])) {
        $c['clave'] = preg_replace('/\s/', '', $c['clave']);
    }
    if ($c['clave'] === '') {
        // Solo se reutiliza con la misma cuenta y servidor: nunca se manda a otro lado
        $misma = $anterior && $anterior['cuenta'] === $c['cuenta'] && $anterior['servidor'] === $c['servidor'];
        $c['clave'] = $misma ? $anterior['clave'] : '';
    }
    if ($c['clave'] === '') {
        $errores['clave_correo'] = 'Escribe la clave de aplicación de esa cuenta.';
    }
    return [$c, $errores];
}

function enviar_correo(array $config, string $para, string $asunto, string $texto): void
{
    $directo = $config['puerto'] === 465;
    $contexto = stream_context_create(['ssl' => ['peer_name' => $config['servidor'], 'SNI_enabled' => true]]);
    $conexion = @stream_socket_client(($directo ? 'ssl://' : 'tcp://') . $config['servidor'] . ':' . $config['puerto'], $n, $e, 15, STREAM_CLIENT_CONNECT, $contexto);
    if (!$conexion) {
        throw new RuntimeException('No se pudo conectar con ' . $config['servidor'] . '. Revisa el servidor, el puerto y tu conexión a internet.');
    }
    stream_set_timeout($conexion, 15);
    try {
        dialogo_smtp($conexion, $config, $para, armar_correo($config['cuenta'], $para, $asunto, $texto), !$directo);
    } finally {
        fclose($conexion);
    }
}

function armar_correo(string $de, string $para, string $asunto, string $texto): string
{
    return implode("\r\n", [
        'Date: ' . date('r'),
        'From: =?UTF-8?B?' . base64_encode('Autana Records') . "?= <$de>",
        "To: <$para>",
        'Subject: =?UTF-8?B?' . base64_encode($asunto) . '?=',
        'Message-ID: <' . bin2hex(random_bytes(12)) . strrchr($de, '@') . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        '',
        rtrim(chunk_split(base64_encode($texto))),
    ]);
}

/** Conversación SMTP. $cifrar indica si hay que pasar a TLS antes de identificarse. */
function dialogo_smtp($conexion, array $config, string $para, string $mensaje, bool $cifrar): void
{
    $pedir = function (?string $orden, int $espera) use ($conexion, $config): void {
        if ($orden !== null) {
            fwrite($conexion, $orden . "\r\n");
        }
        do {
            $linea = fgets($conexion, 1000);
            if ($linea === false) {
                throw new RuntimeException('El servidor de correo dejó de responder. Inténtalo de nuevo en unos minutos.');
            }
        } while (($linea[3] ?? '') === '-');
        $codigo = (int) $linea;
        if ($codigo === $espera) {
            return;
        }
        if (in_array($codigo, [530, 534, 535], true)) {
            throw new RuntimeException(str_ends_with($config['servidor'], 'gmail.com')
                ? 'Gmail no aceptó la cuenta o la clave. Usa una clave de aplicación de Google, no tu contraseña normal.'
                : 'El servidor de correo no aceptó la cuenta o la clave.');
        }
        throw new RuntimeException('El servidor de correo rechazó el envío: ' . limpiar_texto(mb_scrub($linea)));
    };

    $pedir(null, 220);
    $pedir('EHLO autana', 250);
    if ($cifrar) {
        $pedir('STARTTLS', 220);
        if (!@stream_socket_enable_crypto($conexion, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            throw new RuntimeException('No se pudo establecer una conexión segura con el servidor de correo.');
        }
        $pedir('EHLO autana', 250);
    }
    $pedir('AUTH LOGIN', 334);
    $pedir(base64_encode($config['cuenta']), 334);
    $pedir(base64_encode($config['clave']), 235);
    $pedir("MAIL FROM:<{$config['cuenta']}>", 250);
    $pedir("RCPT TO:<$para>", 250);
    $pedir('DATA', 354);
    $pedir($mensaje . "\r\n.", 250);
    @fwrite($conexion, "QUIT\r\n");
}

/* ---------- Códigos ---------- */

/** Limita los correos por hora, para que nadie llene la bandeja del administrador. */
function registrar_envio(?int $ahora = null): void
{
    $ahora ??= time();
    con_bloqueo(function () use ($ahora): void {
        $archivo = DATOS . '/envios.json';
        $envios = json_decode((string) @file_get_contents($archivo), true) ?: [];
        $envios = array_values(array_filter($envios, fn ($h) => $ahora - $h < 3600));
        if (count($envios) >= CODIGOS_POR_HORA) {
            $minutos = (int) ceil((3600 - ($ahora - $envios[0])) / 60);
            throw new RuntimeException("Ya se enviaron varios códigos. Espera $minutos min para pedir otro.");
        }
        $envios[] = $ahora;
        escribir($archivo, json_encode($envios));
    });
}

/** Devuelve [código para el correo, datos para guardar en la sesión]. */
function crear_codigo(array $usuario, ?int $ahora = null): array
{
    $codigo = str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
    return [$codigo, [
        'codigo' => password_hash($codigo, PASSWORD_BCRYPT),
        'clave' => $usuario['clave'],
        'vence' => ($ahora ?? time()) + CODIGO_MINUTOS * 60,
        'fallos' => 0,
    ]];
}

/** Devuelve null si el código sirve, o el motivo si no. Cuenta los fallos en $guardado. */
function revisar_codigo(array &$guardado, string $codigo, array $usuario, ?int $ahora = null): ?string
{
    if (($ahora ?? time()) >= $guardado['vence'] || !hash_equals($guardado['clave'], $usuario['clave'])) {
        return 'Ese código ya venció. Pide uno nuevo.';
    }
    if ($guardado['fallos'] >= CODIGO_FALLOS_MAX) {
        return 'Demasiados intentos con este código. Pide uno nuevo.';
    }
    if (!password_verify(preg_replace('/\s/', '', $codigo), $guardado['codigo'])) {
        $guardado['fallos']++;
        return 'El código no es correcto. Revisa el último correo que recibiste.';
    }
    return null;
}
