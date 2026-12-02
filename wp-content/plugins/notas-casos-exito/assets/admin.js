/* Notas y Casos de Éxito - administrador */
(function () {
	'use strict';

	function slugify(t) {
		return String(t).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase()
			.replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '').substring(0, 30);
	}

	function refrescarFila(fila) {
		var tipo = fila.querySelector('.nce-f-tipo');
		var op = fila.querySelector('.nce-fila__opciones');
		if (tipo && op) { op.style.display = (tipo.value === 'select') ? '' : 'none'; }
	}

	document.addEventListener('DOMContentLoaded', function () {

		/* ---- Contador de caracteres ---- */
		Array.prototype.forEach.call(document.querySelectorAll('[data-nce-max]'), function (campo) {
			var cont = campo.parentNode.querySelector('.nce-contador');
			if (!cont) { return; }
			var max = campo.getAttribute('data-nce-max');
			function actualizar() { cont.textContent = campo.value.length + ' / ' + max; }
			campo.addEventListener('input', actualizar);
			actualizar();
		});

		/* ---- Constructor de campos nuevos (Ajustes) ---- */
		var lista = document.getElementById('nce-extras');
		var tpl = document.getElementById('nce-extra-tpl');
		var btn = document.getElementById('nce-extra-add');

		if (lista && tpl && btn) {
			var idx = parseInt(lista.getAttribute('data-next') || '0', 10);

			btn.addEventListener('click', function () {
				lista.insertAdjacentHTML('beforeend', tpl.innerHTML.replace(/__i__/g, idx));
				idx++;
				var fila = lista.lastElementChild;
				refrescarFila(fila);
				var inp = fila.querySelector('.nce-f-etiqueta');
				if (inp) { inp.focus(); }
			});

			lista.addEventListener('click', function (e) {
				var t = e.target;
				var fila = t.closest ? t.closest('.nce-fila') : null;
				if (!fila) { return; }
				if (t.classList.contains('nce-fila__quitar')) {
					if (window.confirm('¿Quitar este campo? Lo ya escrito en las notas no se borra.')) { fila.remove(); }
				} else if (t.classList.contains('nce-fila__subir')) {
					if (fila.previousElementSibling) { fila.parentNode.insertBefore(fila, fila.previousElementSibling); }
				} else if (t.classList.contains('nce-fila__bajar')) {
					if (fila.nextElementSibling) { fila.parentNode.insertBefore(fila.nextElementSibling, fila); }
				}
			});

			lista.addEventListener('input', function (e) {
				var t = e.target;
				var fila = t.closest('.nce-fila');
				if (!fila) { return; }
				if (t.classList.contains('nce-f-etiqueta')) {
					fila.querySelector('.nce-fila__nombre').textContent = t.value || 'Campo nuevo';
					var clave = fila.querySelector('.nce-f-clave');
					if (clave.getAttribute('data-auto') === '1') { clave.value = slugify(t.value); }
				} else if (t.classList.contains('nce-f-clave')) {
					t.setAttribute('data-auto', '0');
				}
			});

			lista.addEventListener('change', function (e) {
				if (e.target.classList.contains('nce-f-tipo')) { refrescarFila(e.target.closest('.nce-fila')); }
			});

			Array.prototype.forEach.call(lista.querySelectorAll('.nce-fila'), refrescarFila);
		}
	});

	/* ---- Campos de imagen (selector de medios) ---- */
	document.addEventListener('click', function (e) {
		var t = e.target;
		if (!t.classList) { return; }
		var caja = t.closest ? t.closest('.nce-imagen') : null;
		if (!caja) { return; }

		if (t.classList.contains('nce-imagen__elegir')) {
			e.preventDefault();
			if (!window.wp || !window.wp.media) { return; }
			var marco = window.wp.media({ title: 'Elegir imagen', multiple: false, library: { type: 'image' }, button: { text: 'Usar esta imagen' } });
			marco.on('select', function () {
				var a = marco.state().get('selection').first().toJSON();
				caja.querySelector('input[type="hidden"]').value = a.id;
				var url = (a.sizes && a.sizes.thumbnail) ? a.sizes.thumbnail.url : a.url;
				var vista = caja.querySelector('.nce-imagen__vista');
				vista.textContent = '';
				var img = document.createElement('img');
				img.src = url;
				img.alt = '';
				vista.appendChild(img);
			});
			marco.open();
		}

		if (t.classList.contains('nce-imagen__quitar')) {
			e.preventDefault();
			caja.querySelector('input[type="hidden"]').value = '';
			caja.querySelector('.nce-imagen__vista').textContent = '';
		}
	});
})();
