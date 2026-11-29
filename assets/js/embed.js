/**
 * Kind-Seite des iFrame-Resizers (siehe Frontend\EmbedPage): meldet der
 * einbettenden Seite die Hoehe des Inhalts und nimmt von ihr entgegen, welcher
 * Teil des iFrames gerade sichtbar ist - dort oeffnet sich das Popup.
 *
 * Das Gegenstueck ist assets/js/embed-parent.js. Die Nachrichten-Typen
 * (`ctp-embed:*`) sind eine Zusage an eingebettete Seiten und bleiben stabil.
 */
(function () {
	'use strict';

	if (window.parent === window) {
		return;
	}

	var root = document.documentElement;
	var content = document.getElementById('ctp-embed');

	if (!content) {
		return;
	}

	var lastHeight = -1;

	function post(message) {
		// Hoehe und Bitte um Sichtbereich verraten nichts; die einbettende
		// Seite ist ohnehin frei waehlbar (siehe frame-ancestors).
		window.parent.postMessage(message, '*');
	}

	function reportHeight() {
		var height = Math.ceil(content.getBoundingClientRect().height);

		if (height !== lastHeight) {
			lastHeight = height;
			post({ type: 'ctp-embed:height', height: height });
		}
	}

	window.addEventListener('message', function (event) {
		var data = event.data;

		if (event.source !== window.parent || !data || data.type !== 'ctp-embed:viewport') {
			return;
		}

		var top = Number(data.top);
		var height = Number(data.height);

		if (!isFinite(top) || !isFinite(height) || top < 0 || height <= 0) {
			return;
		}

		// Erst mit Antwort der Elternseite steuert sie die Hoehe - vorher
		// muss der iFrame selbst scrollen koennen.
		root.classList.add('ctp-embed--sized');
		root.style.setProperty('--ctp-embed-top', Math.round(top) + 'px');
		root.style.setProperty('--ctp-embed-height', Math.round(height) + 'px');
	});

	// Capture-Phase: Die Antwort soll da sein, bevor frontend.js das Popup oeffnet.
	document.addEventListener('click', function () {
		post({ type: 'ctp-embed:request-viewport' });
	}, true);

	if ('ResizeObserver' in window) {
		new ResizeObserver(reportHeight).observe(content);
	} else {
		window.setInterval(reportHeight, 500);
	}

	window.addEventListener('load', reportHeight);
	reportHeight();
	post({ type: 'ctp-embed:ready' });
})();
