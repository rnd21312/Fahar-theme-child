/**
 * Page shell: the header and the bottom navigation stay; pages change inside them.
 *
 * Every page is still a full server-rendered WordPress page, and every link
 * still works without this script. With it, following a same-site link
 * fetches the next page and replaces only `#fahar-view` (the page's content
 * and footer, opened in header.php and closed in footer.php). The header, the
 * tab bar and their dialogs are never torn down, so they neither reload nor
 * flash; the content fades out and the new page fades in.
 *
 * On each swap the shell:
 *   - adds the new page's stylesheets first (waiting for them, so nothing
 *     paints unstyled), then its title, meta tags and body classes;
 *   - aborts `faharApp.signal`, so page-wide listeners of the old view end;
 *   - dispatches `fahar:view` on document ({ doc, url }): header.js,
 *     mobile-nav.js, portfolio-explore.js and case-study.js set themselves up
 *     again from it;
 *   - loads scripts the new page needs that are not loaded yet, runs the
 *     scripts inside the new view, and starts Elementor's widget handlers
 *     on the new content.
 *
 * Anything unexpected (a page without the shell, a different set of chrome,
 * a failed request, an error while swapping) falls back to an ordinary page
 * load. Links opt out with `data-fahar-reload` on themselves or an ancestor.
 */
