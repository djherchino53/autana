# Autana 1107 Records, C.A.

Sitio web de la productora musical y de eventos, con un panel para actualizar su contenido.

## Qué incluye

- **Sitio público:** `index.html` y `trayectoria.html`, con `styles.css` y `script.js`. HTML, CSS y JavaScript, sin frameworks.
- **Panel (`admin/`):** PHP 8 o superior, sin base de datos. Necesita las extensiones GD, fileinfo, mbstring y openssl.
- **Contenido:** `admin/datos/contenido.json`. Las fotos están en `img/` y las canciones en `audio/`.

## Usarlo en tu computadora

1. Copia el proyecto en `C:\xampp\htdocs\autana` y enciende Apache en XAMPP.
2. Abre `http://localhost/autana/` para ver el sitio.
3. Abre `http://localhost/autana/admin/` para entrar al panel. La primera vez te pide crear el usuario y la contraseña, solo desde esa misma computadora.

## Cambiar el sitio

- **Textos, fotos, canciones y videos:** desde el panel.
- **Diseño:** en `styles.css` y `admin/plantillas/`.
- No edites a mano `index.html` ni `trayectoria.html`: el panel los vuelve a crear cada vez que se guarda.

## Publicar

Vercel publica la rama `master` cada vez que se sube un cambio. Solo sirve el sitio público: el panel (`admin/`) queda fuera, porque Vercel no guarda archivos. Edita en tu computadora con el panel y luego sube los cambios:

```
git add -A
git commit -m "Describe el cambio"
git push
```

## Pruebas

```
php admin/pruebas/pruebas.php
```

## Lo que no está en el repositorio

El usuario del panel, la configuración del correo y las copias de respaldo se guardan en `admin/datos/` de cada equipo y nunca se suben.
