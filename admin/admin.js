(function () {
  'use strict';

  /* ---------- Confirmaciones ---------- */
  document.querySelectorAll('form[data-confirmar]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (!window.confirm(f.dataset.confirmar)) e.preventDefault();
    });
  });

  const editor = document.querySelector('.editor');
  if (!editor) return;

  const estado = editor.querySelector('.estado');
  const guardar = editor.querySelector('.guardar button');
  let cambios = !!document.querySelector('.aviso.malo');
  let contador = 0;

  function marcar() {
    cambios = true;
    estado.textContent = 'Hay cambios sin guardar.';
  }
  function peso(b) {
    return Math.floor(b / 1048576) + ' MB';
  }

  /* ---------- Errores de un campo ---------- */
  function quitarError(control) {
    control.removeAttribute('aria-invalid');
    const e = document.getElementById(control.id + '-error');
    if (e) e.remove();
  }
  function ponerError(control, texto) {
    quitarError(control);
    control.setAttribute('aria-invalid', 'true');
    const p = document.createElement('p');
    p.className = 'error';
    p.id = control.id + '-error';
    p.textContent = texto;
    control.closest('.campo').appendChild(p);
  }

  /* ---------- Listas: abrir, ordenar, eliminar y agregar ---------- */
  function ordenar(lista) {
    const items = Array.from(lista.children);
    items.forEach(function (li, i) {
      li.querySelector('.subir').disabled = i === 0;
      li.querySelector('.bajar').disabled = i === items.length - 1;
    });
  }
  function nombrar(li) {
    const titulo = li.querySelector('.item-titulo').textContent;
    const quitado = li.classList.contains('quitado');
    li.querySelector('.subir').setAttribute('aria-label', 'Subir ' + titulo);
    li.querySelector('.bajar').setAttribute('aria-label', 'Bajar ' + titulo);
    li.querySelector('.eliminar').textContent = quitado ? 'Recuperar' : 'Eliminar';
    li.querySelector('.eliminar').setAttribute('aria-label', (quitado ? 'Recuperar ' : 'Eliminar ') + titulo);
  }
  function abrir(li, si) {
    li.querySelector('.item-abrir').setAttribute('aria-expanded', String(si));
    li.querySelector('.item-cuerpo').hidden = !si;
  }
  function mover(li, boton, abajo) {
    const lista = li.parentElement;
    if (abajo) li.nextElementSibling.after(li);
    else li.previousElementSibling.before(li);
    ordenar(lista);
    marcar();
    // Si llegó al extremo, el botón queda apagado: el foco pasa al otro
    (boton.disabled ? li.querySelector(abajo ? '.subir' : '.bajar') : boton).focus();
  }

  editor.addEventListener('click', function (e) {
    const b = e.target.closest('button');
    if (!b) return;
    const li = b.closest('.item');
    if (b.classList.contains('item-abrir')) {
      if (!li.classList.contains('quitado')) abrir(li, b.getAttribute('aria-expanded') !== 'true');
    } else if (b.classList.contains('subir')) {
      mover(li, b, false);
    } else if (b.classList.contains('bajar')) {
      mover(li, b, true);
    } else if (b.classList.contains('eliminar')) {
      const quitar = !li.classList.contains('quitado');
      li.classList.toggle('quitado', quitar);
      // Los campos apagados no se envían: el elemento desaparece al guardar
      li.querySelectorAll('.item-cuerpo input, .item-cuerpo textarea').forEach(function (c) { c.disabled = quitar || !!c.closest('.quitado'); });
      if (quitar) abrir(li, false);
      nombrar(li);
      marcar();
      if (quitar) estado.textContent = 'Se eliminará al guardar. Puedes pulsar Recuperar.';
    } else if (b.classList.contains('agregar')) {
      const seccion = b.closest('.lista');
      const lista = seccion.querySelector('.items');
      const caja = document.createElement('div');
      const molde = seccion.querySelector(':scope > template');
      caja.innerHTML = molde.innerHTML.replaceAll(molde.dataset.marca, 'x' + Date.now().toString(36) + (++contador));
      const nuevo = caja.querySelector('.item');
      if (b.dataset.inicio) lista.prepend(nuevo);
      else lista.append(nuevo);
      ordenar(lista);
      nombrar(nuevo);
      marcar();
      nuevo.scrollIntoView({ block: 'center' });
      nuevo.querySelector('.item-cuerpo input, .item-cuerpo textarea').focus({ preventScroll: true });
    }
  });

  editor.querySelectorAll('.items').forEach(function (l) {
    ordenar(l);
    Array.from(l.children).forEach(nombrar);
  });

  /* ---------- Cambios en los campos ---------- */
  editor.addEventListener('input', function (e) {
    marcar();
    quitarError(e.target);
    const cuerpo = e.target.closest('.item-cuerpo');
    const pendiente = cuerpo && cuerpo.parentElement.querySelector(':scope > .item-barra .item-pendiente');
    if (pendiente && pendiente.dataset.campo === e.target.id) pendiente.hidden = e.target.value.trim() !== '';
    if (cuerpo && e.target === cuerpo.querySelector('input, textarea')) {
      const li = cuerpo.closest('.item');
      li.querySelector('.item-titulo').textContent = e.target.value.trim() || 'Sin título';
      nombrar(li);
    }
  });

  editor.addEventListener('change', function (e) {
    const c = e.target;
    if (c.type !== 'file') return;
    marcar();
    quitarError(c);
    const pesado = Array.from(c.files).find(function (f) { return f.size > Number(editor.dataset.maxArchivo); });
    const maxArchivos = Number(editor.dataset.maxArchivos);
    if (pesado) {
      ponerError(c, '«' + pesado.name + '» es demasiado grande (máx. ' + peso(editor.dataset.maxArchivo) + ').');
      c.value = '';
    } else if (c.files.length > maxArchivos) {
      ponerError(c, 'Elegiste ' + c.files.length + ' fotos. Sube hasta ' + maxArchivos + ' a la vez.');
      c.value = '';
    }
    const vista = c.parentElement.querySelector('.vista');
    if (vista && c.files[0]) {
      vista.src = URL.createObjectURL(c.files[0]);
      vista.hidden = false;
    }
  });

  /* ---------- Guardar ---------- */
  editor.addEventListener('submit', function (e) {
    const entradas = Array.from(editor.querySelectorAll('input[type=file]:not(:disabled)'));
    const archivos = entradas.flatMap(function (c) { return Array.from(c.files); });
    const total = archivos.reduce(function (s, f) { return s + f.size; }, 0);
    const maxEnvio = Number(editor.dataset.maxEnvio);
    const maxArchivos = Number(editor.dataset.maxArchivos);
    // Se deja 1 MB libre para los textos del formulario
    if (maxEnvio && total > maxEnvio - 1048576) {
      e.preventDefault();
      estado.textContent = 'Los archivos juntos pesan ' + Math.ceil(total / 1048576) + ' MB y el máximo por vez es ' + peso(maxEnvio - 1048576) + '. Guarda unos primero y después el resto.';
      return;
    }
    if (archivos.length > maxArchivos) {
      e.preventDefault();
      estado.textContent = 'Elegiste ' + archivos.length + ' archivos y el máximo por vez es ' + maxArchivos + '. Guarda unos primero y después el resto.';
      return;
    }
    cambios = false;
    guardar.disabled = true;
    estado.textContent = archivos.length ? 'Subiendo archivos y guardando…' : 'Guardando…';
  });
  window.addEventListener('pageshow', function () { guardar.disabled = false; });
  window.addEventListener('beforeunload', function (e) {
    if (cambios) e.preventDefault();
  });

  // Mantiene abierta la sesión mientras se edita
  setInterval(function () {
    fetch('index.php?latido=1').then(function (r) {
      if (r.status === 401) estado.textContent = 'Tu sesión se cerró. Copia lo que escribiste y entra de nuevo antes de guardar.';
    }).catch(function () {});
  }, 300000);

  const primero = editor.querySelector('[aria-invalid=true]');
  if (primero) primero.focus();
})();