(() => {
	'use strict';

	let controller = new AbortController();

	const app = {
		signal: controller.signal,
		referrer: document.referrer,
	};

	window.faharApp = app;

	const view = document.getElementById('fahar-view');
	const inFrame = window.self !== window.top;

	if (
		!view ||
		inFrame ||
		!('fetch' in window) ||
		!('DOMParser' in window) ||
		!('pushState' in window.history) ||
		document.body.classList.contains('elementor-editor-active')
	) {
		return;
	}

	const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
	const CACHE_MS = 30000;
	const FADE_OUT_MS = 150;
	const ASSET_TIMEOUT_MS = 4000;
	const EXCLUDED_PATH = /\/(wp-admin|wp-login\.php|wp-json|xmlrpc\.php|feed)(\/|$)|\.(pdf|zip|rar|7z|jpe?g|png|gif|webp|avif|svg|mp4|webm|mp3|docx?|xlsx?|pptx?)$/i;
	// Classes scripts put on <body> for the page they belong to; a new page starts without them.
	const VIEW_STATE_CLASSES = ['fahar-header-hidden', 'fahar-site-header-shown'];
	const HEAD_META = [
		'meta[name="description"]',
		'meta[name="robots"]',
		'meta[property^="og:"]',
		'meta[property^="article:"]',
		'meta[name^="twitter:"]',
		'link[rel="canonical"]',
		'link[rel="shortlink"]',
		'script[type="application/ld+json"]',
	].join(', ');

	const cache = new Map();
	let navigation = 0;
	let rendered = new URL(window.location.href);

	const progress = () => window.faharProgress || { start: () => {}, finish: () => {} };
	const absolute = (url) => new URL(url, window.location.href).href;
	const pageKey = (url) => {
		const target = new URL(url, window.location.href);

		target.hash = '';

		return target.href;
	};
	const hardLoad = (url) => window.location.assign(typeof url === 'string' ? url : url.href);
	const wait = (ms) => new Promise((resolve) => window.setTimeout(resolve, ms));

	/* Which clicks the shell takes. */
	const eligible = (link) => {
		if (
			!link ||
			link.hasAttribute('download') ||
			(link.target && '_self' !== link.target) ||
			link.closest('[data-fahar-reload], #wpadminbar') ||
			(link.getAttribute('href') || '').startsWith('#')
		) {
			return null;
		}

		let url;

		try {
			url = new URL(link.href, window.location.href);
		} catch (error) {
			return null;
		}

		if (
			url.origin !== window.location.origin ||
			!/^https?:$/.test(url.protocol) ||
			EXCLUDED_PATH.test(url.pathname) ||
			url.searchParams.has('elementor-preview') ||
			url.searchParams.has('preview')
		) {
			return null;
		}

		return url;
	};

	const samePage = (url) => url.pathname === rendered.pathname && url.search === rendered.search;

	/* Fetching, with a short-lived cache that hover and touch warm up. */
	const load = (url) => {
		const key = pageKey(url);
		const hit = cache.get(key);

		if (hit && Date.now() - hit.time < CACHE_MS) {
			return hit.promise;
		}

		const promise = window
			.fetch(key, {
				credentials: 'same-origin',
				headers: { Accept: 'text/html', 'X-Fahar-Shell': '1' },
			})
			.then(async (response) => {
				const type = response.headers.get('content-type') || '';

				if (!type.includes('text/html')) {
					return null;
				}

				const html = await response.text();

				return {
					url: new URL(response.url || key),
					doc: new DOMParser().parseFromString(html, 'text/html'),
				};
			})
			.catch(() => null);

		cache.set(key, { time: Date.now(), promise });
		promise.then((page) => {
			if (!page) {
				cache.delete(key);
			}
		});

		// A parsed page is used once; the next visit parses it again from a fresh request.
		if (cache.size > 12) {
			cache.delete(cache.keys().next().value);
		}

		return promise;
	};

	/* The new page must share this one's chrome, or the swap would leave the wrong shell around it. */
	const compatible = (doc) => {
		const same = (selector) => Boolean(doc.querySelector(selector)) === Boolean(document.querySelector(selector));

		return (
			Boolean(doc.getElementById('fahar-view')) &&
			same('[data-fahar-header]') &&
			same('.fahar-mobile-nav') &&
			!doc.body.classList.contains('elementor-editor-active')
		);
	};

	/* Stylesheets: add the new page's missing ones where they belong in the cascade, and wait for them. */
	const styleKey = (node) => {
		if ('LINK' === node.tagName) {
			return `link:${absolute(node.getAttribute('href') || '')}`;
		}

		return node.id ? `style#${node.id}` : `style:${node.textContent}`;
	};

	const stylesOutside = (root, exclude) =>
		Array.from(root.querySelectorAll('link[rel="stylesheet"], style')).filter(
			(node) => !(exclude && exclude.contains(node)) && !node.closest('svg, template, noscript, dialog')
		);

	const whenLoaded = (node, timeout = ASSET_TIMEOUT_MS) =>
		new Promise((resolve) => {
			const done = () => resolve();

			node.addEventListener('load', done, { once: true });
			node.addEventListener('error', done, { once: true });
			window.setTimeout(done, timeout);
		});

	const syncStyles = async (doc, nextView) => {
		const current = new Map(stylesOutside(document, view).map((node) => [styleKey(node), node]));
		const incoming = stylesOutside(doc, nextView);
		const pending = [];
		let anchor = null;

		incoming.forEach((node) => {
			const key = styleKey(node);
			const existing = current.get(key);

			if (existing) {
				anchor = existing;
				return;
			}

			const copy = document.importNode(node, true);

			if (anchor && anchor.parentNode === document.head) {
				anchor.after(copy);
			} else {
				document.head.appendChild(copy);
			}

			current.set(key, copy);
			anchor = copy;

			if ('LINK' === copy.tagName) {
				pending.push(whenLoaded(copy));
			}
		});

		await Promise.all(pending);
	};

	const syncHead = (doc) => {
		document.title = doc.title;
		document.head.querySelectorAll(HEAD_META).forEach((node) => node.remove());
		doc.head.querySelectorAll(HEAD_META).forEach((node) => document.head.appendChild(document.importNode(node, true)));
	};

	/* Body classes: swap the server's, keep those scripts added for the chrome, drop per-view state. */
	const syncBody = (doc) => {
		const body = document.body;
		const previous = (body.dataset.faharClasses || '').split(/\s+/).filter(Boolean);
		const next = Array.from(doc.body.classList);

		body.classList.remove(...previous, ...VIEW_STATE_CLASSES);
		body.classList.add(...next);
		body.dataset.faharClasses = next.join(' ');
		document.documentElement.style.removeProperty('--fahar-header-offset');
	};

	/* Scripts */
	const isScript = (node) => {
		const type = (node.getAttribute('type') || '').trim().toLowerCase();

		return !type || 'module' === type || type.includes('javascript') || type.includes('ecmascript');
	};

	// A fresh element runs; a parsed or moved one never does. document.write is caught and kept in place.
	const run = (source, placeholder) =>
		new Promise((resolve) => {
			const script = document.createElement('script');

			Array.from(source.attributes).forEach((attribute) => script.setAttribute(attribute.name, attribute.value));
			script.async = false;
			script.textContent = source.textContent;

			const write = document.write;
			const restore = () => {
				document.write = write;
				resolve();
			};

			document.write = (...html) => script.insertAdjacentHTML('beforebegin', html.join(''));

			if (placeholder) {
				placeholder.replaceWith(script);
			} else {
				document.body.appendChild(script);
			}

			if (script.src) {
				whenLoaded(script).then(restore);
			} else {
				restore();
			}
		});

	const loadedScripts = () => new Set(Array.from(document.scripts, (script) => script.src).filter(Boolean));

	// Scripts outside the view that this document does not have yet, with their inline data and hooks.
	const missingScripts = (doc, nextView) => {
		const loaded = loadedScripts();
		const outside = Array.from(doc.querySelectorAll('script')).filter((node) => !nextView.contains(node) && isScript(node));
		const handles = new Set();

		outside.forEach((node) => {
			if (node.getAttribute('src') && !loaded.has(absolute(node.getAttribute('src'))) && node.id) {
				handles.add(node.id.replace(/-js$/, ''));
			}
		});

		return outside.filter((node) => {
			if (node.getAttribute('src')) {
				return !loaded.has(absolute(node.getAttribute('src')));
			}

			const hook = /^(.+)-js-(extra|before|after|translations)$/.exec(node.id || '');

			return Boolean(hook && handles.has(hook[1]));
		});
	};

	const runInOrder = async (scripts) => {
		for (const script of scripts) {
			// eslint-disable-next-line no-await-in-loop -- Order matters: later scripts need earlier ones.
			await run(script, script.isConnected && document.contains(script) ? script : null);
		}
	};

	/* Elementor: start the widget handlers on the new content, as its frontend does on load. */
	const startElementor = (root) => {
		// Container backgrounds wait for Elementor's own lazy-load observer, which only ran on the first page.
		root.querySelectorAll('.e-con.e-parent:not(.e-lazyloaded)').forEach((node) => node.classList.add('e-lazyloaded'));

		const frontend = window.elementorFrontend;
		const $ = window.jQuery;

		if (!frontend || !frontend.elementsHandler || !$) {
			return;
		}

		root.querySelectorAll('.elementor-element').forEach((element) => {
			try {
				frontend.elementsHandler.runReadyTrigger($(element));
			} catch (error) {
				// One widget failing must not stop the rest.
			}
		});
	};

	/* Motion: the view fades out, and the new page fades in. */
	const fadeOut = async () => {
		if (reducedMotion.matches) {
			return;
		}

		view.classList.add('fahar-view--leaving');
		await wait(FADE_OUT_MS);
	};

	const fadeIn = () => {
		view.classList.remove('fahar-view--busy');
		window.requestAnimationFrame(() => view.classList.remove('fahar-view--leaving'));
	};

	const announce = (() => {
		const region = document.createElement('p');

		region.className = 'fahar-screen-reader-text';
		region.setAttribute('aria-live', 'polite');
		document.body.appendChild(region);

		return (text) => {
			region.textContent = text;
		};
	})();

	const rememberScroll = () => {
		try {
			window.history.replaceState({ ...(window.history.state || {}), fahar: true, faharScroll: window.scrollY }, '');
		} catch (error) {
			// Some browsers limit how often state may be written; losing one position is harmless.
		}
	};

	const scrollInto = (url, restore) => {
		const target = url.hash ? document.getElementById(decodeURIComponent(url.hash.slice(1))) : null;

		if (null !== restore && undefined !== restore) {
			window.scrollTo({ top: restore, behavior: 'instant' });
		} else if (target) {
			target.scrollIntoView({ behavior: 'instant', block: 'start' });
		} else {
			window.scrollTo({ top: 0, behavior: 'instant' });
		}
	};

	const swap = async (page, requested, push, restore) => {
		const { doc } = page;
		// The parsed response has scripting disabled, so its noscript content is live markup.
		doc.querySelectorAll('noscript').forEach((node) => node.remove());
		const nextView = doc.getElementById('fahar-view');
		const finalUrl = new URL(page.url.href);

		if (requested.hash && !finalUrl.hash) {
			finalUrl.hash = requested.hash;
		}

		await syncStyles(doc, nextView);
		// Resolve styles with the new sheets before the body classes change, so colour tokens they register can transition.
		void window.getComputedStyle(document.documentElement).getPropertyValue('--fahar-color-bg');

		const scripts = missingScripts(doc, nextView);

		document.querySelectorAll('dialog[open]').forEach((dialog) => dialog.close());
		document.querySelectorAll('.fahar-page-skeleton').forEach((node) => node.remove());

		controller.abort();
		controller = new AbortController();
		app.signal = controller.signal;
		app.referrer = window.location.href;

		if (push) {
			window.history.pushState({ fahar: true, faharScroll: 0 }, '', finalUrl.href);
		}

		rendered = new URL(window.location.href);

		syncHead(doc);
		syncBody(doc);

		const adminBar = document.getElementById('wpadminbar');
		const nextAdminBar = doc.getElementById('wpadminbar');

		if (adminBar && nextAdminBar) {
			adminBar.replaceWith(document.importNode(nextAdminBar, true));
		}

		// childNodes is live and adoptNode empties it as it goes: copy the list first, or every other node is skipped.
		view.replaceChildren(...[...nextView.childNodes].map((node) => document.adoptNode(node)));
		scrollInto(finalUrl, restore);

		document.dispatchEvent(new CustomEvent('fahar:view', { detail: { doc, url: finalUrl } }));

		await runInOrder(scripts);
		await runInOrder(Array.from(view.querySelectorAll('script')).filter(isScript));

		startElementor(view);

		if (window.faharLiquidGlass) {
			window.faharLiquidGlass.refresh(view);
		}

		if ('function' === typeof window.gtag) {
			window.gtag('event', 'page_view', { page_location: window.location.href, page_title: document.title });
		}

		announce(document.title);
		view.focus({ preventScroll: true });
	};

	const navigate = async (url, { push = true, restore = null } = {}) => {
		const id = ++navigation;

		window.history.scrollRestoration = 'manual';

		if (push) {
			rememberScroll();
		}

		progress().start();
		view.classList.add('fahar-view--busy');

		const page = await load(url);

		if (id !== navigation) {
			return;
		}

		if (!page || !compatible(page.doc)) {
			hardLoad(page ? page.url : url);
			return;
		}

		cache.delete(pageKey(url));
		await fadeOut();

		if (id !== navigation) {
			return;
		}

		try {
			await swap(page, url, push, restore);
		} catch (error) {
			hardLoad(url);
			return;
		}

		progress().finish();
		fadeIn();
	};

	app.navigate = (url) => navigate(new URL(url, window.location.href));

	/* Links */
	document.addEventListener('click', (event) => {
		if (
			event.defaultPrevented ||
			0 !== event.button ||
			event.metaKey ||
			event.ctrlKey ||
			event.shiftKey ||
			event.altKey
		) {
			return;
		}

		const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
		const url = eligible(link);

		if (!url) {
			return;
		}

		// A link to the page already showing: back to its top, or to its anchor, without a reload.
		if (samePage(url)) {
			if (!url.hash) {
				event.preventDefault();
				window.scrollTo({ top: 0, behavior: reducedMotion.matches ? 'auto' : 'smooth' });
			}

			return;
		}

		event.preventDefault();
		navigate(url);
	});

	/* GET forms on this site (search) take the same path; everything else posts as usual. */
	document.addEventListener('submit', (event) => {
		const form = event.target;

		if (
			event.defaultPrevented ||
			!(form instanceof HTMLFormElement) ||
			'get' !== (form.getAttribute('method') || 'get').toLowerCase() ||
			(form.target && '_self' !== form.target) ||
			form.closest('[data-fahar-reload]')
		) {
			return;
		}

		const url = new URL(form.action || window.location.href, window.location.href);

		if (url.origin !== window.location.origin || EXCLUDED_PATH.test(url.pathname)) {
			return;
		}

		url.search = new URLSearchParams(new FormData(form, event.submitter || undefined)).toString();
		event.preventDefault();
		navigate(url);
	});

	/* Back and forward */
	window.addEventListener('popstate', (event) => {
		const url = new URL(window.location.href);

		// Only the anchor changed: the browser scrolls to it itself.
		if (samePage(url)) {
			return;
		}

		const state = event.state || {};

		navigate(url, { push: false, restore: 'number' === typeof state.faharScroll ? state.faharScroll : 0 });
	});

	window.addEventListener('pagehide', rememberScroll);

	/* Warm the cache: a resting mouse or the start of a tap fetches the page before the click. */
	const saveData = Boolean(navigator.connection && navigator.connection.saveData);
	let hoverTimer = 0;

	const warm = (event) => {
		const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
		const url = eligible(link);

		if (url && !samePage(url)) {
			load(url);
		}
	};

	if (!saveData) {
		document.addEventListener('pointerover', (event) => {
			if ('mouse' !== event.pointerType) {
				return;
			}

			window.clearTimeout(hoverTimer);
			hoverTimer = window.setTimeout(() => warm(event), 80);
		}, { passive: true });
		document.addEventListener('pointerout', () => window.clearTimeout(hoverTimer), { passive: true });
		document.addEventListener('touchstart', warm, { passive: true });
	}

	rememberScroll();
})();
