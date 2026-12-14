/* Documentos descargables: paginación sin recargar la página */
(function () {
	'use strict';

	var FLECHA_SIG = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';
	var FLECHA_ANT = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>';

	function iniciar(lista) {
		if (!lista || lista.getAttribute('data-ddc-listo')) { return; }
		var porPagina = parseInt(lista.getAttribute('data-por-pagina'), 10);
		var items = Array.prototype.slice.call(lista.querySelectorAll('.ddc-item'));
		if (!porPagina || items.length <= porPagina) { return; }
		lista.setAttribute('data-ddc-listo', '1');

		var total = Math.ceil(items.length / porPagina);
		var actual = 1;
		var nav = document.createElement('nav');
		nav.className = 'ddc-pag';
		nav.setAttribute('aria-label', 'Paginación de documentos');
		lista.appendChild(nav);

		function boton(html, etiqueta, pagina, activo) {
			var b = document.createElement('button');
			b.type = 'button';
			b.className = 'ddc-pag__btn';
			b.innerHTML = html;
			b.setAttribute('aria-label', etiqueta);
			if (activo) { b.setAttribute('aria-current', 'page'); }
			b.addEventListener('click', function () { if (!activo) { ir(pagina, true); } });
			return b;
		}

		function ir(n, desplazar) {
			actual = Math.max(1, Math.min(total, n));
			items.forEach(function (el, i) {
				var visible = i >= (actual - 1) * porPagina && i < actual * porPagina;
				if (visible) { el.removeAttribute('hidden'); } else { el.setAttribute('hidden', ''); }
			});
			nav.innerHTML = '';
			if (actual > 1) { nav.appendChild(boton(FLECHA_ANT, 'Página anterior', actual - 1, false)); }
			for (var p = 1; p <= total; p++) {
				nav.appendChild(boton(String(p), 'Página ' + p, p, p === actual));
			}
			if (actual < total) { nav.appendChild(boton(FLECHA_SIG, 'Página siguiente', actual + 1, false)); }
			if (desplazar) {
				var r = lista.getBoundingClientRect();
				if (r.top < 0) { lista.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
			}
		}

		ir(1, false);
	}

	function iniciarTodo(raiz) {
		var nodos = (raiz || document).querySelectorAll('.ddc[data-por-pagina]');
		Array.prototype.forEach.call(nodos, iniciar);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { iniciarTodo(); });
	} else {
		iniciarTodo();
	}

	// Editor de Elementor: se vuelve a iniciar cuando el widget se redibuja.
	window.addEventListener('elementor/frontend/init', function () {
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			window.elementorFrontend.hooks.addAction('frontend/element_ready/ddc_documentos.default', function ($el) {
				iniciarTodo($el && $el[0] ? $el[0] : document);
			});
		}
	});
})();
