<?php
/**
 * Describe qué se puede editar en el panel. El formulario, la validación y el
 * guardado salen de aquí: para agregar un campo, se añade en esta lista y se
 * muestra en la plantilla correspondiente (plantillas/).
 *
 * Tipos: texto, parrafo, correo, telefono, telefonos, url, fecha, youtube, verificacion, imagen, audio, lista.
 * Una lista puede llevar otra dentro. 'pendiente' => campo avisa en el panel si ese campo está vacío.
 * Los campos son obligatorios salvo que lleven 'opcional' => true.
 */
defined('RAIZ') || exit;

$cancion = [
    'titulo'  => ['tipo' => 'texto', 'nombre' => 'Título'],
    'credito' => ['tipo' => 'texto', 'nombre' => 'Créditos', 'ayuda' => 'Por ejemplo: Prod. Autana Records', 'opcional' => true],
    'audio'   => ['tipo' => 'audio', 'nombre' => 'Canción (MP3)'],
    'portada' => ['tipo' => 'imagen', 'nombre' => 'Portada', 'carpeta' => 'portadas', 'ancho' => 320, 'cuadrada' => true, 'opcional' => true, 'ayuda' => 'Si no subes una, se usa el logo.'],
];

return [
    'inicio' => ['nombre' => 'Portada', 'campos' => [
        'marca' => ['tipo' => 'texto', 'nombre' => 'Nombre', 'max' => 40],
        'frase' => ['tipo' => 'texto', 'nombre' => 'Frase que sigue al nombre', 'max' => 80, 'ayuda' => 'Se lee de corrido: «Autana 1107 Records produce música y eventos».'],
        'texto' => ['tipo' => 'parrafo', 'nombre' => 'Texto de presentación', 'max' => 400],
        'caras' => ['tipo' => 'lista', 'nombre' => 'Caras de fondo', 'agregar' => 'Agregar cara', 'ayuda' => 'Se ven tenues, en blanco y negro, detrás del título. Quedan mejor entre 2 y 4.', 'campos' => [
            'nombre' => ['tipo' => 'texto', 'nombre' => 'Artista'],
            'foto'   => ['tipo' => 'imagen', 'nombre' => 'Primer plano de la cara', 'carpeta' => 'artistas', 'ancho' => 640, 'cuadrada' => true, 'ayuda' => 'Recórtala antes, con la cara en el centro. Si el fondo es oscuro, se integra mejor.'],
        ]],
    ]],
    'quienes' => ['nombre' => 'Quiénes somos', 'campos' => [
        'entrada'    => ['tipo' => 'parrafo', 'nombre' => 'Frase destacada', 'max' => 300],
        'texto'      => ['tipo' => 'parrafo', 'nombre' => 'Texto', 'ayuda' => 'Cada línea nueva es un párrafo.'],
        'foto'       => ['tipo' => 'imagen', 'nombre' => 'Foto', 'carpeta' => 'artistas', 'ancho' => 1400],
        'foto_texto' => ['tipo' => 'texto', 'nombre' => 'Descripción de la foto', 'ayuda' => 'La leen los buscadores y las personas que no ven la imagen.'],
        'agrupacion' => ['tipo' => 'texto', 'nombre' => 'Nombre de la agrupación'],
        'integrantes' => ['tipo' => 'lista', 'nombre' => 'Integrantes', 'agregar' => 'Agregar integrante', 'campos' => [
            'nombre' => ['tipo' => 'texto', 'nombre' => 'Nombre'],
            'texto'  => ['tipo' => 'parrafo', 'nombre' => 'Reseña', 'max' => 500],
            'foto'   => ['tipo' => 'imagen', 'nombre' => 'Foto', 'carpeta' => 'artistas', 'ancho' => 1000, 'ayuda' => 'Se ve mejor si es vertical.'],
        ]],
    ]],
    'musica' => ['nombre' => 'Música', 'campos' => [
        'canciones'      => ['tipo' => 'lista', 'nombre' => 'Canciones', 'agregar' => 'Agregar canción', 'campos' => $cancion],
        'colaboraciones' => ['tipo' => 'lista', 'nombre' => 'Colaboraciones y remixes', 'agregar' => 'Agregar colaboración', 'campos' => $cancion],
        'mixtape_titulo' => ['tipo' => 'texto', 'nombre' => 'Título del mixtape', 'opcional' => true, 'ayuda' => 'Déjalo vacío para ocultar este bloque.'],
        'mixtape_texto'  => ['tipo' => 'parrafo', 'nombre' => 'Texto del mixtape', 'opcional' => true],
        'mixtape_fotos'  => ['tipo' => 'lista', 'nombre' => 'Portadas del mixtape', 'agregar' => 'Agregar portada', 'campos' => [
            'texto' => ['tipo' => 'texto', 'nombre' => 'Descripción'],
            'foto'  => ['tipo' => 'imagen', 'nombre' => 'Imagen', 'carpeta' => 'proyectos', 'ancho' => 850],
        ]],
    ]],
    'servicios' => ['nombre' => 'Servicios', 'campos' => [
        'lista' => ['tipo' => 'lista', 'nombre' => 'Servicios', 'agregar' => 'Agregar servicio', 'campos' => [
            'titulo' => ['tipo' => 'texto', 'nombre' => 'Servicio'],
            'texto'  => ['tipo' => 'parrafo', 'nombre' => 'Descripción', 'max' => 400],
        ]],
    ]],
    'videos' => ['nombre' => 'Videos', 'campos' => [
        'canal' => ['tipo' => 'url', 'nombre' => 'Enlace a tu canal de YouTube', 'opcional' => true],
        'lista' => ['tipo' => 'lista', 'nombre' => 'Videos', 'agregar' => 'Agregar video', 'campos' => [
            'titulo' => ['tipo' => 'texto', 'nombre' => 'Título'],
            'video'  => ['tipo' => 'youtube', 'nombre' => 'Enlace de YouTube', 'ayuda' => 'Pega el enlace del video. La miniatura se baja sola.'],
            'texto'  => ['tipo' => 'texto', 'nombre' => 'Créditos o descripción', 'opcional' => true],
        ]],
    ]],
    'shows' => ['nombre' => 'Shows', 'campos' => [
        'intro' => ['tipo' => 'parrafo', 'nombre' => 'Texto de entrada', 'max' => 300],
        'apoyo' => ['tipo' => 'parrafo', 'nombre' => 'Texto adicional', 'opcional' => true, 'max' => 400],
        'lista' => ['tipo' => 'lista', 'nombre' => 'Presentaciones', 'agregar' => 'Agregar show', 'al_inicio' => true, 'campos' => [
            'lugar'       => ['tipo' => 'texto', 'nombre' => 'Lugar o evento'],
            'fecha'       => ['tipo' => 'fecha', 'nombre' => 'Fecha', 'opcional' => true],
            'fecha_texto' => ['tipo' => 'texto', 'nombre' => 'Fecha escrita', 'opcional' => true, 'max' => 40, 'ayuda' => 'Úsala solo si no sabes la fecha exacta, por ejemplo «22 de septiembre».'],
            'texto'       => ['tipo' => 'parrafo', 'nombre' => 'Descripción', 'opcional' => true, 'max' => 400],
        ]],
    ]],
    'galeria' => ['nombre' => 'Galería', 'campos' => [
        'fotos' => ['tipo' => 'lista', 'nombre' => 'Fotos', 'subida_multiple' => 'foto', 'ayuda' => 'En la página se ven primero las 12 del comienzo.', 'campos' => [
            'texto' => ['tipo' => 'texto', 'nombre' => 'Descripción'],
            'foto'  => ['tipo' => 'imagen', 'nombre' => 'Foto', 'carpeta' => 'galeria', 'ancho' => 1600, 'mini' => true],
        ]],
    ]],
    'preguntas' => ['nombre' => 'Preguntas frecuentes', 'campos' => [
        'lista' => ['tipo' => 'lista', 'nombre' => 'Preguntas', 'agregar' => 'Agregar pregunta', 'campos' => [
            'pregunta'  => ['tipo' => 'texto', 'nombre' => 'Pregunta'],
            'respuesta' => ['tipo' => 'parrafo', 'nombre' => 'Respuesta'],
        ]],
    ]],
    'contacto' => ['nombre' => 'Contacto', 'campos' => [
        'intro'            => ['tipo' => 'parrafo', 'nombre' => 'Texto de entrada', 'max' => 300],
        'direccion'        => ['tipo' => 'parrafo', 'nombre' => 'Dirección', 'opcional' => true, 'max' => 300],
        'whatsapp'         => ['tipo' => 'telefono', 'nombre' => 'WhatsApp', 'opcional' => true, 'ayuda' => 'Con código de país: +58 414 000 0000'],
        'whatsapp_mensaje' => ['tipo' => 'texto', 'nombre' => 'Mensaje que se escribe solo en WhatsApp', 'opcional' => true],
        'telefono'         => ['tipo' => 'telefono', 'nombre' => 'Teléfono', 'opcional' => true, 'ayuda' => 'Con código de país: +58 414 000 0000'],
        'correos' => ['tipo' => 'lista', 'nombre' => 'Correos', 'agregar' => 'Agregar correo', 'campos' => [
            'correo' => ['tipo' => 'correo', 'nombre' => 'Correo'],
        ]],
        'redes' => ['tipo' => 'lista', 'nombre' => 'Redes sociales', 'agregar' => 'Agregar red', 'campos' => [
            'nombre' => ['tipo' => 'texto', 'nombre' => 'Red', 'max' => 40],
            'url'    => ['tipo' => 'url', 'nombre' => 'Enlace'],
        ]],
        'promotores' => ['tipo' => 'lista', 'nombre' => 'Promotores autorizados', 'agregar' => 'Agregar promotor', 'campos' => [
            'zona'      => ['tipo' => 'texto', 'nombre' => 'Zona'],
            'nombre'    => ['tipo' => 'texto', 'nombre' => 'Nombre'],
            'telefonos' => ['tipo' => 'telefonos', 'nombre' => 'Teléfonos', 'ayuda' => 'Con código de país. Si son varios, sepáralos con comas. Al tocarlos se abre WhatsApp, salvo los fijos (+58 2…), que llaman.'],
        ]],
    ]],
    'trayectoria' => ['nombre' => 'Trayectoria', 'campos' => [
        'titulo' => ['tipo' => 'texto', 'nombre' => 'Título de la página'],
        'intro'  => ['tipo' => 'parrafo', 'nombre' => 'Texto de entrada', 'opcional' => true, 'max' => 300],
        'fotos'  => ['tipo' => 'lista', 'nombre' => 'Fotos que rotan en el banner', 'agregar' => 'Agregar foto', 'ayuda' => 'Cambian solas cada 6 segundos, en este orden. Quedan mejor entre 3 y 6, de fondo oscuro y con la cara en la mitad de arriba.', 'campos' => [
            'nombre' => ['tipo' => 'texto', 'nombre' => 'Quién sale (solo se ve en este panel)'],
            'foto'   => ['tipo' => 'imagen', 'nombre' => 'Foto', 'carpeta' => 'artistas', 'ancho' => 1600],
        ]],
        'nombre' => ['tipo' => 'texto', 'nombre' => 'Nombre del fundador'],
        'texto'  => ['tipo' => 'parrafo', 'nombre' => 'Presentación del fundador', 'opcional' => true, 'ayuda' => 'Cada línea nueva es un párrafo.'],
        'foto'   => ['tipo' => 'imagen', 'nombre' => 'Foto del fundador', 'carpeta' => 'artistas', 'ancho' => 1000],
        'temas'  => ['tipo' => 'lista', 'nombre' => 'Capítulos de su historia', 'agregar' => 'Agregar capítulo', 'campos' => [
            'titulo' => ['tipo' => 'texto', 'nombre' => 'Título'],
            'texto'  => ['tipo' => 'parrafo', 'nombre' => 'Texto', 'ayuda' => 'Cada línea nueva es un párrafo.'],
        ]],
        'personas' => ['tipo' => 'lista', 'nombre' => 'Otras biografías', 'agregar' => 'Agregar biografía', 'campos' => [
            'nombre' => ['tipo' => 'texto', 'nombre' => 'Nombre'],
            'texto'  => ['tipo' => 'parrafo', 'nombre' => 'Presentación', 'ayuda' => 'Cada línea nueva es un párrafo.'],
            'foto'   => ['tipo' => 'imagen', 'nombre' => 'Foto', 'carpeta' => 'artistas', 'ancho' => 1000],
            'temas'  => ['tipo' => 'lista', 'nombre' => 'Capítulos de su historia', 'agregar' => 'Agregar capítulo', 'ayuda' => 'Los capítulos sin texto muestran «Próximamente» en la página.', 'pendiente' => 'texto', 'campos' => [
                'titulo' => ['tipo' => 'texto', 'nombre' => 'Título'],
                'texto'  => ['tipo' => 'parrafo', 'nombre' => 'Texto', 'opcional' => true, 'ayuda' => 'Cada línea nueva es un párrafo.'],
            ]],
        ]],
    ]],
    'general' => ['nombre' => 'Empresa y buscadores', 'campos' => [
        'empresa'                 => ['tipo' => 'texto', 'nombre' => 'Nombre legal', 'ayuda' => 'Aparece al pie de las páginas.'],
        'titulo'                  => ['tipo' => 'texto', 'nombre' => 'Título en Google (página principal)', 'max' => 80],
        'descripcion'             => ['tipo' => 'parrafo', 'nombre' => 'Descripción en Google (página principal)', 'max' => 200],
        'titulo_trayectoria'      => ['tipo' => 'texto', 'nombre' => 'Título en Google (trayectoria)', 'max' => 80],
        'descripcion_trayectoria' => ['tipo' => 'parrafo', 'nombre' => 'Descripción en Google (trayectoria)', 'max' => 200],
        'verificacion'            => ['tipo' => 'verificacion', 'nombre' => 'Código de Google Search Console', 'max' => 300, 'opcional' => true, 'ayuda' => 'En Search Console elige «Etiqueta HTML» y pega aquí la etiqueta completa. Sirve para demostrar que el sitio es tuyo.'],
    ]],
];
