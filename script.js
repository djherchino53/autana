(function () {
  'use strict';

  document.documentElement.classList.add('con-js');
  document.getElementById('anio').textContent = new Date().getFullYear();

  /* ---------- Menú en celular ---------- */
  const boton = document.querySelector('.menu-boton');
  const menu = document.getElementById('menu');

  function mostrarMenu(abierto) {
    menu.classList.toggle('abierto', abierto);
    boton.setAttribute('aria-expanded', String(abierto));
    boton.textContent = abierto ? 'Cerrar' : 'Menú';
  }

  boton.addEventListener('click', function () {
    mostrarMenu(boton.getAttribute('aria-expanded') !== 'true');
  });
  menu.addEventListener('click', function (e) {
    if (e.target.closest('a')) mostrarMenu(false);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && menu.classList.contains('abierto')) {
      mostrarMenu(false);
      boton.focus();
    }
  });

  /* ---------- Reproductor de música ---------- */
  const reproductor = document.querySelector('.reproductor');
  if (reproductor) {
    const audio = reproductor.querySelector('audio');
    const titulo = reproductor.querySelector('.reproductor-titulo');
    const botones = Array.from(document.querySelectorAll('.tocar'));
    let actual = null;

    const pintar = function () {
      botones.forEach(function (b) {
        const suena = b === actual && !audio.paused;
        b.classList.toggle('sonando', suena);
        b.setAttribute('aria-label', (suena ? 'Pausar ' : 'Escuchar ') + b.dataset.titulo);
      });
    };
    const tocar = function (b) {
      if (b !== actual) {
        actual = b;
        audio.src = b.dataset.audio;
      }
      titulo.textContent = b.dataset.titulo;
      reproductor.hidden = false;
      // Si falla la carga, el aviso lo da el evento "error"
      audio.play().catch(pintar);
    };

    botones.forEach(function (b) {
      b.addEventListener('click', function () {
        if (b === actual && !audio.paused) audio.pause();
        else tocar(b);
      });
    });
    audio.addEventListener('play', pintar);
    audio.addEventListener('pause', pintar);
    audio.addEventListener('ended', function () {
      const siguiente = botones[botones.indexOf(actual) + 1];
      if (siguiente) tocar(siguiente);
    });
    audio.addEventListener('error', function () {
      if (!actual) return;
      titulo.textContent = 'No se pudo cargar «' + actual.dataset.titulo + '». Revisa tu conexión y vuelve a intentarlo.';
      actual = null; // permite reintentar la misma canción
      pintar();
    });
    reproductor.querySelector('.reproductor-cerrar').addEventListener('click', function () {
      const volver = actual;
      audio.pause();
      reproductor.hidden = true;
      if (volver) volver.focus({ preventScroll: true });
    });
  }

  /* ---------- Videos: el reproductor de YouTube se carga solo al pulsar ---------- */
  // YouTube no permite incrustar en páginas abiertas como archivo: ahí se usa el enlace normal
  if (location.protocol !== 'file:') {
    document.querySelectorAll('a.video').forEach(function (enlace) {
      enlace.addEventListener('click', function (e) {
        if (e.ctrlKey || e.metaKey || e.shiftKey) return;
        e.preventDefault();
        const marco = document.createElement('div');
        marco.className = 'video';
        const iframe = document.createElement('iframe');
        iframe.src = 'https://www.youtube-nocookie.com/embed/' + enlace.dataset.video + '?autoplay=1&rel=0';
        iframe.title = enlace.getAttribute('aria-label').replace('Ver video: ', '');
        iframe.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
        iframe.allowFullscreen = true;
        iframe.referrerPolicy = 'strict-origin-when-cross-origin';
        marco.appendChild(iframe);
        enlace.replaceWith(marco);
        iframe.focus();
        const audio = document.querySelector('.reproductor audio');
        if (audio) audio.pause();
      });
    });
  }

  /* ---------- Galería ---------- */
  const galeria = document.querySelector('.galeria');
  const visor = document.querySelector('.visor');
  if (galeria && visor) {
    const fotos = Array.from(galeria.querySelectorAll('a'));
    const verMas = document.querySelector('.ver-mas');
    const grande = visor.querySelector('img');
    const pie = visor.querySelector('.visor-pie');
    let indice = 0;

    if (fotos.length > 12) {
      galeria.classList.add('corta');
      verMas.hidden = false;
    }
    verMas.addEventListener('click', function () {
      galeria.classList.remove('corta');
      verMas.hidden = true;
      fotos[12].focus({ preventScroll: true });
    });

    const mostrar = function (i) {
      indice = (i + fotos.length) % fotos.length;
      const texto = fotos[indice].querySelector('img').alt;
      grande.src = fotos[indice].href;
      grande.alt = texto;
      pie.textContent = texto + ' (' + (indice + 1) + ' de ' + fotos.length + ')';
    };
    fotos.forEach(function (foto, i) {
      foto.dataset.texto = foto.querySelector('img').alt;
      foto.addEventListener('click', function (e) {
        if (e.ctrlKey || e.metaKey || e.shiftKey) return;
        e.preventDefault();
        mostrar(i);
        visor.showModal();
      });
    });
    visor.addEventListener('click', function (e) {
      const boton = e.target.closest('button');
      if (!boton) return;
      if (boton.dataset.paso) mostrar(indice + Number(boton.dataset.paso));
      else visor.close();
    });
    visor.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') mostrar(indice - 1);
      if (e.key === 'ArrowRight') mostrar(indice + 1);
    });
  }

  /* ---------- Caras de la portada: se enciende la que está bajo el mouse o el dedo ---------- */
  const caras = Array.from(document.querySelectorAll('.caras img'));
  if (caras.length) {
    const portada = document.getElementById('inicio');
    const encender = function (e) {
      const zona = caras[0].parentElement.getBoundingClientRect();
      const distancia = function (img) {
        const r = img.getBoundingClientRect();
        return Math.abs(e.clientX - (r.left + r.width / 2));
      };
      const elegida = e.clientY > zona.bottom ? null : caras.reduce(function (a, b) { return distancia(b) < distancia(a) ? b : a; });
      caras.forEach(function (img) { img.classList.toggle('cerca', img === elegida); });
    };
    const apagar = function () { caras.forEach(function (img) { img.classList.remove('cerca'); }); };
    portada.addEventListener('pointermove', encender);
    portada.addEventListener('pointerdown', encender);
    portada.addEventListener('pointerleave', function (e) {
      // En el celular se deja encendida un momento después de tocar
      if (e.pointerType === 'mouse') apagar();
      else setTimeout(apagar, 1800);
    });
  }

  /* ---------- Silueta del cerro: líneas que vibran como una cuerda ---------- */
  const lienzo = document.getElementById('cumbre');
  if (!lienzo) return;
  const ctx = lienzo.getContext('2d');
  const sinMovimiento = window.matchMedia('(prefers-reduced-motion: reduce)');

  // Contorno trazado sobre logo.jpg: [x, altura], ambos de 0 a 1
  const PERFIL = [
    [0, 0], [.047, .075], [.065, .25], [.081, .35], [.097, .41], [.112, .52], [.128, .67],
    [.132, .91], [.17, .97], [.206, .98], [.238, 1], [.258, .97], [.295, .95], [.373, .95],
    [.394, .92], [.415, .8], [.431, .79], [.465, .76], [.493, .82], [.52, .83], [.53, .79],
    [.556, .76], [.572, .71], [.603, .68], [.65, .65], [.734, .65], [.786, .62], [.833, .51],
    [.854, .4], [.883, .23], [.896, .17], [.937, .12], [.969, .06], [1, 0]
  ];
  const LINEAS = 16;
  const DURACION = 3200; // ms que tarda en apagarse la vibración

  let ancho = 0;
  let alto = 0;
  let inicio = 0;
  let foco = 0.5;
  let cuadro = 0;

  function altura(u) {
    if (u <= 0 || u >= 1) return 0;
    let i = 1;
    while (PERFIL[i][0] < u) i++;
    const a = PERFIL[i - 1];
    const b = PERFIL[i];
    return a[1] + (b[1] - a[1]) * (u - a[0]) / (b[0] - a[0]);
  }

  function dibujar(tiempo, energia) {
    const margen = 20;
    const base = alto * 0.68;
    const cerroAlto = base - margen;
    const cerroAncho = Math.min(ancho * 0.94, cerroAlto * 2.3);
    const x0 = (ancho - cerroAncho) * 0.62;
    const paso = (alto - base - 8) / LINEAS;

    ctx.clearRect(0, 0, ancho, alto);
    ctx.lineJoin = 'round';
    for (let k = 0; k < LINEAS; k++) {
      const cerca = k / LINEAS;
      const escala = Math.pow(1 - cerca, 1.5);
      const trazo = new Path2D();
      for (let x = -4; x <= ancho + 4; x += 3) {
        const distancia = (x / ancho - foco) * 3;
        const onda = Math.sin(x * 0.045 + k * 0.7) * Math.cos(tiempo * 0.018 + k * 0.35);
        const vibra = onda * energia * 11 * Math.exp(-distancia * distancia);
        const y = base + k * paso - altura((x - x0) / cerroAncho) * cerroAlto * escala + vibra;
        trazo.lineTo(x, y);
      }
      // Primero tapa las líneas que quedan detrás; después traza el contorno
      const relleno = new Path2D(trazo);
      relleno.lineTo(ancho + 8, alto + 20);
      relleno.lineTo(-8, alto + 20);
      ctx.fillStyle = '#060707';
      ctx.fill(relleno);
      ctx.strokeStyle = 'rgba(223,228,228,' + (k === 0 ? 1 : 0.6 * (1 - cerca)) + ')';
      ctx.lineWidth = k === 0 ? 3 : 1;
      ctx.stroke(trazo);
    }
  }

  function animar(ahora) {
    const t = ahora - inicio;
    const resto = Math.max(0, 1 - t / DURACION);
    dibujar(t, resto * resto);
    cuadro = resto > 0 ? requestAnimationFrame(animar) : 0;
  }

  function pulsar(posicion) {
    if (sinMovimiento.matches) return;
    foco = posicion;
    inicio = performance.now();
    if (!cuadro) cuadro = requestAnimationFrame(animar);
  }

  function ajustar() {
    const escala = Math.min(window.devicePixelRatio || 1, 2);
    ancho = lienzo.clientWidth;
    alto = lienzo.clientHeight;
    lienzo.width = ancho * escala;
    lienzo.height = alto * escala;
    ctx.setTransform(escala, 0, 0, escala, 0, 0);
    if (!cuadro) dibujar(0, 0);
  }

  window.addEventListener('resize', ajustar);
  lienzo.addEventListener('pointerenter', function (e) { pulsar(e.offsetX / ancho); });
  lienzo.addEventListener('pointerdown', function (e) { pulsar(e.offsetX / ancho); });

  ajustar();
  pulsar(0.55);
})();
