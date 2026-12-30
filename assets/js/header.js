/**
 * Site header: mega panels, the drawer and search sheet, live search, and the
 * bar's scroll states: open to the page at the top, a glass capsule once
 * scrolled, tucked away while reading down, and a reading line on articles.
 *
 * Everything here enhances server-rendered markup: every link works without
 * it, and the sheets also open through the native `command` invokers.
 *
 * The header stays on the page between pages (app-shell.js). On each new
 * view (`fahar:view`) it closes what was open and marks the current page.
 */
(() => {
	'use strict';

	const header = document.querySelector('[data-fahar-header]');

	if (!header) {
		return;
	}

	const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
	const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');

	/* Pictures that wait for their panel or drawer: `data-src` becomes `src` on first view. */
	const loadDeferred = (root) => {
		root.querySelectorAll('template[data-fahar-works-template]').forEach((template) => {
			template.replaceWith(template.content.cloneNode(true));
		});
		root.querySelectorAll('img[data-src]').forEach((image) => {
			const frame = image.parentElement;

			image.addEventListener('load', () => {
				image.classList.add('fahar-img-ready');
				frame.classList.remove('fahar-skeleton');
			}, { once: true });
			image.addEventListener('error', () => frame.classList.remove('fahar-skeleton'), { once: true });
			image.src = image.dataset.src;
			image.removeAttribute('data-src');
		});
	};

	/* Mega panels */
	const initPanels = () => {
		const toggles = Array.from(header.querySelectorAll('[data-fahar-panel-toggle]'));
		let openToggle = null;
		let hoverTimer = 0;

		const panelFor = (toggle) => document.getElementById(toggle.getAttribute('aria-controls'));

		const close = (toggle, restoreFocus = false) => {
			const panel = toggle && panelFor(toggle);

			if (!toggle || !panel) {
				return;
			}

			toggle.setAttribute('aria-expanded', 'false');
			toggle.closest('.fahar-header__item')?.classList.remove('fahar-header__item--open');
			panel.removeAttribute('data-open');
			panel.setAttribute('inert', '');

			if (openToggle === toggle) {
				openToggle = null;
			}

			if (restoreFocus) {
				toggle.focus();
			}
		};

		const open = (toggle) => {
			const panel = panelFor(toggle);

			if (!panel || openToggle === toggle) {
				return;
			}

			if (openToggle) {
				close(openToggle);
			}

			toggle.setAttribute('aria-expanded', 'true');
			toggle.closest('.fahar-header__item')?.classList.add('fahar-header__item--open');
			panel.removeAttribute('inert');
			panel.setAttribute('data-open', '');
			panel.dispatchEvent(new CustomEvent('fahar:panel-open'));

			if (!panel.hasAttribute('data-fahar-portfolio-panel')) {
				loadDeferred(panel);
			}
			openToggle = toggle;
			header.classList.remove('fahar-header--tucked');
		};

		toggles.forEach((toggle) => {
			const item = toggle.closest('.fahar-header__item');
			const panel = panelFor(toggle);

			toggle.addEventListener('click', () => {
				if (openToggle === toggle) {
					close(toggle);
				} else {
					open(toggle);
				}
			});

			// With a mouse, resting on an item opens it; leaving both item and panel closes it.
			const enter = () => {
				if (!finePointer.matches) {
					return;
				}

				window.clearTimeout(hoverTimer);
				hoverTimer = window.setTimeout(() => open(toggle), openToggle ? 0 : 200);
			};

			const leave = () => {
				if (!finePointer.matches) {
					return;
				}

				window.clearTimeout(hoverTimer);
				hoverTimer = window.setTimeout(() => {
					if (openToggle === toggle) {
						close(toggle);
					}
				}, 450);
			};

			item?.addEventListener('pointerenter', enter);
			item?.addEventListener('pointerleave', leave);
			panel?.addEventListener('pointerleave', leave);
		});

		// Items without a panel close any open one on hover, so panels never linger over the wrong item.
		header.querySelectorAll('.fahar-header__item:not(:has([data-fahar-panel-toggle]))').forEach((item) => {
			item.addEventListener('pointerenter', () => {
				if (finePointer.matches && openToggle) {
					window.clearTimeout(hoverTimer);
					hoverTimer = window.setTimeout(() => openToggle && close(openToggle), 120);
				}
			});
		});

		// A click on the blurred page behind closes the menu.
		header.querySelector('[data-fahar-scrim]')?.addEventListener('click', () => openToggle && close(openToggle));

		// The panels' area, with its bridge under the bar, keeps an open panel open while the pointer crosses it.
		header.querySelector('.fahar-header__panels')?.addEventListener('pointerenter', () => window.clearTimeout(hoverTimer));

		document.addEventListener('keydown', (event) => {
			if ('Escape' === event.key && openToggle) {
				close(openToggle, true);
			}
		});

		document.addEventListener('pointerdown', (event) => {
			if (openToggle && !header.contains(event.target)) {
				close(openToggle);
			}
		});

		header.addEventListener('focusout', (event) => {
			if (openToggle && event.relatedTarget && !header.contains(event.relatedTarget)) {
				close(openToggle);
			}
		});

		return {
			isOpen: () => Boolean(openToggle),
			closeAll: () => openToggle && close(openToggle),
		};
	};

	/* Images in panels: drop the skeleton once the picture is in. */
	const initImages = () => {
		header.querySelectorAll('[data-fahar-skeleton] img').forEach((image) => {
			const done = () => {
				image.classList.add('fahar-img-ready');
				image.parentElement.classList.remove('fahar-skeleton');
			};

			if (image.complete && image.naturalWidth) {
				done();
			} else {
				image.addEventListener('load', done, { once: true });
				image.addEventListener('error', () => image.parentElement.classList.remove('fahar-skeleton'), { once: true });
			}
		});

		// Frames without a picture stop shimmering at once.
		header.querySelectorAll('[data-fahar-skeleton]:not(:has(img))').forEach((frame) => frame.classList.remove('fahar-skeleton'));
	};

	/*
	 * Portfolio mega menu: resting on (or focusing) a category shows its
	 * projects. Pictures load only when their category is first shown.
	 */
	const initPortfolioPanel = () => {
		const panel = header.querySelector('[data-fahar-portfolio-panel]');

		if (!panel) {
			return;
		}

		const cats = Array.from(panel.querySelectorAll('[data-fahar-cat]'));
		const works = Array.from(panel.querySelectorAll('[data-fahar-works]'));
		let timer = 0;

		const show = (index) => {
			cats.forEach((cat) => cat.classList.toggle('fahar-header__cat--active', cat.dataset.faharCat === index));
			works.forEach((section) => {
				const match = section.dataset.faharWorks === index;

				section.hidden = !match;

				if (match) {
					loadDeferred(section);
				}
			});
		};

		cats.forEach((cat) => {
			// A short rest, so sweeping the pointer down the list does not flicker through every category.
			cat.addEventListener('pointerenter', () => {
				window.clearTimeout(timer);
				timer = window.setTimeout(() => show(cat.dataset.faharCat), 70);
			});
			cat.addEventListener('pointerleave', () => window.clearTimeout(timer));
			cat.addEventListener('focus', () => show(cat.dataset.faharCat));
		});

		panel.addEventListener('fahar:panel-open', () => {
			const active = works.find((section) => !section.hidden);

			if (active) {
				loadDeferred(active);
			}
		});
	};

	/* Sheets: grow out of the button that opened them. */
	const initSheets = () => {
		document.querySelectorAll('[data-fahar-sheet-open]').forEach((button) => {
			const sheet = document.getElementById(button.getAttribute('aria-controls'));

			if (!sheet || 'function' !== typeof sheet.showModal) {
				return;
			}

			button.addEventListener('click', () => {
				const rect = button.getBoundingClientRect();
				const sheetRect = sheet.open ? null : { x: document.documentElement.clientWidth / 2, y: 0 };

				if (sheetRect) {
					sheet.style.setProperty('--fahar-sheet-from-x', `${Math.round(rect.left + rect.width / 2 - sheetRect.x)}px`);
					sheet.style.setProperty('--fahar-sheet-from-y', `${Math.round(rect.top)}px`);
				}

				if (button.hasAttribute('aria-expanded')) {
					button.setAttribute('aria-expanded', 'true');
				}

				if (!sheet.open) {
					sheet.showModal();
				}

				loadDeferred(sheet);
			});

			sheet.addEventListener('close', () => {
				if (button.hasAttribute('aria-expanded')) {
					button.setAttribute('aria-expanded', 'false');
				}
			});
		});

		document.querySelectorAll('.fahar-drawer, .fahar-header-search').forEach((sheet) => {
			sheet.addEventListener('click', (event) => {
				if (event.target === sheet) {
					sheet.close();
				}
			});

			sheet.querySelectorAll('[data-fahar-sheet-close]').forEach((button) => {
				button.addEventListener('click', () => sheet.close());
			});
		});
	};

	/* Live search: portfolio works only, as a single column of rows. */
	const initSearch = () => {
		const sheet = document.getElementById('fahar-search-sheet');
		const input = sheet && sheet.querySelector('[data-fahar-header-search-input]');
		const results = sheet && sheet.querySelector('[data-fahar-header-search-results]');

		if (!sheet || !input || !results) {
			return;
		}

		let timer = 0;
		let controller = null;
		let sequence = 0;

		const skeleton = () => {
			results.textContent = '';

			const columns = document.createElement('div');
			columns.className = 'fahar-header-search__columns';

			for (let column = 0; column < 2; column++) {
				const grid = document.createElement('div');
				grid.className = 'fahar-header-search__group';
				grid.style.paddingBlockStart = 'var(--fahar-space-4)';

				for (let index = 0; index < 5; index++) {
					const card = document.createElement('div');
					card.className = 'fahar-header-search__skeleton';
					card.innerHTML = '<span class="fahar-skeleton fahar-header-search__skeleton-thumb"></span><span class="fahar-skeleton fahar-header-search__skeleton-text"><span class="fahar-skeleton fahar-header-search__skeleton-line"></span><span class="fahar-skeleton fahar-header-search__skeleton-line"></span></span>';
					grid.appendChild(card);
				}

				columns.appendChild(grid);
			}

			results.appendChild(columns);
		};

		const message = (text) => {
			results.textContent = '';
			const paragraph = document.createElement('p');
			paragraph.className = 'fahar-header-search__message';
			paragraph.textContent = text;
			results.appendChild(paragraph);
		};

		const group = (label, items, offset) => {
			const fragment = document.createDocumentFragment();

			if (!items.length) {
				return fragment;
			}

			const heading = document.createElement('p');
			heading.className = 'fahar-header-search__heading';
			heading.textContent = label;
			fragment.appendChild(heading);

			const renderItem = (item, index) => {
				if (!item || !item.url || !item.title) {
					return;
				}

				const entry = document.createElement('li');
				const link = document.createElement('a');
				const thumb = document.createElement('span');
				const text = document.createElement('span');
				const title = document.createElement('span');

				link.className = 'fahar-header-search__result';
				link.href = item.url;
				link.style.setProperty('--fahar-i', String(offset + index));
				thumb.className = 'fahar-header-search__thumb';

				if (item.thumbnail && item.thumbnail.url) {
					const image = document.createElement('img');

					thumb.classList.add('fahar-skeleton');
					image.src = item.thumbnail.url;
					image.alt = '';
					image.width = 48;
					image.height = 48;
					image.decoding = 'async';
					image.addEventListener('load', () => thumb.classList.remove('fahar-skeleton'), { once: true });
					image.addEventListener('error', () => {
						thumb.classList.remove('fahar-skeleton');
						image.remove();
					}, { once: true });
					thumb.appendChild(image);
				} else {
					thumb.classList.add('fahar-header-search__thumb--glyph');
					thumb.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 4h11l3 3v13H5z" /><path d="M8 10h8M8 14h8" /></svg>';
				}

				text.className = 'fahar-header-search__text';
				title.className = 'fahar-header-search__title';
				title.textContent = item.title;
				text.appendChild(title);

				if (item.type_label) {
					const type = document.createElement('span');
					type.className = 'fahar-header-search__type';
					type.textContent = item.type_label;
					text.appendChild(type);
				}

				link.append(thumb, text);
				entry.appendChild(link);

				return entry;
			};

			/* Two columns of ten: the first ten results run down the first column, the next ten down the second. */
			const columns = document.createElement('div');
			columns.className = 'fahar-header-search__columns';

			for (let start = 0; start < items.length; start += 10) {
				const list = document.createElement('ul');
				list.className = 'fahar-header-search__group';

				items.slice(start, start + 10).forEach((item, index) => {
					list.appendChild(renderItem(item, start + index));
				});

				columns.appendChild(list);
			}

			fragment.appendChild(columns);

			return fragment;
		};

		const fetchList = async (endpoint, query, signal, limit = 5) => {
			if (!endpoint) {
				return [];
			}

			const url = new URL(endpoint, window.location.href);
			url.searchParams.set('search', query);
			url.searchParams.set('limit', String(limit));

			const response = await window.fetch(url.href, { headers: { Accept: 'application/json' }, signal });

			if (!response.ok) {
				throw new Error(`Search failed with ${response.status}`);
			}

			const data = await response.json();

			return Array.isArray(data) ? data : [];
		};

		const search = async (query) => {
			const current = ++sequence;

			if (controller) {
				controller.abort();
			}

			controller = 'AbortController' in window ? new AbortController() : null;
			skeleton();

			try {
				const signal = controller ? controller.signal : undefined;
				const portfolio = await fetchList(sheet.dataset.faharPortfolioEndpoint, query, signal, 20);
				const works = portfolio.filter((item) => item && !item.is_term);

				if (current !== sequence) {
					return;
				}

				if (!works.length) {
					message(sheet.dataset.faharEmpty || '');
					return;
				}

				results.textContent = '';
				results.appendChild(group(sheet.dataset.faharPortfolioLabel || '', works, 0));
			} catch (error) {
				if (error && 'AbortError' === error.name) {
					return;
				}

				if (current === sequence) {
					message(sheet.dataset.faharError || '');
				}
			}
		};

		const clear = sheet.querySelector('[data-fahar-search-clear]');
		const syncClear = () => {
			if (clear) {
				clear.hidden = '' === input.value;
			}
		};

		clear?.addEventListener('click', () => {
			input.value = '';
			input.dispatchEvent(new Event('input'));
			input.focus();
		});

		input.addEventListener('input', () => {
			const query = input.value.trim();

			syncClear();
			window.clearTimeout(timer);

			if (query.length < 2) {
				sequence++;

				if (controller) {
					controller.abort();
				}

				results.textContent = '';
				return;
			}

			timer = window.setTimeout(() => search(query), 220);
		});

		// Arrow keys walk from the field through the results and back.
		sheet.addEventListener('keydown', (event) => {
			if ('ArrowDown' !== event.key && 'ArrowUp' !== event.key) {
				return;
			}

			const links = Array.from(results.querySelectorAll('a'));

			if (!links.length) {
				return;
			}

			const index = links.indexOf(document.activeElement);
			let next;

			if ('ArrowDown' === event.key) {
				next = index < 0 ? links[0] : links[Math.min(index + 1, links.length - 1)];
			} else {
				next = index <= 0 ? input : links[index - 1];
			}

			event.preventDefault();
			next.focus();
		});

		// Scrolling the results puts the phone keyboard away and opens the sheet out to the whole screen.
		const expand = () => {
			if (document.activeElement === input) {
				input.blur();
			}

			if (results.childElementCount && !sheet.classList.contains('fahar-header-search--full')) {
				sheet.classList.add('fahar-header-search--full');
			}
		};

		results.addEventListener('scroll', () => {
			if (results.scrollTop > 8) {
				expand();
			}
		}, { passive: true });
		results.addEventListener('wheel', (event) => {
			if (event.deltaY > 0) {
				expand();
			}
		}, { passive: true });

		let touchY = 0;

		results.addEventListener('touchstart', (event) => {
			touchY = event.touches[0].clientY;
		}, { passive: true });
		results.addEventListener('touchmove', (event) => {
			if (touchY - event.touches[0].clientY > 12) {
				expand();
			}
		}, { passive: true });

		sheet.addEventListener('close', () => {
			window.clearTimeout(timer);
			window.setTimeout(() => sheet.classList.remove('fahar-header-search--full'), 260);
		});
	};

	/*
	 * Scroll states. At the top the bar has no capsule; once scrolled it does.
	 * Reading down tucks it away; scrolling up, or resting for a moment,
	 * brings it back. Articles also get a reading-progress line.
	 */
	const initScroll = (isPanelOpen) => {
		const reading = header.querySelector('[data-fahar-reading]');
		let lastY = window.scrollY;
		let frame = 0;
		let idle = 0;

		const update = () => {
			frame = 0;

			const y = window.scrollY;
			const delta = y - lastY;

			header.classList.toggle('fahar-header--top', y <= 8);

			if (reading && document.body.classList.contains('single-post')) {
				const max = document.documentElement.scrollHeight - window.innerHeight;

				reading.style.scale = `${max > 0 ? Math.min(1, Math.max(0, y / max)) : 0} 1`;
			}

			// The discovery feeds give the header to the top of the page only; it never tucks there.
			if (document.body.classList.contains('fahar-collapsing-header') || Math.abs(delta) < 6) {
				return;
			}

			header.classList.toggle('fahar-header--tucked', delta > 0 && y > 120 && !isPanelOpen() && !reducedMotion.matches);
			lastY = y;
		};

		window.addEventListener(
			'scroll',
			() => {
				if (!frame) {
					frame = window.requestAnimationFrame(update);
				}

				// Once the visitor stops scrolling, the bar returns without them scrolling up for it.
				window.clearTimeout(idle);
				idle = window.setTimeout(() => header.classList.remove('fahar-header--tucked'), 900);
			},
			{ passive: true }
		);
		window.addEventListener('resize', () => {
			if (!frame) {
				frame = window.requestAnimationFrame(update);
			}
		}, { passive: true });

		// Keyboard focus always brings it back.
		header.addEventListener('focusin', () => header.classList.remove('fahar-header--tucked'));
		update();

		return () => {
			lastY = window.scrollY;
			header.classList.remove('fahar-header--tucked');

			if (reading) {
				reading.style.scale = '0 1';
			}

			update();
		};
	};

	/*
	 * Explore and the blog feed: their bar's back button swaps the site header
	 * in, and the header's back button swaps the bar back. Focus follows.
	 */
	const initSwitch = () => {
		// Delegated: the bar's own switch arrives with each Explore or blog view.
		document.addEventListener('click', (event) => {
			const button = event.target instanceof Element ? event.target.closest('[data-fahar-header-switch]') : null;

			if (!button || !document.body.classList.contains('fahar-header-switchable')) {
				return;
			}

			const shown = document.body.classList.toggle('fahar-site-header-shown');
			const target = shown
				? header.querySelector('.fahar-header__switch')
				: document.querySelector('.fahar-explore__switch');

			header.classList.remove('fahar-header--tucked');
			window.setTimeout(() => target?.focus({ preventScroll: true }), 60);
		});
	};

	/* The current page, marked in the menu, the drawer and the panels after each new view. */
	const markCurrent = () => {
		const here = (url) => {
			try {
				const target = new URL(url, window.location.href);

				return target.origin === window.location.origin && target.pathname.replace(/\/$/, '') === window.location.pathname.replace(/\/$/, '');
			} catch (error) {
				return false;
			}
		};

		document.querySelectorAll('.fahar-header a[href], .fahar-drawer a[href]').forEach((link) => {
			if (here(link.href)) {
				link.setAttribute('aria-current', 'page');
			} else {
				link.removeAttribute('aria-current');
			}
		});

		header.querySelectorAll('.fahar-header__menu > .fahar-header__item').forEach((item) => {
			const toggle = item.querySelector('[data-fahar-panel-toggle]');
			const panel = toggle && document.getElementById(toggle.getAttribute('aria-controls'));
			const current = Boolean(item.querySelector('[aria-current="page"]') || (panel && panel.querySelector('[aria-current="page"]')));

			item.classList.toggle('fahar-header__item--current', current);
		});
	};

	const panels = initPanels();
	initSwitch();
	initPortfolioPanel();
	initImages();
	initSheets();
	initSearch();
	const resetScroll = initScroll(panels.isOpen);

	document.addEventListener('fahar:view', () => {
		panels.closeAll();
		document.querySelectorAll('.fahar-drawer[open], .fahar-header-search[open]').forEach((sheet) => sheet.close());
		markCurrent();
		resetScroll();
	});
})();
