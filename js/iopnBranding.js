/**
 * IOPN Branding plugin: point the injected "Skip to main content" link at the
 * active theme's main landmark. Without JavaScript the link still skips past
 * the university header to the theme's own skip links.
 */
(function () {
	'use strict';

	function init() {
		var link = document.querySelector('.iopn-brand .iopn-brand__skip-link');
		var main = document.querySelector('main, [role="main"]');
		if (!link || !main) {
			return;
		}
		if (!main.id) {
			main.id = 'iopn-brand-main';
		}
		link.setAttribute('href', '#' + main.id);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
