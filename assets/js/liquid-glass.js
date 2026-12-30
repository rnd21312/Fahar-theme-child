/**
 * Liquid glass: edge refraction, specular rim, touch light and spotlight for
 * every `.fahar-lg`.
 *
 * Refraction. Real glass bends what is behind it most at its curved rim. Each
 * glass size gets one map, drawn once and cached by size and radius:
 *
 *   - The surface is a convex squircle dome: flat across the centre, curving
 *     down through a rim band (a narrow bevel on big glass, most of the
 *     surface on a small control, which reads as thicker glass).
 *   - For every pixel the dome's slope refracts a straight-down view ray with
 *     Snell's law at n = 1.5, and the bend (0 at the centre, largest at the
 *     rim) becomes a shift along the rim's inward normal: red is x, green is y.
 *   - Blue carries the specular rim: bright where the bevel faces the light
 *     (top start), a fainter answering gleam on the far edge.
 *
 * The SVG filter blurs nothing itself (the CSS blur runs first), displaces
 * the backdrop through the map, splits it into three slightly different
 * refractions for a faint chromatic fringe on small glass, then screens the
 * specular rim on top. Maps are drawn at the screen's pixel ratio so the rim
 * does not step. Only Chromium renders `backdrop-filter: url()`; elsewhere
 * the glass stays frosted and this part never runs.
 *
 * Touch light. A press records where the finger landed (--fahar-lg-x/y), so
 * the glow in ::after blooms from that point.
 *
 * `window.faharLiquidGlass.refresh(root)` picks up glass added later.
 */
