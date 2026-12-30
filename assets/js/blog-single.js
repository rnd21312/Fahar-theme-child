/**
 * Article: the contents list, the share buttons and the reading line.
 *
 * The contents are built from the article's own headings (h2, h3), marking the
 * one being read; the share button uses the system share sheet where there is
 * one and copies the link elsewhere. Runs on the first page and again for each
 * article the page shell swaps in (app-shell.js).
 */
(() => {
	'use strict';

	const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
	const wide = window.matchMedia('(min-width: 64rem)');
	// Headings that belong to widgets inside the text, not to its outline.
	const SKIP = '.fahar-callout, .fahar-inline-related, .comment-reply-title';

	const slug = (text, index) => {
		const base = text
			.trim()
			.toLowerCase()
			.replace(/[^\p{L}\p{N}\s-]/gu, '')
			.replace(/\s+/g, '-')
			.slice(0, 60);

		return base ? `${base}-${index}` : `fahar-section-${index}`;
	};

	const initContents = (signal) => {
		const toc = document.querySelector('[data-fahar-toc]');
		const list = toc && toc.querySelector('[data-fahar-toc-list]');
		const body = document.querySelector('[data-fahar-article-body]');

		if (!toc || !list || !body) {
			return;
		}

		const headings = Array.from(body.querySelectorAll('h2, h3')).filter(
			(heading) => !heading.closest(SKIP) && '' !== heading.textContent.trim()
		);

		if (headings.length < 2) {
			return;
		}

		const links = new Map();

		headings.forEach((heading, index) => {
			if (!heading.id) {
				heading.id = slug(heading.textContent, index + 1);
			}

			const item = document.createElement('li');
			const link = document.createElement('a');

			link.className = `fahar-toc__link${'H3' === heading.tagName ? ' fahar-toc__link--sub' : ''}`;
			link.href = `#${encodeURIComponent(heading.id)}`;
			link.textContent = heading.textContent.trim();
			link.addEventListener('click', (event) => {
				event.preventDefault();
				heading.scrollIntoView({ behavior: reducedMotion.matches ? 'auto' : 'smooth', block: 'start' });
				window.history.replaceState(window.history.state, '', link.href);

				if (!wide.matches) {
					toc.querySelector('details')?.removeAttribute('open');
				}
			});

			item.appendChild(link);
			list.appendChild(item);
			links.set(heading, link);
		});

		// On narrow screens the list starts folded above the text.
		toc.querySelector('details').open = wide.matches;
		toc.hidden = false;

		if (!('IntersectionObserver' in window)) {
			return;
		}

		let current = null;

		const observer = new IntersectionObserver(
			(entries) => {
				entries.forEach((entry) => {
					if (!entry.isIntersecting) {
						return;
					}

					if (current) {
						current.removeAttribute('aria-current');
					}

					current = links.get(entry.target);
					current.setAttribute('aria-current', 'true');

					// Keep the marked entry in view inside a long list, without moving the page.
					const top = current.offsetTop - list.clientHeight / 2;

					list.scrollTo({ top, behavior: reducedMotion.matches ? 'auto' : 'smooth' });
				});
			},
			{ rootMargin: '-15% 0px -70% 0px' }
		);

		headings.forEach((heading) => observer.observe(heading));
		signal?.addEventListener('abort', () => observer.disconnect(), { once: true });
	};

	const initShare = () => {
		document.querySelectorAll('[data-fahar-article-share]').forEach(shareButton);
	};

	const shareButton = (button) => {
		button.addEventListener('click', async () => {
			const url = button.dataset.faharUrl || window.location.href;
			const title = button.dataset.faharTitle || document.title;

			if (navigator.share) {
				try {
					await navigator.share({ title, url });
				} catch (error) {
					// Dismissed.
				}

				return;
			}

			try {
				await navigator.clipboard.writeText(url);
				button.classList.add('is-copied');
				button.setAttribute('aria-label', button.dataset.faharCopied || '');
				window.setTimeout(() => {
					button.classList.remove('is-copied');
					button.removeAttribute('aria-label');
				}, 2000);
			} catch (error) {
				window.prompt(title, url);
			}
		});
	};

	// The reading line along the top edge: how far down the text the reader is.
	const initProgress = (signal) => {
		const bar = document.querySelector('[data-fahar-read-progress]');
		const body = document.querySelector('[data-fahar-article-body]');

		if (!bar || !body) {
			return;
		}

		let frame = 0;

		const draw = () => {
			frame = 0;

			const box = body.getBoundingClientRect();
			const span = box.height - window.innerHeight * 0.5;
			const done = span > 0 ? (window.innerHeight * 0.25 - box.top) / span : 1;

			bar.style.setProperty('--fahar-read-progress', String(Math.min(1, Math.max(0, done))));
		};

		const schedule = () => {
			if (!frame) {
				frame = window.requestAnimationFrame(draw);
			}
		};

		window.addEventListener('scroll', schedule, { passive: true, signal });
		window.addEventListener('resize', schedule, { passive: true, signal });
		draw();
	};

	const initialize = () => {
		const signal = window.faharApp ? window.faharApp.signal : undefined;

		initContents(signal);
		initShare();
		initProgress(signal);
	};

	document.addEventListener('fahar:view', initialize);

	if ('loading' === document.readyState) {
		document.addEventListener('DOMContentLoaded', initialize, { once: true });
	} else {
		initialize();
	}
})();
