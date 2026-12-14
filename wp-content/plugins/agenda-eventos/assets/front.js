/* Agenda de eventos: puntos (dots), deslizar y cambio automático opcional */
(function () {
	'use strict';

	function iniciar(c) {
		if (!c || c.getAttribute('data-age-listo')) { return; }
		var pista = c.querySelector('.age__pista');
		var paginas = c.querySelectorAll('.age__pag');
		var puntos = c.querySelectorAll('.age__dot');
		if (!pista || paginas.length < 2 || puntos.length !== paginas.length) { return; }
		c.setAttribute('data-age-listo', '1');
		c.classList.add('age--js');

		var total = paginas.length;
		var i = 0;
		var pausado = false;

		function mostrar(n) {
			i = (n + total) % total;
			Array.prototype.forEach.call(paginas, function (p, k) {
				p.classList.toggle('is-activa', k === i);
				p.setAttribute('aria-hidden', k === i ? 'false' : 'true');
			});
			Array.prototype.forEach.call(puntos, function (d, k) {
				if (k === i) { d.setAttribute('aria-current', 'true'); } else { d.removeAttribute('aria-current'); }
			});
		}

		Array.prototype.forEach.call(puntos, function (d, k) {
			d.addEventListener('click', function () { mostrar(k); });
		});

		pista.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowRight' || e.key === 'ArrowDown') { e.preventDefault(); mostrar(i + 1); }
			if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') { e.preventDefault(); mostrar(i - 1); }
		});

		// Deslizar con el dedo (horizontal)
		var x0 = null, y0 = null;
		pista.addEventListener('touchstart', function (e) {
			var t = e.touches[0]; x0 = t.clientX; y0 = t.clientY;
		}, { passive: true });
		pista.addEventListener('touchend', function (e) {
			if (x0 === null) { return; }
			var t = e.changedTouches[0];
			var dx = t.clientX - x0, dy = t.clientY - y0;
			x0 = y0 = null;
			if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy)) { mostrar(i + (dx < 0 ? 1 : -1)); }
		}, { passive: true });

		var seg = parseInt(c.getAttribute('data-autoplay'), 10);
		var reducir = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		if (seg > 0 && !reducir) {
			['mouseenter', 'focusin', 'touchstart'].forEach(function (ev) {
				c.addEventListener(ev, function () { pausado = true; }, { passive: true });
			});
			['mouseleave', 'focusout', 'touchend'].forEach(function (ev) {
				c.addEventListener(ev, function () { pausado = false; }, { passive: true });
			});
			setInterval(function () {
				if (!pausado && !document.hidden) { mostrar(i + 1); }
			}, seg * 1000);
		}

		mostrar(0);
	}

	function iniciarTodo(raiz) {
		Array.prototype.forEach.call((raiz || document).querySelectorAll('[data-age]'), iniciar);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { iniciarTodo(); });
	} else {
		iniciarTodo();
	}

	window.addEventListener('elementor/frontend/init', function () {
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			window.elementorFrontend.hooks.addAction('frontend/element_ready/age_eventos.default', function ($el) {
				iniciarTodo($el && $el[0] ? $el[0] : document);
			});
		}
	});
})();
