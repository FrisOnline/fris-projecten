/* Fris Projecten: carrousel + lightbox. Geen afhankelijkheden. */
(function () {
	document.querySelectorAll('[data-fp-carrousel]').forEach(function (c) {
		var track = c.querySelector('.fp-track');
		var slides = Array.prototype.slice.call(track.querySelectorAll('.fp-slide'));
		var vorige = c.querySelector('.fp-vorige');
		var volgende = c.querySelector('.fp-volgende');
		if (!slides.length) return;

		function stap() {
			var gap = parseFloat(getComputedStyle(track).columnGap) || 16;
			var per = Math.max(1, Math.round(track.clientWidth / (slides[0].offsetWidth + gap)));
			return per * (slides[0].offsetWidth + gap);
		}
		function knoppen() {
			vorige.disabled = track.scrollLeft < 5;
			volgende.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 5;
		}
		vorige.addEventListener('click', function () { track.scrollBy({ left: -stap(), behavior: 'smooth' }); });
		volgende.addEventListener('click', function () { track.scrollBy({ left: stap(), behavior: 'smooth' }); });
		track.addEventListener('scroll', knoppen, { passive: true });
		window.addEventListener('resize', knoppen);
		knoppen();

		// ---------- lightbox ----------
		if (typeof HTMLDialogElement === 'undefined') return; // oude browser: links openen gewoon de foto
		var dlg = document.createElement('dialog');
		dlg.className = 'fp-lightbox';
		dlg.setAttribute('aria-label', 'Foto vergroot');
		dlg.innerHTML = '<img alt="">' +
			'<button type="button" class="fp-lb-sluit" aria-label="Sluiten">&#215;</button>' +
			'<button type="button" class="fp-lb-vorige" aria-label="Vorige foto">&#8249;</button>' +
			'<button type="button" class="fp-lb-volgende" aria-label="Volgende foto">&#8250;</button>' +
			'<span class="fp-lb-teller" aria-live="polite"></span>';
		document.body.appendChild(dlg);
		var img = dlg.querySelector('img');
		var teller = dlg.querySelector('.fp-lb-teller');
		var huidig = 0;

		function toon(i) {
			huidig = (i + slides.length) % slides.length;
			var s = slides[huidig];
			img.src = s.getAttribute('href');
			img.alt = (s.querySelector('img') || {}).alt || '';
			teller.textContent = (huidig + 1) + ' / ' + slides.length;
			// volgende alvast laden
			var n = new Image(); n.src = slides[(huidig + 1) % slides.length].getAttribute('href');
		}
		var enkel = slides.length < 2;
		dlg.querySelector('.fp-lb-vorige').hidden = enkel;
		dlg.querySelector('.fp-lb-volgende').hidden = enkel;

		slides.forEach(function (s, i) {
			s.addEventListener('click', function (e) { e.preventDefault(); toon(i); dlg.showModal(); });
		});
		dlg.querySelector('.fp-lb-sluit').addEventListener('click', function () { dlg.close(); });
		dlg.querySelector('.fp-lb-vorige').addEventListener('click', function () { toon(huidig - 1); });
		dlg.querySelector('.fp-lb-volgende').addEventListener('click', function () { toon(huidig + 1); });
		dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); }); // klik naast de foto
		dlg.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowLeft') toon(huidig - 1);
			if (e.key === 'ArrowRight') toon(huidig + 1);
		});
		var x0 = null;
		dlg.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
		dlg.addEventListener('touchend', function (e) {
			if (x0 === null) return;
			var dx = e.changedTouches[0].clientX - x0; x0 = null;
			if (Math.abs(dx) > 50) toon(huidig + (dx < 0 ? 1 : -1));
		});
		dlg.addEventListener('close', function () {
			slides[huidig].scrollIntoView({ block: 'nearest', inline: 'start', behavior: 'smooth' });
			slides[huidig].focus({ preventScroll: true });
		});
	});
})();
