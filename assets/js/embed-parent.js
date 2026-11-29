/**
 * Eltern-Seite des iFrame-Resizers: auf der Website, die eine iFrame-Seite des
 * Plugins einbettet (siehe Frontend\EmbedPage::snippet()). Ohne Abhaengigkeiten,
 * einmal pro Seite, fuer beliebig viele iFrames.
 *
 * Angenommen werden nur Nachrichten eines iFrames dieser Seite, und nur vom
 * Ursprung seiner eigenen Adresse.
 */
(function () {
	'use strict';

	if (window.ctpEmbedParent) {
		return;
	}

	window.ctpEmbedParent = true;

	var MAX_HEIGHT = 100000;
	var known = [];
	var pending = false;

	function frameFor(source) {
		var frames = document.getElementsByTagName('iframe');

		for (var i = 0; i < frames.length; i++) {
			if (frames[i].contentWindow === source) {
				return frames[i];
			}
		}

		return null;
	}

	function originOf(frame) {
		try {
			return new URL(frame.src, window.location.href).origin;
		} catch (error) {
			return '';
		}
	}

	function sendViewport(frame) {
		if (!frame.contentWindow) {
			return;
		}

		var rect = frame.getBoundingClientRect();
		var viewportHeight = window.innerHeight || document.documentElement.clientHeight;
		var visibleTop = Math.max(0, rect.top);
		var visibleHeight = Math.min(viewportHeight, rect.bottom) - visibleTop;

		frame.contentWindow.postMessage({
			type: 'ctp-embed:viewport',
			top: Math.max(0, -rect.top),
			height: Math.max(1, Math.min(visibleHeight, viewportHeight))
		}, originOf(frame));
	}

	window.addEventListener('message', function (event) {
		var data = event.data;

		if (!data || typeof data !== 'object' || typeof data.type !== 'string' || data.type.indexOf('ctp-embed:') !== 0) {
			return;
		}

		var frame = frameFor(event.source);

		if (!frame || originOf(frame) !== event.origin) {
			return;
		}

		if (known.indexOf(frame) === -1) {
			known.push(frame);
		}

		if (data.type === 'ctp-embed:height') {
			var height = Number(data.height);

			if (isFinite(height) && height >= 0 && height <= MAX_HEIGHT) {
				frame.style.height = Math.ceil(height) + 'px';
				frame.setAttribute('scrolling', 'no');
			}
		}

		sendViewport(frame);
	});

	function update() {
		pending = false;
		known = known.filter(function (frame) {
			return document.documentElement.contains(frame);
		});
		known.forEach(sendViewport);
	}

	function schedule() {
		if (!pending) {
			pending = true;
			window.requestAnimationFrame(update);
		}
	}

	window.addEventListener('scroll', schedule, { passive: true });
	window.addEventListener('resize', schedule);
})();
