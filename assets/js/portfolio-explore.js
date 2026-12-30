/**
 * Progressive masonry, filtering, and loading behavior for Fahar feeds.
 *
 * Explore and the blog archive share this loader. The grid a feed paginates is
 * marked `data-fahar-feed-grid`; masonry is a separate opt-in, so the blog can
 * use the same progressive loading with a uniform grid.
 */
(() => {
	'use strict';

	const gridSelector = '[data-fahar-masonry]';
	const feedGridSelector = '[data-fahar-feed-grid]';
	const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
	const cardSelector = '.fahar-portfolio-card';
	const exploreSelector = '[data-fahar-explore]';
	const searchRootSelector = '[data-fahar-search-suggest]';
	const infiniteFeedSelector = '[data-fahar-infinite-feed]';
	const initializedGrids = new WeakSet();
	const resizeObservers = new WeakMap();
	const masonryControllers = new WeakMap();

	/*
	 * Page-wide listeners end with their view: the page shell (app-shell.js)
	 * aborts its signal when it swaps in the next page, so a later view never
	 * inherits them.
	 */
	const viewSignal = () => (window.faharApp ? window.faharApp.signal : undefined);
	const listen = (target, type, handler, options = {}) => {
		const signal = viewSignal();

		target.addEventListener(type, handler, signal ? { ...options, signal } : options);
	};

	const getCards = (grid) => Array.from(grid.children).filter((child) => child.matches(cardSelector));

	/**
	 * Clear a card's skeleton once its image has loaded (or failed, so the
	 * placeholder never shimmers forever). CSS fades the image in.
	 */
	const markCardLoaded = (card) => {
		const media = card.querySelector('.fahar-portfolio-card__media');

		if (!media || media.classList.contains('is-loaded')) {
			return;
		}

		const image = media.querySelector('img');
		const done = () => media.classList.add('is-loaded');

		if (!image || (image.complete && image.naturalWidth)) {
			done();
			return;
		}

		image.addEventListener('load', done, { once: true });
		image.addEventListener('error', done, { once: true });
	};

	/**
	 * Swap an image that fails to load for its frame's placeholder, so a dead
	 * link reads as "no picture" rather than a broken glyph or an empty box.
	 * A suggestion thumbnail is replaced outright; other frames keep the image
	 * element and show the placeholder surface behind it.
	 */
	const imageFrameSelector = '.fahar-portfolio-card__media, .fahar-cs-media__slide, .fahar-chip__media';

	const markImageFailed = (image) => {
		if (image.matches('.fahar-search-suggestion__thumbnail')) {
			const placeholder = document.createElement('span');
			placeholder.className = 'fahar-search-suggestion__placeholder';
			placeholder.setAttribute('aria-hidden', 'true');
			image.replaceWith(placeholder);
			return;
		}

		const frame = image.closest(imageFrameSelector);

		if (frame) {
			frame.classList.add('is-failed', 'is-loaded');
		}
	};

	// `error` does not bubble, so it is caught on the way down.
	document.addEventListener('error', (event) => {
		if (event.target instanceof HTMLImageElement) {
			markImageFailed(event.target);
		}
	}, true);

	/**
	 * Keep the side panel clear of whatever floats at the bottom of the screen.
	 *
	 * The site's call button and the tab bar are fixed, so the panel is capped
	 * at the distance to the topmost of them rather than to the viewport edge.
	 */
	const initializeSidePanel = () => {
		const panel = document.querySelector('[data-fahar-side-panel]');

		if (!panel) {
			return null;
		}

		const floaters = Array.from(document.querySelectorAll('.glass-calltrap, #glassCalltrapLink, .fahar-mobile-nav'));
		let lastSpace = -1;

		return () => {
			if (!panel.offsetParent) {
				return;
			}

			const limit = floaters.reduce((lowest, floater) => {
				const top = floater.getBoundingClientRect().top;

				return top > 0 && top < lowest ? top : lowest;
			}, window.innerHeight);
			const space = Math.max(200, Math.round(limit - panel.getBoundingClientRect().top - 16));

			if (space !== lastSpace) {
				lastSpace = space;
				panel.style.setProperty('--fahar-panel-space', `${space}px`);
			}
		};
	};

	/**
	 * Open a card like an app screen: a skeleton of the case study appears the
	 * instant the card is tapped, while the browser fetches the page.
	 */
	const initializePageSkeleton = () => {
		let skeleton = null;

		listen(document, 'click', (event) => {
			const link = event.target instanceof Element ? event.target.closest('a.fahar-portfolio-card__link') : null;

			if (
				!link
				|| event.defaultPrevented
				|| 0 !== event.button
				|| event.metaKey || event.ctrlKey || event.shiftKey || event.altKey
				|| (link.target && '_self' !== link.target)
				|| new URL(link.href, window.location.href).origin !== window.location.origin
				|| link.closest('[data-fahar-blog-feed]')
			) {
				return;
			}

			if (!skeleton) {
				skeleton = document.createElement('div');
				skeleton.className = 'fahar-page-skeleton';
				skeleton.setAttribute('aria-hidden', 'true');
				skeleton.innerHTML = '<span class="fahar-skeleton fahar-page-skeleton__media"></span>'
					+ '<span class="fahar-page-skeleton__body">'
					+ '<span class="fahar-skeleton fahar-page-skeleton__line"></span>'
					+ '<span class="fahar-skeleton fahar-page-skeleton__line"></span>'
					+ '<span class="fahar-skeleton fahar-page-skeleton__line"></span>'
					+ '</span>';
			}

			document.body.append(skeleton);
		});

		// Coming back from the case study restores this page from the back/forward cache.
		listen(window, 'pageshow', () => {
			if (skeleton) {
				skeleton.remove();
			}
		});
	};

	const initializeGrid = (grid) => {
		if (initializedGrids.has(grid)) {
			return masonryControllers.get(grid) || null;
		}

		const cards = getCards(grid);

		if (!cards.length) {
			return;
		}

		grid.classList.add('is-masonry');

		const initialStyles = window.getComputedStyle(grid);
		const initialRowSize = Number.parseFloat(initialStyles.gridAutoRows);

		if (!Number.isFinite(initialRowSize) || initialRowSize <= 0) {
			grid.classList.remove('is-masonry');
			return;
		}

		initializedGrids.add(grid);

		let frameId = 0;
		let layoutAll = false;
		const pendingCards = new Set();

		const layout = () => {
			frameId = 0;

			const styles = window.getComputedStyle(grid);
			const rowSize = Number.parseFloat(styles.gridAutoRows);
			const rowGap = Number.parseFloat(styles.rowGap) || 0;

			if (!Number.isFinite(rowSize) || rowSize <= 0) {
				return;
			}

			const cardsToLayout = layoutAll ? getCards(grid) : Array.from(pendingCards);
			layoutAll = false;
			pendingCards.clear();
			const measurements = cardsToLayout.map((card) => ({
				card,
				height: card.getBoundingClientRect().height,
			}));

			measurements.forEach(({ card, height }) => {
				if (!Number.isFinite(height) || height <= 0) {
					card.style.removeProperty('grid-row-end');
					return;
				}

				const span = Math.max(1, Math.ceil((height + rowGap) / (rowSize + rowGap)));
				card.style.gridRowEnd = `span ${span}`;
			});
		};

		const scheduleLayout = (cardsToLayout = null) => {
			if (cardsToLayout) {
				cardsToLayout.forEach((card) => pendingCards.add(card));
			} else {
				layoutAll = true;
			}

			if (!frameId) {
				frameId = window.requestAnimationFrame(layout);
			}
		};

		let resizeObserver = null;
		let gridInlineSize = grid.getBoundingClientRect().width;

		if ('ResizeObserver' in window) {
			resizeObserver = new window.ResizeObserver((entries) => {
				const gridEntry = entries.find((entry) => entry.target === grid);

				if (gridEntry) {
					const nextInlineSize = grid.getBoundingClientRect().width;

					if (Math.abs(nextInlineSize - gridInlineSize) >= 0.5) {
						gridInlineSize = nextInlineSize;
						scheduleLayout();
						return;
					}
				}

				const resizedCards = entries
					.map((entry) => entry.target)
					.filter((target) => target !== grid);

				if (resizedCards.length) {
					scheduleLayout(resizedCards);
				}
			});
			resizeObserver.observe(grid);
			resizeObservers.set(grid, resizeObserver);
		} else {
			let resizeTimer = 0;

			listen(window, 'resize', () => {
				window.clearTimeout(resizeTimer);
				resizeTimer = window.setTimeout(scheduleLayout, 120);
			}, { passive: true });
		}

		const registerCards = (newCards) => {
			const validCards = Array.from(newCards).filter((card) => card.matches(cardSelector));

			validCards.forEach((card) => {
				card.querySelectorAll('img').forEach((image) => {
					if (!image.complete) {
						image.addEventListener('load', () => scheduleLayout([card]), { once: true });
						image.addEventListener('error', () => scheduleLayout([card]), { once: true });
					}
				});

				if (resizeObserver) {
					resizeObserver.observe(card);
				}
			});

			scheduleLayout(validCards);
		};

		const controller = { registerCards, scheduleLayout };
		masonryControllers.set(grid, controller);
		registerCards(cards);
		return controller;
	};

	const initializeInfiniteFeed = (explore) => {
		const feed = explore.querySelector(infiniteFeedSelector);
		const grid = feed ? feed.querySelector(feedGridSelector) : null;
		const controls = feed ? feed.querySelector('[data-fahar-load-controls]') : null;
		const link = controls ? controls.querySelector('[data-fahar-load-more]') : null;

		if (!feed || !grid || !controls) {
			return null;
		}

		const masonry = grid.matches(gridSelector) ? initializeGrid(grid) : null;
		const status = controls.querySelector('[data-fahar-load-status]');
		const initialLocation = window.location.href;
		const loadMoreLabel = link ? link.textContent : '';
		const loadedIds = new Set();
		let currentPage = Number.parseInt(feed.dataset.currentPage || '1', 10);
		let nextUrl = link ? link.href : '';
		let inFlight = null;
		let controller = null;
		let observer = null;
		let hasMore = Boolean(nextUrl);

		const registerPageCards = (cards, page) => {
			cards.forEach((card) => {
				markCardLoaded(card);
				card.dataset.faharPortfolioPage = String(page);
				const portfolioId = card.dataset.faharPortfolioId;

				if (portfolioId) {
					loadedIds.add(portfolioId);
				}
			});
		};

		registerPageCards(getCards(grid), currentPage);

		const setStatus = (message) => {
			if (status) {
				status.textContent = message;
			}
		};

		const stop = () => {
			hasMore = false;
			nextUrl = '';
			feed.classList.remove('is-loading', 'has-error');
			feed.classList.add('is-complete');
			if (link) {
				link.hidden = true;
			}
			if (observer) {
				observer.disconnect();
			}
			setStatus(feed.dataset.endMessage || '');
		};

		const requestNextPage = async () => {
			if (!hasMore || !nextUrl || window.location.href !== initialLocation) {
				return false;
			}

			const requestUrl = new URL(nextUrl, window.location.href);
			requestUrl.searchParams.set('fahar_partial', '1');
			controller = 'AbortController' in window ? new window.AbortController() : null;
			feed.classList.remove('has-error');
			feed.classList.add('is-loading');
			setStatus(feed.dataset.loadingMessage || '');
			if (observer) {
				observer.unobserve(controls);
			}
			if (link) {
				link.setAttribute('aria-disabled', 'true');
			}

			try {
				const response = await window.fetch(requestUrl.href, {
					credentials: 'same-origin',
					headers: { Accept: 'application/json' },
					signal: controller ? controller.signal : undefined,
				});

				if (!response.ok) {
					throw new Error(`Explore request failed with ${response.status}`);
				}

				const payload = await response.json();
				const page = Number.parseInt(payload.page, 10);

				if (
					window.location.href !== initialLocation
					|| !Number.isInteger(page)
					|| page !== currentPage + 1
					|| typeof payload.html !== 'string'
				) {
					throw new Error('Invalid Explore response');
				}

				const template = document.createElement('template');
				template.innerHTML = payload.html.trim();
				const cards = Array.from(template.content.children).filter((card) => {
					const portfolioId = card.dataset.faharPortfolioId;
					return card.matches(cardSelector) && portfolioId && !loadedIds.has(portfolioId);
				});
				const responseNextUrl = 'string' === typeof payload.next_url ? payload.next_url : '';
				const responseHasMore = Boolean(payload.has_more && responseNextUrl);
				let validatedNextUrl = '';

				if (responseHasMore) {
					const parsedNextUrl = new URL(responseNextUrl, window.location.href);
					const exploreUrl = new URL(initialLocation);
					const stateKeys = ['portfolio_search', 'portfolio_category', 'portfolio_tag', 'portfolio_other', 'portfolio_sort'];
					const hasMatchingState = stateKeys.every((key) => parsedNextUrl.searchParams.get(key) === exploreUrl.searchParams.get(key));

					if (
						parsedNextUrl.origin !== window.location.origin
						|| parsedNextUrl.pathname.replace(/\/+$/, '') !== exploreUrl.pathname.replace(/\/+$/, '')
						|| !hasMatchingState
						|| Number.parseInt(parsedNextUrl.searchParams.get('fahar_page') || '', 10) !== page + 1
					) {
						throw new Error('Invalid feed next URL');
					}

					validatedNextUrl = parsedNextUrl.href;
				}

				currentPage = page;
				feed.dataset.currentPage = String(page);
				nextUrl = validatedNextUrl;
				hasMore = responseHasMore;

				if (cards.length) {
					registerPageCards(cards, page);
					const fragment = document.createDocumentFragment();
					cards.forEach((card) => fragment.append(card));
					grid.append(fragment);
					if (masonry) {
						masonry.registerCards(cards);
					}
				}

				setStatus((feed.dataset.loadedMessage || '%d').replace('%d', String(cards.length)));

				if (!hasMore) {
					stop();
				} else if (link) {
					link.href = nextUrl;
					link.textContent = loadMoreLabel;
				}

				return true;
			} catch (error) {
				if ('AbortError' === error.name) {
					return false;
				}

				feed.classList.add('has-error');
				setStatus(feed.dataset.errorMessage || '');
				if (link) {
					link.hidden = false;
					link.textContent = feed.dataset.retryLabel || link.textContent;
				}
				return false;
			} finally {
				feed.classList.remove('is-loading');
				if (link) {
					link.removeAttribute('aria-disabled');
				}
				controller = null;
			}
		};

		const loadNextPage = () => {
			if (inFlight) {
				return inFlight;
			}

			inFlight = requestNextPage().finally(() => {
				inFlight = null;
				if (observer && hasMore && !feed.classList.contains('has-error')) {
					observer.observe(controls);
				}
			});
			return inFlight;
		};

		const loadThroughPage = async (targetPage, shouldContinue) => {
			while (currentPage < targetPage && hasMore && shouldContinue()) {
				const loaded = await loadNextPage();
				if (!loaded) {
					break;
				}
			}
		};

		const abortPendingRequest = () => {
			if (controller) {
				controller.abort();
			}
		};

		explore.addEventListener('click', (event) => {
			if (event.defaultPrevented || !(event.target instanceof Element)) {
				return;
			}

			const navigationLink = event.target.closest('a[href]');

			if (navigationLink && navigationLink !== link) {
				abortPendingRequest();
			}
		});
		explore.addEventListener('submit', abortPendingRequest);
		listen(window, 'pagehide', abortPendingRequest, { once: true });
		viewSignal()?.addEventListener('abort', abortPendingRequest, { once: true });

		if (link) {
			feed.classList.add('is-enhanced');
			link.addEventListener('click', (event) => {
				event.preventDefault();
				feed.classList.remove('has-error');
				loadNextPage();
			});

			if ('IntersectionObserver' in window) {
				feed.classList.add('is-automatic');
				observer = new window.IntersectionObserver((entries) => {
					if (entries.some((entry) => entry.isIntersecting)) {
						loadNextPage();
					}
				}, { rootMargin: '800px 0px' });
				observer.observe(controls);
			}
		}

		return {
			getCurrentPage: () => currentPage,
			loadThroughPage,
		};
	};

	const initializeRealtimeSearch = (root) => {
		const input = root.querySelector('[data-fahar-search-input]');
		const listbox = root.querySelector('[data-fahar-search-listbox]');
		const status = root.querySelector('[data-fahar-search-status]');
		const endpoint = root.dataset.endpoint;
		const errorMessage = root.dataset.errorMessage;

		if (!input || !listbox || !status || !endpoint) {
			return;
		}

		let debounceTimer = 0;
		let controller = null;
		let requestSequence = 0;
		let activeIndex = -1;
		let options = [];

		const closeList = () => {
			activeIndex = -1;
			options = [];
			listbox.replaceChildren();
			listbox.hidden = true;
			input.setAttribute('aria-expanded', 'false');
			input.removeAttribute('aria-activedescendant');
		};

		const setStatus = (message = '') => {
			status.textContent = message;
		};

		const setActiveOption = (nextIndex) => {
			if (!options.length) {
				return;
			}

			activeIndex = (nextIndex + options.length) % options.length;

			options.forEach((option, index) => {
				option.setAttribute('aria-selected', String(index === activeIndex));
			});

			input.setAttribute('aria-activedescendant', options[activeIndex].id);
			options[activeIndex].scrollIntoView({ block: 'nearest' });
		};

		const renderResults = (items) => {
			closeList();

			items.forEach((item, index) => {
				if (!item || typeof item.title !== 'string' || typeof item.url !== 'string') {
					return;
				}

				let destination;

				try {
					destination = new URL(item.url, window.location.href);
				} catch (error) {
					return;
				}

				if (!['http:', 'https:'].includes(destination.protocol)) {
					return;
				}

				const option = document.createElement('li');
				const link = document.createElement('a');
				const visual = document.createElement('span');
				const text = document.createElement('span');
				const title = document.createElement('span');

				option.className = 'fahar-search-suggestion';
				// Destinations (a category, a sub-category) read differently from one project.
				if (item.is_term) {
					option.classList.add('fahar-search-suggestion--term');
				}
				option.setAttribute('role', 'none');
				link.className = 'fahar-search-suggestion__link';
				link.href = destination.href;
				link.tabIndex = -1;
				link.id = `${listbox.id}-option-${index}`;
				link.setAttribute('role', 'option');
				link.setAttribute('aria-selected', 'false');
				text.className = 'fahar-search-suggestion__text';
				title.className = 'fahar-search-suggestion__title';
				title.textContent = item.title;
				text.append(title);

				if (item.thumbnail && typeof item.thumbnail.url === 'string') {
					const image = document.createElement('img');
					image.className = 'fahar-search-suggestion__thumbnail';
					image.src = item.thumbnail.url;
					image.alt = typeof item.thumbnail.alt === 'string' ? item.thumbnail.alt : '';
					image.loading = 'lazy';
					image.decoding = 'async';
					if (Number.isInteger(item.thumbnail.width)) {
						image.width = item.thumbnail.width;
					}
					if (Number.isInteger(item.thumbnail.height)) {
						image.height = item.thumbnail.height;
					}
					visual.append(image);
				} else {
					const placeholder = document.createElement('span');
					placeholder.className = 'fahar-search-suggestion__placeholder';
					placeholder.setAttribute('aria-hidden', 'true');
					visual.append(placeholder);
				}

				if (typeof item.type_label === 'string' && item.type_label) {
					const type = document.createElement('span');
					type.className = 'fahar-search-suggestion__type';
					type.textContent = item.type_label;
					text.append(type);
				}

				link.append(visual, text);
				option.append(link);
				listbox.append(option);
			});

			options = Array.from(listbox.querySelectorAll('[role="option"]'));

			if (!options.length) {
				setStatus(root.dataset.emptyMessage || '');
				return;
			}

			setStatus();
			listbox.hidden = false;
			input.setAttribute('aria-expanded', 'true');
		};

		const requestSuggestions = async (query) => {
			const sequence = ++requestSequence;

			if (controller) {
				controller.abort();
			}

			controller = 'AbortController' in window ? new AbortController() : null;
			closeList();
			setStatus(root.dataset.loadingMessage || '');

			try {
				const url = new URL(endpoint, window.location.href);
				url.searchParams.set('search', query);
				url.searchParams.set('limit', '10');

				const response = await window.fetch(url.href, {
					headers: { Accept: 'application/json' },
					signal: controller ? controller.signal : undefined,
				});

				if (!response.ok) {
					throw new Error(`Suggestion request failed with ${response.status}`);
				}

				const items = await response.json();

				if (sequence !== requestSequence || input.value.trim() !== query) {
					return;
				}

				renderResults(Array.isArray(items) ? items : []);
			} catch (error) {
				if (error && error.name === 'AbortError') {
					return;
				}

				if (sequence === requestSequence) {
					closeList();
					setStatus(errorMessage || '');
				}
			}
		};

		input.addEventListener('input', () => {
			window.clearTimeout(debounceTimer);
			requestSequence += 1;
			if (controller) {
				controller.abort();
			}
			closeList();
			setStatus();

			const query = input.value.trim();
			if (query.length < 2) {
				return;
			}

			debounceTimer = window.setTimeout(() => requestSuggestions(query), 250);
		});

		input.addEventListener('keydown', (event) => {
			if ('ArrowDown' === event.key && options.length) {
				event.preventDefault();
				setActiveOption(activeIndex + 1);
			} else if ('ArrowUp' === event.key && options.length) {
				event.preventDefault();
				setActiveOption(activeIndex - 1);
			} else if ('Enter' === event.key && 0 <= activeIndex && options[activeIndex]) {
				event.preventDefault();
				window.location.assign(options[activeIndex].href);
			} else if ('Escape' === event.key && (!listbox.hidden || status.textContent)) {
				event.preventDefault();
				requestSequence += 1;
				if (controller) {
					controller.abort();
				}
				closeList();
				setStatus();
			}
		});

		root.addEventListener('focusout', () => {
			window.setTimeout(() => {
				if (!root.contains(document.activeElement)) {
					requestSequence += 1;
					if (controller) {
						controller.abort();
					}
					closeList();
				}
			}, 0);
		});

		listen(document, 'pointerdown', (event) => {
			if (!(event.target instanceof Node) || root.contains(event.target)) {
				return;
			}

			window.clearTimeout(debounceTimer);
			requestSequence += 1;
			if (controller) {
				controller.abort();
			}
			closeList();
			setStatus();
		});

		root.addEventListener('submit', () => {
			window.clearTimeout(debounceTimer);
			if (controller) {
				controller.abort();
			}
		});
	};

	/**
	 * Let a pointer user page through the category strip.
	 *
	 * Touch simply swipes it, so the arrows only appear once the strip is
	 * actually wider than its container.
	 */
	const initializeCategoryCarousel = (carousel) => {
		const track = carousel.querySelector('[data-fahar-carousel-track]');
		const previous = carousel.querySelector('[data-fahar-carousel-prev]');
		const next = carousel.querySelector('[data-fahar-carousel-next]');

		if (!track || !previous || !next) {
			return;
		}

		const sync = () => {
			// scrollLeft runs negative in RTL, so distances are compared as magnitudes.
			const maxScroll = track.scrollWidth - track.clientWidth;
			const position = Math.abs(track.scrollLeft);
			const overflows = maxScroll > 1;

			previous.hidden = !overflows;
			next.hidden = !overflows;
			previous.disabled = position <= 1;
			next.disabled = position >= maxScroll - 1;
		};

		const step = (direction) => {
			const isRtl = 'rtl' === window.getComputedStyle(track).direction;
			const distance = track.clientWidth * 0.8 * direction * (isRtl ? -1 : 1);

			track.scrollBy({ left: distance, behavior: reducedMotion.matches ? 'auto' : 'smooth' });
		};

		previous.addEventListener('click', () => step(-1));
		next.addEventListener('click', () => step(1));
		track.addEventListener('scroll', sync, { passive: true });
		listen(window, 'resize', sync, { passive: true });
		sync();
	};

	/**
	 * On the discovery feeds the site header belongs to the top of the page only.
	 *
	 * It is not a scroll-direction header: scrolling up does not bring it back.
	 * The visitor gets it at the very top of the document and nowhere else, so
	 * the feed keeps the full viewport once they have started browsing. State is
	 * therefore a pure function of scroll position — nothing to debounce, and no
	 * direction to track.
	 */
	const initializeCollapsingHeader = () => {
		const body = document.body;

		if (!body.classList.contains('fahar-collapsing-header')) {
			return;
		}

		// A switchable site header waits off screen and is not the strip's concern.
		const header = body.classList.contains('fahar-header-switchable')
			? null
			: document.querySelector('.fahar-header, .elementor-location-header');
		const updateSidePanel = initializeSidePanel();
		// Fractional scroll positions and rubber-band overscroll should still
		// count as "the top"; anything past this is browsing.
		const topThreshold = 8;

		const update = () => {
			const atTop = window.scrollY <= topThreshold;

			body.classList.toggle('fahar-header-hidden', !atTop);

			if (updateSidePanel) {
				updateSidePanel();
			}

			let offset = 0;

			if (atTop && header) {
				const styles = window.getComputedStyle(header);
				const stuck = header.querySelector('.elementor-sticky--active');

				// Only a header that is actually pinned displaces the strip.
				if (stuck || 'fixed' === styles.position || 'sticky' === styles.position) {
					offset = header.getBoundingClientRect().height;
				}
			}

			document.documentElement.style.setProperty('--fahar-header-offset', `${Math.round(offset)}px`);
		};

		// One layout read per frame at most; scroll fires far more often than that.
		let frameId = 0;
		const schedule = () => {
			if (!frameId) {
				frameId = window.requestAnimationFrame(() => {
					frameId = 0;
					update();
				});
			}
		};

		listen(window, 'scroll', schedule, { passive: true });
		listen(window, 'resize', schedule, { passive: true });
		update();
	};

	/**
	 * Remember this Explore view — its category, other category and search —
	 * as the place a case study's back button returns to. Case studies opened
	 * from one another never overwrite it, so the way back always leads to the
	 * listing the visitor started from. Per tab, like the history it stands in for.
	 */
	const rememberReturnPoint = () => {
		if (!document.querySelector('[data-fahar-return-point]')) {
			return;
		}

		try {
			window.sessionStorage.setItem('fahar-portfolio-return', window.location.href);
		} catch (error) {
			// Storage can be unavailable (private mode, blocked site data); back then falls back to Explore.
		}
	};

	const initialize = () => {
		rememberReturnPoint();

		// Images that failed before this script ran.
		document.querySelectorAll('img').forEach((image) => {
			if (image.complete && !image.naturalWidth && image.currentSrc) {
				markImageFailed(image);
			}
		});

		document.querySelectorAll(cardSelector).forEach(markCardLoaded);
		document.querySelectorAll(gridSelector).forEach(initializeGrid);
		initializePageSkeleton();
		document.querySelectorAll(searchRootSelector).forEach(initializeRealtimeSearch);
		document.querySelectorAll('[data-fahar-carousel]').forEach(initializeCategoryCarousel);
		initializeCollapsingHeader();

		const explore = document.querySelector(exploreSelector);

		if (explore) {
			initializeInfiniteFeed(explore);
		}
	};

	// Runs on the first page, then again for each view the page shell swaps in (app-shell.js).
	document.addEventListener('fahar:view', initialize);

	if ('loading' === document.readyState) {
		document.addEventListener('DOMContentLoaded', initialize, { once: true });
	} else {
		initialize();
	}
})();