(() => {
	'use strict';

	const SELECTOR = '.fahar-lg';
	// Above this area the filter costs more than it shows.
	const MAX_AREA = 180000;
	// Below this area the three-pass chromatic fringe is affordable.
	const FRINGE_AREA = 60000;
	const SVG_NS = 'http://www.w3.org/2000/svg';
	const INDEX = 1.5;
	const MAX_BEND = Math.sin(Math.PI / 2 - Math.asin(1 / INDEX));
	// Light enters from the top start of the glass.
	const LIGHT = { x: -Math.SQRT1_2, y: -Math.SQRT1_2 };

	const supportsRefraction = (() => {
		try {
			return (
				Boolean(window.chrome) &&
				window.CSS &&
				CSS.supports('backdrop-filter', 'url(#fahar-lg) blur(1px)') &&
				!window.matchMedia('(prefers-reduced-transparency: reduce)').matches
			);
		} catch (error) {
			return false;
		}
	})();

	/* Touch light: delegated, one listener for the whole page. */
	document.addEventListener(
		'pointerdown',
		(event) => {
			const glass = event.target instanceof Element ? event.target.closest(SELECTOR) : null;

			if (!glass) {
				return;
			}

			const rect = glass.getBoundingClientRect();

			glass.style.setProperty('--fahar-lg-x', `${Math.round(event.clientX - rect.left)}px`);
			glass.style.setProperty('--fahar-lg-y', `${Math.round(event.clientY - rect.top)}px`);
		},
		{ passive: true }
	);

	/*
	 * Spotlight: a light that follows the pointer across `fahar-lg--spotlight`
	 * glass. One frame per pointer move at most; mouse and pen only.
	 */
	const lightUp = (glass) => {
		const host = glass.closest('[data-fahar-spotlight-host]') || glass;
		let frame = 0;
		let x = 0;
		let y = 0;

		host.addEventListener('pointerenter', (event) => {
			if ('touch' !== event.pointerType) {
				glass.classList.add('fahar-lg--lit');
			}
		});
		host.addEventListener('pointerleave', () => glass.classList.remove('fahar-lg--lit'));
		host.addEventListener(
			'pointermove',
			(event) => {
				if ('touch' === event.pointerType) {
					return;
				}

				x = event.clientX;
				y = event.clientY;

				if (!frame) {
					frame = window.requestAnimationFrame(() => {
						const rect = glass.getBoundingClientRect();

						frame = 0;
						glass.style.setProperty('--fahar-lg-x', `${Math.round(x - rect.left)}px`);
						glass.style.setProperty('--fahar-lg-y', `${Math.round(y - rect.top)}px`);
					});
				}
			},
			{ passive: true }
		);
	};

	if (window.matchMedia('(hover: hover)').matches) {
		document.querySelectorAll('.fahar-lg--spotlight').forEach(lightUp);
	}

	if (!supportsRefraction) {
		window.faharLiquidGlass = { refresh: () => {} };
		return;
	}

	const cache = new Map();
	let defs = null;

	const getDefs = () => {
		if (!defs) {
			const svg = document.createElementNS(SVG_NS, 'svg');

			svg.setAttribute('width', '0');
			svg.setAttribute('height', '0');
			svg.setAttribute('aria-hidden', 'true');
			svg.setAttribute('focusable', 'false');
			svg.style.position = 'absolute';
			svg.style.pointerEvents = 'none';
			defs = document.createElementNS(SVG_NS, 'defs');
			svg.appendChild(defs);
			document.body.appendChild(svg);
		}

		return defs;
	};

	/**
	 * How far the dome bends a view ray at depth `x` into the rim band
	 * (0 = the edge, 1 = where the flat centre begins), from 0 to 1.
	 */
	const bendAt = (x) => {
		const s = 1 - x;

		if (s <= 0) {
			return 0;
		}

		const slope = Math.min(s ** 3 / Math.max(1 - s ** 4, 1e-6) ** 0.75, 60);
		const incidence = Math.atan(slope);
		const transmitted = Math.asin(Math.sin(incidence) / INDEX);

		return Math.sin(incidence - transmitted) / MAX_BEND;
	};

	/**
	 * Draw the map for a rounded rectangle at `ratio` device pixels per CSS px.
	 */
	const drawMap = (width, height, radius, bezel, ratio) => {
		const w = Math.round(width * ratio);
		const h = Math.round(height * ratio);
		const canvas = document.createElement('canvas');
		const context = canvas.getContext('2d');

		canvas.width = w;
		canvas.height = h;

		const image = context.createImageData(w, h);
		const data = image.data;
		const halfW = width / 2;
		const halfH = height / 2;
		const innerW = halfW - radius;
		const innerH = halfH - radius;

		for (let row = 0; row < h; row++) {
			const py = (row + 0.5) / ratio - halfH;

			for (let column = 0; column < w; column++) {
				const px = (column + 0.5) / ratio - halfW;
				const qx = Math.abs(px) - innerW;
				const qy = Math.abs(py) - innerH;
				let depth;
				let nx = 0;
				let ny = 0;

				// Signed distance to the rounded rectangle, and its outward normal.
				if (qx > 0 && qy > 0) {
					const length = Math.hypot(qx, qy) || 1;

					depth = radius - length;
					nx = (qx / length) * Math.sign(px);
					ny = (qy / length) * Math.sign(py);
				} else if (qx > qy) {
					depth = radius - Math.max(qx, 0) - Math.min(Math.max(qx, qy), 0);
					nx = Math.sign(px);
				} else {
					depth = radius - Math.max(qy, 0) - Math.min(Math.max(qx, qy), 0);
					ny = Math.sign(py);
				}

				const offset = (row * w + column) * 4;
				let bend = 0;
				let specular = 0;

				if (depth < bezel) {
					const x = Math.max(depth, 0) / bezel;

					bend = bendAt(x);

					// The rim catches the light where its normal faces it, fading inwards.
					const facing = nx * LIGHT.x + ny * LIGHT.y;
					const rim = (1 - x) ** 3;

					specular = rim * (Math.max(facing, 0) ** 1.5 + 0.35 * Math.max(-facing, 0) ** 2);
				}

				// Inward: each rim pixel shows the backdrop from nearer the centre.
				data[offset] = 128 - nx * bend * 127;
				data[offset + 1] = 128 - ny * bend * 127;
				data[offset + 2] = Math.min(255, specular * 255);
				data[offset + 3] = 255;
			}
		}

		context.putImageData(image, 0, 0);

		return canvas.toDataURL();
	};

	const node = (name, attributes) => {
		const element = document.createElementNS(SVG_NS, name);

		Object.entries(attributes).forEach(([key, value]) => element.setAttribute(key, String(value)));

		return element;
	};

	/* One channel of a refraction pass, for the chromatic fringe. */
	const CHANNELS = {
		r: '1 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0 0 0 1 0',
		g: '0 0 0 0 0  0 1 0 0 0  0 0 0 0 0  0 0 0 1 0',
		b: '0 0 0 0 0  0 0 0 0 0  0 0 1 0 0  0 0 0 1 0',
	};

	const getFilter = (width, height, radius) => {
		// Small glass is mostly rim (thick); big glass keeps a narrow bevel and a clear centre.
		const bezel = Math.max(6, Math.min(radius, Math.min(width, height) / 2, 26));
		const scale = Math.round(bezel * 1.1);
		const fringe = width * height <= FRINGE_AREA;
		const key = `${width}x${height}r${radius}${fringe ? 'f' : ''}`;

		if (cache.has(key)) {
			return cache.get(key);
		}

		const id = `fahar-lg-${cache.size}`;
		const ratio = Math.min(window.devicePixelRatio || 1, 2);
		const filter = node('filter', {
			id,
			x: 0,
			y: 0,
			width,
			height,
			filterUnits: 'userSpaceOnUse',
			primitiveUnits: 'userSpaceOnUse',
			'color-interpolation-filters': 'sRGB',
		});

		filter.appendChild(
			node('feImage', {
				href: drawMap(width, height, radius, bezel, ratio),
				x: 0,
				y: 0,
				width,
				height,
				preserveAspectRatio: 'none',
				result: 'map',
			})
		);

		const pass = (factor, result) =>
			node('feDisplacementMap', {
				in: 'SourceGraphic',
				in2: 'map',
				scale: Math.round(scale * factor * 10) / 10,
				xChannelSelector: 'R',
				yChannelSelector: 'G',
				result,
			});

		if (fringe) {
			// Red bends a touch more than blue, as in a real lens.
			[
				['r', 1.08],
				['g', 1],
				['b', 0.92],
			].forEach(([channel, factor]) => {
				filter.appendChild(pass(factor, `d${channel}`));
				filter.appendChild(node('feColorMatrix', { in: `d${channel}`, type: 'matrix', values: CHANNELS[channel], result: channel }));
			});
			filter.appendChild(node('feComposite', { in: 'r', in2: 'g', operator: 'arithmetic', k2: 1, k3: 1, result: 'rg' }));
			filter.appendChild(node('feComposite', { in: 'rg', in2: 'b', operator: 'arithmetic', k2: 1, k3: 1, result: 'refracted' }));
		} else {
			filter.appendChild(pass(1, 'refracted'));
		}

		// The specular rim: blue becomes a soft white light, screened over the refraction.
		filter.appendChild(
			node('feColorMatrix', {
				in: 'map',
				type: 'matrix',
				values: '0 0 0 0 1  0 0 0 0 1  0 0 0 0 1  0 0 0.85 0 0',
				result: 'rim',
			})
		);
		filter.appendChild(node('feGaussianBlur', { in: 'rim', stdDeviation: 0.5, result: 'glint' }));
		filter.appendChild(node('feBlend', { in: 'glint', in2: 'refracted', mode: 'screen' }));

		getDefs().appendChild(filter);

		const value = `url(#${id})`;

		cache.set(key, value);

		return value;
	};

	const update = (element, width, height) => {
		width = Math.round(width);
		height = Math.round(height);

		if (width < 8 || height < 8 || width * height > MAX_AREA) {
			element.style.removeProperty('--fahar-lg-refraction');
			element.classList.remove('fahar-lg--refracting');
			return;
		}

		const radius = Math.min(parseFloat(getComputedStyle(element).borderTopLeftRadius) || 0, width / 2, height / 2);

		element.style.setProperty('--fahar-lg-refraction', getFilter(width, height, Math.round(radius)));
		// The filter draws its own specular rim, so the CSS rim can step back.
		element.classList.add('fahar-lg--refracting');
	};

	const observer = new ResizeObserver((entries) => {
		entries.forEach((entry) => {
			const box = entry.borderBoxSize && entry.borderBoxSize[0];

			if (box) {
				update(entry.target, box.inlineSize, box.blockSize);
			} else {
				update(entry.target, entry.contentRect.width, entry.contentRect.height);
			}
		});
	});

	const observed = new WeakSet();

	const refresh = (root = document) => {
		root.querySelectorAll(`${SELECTOR}:not(.fahar-lg--no-refract)`).forEach((element) => {
			if (!observed.has(element)) {
				observed.add(element);
				observer.observe(element, { box: 'border-box' });
			}
		});
	};

	window.faharLiquidGlass = { refresh };
	refresh();
})();
