/* Notas y Casos de Éxito - carrusel de notas */
(function () {
	'use strict';

	function estado(c) {
		if (!c) { return; }
		var pista = c.querySelector('.nce-carrusel__pista');
		var prev = c.querySelector('.nce-carrusel__btn--prev');
		var next = c.querySelector('.nce-carrusel__btn--next');
		if (!pista) { return; }
		var max = pista.scrollWidth - pista.clientWidth;
		var sinMovimiento = max <= 2;
		if (prev) { prev.hidden = sinMovimiento; prev.disabled = pista.scrollLeft <= 2; }
		if (next) { next.hidden = sinMovimiento; next.disabled = pista.scrollLeft >= max - 2; }
	}

	function iniciar() {
		Array.prototype.forEach.call(document.querySelectorAll('[data-nce-carrusel]'), estado);
	}

	document.addEventListener('click', function (e) {
		var b = e.target.closest ? e.target.closest('.nce-carrusel__btn') : null;
		if (!b) { return; }
		var c = b.closest('[data-nce-carrusel]');
		var pista = c && c.querySelector('.nce-carrusel__pista');
		if (!pista) { return; }
		var paso = Math.max(pista.clientWidth * 0.85, 240);
		pista.scrollBy({ left: b.classList.contains('nce-carrusel__btn--prev') ? -paso : paso, behavior: 'smooth' });
	});

	// "scroll" no se propaga: se escucha en la fase de captura.
	document.addEventListener('scroll', function (e) {
		var t = e.target;
		if (t && t.classList && t.classList.contains('nce-carrusel__pista')) {
			estado(t.closest('[data-nce-carrusel]'));
		}
	}, true);

	window.addEventListener('resize', iniciar);
	window.addEventListener('load', iniciar);
	document.addEventListener('DOMContentLoaded', iniciar);

	// Contenido que se agrega después (por ejemplo, la vista previa del editor de Elementor).
	if (window.MutationObserver && document.body) {
		new MutationObserver(iniciar).observe(document.body, { childList: true, subtree: true });
	}
})();
