/**
 * Case study: media slider, deferred video players, and share.
 *
 * Slides are rendered by PHP, so this script only adds interaction on top of a
 * gallery that already works with scroll-snap and anchor-linked dots. The one
 * exception is a provider <script> inside the post content: those players only
 * exist after the provider injects them, so a late embed is lifted into the
 * slider when it appears.
 */
(() => {
	'use strict';

	const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

	const scrollToSlide = (slide) => {
		slide.scrollIntoView({
			behavior: reducedMotion.matches ? 'auto' : 'smooth',
			block: 'nearest',
			inline: 'start',
		});
	};

	/** A container holding a provider <script> is never empty: the player arrives later. */
	const holdsEmbedScript = (element) => Boolean(element.querySelector('script'));

	const isEmptyAfterExtraction = (element) =>
		!element.querySelector('img, iframe, video') &&
		!holdsEmbedScript(element) &&
		'' === element.textContent.trim();

	const initSlider = (root) => {
		const region = root.querySelector('[data-fahar-media]');
		const viewport = root.querySelector('[data-fahar-media-viewport]');

		if (!region || !viewport) {
			return;
		}

		const slides = Array.from(viewport.querySelectorAll('[data-fahar-media-slide]'));

		// Clear each slide's skeleton once its picture has loaded (or failed).
		slides.forEach((slide) => {
			const image = slide.querySelector('img');
			const done = () => slide.classList.add('is-loaded');

			if (!image || (image.complete && image.naturalWidth)) {
				done();
			} else {
				image.addEventListener('load', done, { once: true });
				image.addEventListener('error', done, { once: true });
			}
		});

		if (!slides.length) {
			region.hidden = true;
			return;
		}

		const previous = region.querySelector('[data-fahar-media-prev]');
		const next = region.querySelector('[data-fahar-media-next]');
		const dotList = region.querySelector('[data-fahar-media-dots]');
		const counter = region.querySelector('[data-fahar-media-current]');
		const dots = dotList ? Array.from(dotList.querySelectorAll('[data-fahar-media-dot]')) : [];
		let current = 0;
		let observer = null;

		region.classList.add('is-ready');

		const syncControls = () => {
			const total = slides.length;

			region.classList.toggle('has-multiple', total > 1);

			if (previous) {
				previous.disabled = 0 === current;
			}

			if (next) {
				next.disabled = current === total - 1;
			}

			dots.forEach((dot, index) => {
				dot.classList.toggle('is-active', index === current);
			});

			if (counter) {
				counter.textContent = (current + 1).toLocaleString(document.documentElement.lang || undefined);
			}
		};

		const goTo = (index) => {
			current = Math.max(0, Math.min(slides.length - 1, index));
			scrollToSlide(slides[current]);
			syncControls();
		};

		const addDot = (index) => {
			if (!dotList) {
				return;
			}

			const dot = document.createElement('button');
			dot.type = 'button';
			dot.className = 'fahar-cs-media__dot';
			dot.setAttribute('data-fahar-media-dot', '');
			dot.setAttribute('aria-label', (index + 1).toLocaleString(document.documentElement.lang || undefined));
			dot.addEventListener('click', () => goTo(index));
			dotList.append(dot);
			dots.push(dot);
		};

		dots.forEach((dot, index) => {
			dot.addEventListener('click', (event) => {
				// The href keeps the dots working without JS; smooth scrolling replaces the jump.
				event.preventDefault();
				goTo(index);
			});
		});

		if (previous) {
			previous.addEventListener('click', () => goTo(current - 1));
		}

		if (next) {
			next.addEventListener('click', () => goTo(current + 1));
		}

		region.addEventListener('keydown', (event) => {
			if ('ArrowLeft' !== event.key && 'ArrowRight' !== event.key) {
				return;
			}

			event.preventDefault();

			// In RTL the left arrow advances; in LTR the right arrow does.
			const isRtl = 'rtl' === window.getComputedStyle(region).direction;
			const forwardKey = isRtl ? 'ArrowLeft' : 'ArrowRight';

			goTo(current + (event.key === forwardKey ? 1 : -1));
		});

		if ('IntersectionObserver' in window) {
			observer = new window.IntersectionObserver(
				(entries) => {
					entries.forEach((entry) => {
						if (!entry.isIntersecting || entry.intersectionRatio <= 0.6) {
							return;
						}

						const index = slides.indexOf(entry.target);

						if (index >= 0) {
							current = index;
							syncControls();
						}
					});
				},
				{ root: viewport, threshold: [0.1, 0.6] }
			);

			slides.forEach((slide) => observer.observe(slide));
		}

		syncControls();

		// Slides lifted in later must be observed too, or swiping to them never updates the controls.
		const observe = (slide) => {
			if (observer) {
				observer.observe(slide);
			}
		};

		return { slides, viewport, addDot, syncControls, observe };
	};

	/** Swap a video facade for the provider frame only once the visitor asks for it. */
	const initVideoFacades = (root) => {
		root.querySelectorAll('[data-fahar-media-video]').forEach((holder) => {
			const embedUrl = holder.dataset.faharVideoEmbed;
			const trigger = holder.querySelector('[data-fahar-media-play]');

			if (!embedUrl || !trigger) {
				return;
			}

			trigger.addEventListener('click', (event) => {
				event.preventDefault();

				const frame = document.createElement('iframe');
				frame.src = embedUrl;
				frame.className = 'fahar-cs-media__frame';
				frame.setAttribute('allow', 'autoplay; fullscreen; picture-in-picture');
				frame.setAttribute('allowfullscreen', '');
				frame.setAttribute('loading', 'lazy');
				frame.setAttribute('title', document.title);

				holder.replaceChildren(frame);
			});
		});
	};

	/**
	 * Providers inject their player into the content after load, so watch for a
	 * late frame and move it into the slider rather than leaving it stranded.
	 */
	const initContentEmbedLift = (root, slider) => {
		const content = root.querySelector('[data-fahar-content]');

		if (!content || !slider || !holdsEmbedScript(content) || !('MutationObserver' in window)) {
			return;
		}

		const watcher = new window.MutationObserver(() => {
			const frame = content.querySelector('iframe');

			if (!frame) {
				return;
			}

			watcher.disconnect();

			const holder = frame.closest('.elementor-widget-container, figure, p, div') || frame;
			const slide = document.createElement('figure');
			slide.className = 'fahar-cs-media__slide is-loaded';
			slide.setAttribute('data-fahar-media-slide', '');
			slide.append(holder);

			slider.viewport.append(slide);
			slider.slides.push(slide);
			slider.observe(slide);
			slider.addDot(slider.slides.length - 1);

			if (isEmptyAfterExtraction(content)) {
				content.hidden = true;
			}

			slider.syncControls();
		});

		watcher.observe(content, { childList: true, subtree: true });
	};

	const attachmentIdOf = (element) => {
		const match = /(?:^|\s)wp-image-(\d+)(?:\s|$)/.exec(element.className || '');

		return match ? match[1] : '';
	};

	/** Compare media by path, so a cache-buster or a second domain is not a second file. */
	const filePathOf = (url) => {
		try {
			return new URL(url, window.location.href).pathname;
		} catch (error) {
			return '';
		}
	};

	/**
	 * Drop the pictures and films the slider now owns from the body copy.
	 *
	 * PHP reads its slides from the same gallery widgets, so leaving them in the
	 * body renders every project photo twice. Media written straight into a text
	 * widget is removed node by node instead, because the prose around it has to
	 * stay. Text, headings and provider embeds are left alone.
	 */
	const dedupeContentGalleries = (root, slider) => {
		const content = root.querySelector('[data-fahar-content]');

		if (!content || !slider) {
			return;
		}

		// PHP names each slide's source on the slide itself; core's markup carries no attachment ID.
		const sliderImages = new Set(
			Array.from(slider.viewport.querySelectorAll('[data-fahar-media-id]')).map(
				(slide) => slide.dataset.faharMediaId
			)
		);
		const sliderFiles = new Set(
			Array.from(slider.viewport.querySelectorAll('[data-fahar-media-src]'))
				.map((slide) => filePathOf(slide.dataset.faharMediaSrc))
				.filter(Boolean)
		);

		// Drop the wrapper only when the media was all it held, or the prose loses its paragraph.
		const removeMedia = (element, wrapperSelector) => {
			const holder = element.closest(wrapperSelector);

			if (holder && holder !== element && '' === holder.textContent.trim()) {
				holder.remove();
				return;
			}

			element.remove();
		};

		content.querySelectorAll('img').forEach((image) => {
			const id = attachmentIdOf(image);

			if (id && sliderImages.has(id)) {
				removeMedia(image, 'figure, p, div');
			}
		});

		content.querySelectorAll('video').forEach((video) => {
			const source = video.getAttribute('src') || (video.querySelector('source') || {}).src || '';

			if (sliderFiles.has(filePathOf(source))) {
				removeMedia(video, '.wp-video, .mejs-container, figure, p');
			}
		});

		content
			.querySelectorAll(
				'.elementor-widget-gallery, .elementor-widget-image-gallery, .elementor-widget-image-carousel, .elementor-widget-media-carousel, .elementor-widget-image'
			)
			.forEach((widget) => {
				if (!holdsEmbedScript(widget)) {
					widget.remove();
				}
			});

		// The page title is already the caption's h1; a builder heading repeating it reads as a stutter.
		const title = root.querySelector('.fahar-cs-title');
		const titleText = title ? title.textContent.trim() : '';

		content.querySelectorAll('.elementor-widget-heading').forEach((widget) => {
			if (titleText && widget.textContent.trim() === titleText) {
				widget.remove();
			}
		});

		// PHP already rebuilt the provider frame as a slide, so the inline copy
		// the provider script is about to inject would be a second player.
		if (root.querySelector('[data-fahar-media-video]')) {
			content.querySelectorAll('script[src]').forEach((script) => {
				if (!/aparat\.com|youtube\.com|youtu\.be|vimeo\.com/i.test(script.src)) {
					return;
				}

				const holder = script.closest('.elementor-widget, figure, p') || script;
				holder.remove();
			});
		}

		if (isEmptyAfterExtraction(content)) {
			content.hidden = true;
		}
	};

	/**
	 * Point the back button at the Explore view the visitor came from (stored
	 * by portfolio-explore.js), not the unfiltered Explore. When that view is
	 * the page right behind this one, step back through history instead, so
	 * the feed comes back where it was scrolled to.
	 */
	const initBack = (root) => {
		const link = root.querySelector('[data-fahar-back]');
		let stored = '';

		if (!link) {
			return;
		}

		try {
			stored = window.sessionStorage.getItem('fahar-portfolio-return') || '';
		} catch (error) {
			return;
		}

		let target;

		try {
			target = new URL(stored, window.location.href);
		} catch (error) {
			return;
		}

		if (!stored || target.origin !== window.location.origin) {
			return;
		}

		link.href = target.href;

		link.addEventListener('click', (event) => {
			if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
				return;
			}

			// Between pages the shell knows the page before this one; document.referrer only knows the first.
			const referrer = window.faharApp ? window.faharApp.referrer : document.referrer;

			if (referrer === target.href && window.history.length > 1) {
				event.preventDefault();
				window.history.back();
			}
		});
	};

	const initShare = (root) => {
		const button = root.querySelector('[data-fahar-share]');

		if (!button) {
			return;
		}

		const label = button.querySelector('span');
		const originalLabel = label ? label.textContent : '';

		button.addEventListener('click', async () => {
			const url = button.dataset.shareUrl || window.location.href;
			const title = button.dataset.shareTitle || document.title;

			if (navigator.share) {
				try {
					await navigator.share({ title, url });
					return;
				} catch (error) {
					if ('AbortError' === error.name) {
						return;
					}
				}
			}

			try {
				await navigator.clipboard.writeText(url);

				if (label) {
					label.textContent = button.dataset.copiedLabel || originalLabel;
					button.classList.add('is-copied');
					window.setTimeout(() => {
						label.textContent = originalLabel;
						button.classList.remove('is-copied');
					}, 2000);
				}
			} catch (error) {
				window.prompt(originalLabel, url);
			}
		});
	};

	const initialize = () => {
		document.querySelectorAll('[data-fahar-case-study]').forEach((root) => {
			const slider = initSlider(root);
			initVideoFacades(root);
			dedupeContentGalleries(root, slider);
			initContentEmbedLift(root, slider);
			initShare(root);
			initBack(root);
		});
	};

	// Runs on the first page, then again for each view the page shell swaps in (app-shell.js).
	document.addEventListener('fahar:view', initialize);

	if ('loading' === document.readyState) {
		document.addEventListener('DOMContentLoaded', initialize, { once: true });
	} else {
		initialize();
	}
})();
