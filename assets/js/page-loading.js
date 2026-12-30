/**
 * Page loading feedback, on every page.
 *
 * - A thin progress line along the top edge while the page is still loading
 *   and from the moment a link is followed until the next page replaces this
 *   one (the browser keeps the old page on screen meanwhile, so without it a
 *   slow tap looks ignored). The page shell (app-shell.js) drives it through
 *   `window.faharProgress` when it swaps pages itself.
 * - Images the theme does not render itself (Elementor content, the footer)
 *   shimmer as skeletons until they arrive; base.css draws that for every
 *   lazy image without `fahar-img-ready`, and this script adds it on load.
 */
(() => {
	'use strict';

	const bar = document.createElement('div');

	bar.className = 'fahar-progress';
	bar.setAttribute('aria-hidden', 'true');
	document.body.appendChild(bar);

	const start = () => {
		bar.classList.remove('fahar-progress--done');
		bar.classList.add('fahar-progress--active');
	};

	const finish = () => {
		if (!bar.classList.contains('fahar-progress--active')) {
			return;
		}

		bar.classList.add('fahar-progress--done');
		window.setTimeout(() => bar.classList.remove('fahar-progress--active', 'fahar-progress--done'), 400);
	};

	window.faharProgress = { start, finish };

	if ('complete' !== document.readyState) {
		start();
		window.addEventListener('load', finish, { once: true });
	}

	// Registered on the document so it runs after the page's own handlers and sees their preventDefault().
	document.addEventListener('click', (event) => {
		const link = event.target instanceof Element ? event.target.closest('a[href]') : null;

		if (
			!link ||
			event.defaultPrevented ||
			0 !== event.button ||
			event.metaKey ||
			event.ctrlKey ||
			event.shiftKey ||
			event.altKey ||
			link.hasAttribute('download') ||
			(link.target && '_self' !== link.target)
		) {
			return;
		}

		const url = new URL(link.href, window.location.href);

		if (
			url.origin !== window.location.origin ||
			!/^https?:$/.test(url.protocol) ||
			(url.pathname === window.location.pathname && url.search === window.location.search)
		) {
			return;
		}

		start();
	});

	document.addEventListener('submit', (event) => {
		if (!event.defaultPrevented && !event.target.hasAttribute('target')) {
			start();
		}
	});

	// Back/forward restores this page as it was left: mid-load.
	window.addEventListener('pageshow', (event) => {
		if (event.persisted) {
			bar.classList.remove('fahar-progress--active', 'fahar-progress--done');
		}
	});

	/* Image skeletons */
	const ready = (image) => image.classList.add('fahar-img-ready');

	document.addEventListener(
		'load',
		(event) => {
			if (event.target instanceof HTMLImageElement) {
				ready(event.target);
			}
		},
		true
	);
	document.addEventListener(
		'error',
		(event) => {
			if (event.target instanceof HTMLImageElement) {
				ready(event.target);
			}
		},
		true
	);

	const markComplete = () => {
		document.querySelectorAll('img[loading="lazy"]:not(.fahar-img-ready)').forEach((image) => {
			if (image.complete) {
				ready(image);
			}
		});
	};

	markComplete();
	// Pictures in a page the shell swaps in may already be cached and complete.
	document.addEventListener('fahar:view', () => window.requestAnimationFrame(markComplete));
})();
