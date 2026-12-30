/**
 * Bottom navigation: the sliding liquid-glass lens, the contact dialog and the eye.
 *
 * Both are enhancements. Without this script the current tab keeps its own
 * tint, and the contact tab still opens its dialog through the native
 * `command="show-modal"` invoker where the browser supports it.
 *
 * The lens only ever changes two custom properties and a class, so its
 * motion runs on the compositor (translate, scale, opacity).
 */
(() => {
	'use strict';

	const nav = document.querySelector('.fahar-mobile-nav');

	if (!nav) {
		return;
	}

	const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
	const STORAGE_KEY = 'fahar-nav-lens';
	// A tap handed over within this window replays the slide on the new page; after it the old page already showed it.
	const HANDOFF_MS = 450;

	const initLens = () => {
		const inner = nav.querySelector('.fahar-mobile-nav__inner');
		const list = nav.querySelector('.fahar-mobile-nav__list');

		if (!inner || !list) {
			return;
		}

		const items = Array.from(list.children).filter((element) => 'LI' === element.tagName);

		if (items.length < 2) {
			return;
		}

		const current = items.findIndex(
			(item) => item.classList.contains('current-menu-item') || item.querySelector('[aria-current="page"]')
		);
		// The theme's own tabs arrive with their lens drawn; an assigned menu gets one here.
		let lens = inner.querySelector('.fahar-mobile-nav__lens');

		if (!lens) {
			lens = document.createElement('span');
			lens.className = 'fahar-mobile-nav__lens';
			lens.setAttribute('aria-hidden', 'true');
			inner.insertBefore(lens, list);
		}

		inner.style.setProperty('--fahar-nav-count', String(items.length));
		nav.classList.add('fahar-mobile-nav--lens');

		let at = -1;

		const place = (index, animate) => {
			at = index;
			items.forEach((item, position) => item.classList.toggle('fahar-mobile-nav__item--lens', position === index));

			if (index < 0) {
				lens.classList.remove('fahar-mobile-nav__lens--visible');
				return;
			}

			if (!animate || reducedMotion.matches) {
				lens.classList.add('fahar-mobile-nav__lens--instant');
				inner.style.setProperty('--fahar-nav-index', String(index));
				lens.classList.add('fahar-mobile-nav__lens--visible');
				void lens.offsetWidth; // Commit the jump before transitions come back.
				lens.classList.remove('fahar-mobile-nav__lens--instant');
				return;
			}

			lens.classList.add('fahar-mobile-nav__lens--visible');
			inner.style.setProperty('--fahar-nav-index', String(index));
			lens.classList.remove('fahar-mobile-nav__lens--moving');
			void lens.offsetWidth; // Restart the swell when taps come quickly.
			lens.classList.add('fahar-mobile-nav__lens--moving');
		};

		lens.addEventListener('animationend', (event) => {
			if ('fahar-lens-swell' === event.animationName) {
				lens.classList.remove('fahar-mobile-nav__lens--moving');
			}
		});

		items.forEach((item, index) => {
			const link = item.querySelector('a');

			if (!link) {
				return;
			}

			link.addEventListener('click', (event) => {
				if (
					event.defaultPrevented ||
					0 !== event.button ||
					event.metaKey ||
					event.ctrlKey ||
					event.shiftKey ||
					event.altKey ||
					'_blank' === link.target ||
					index === at
				) {
					return;
				}

				const from = at;

				place(index, true);

				try {
					sessionStorage.setItem(STORAGE_KEY, JSON.stringify({ from, to: index, at: Date.now() }));
				} catch (error) {
					// Storage can be unavailable; the slide on this page is enough.
				}
			});
		});

		let from = -1;

		try {
			const saved = JSON.parse(sessionStorage.getItem(STORAGE_KEY) || 'null');

			sessionStorage.removeItem(STORAGE_KEY);

			if (saved && saved.to === current && Date.now() - saved.at < HANDOFF_MS) {
				from = Number(saved.from);
			}
		} catch (error) {
			from = -1;
		}

		if (from >= 0 && from !== current && current >= 0) {
			place(from, false);
			requestAnimationFrame(() => place(current, true));
		} else {
			place(current, false);
		}

		// Returning through the back/forward cache restores the page as it was left: mid-slide.
		window.addEventListener('pageshow', (event) => {
			if (event.persisted) {
				place(current, false);
			}
		});

		// The bar stays on the page between pages (app-shell.js): each new view says which tab is current.
		document.addEventListener('fahar:view', (event) => {
			const doc = event.detail && event.detail.doc;
			const next = doc
				? Array.from(doc.querySelectorAll('.fahar-mobile-nav__list > li')).findIndex(
					(item) => item.classList.contains('current-menu-item') || item.querySelector('[aria-current="page"]')
				)
				: -1;

			items.forEach((item, position) => {
				const link = item.querySelector('a');

				item.classList.toggle('current-menu-item', position === next);

				if (link && position === next) {
					link.setAttribute('aria-current', 'page');
				} else if (link) {
					link.removeAttribute('aria-current');
				}
			});

			if (next !== at) {
				place(next, true);
			}
		});
	};

	const initContact = () => {
		const dialog = document.getElementById('fahar-contact-dialog');
		const trigger = nav.querySelector('.fahar-mobile-nav__contact');

		if (!dialog || !trigger || 'function' !== typeof dialog.showModal) {
			return;
		}

		// The dialog grows out of the tab that opened it.
		trigger.addEventListener('click', () => {
			const rect = trigger.getBoundingClientRect();
			const root = document.documentElement;

			dialog.style.setProperty('--fahar-contact-from-x', `${Math.round(rect.left + rect.width / 2 - root.clientWidth / 2)}px`);
			dialog.style.setProperty('--fahar-contact-from-y', `${Math.round(rect.top + rect.height / 2 - root.clientHeight / 2)}px`);

			if (!dialog.open) {
				dialog.showModal();
			}
		});

		// Fallbacks for browsers without command invokers or `closedby`.
		dialog.querySelector('.fahar-contact-dialog__close')?.addEventListener('click', () => dialog.close());
		dialog.addEventListener('click', (event) => {
			if (event.target === dialog) {
				dialog.close();
			}
		});

		const copy = dialog.querySelector('[data-fahar-copy]');

		if (!copy || !navigator.clipboard || !window.isSecureContext) {
			return;
		}

		const label = copy.textContent;
		let timer = 0;

		copy.hidden = false;
		copy.setAttribute('aria-live', 'polite');
		copy.addEventListener('click', () => {
			navigator.clipboard
				.writeText(copy.dataset.faharCopy.replace(/\s+/g, ''))
				.then(() => {
					copy.textContent = copy.dataset.faharCopied || label;
					window.clearTimeout(timer);
					timer = window.setTimeout(() => {
						copy.textContent = label;
					}, 2000);
				})
				.catch(() => {});
		});
	};

	/*
	 * The eye (shown on articles, whose page is paper): pressed, the whole page
	 * goes dark and the struck-through eye opens. The choice is kept on the root
	 * (`data-fahar-reading="night"`, read back by the head script in
	 * inc/blog.php before the first paint), so it outlives page changes.
	 */
	const initTone = () => {
		const button = nav.querySelector('[data-fahar-tone-toggle]');
		const root = document.documentElement;
		const KEY = 'fahar-reading';

		if (!button) {
			return;
		}

		const sync = () => button.setAttribute('aria-pressed', String('night' === root.dataset.faharReading));

		button.addEventListener('click', () => {
			const night = 'night' !== root.dataset.faharReading;

			if (night) {
				root.dataset.faharReading = 'night';
			} else {
				delete root.dataset.faharReading;
			}

			try {
				if (night) {
					window.localStorage.setItem(KEY, 'night');
				} else {
					window.localStorage.removeItem(KEY);
				}
			} catch (error) {
				// Private mode: the choice then lasts until the page closes.
			}

			sync();

			if (!reducedMotion.matches) {
				button.classList.remove('fahar-mobile-nav__tone--blink');
				// Restart the blink.
				void button.offsetWidth;
				button.classList.add('fahar-mobile-nav__tone--blink');
			}
		});

		button.addEventListener('animationend', () => button.classList.remove('fahar-mobile-nav__tone--blink'));
		sync();
	};

	initLens();
	initContact();
	initTone();
})();
