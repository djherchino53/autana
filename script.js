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
    const control = reproductor.querySelector('.reproductor-boton');
    const avance = reproductor.querySelector('.reproductor-avance');
    let actual = null;
    let ultima = null; // la que muestra el reproductor, aunque haya fallado

    const pintar = function () {
      botones.forEach(function (b) {
        const suena = b === actual && !audio.paused;
        b.classList.toggle('sonando', suena);
        b.setAttribute('aria-label', (suena ? 'Pausar ' : 'Escuchar ') + b.dataset.titulo);
      });
      control.classList.toggle('sonando', !audio.paused);
      control.setAttribute('aria-label', (audio.paused ? 'Escuchar ' : 'Pausar ') + (ultima ? ultima.dataset.titulo : 'música'));
    };
    const reloj = function (s) {
      return Math.floor(s / 60) + ':' + String(Math.floor(s % 60)).padStart(2, '0');
    };
    const pintarAvance = function () {
      const dura = Number.isFinite(audio.duration) ? audio.duration : 0;
      const va = dura ? audio.currentTime / dura * 100 : 0;
      avance.disabled = !dura;
      avance.value = va;
      avance.style.setProperty('--avance', va + '%');
      avance.setAttribute('aria-valuetext', reloj(audio.currentTime) + ' de ' + reloj(dura));
    };
    const cargar = function (b) {
      if (b !== actual) {
        actual = ultima = b;
        audio.src = b.dataset.audio;
      }
      titulo.textContent = titulo.title = b.dataset.titulo;
      reproductor.hidden = false;
      pintar();
    };
    const tocar = function (b) {
      cargar(b);
      // Si falla la carga, el aviso lo da el evento "error"
      audio.play().catch(pintar);
    };

    botones.forEach(function (b) {
      b.addEventListener('click', function () {
        if (b === actual && !audio.paused) audio.pause();
        else tocar(b);
      });
    });
    control.addEventListener('click', function () {
      if (!audio.paused) audio.pause();
      else tocar(actual || ultima || botones[0]);
    });
    avance.addEventListener('input', function () {
      audio.currentTime = avance.value / 100 * audio.duration;
      pintarAvance();
    });
    ['timeupdate', 'durationchange', 'emptied'].forEach(function (t) { audio.addEventListener(t, pintarAvance); });
    audio.addEventListener('play', pintar);
    audio.addEventListener('pause', pintar);
    audio.addEventListener('ended', function () {
      const siguiente = botones[botones.indexOf(actual) + 1];
      if (siguiente) tocar(siguiente);
    });
    audio.addEventListener('error', function () {
      if (!actual) return;
      titulo.textContent = 'No se pudo cargar';
      titulo.title = 'No se pudo cargar «' + actual.dataset.titulo + '». Revisa tu conexión y vuelve a pulsar el botón.';
      actual = null; // permite reintentar la misma canción
      pintar();
    });
    /* La primera canción suena al abrir la página. Los navegadores suelen bloquear el sonido
       hasta que la persona toca algo: en ese caso empieza con su primer clic, toque o tecla.
       Suena una vez por visita: al volver de otra página no se repite, al recargar sí. */
    const MARCA = 'autana-musica-inicial';
    const gestos = ['click', 'touchend', 'keydown'];
    const navegacion = performance.getEntriesByType('navigation')[0];
    const recarga = !!navegacion && navegacion.type === 'reload';
    let yaSono = false;
    try { yaSono = !recarga && sessionStorage.getItem(MARCA) === '1'; } catch (e) { /* almacenamiento bloqueado */ }

    const terminar = function () {
      gestos.forEach(function (g) { document.removeEventListener(g, alGesto, true); });
      try { sessionStorage.setItem(MARCA, '1'); } catch (e) { /* almacenamiento bloqueado */ }
    };
    const iniciar = function () {
      cargar(botones[0]);
      audio.play().then(terminar, pintar);
    };
    const alGesto = function (e) {
      const en = e.target instanceof Element ? e.target : document.body;
      // Si ya eligió una canción, un video o usó el reproductor, manda su elección
      if (!audio.paused || (e.type !== 'keydown' && en.closest('.tocar, a.video, .reproductor'))) {
        terminar();
        return;
      }
      // No empieza si el clic es para salir de la página o si la tecla mueve el foco
      if (en.closest('a[href]:not([href^="#"]), .tocar, a.video, .reproductor') || e.key === 'Tab') return;
      iniciar();
    };
    if (botones.length && !yaSono) {
      gestos.forEach(function (g) { document.addEventListener(g, alGesto, true); });
      iniciar();
    } else if (botones.length) {
      cargar(botones[0]);
    }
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

  /* ---------- Fotos que rotan en el banner de la trayectoria ---------- */
  const pausa = document.querySelector('.rotativas-pausa');
  if (pausa) {
    const fotos = Array.from(document.querySelectorAll('.rotativas img'));
    let actual = 0;
    let reloj = null;
    const avanzar = function () {
      // Se salta la foto que no haya cargado, para no dejar el banner vacío
      for (let paso = 1; paso < fotos.length; paso++) {
        const i = (actual + paso) % fotos.length;
        if (fotos[i].complete && fotos[i].naturalWidth) {
          fotos[actual].classList.remove('activa');
          fotos[i].classList.add('activa');
          actual = i;
          return;
        }
      }
    };
    const rotar = function (activo) {
      clearInterval(reloj);
      reloj = activo ? setInterval(avanzar, 6000) : null;
      pausa.classList.toggle('pausada', !activo);
      pausa.setAttribute('aria-label', activo ? 'Pausar las fotos' : 'Rotar las fotos');
    };
    pausa.addEventListener('click', function () {
      const activo = !reloj;
      if (activo) avanzar();
      rotar(activo);
    });
    pausa.hidden = false;
    rotar(!matchMedia('(prefers-reduced-motion: reduce)').matches);
  }

  /* ---------- Caras de la portada: se enciende la que está bajo el mouse o el dedo ---------- */
  const caras = Array.from(document.querySelectorAll('.caras img'));
  if (caras.length) {
    const portada = document.getElementById('inicio');
    const encender = function (e) {
      const zona = caras[0].parentElement.getBoundingClientRect();
      const distancia = function (img) {
        const r = img.getBoundingClientRect();
        return Math.hypot(e.clientX - (r.left + r.width / 2), e.clientY - (r.top + r.height / 2));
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
})();
