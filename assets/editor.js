/* Fris Projecten: melding in de blokeditor als 'visueel' gekozen is maar de uitgelichte afbeelding te klein is. */
(function (wp, cfg) {
	if (!wp || !wp.data || !cfg) return;
	var ID = 'fris-projecten-header';
	var vorige = null;

	function keuze() {
		var veld = document.querySelector('[data-name="fp_header"] select');
		var v = veld ? veld.value : cfg.project;
		return v || cfg.site;
	}

	function check() {
		var editor = wp.data.select('core/editor');
		if (!editor || editor.getCurrentPostType() !== 'project') return;
		var melding = '';
		if (keuze() === 'visueel') {
			var mid = editor.getEditedPostAttribute('featured_media');
			if (!mid) {
				melding = 'Visuele header gekozen, maar er is geen uitgelichte afbeelding. Deze pagina toont de compacte header.';
			} else {
				var media = wp.data.select('core').getMedia(mid);
				if (!media) return; // nog aan het laden
				var b = media.media_details && media.media_details.width;
				if (b && b < cfg.min) {
					melding = 'De uitgelichte afbeelding is ' + b + 'px breed; voor een visuele header is minimaal ' + cfg.min + 'px nodig. Deze pagina toont daarom de compacte header. Kies een grotere foto of zet Type header op compact.';
				}
			}
		}
		if (melding === vorige) return;
		vorige = melding;
		var n = wp.data.dispatch('core/notices');
		n.removeNotice(ID);
		if (melding) n.createNotice('warning', melding, { id: ID, isDismissible: true });
	}

	wp.data.subscribe(check);
	document.addEventListener('change', function (e) {
		if (e.target.closest && e.target.closest('[data-name="fp_header"]')) check();
	});
})(window.wp, window.frisProjectenEditor);
