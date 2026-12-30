/**
 * Homepage hero scenes.
 *
 * Autoplay with pause/play, direct scene selection, a slim progress line,
 * viewport and tab visibility awareness, and subtle pointer parallax.
 * Everything degrades to a static first scene under reduced motion.
 */
(function () {
	'use strict';

	var DURATION = 7200;
	var SWIPE = 45;

	function faNumber(value) {
		try {
			return value.toLocaleString('fa-IR', { useGrouping: false });
		} catch (error) {
			return String(value);
		}
	}

	function init(root) {
		if (!root || root.getAttribute('data-fh-init') === '1') {
			return;
		}
		root.setAttribute('data-fh-init', '1');

		var scenes = Array.prototype.slice.call(root.querySelectorAll('[data-fh-scene]'));
		if (scenes.length < 2) {
			return;
		}

		var tabs = Array.prototype.slice.call(root.querySelectorAll('[data-fh-go]'));
		var bar = root.querySelector('[data-fh-progress]');
		var counter = root.querySelector('[data-fh-current]');
		var toggle = root.querySelector('[data-fh-toggle]');
		var stage = root.querySelector('[data-fh-stage]');
		var index = root.querySelector('.fh-hero__index');

		var motion = window.matchMedia('(prefers-reduced-motion: reduce)');
		var fine = window.matchMedia('(pointer: fine)');

		var current = 0;
		var playing = !motion.matches;
		var visible = true;
		var elapsed = 0;
		var last = 0;
		var frame = 0;

		function paint(next) {
			scenes.forEach(function (scene, i) {
				var active = i === next;
				scene.classList.toggle('is-active', active);
				scene.setAttribute('aria-hidden', active ? 'false' : 'true');
			});

			tabs.forEach(function (tab, i) {
				var active = i === next;
				tab.classList.toggle('is-active', active);
				if (active) {
					tab.setAttribute('aria-current', 'true');
				} else {
					tab.removeAttribute('aria-current');
				}
			});

			if (counter) {
				counter.textContent = faNumber(next + 1);
			}
			if (bar) {
				bar.style.transform = 'scaleX(0)';
			}
		}

		function tick(now) {
			frame = 0;

			if (!playing || !visible || document.hidden) {
				last = 0;
				return;
			}

			if (!last) {
				last = now;
			}

			elapsed += Math.min(now - last, 120);
			last = now;

			var ratio = Math.min(elapsed / DURATION, 1);

			if (bar) {
				bar.style.transform = 'scaleX(' + ratio.toFixed(4) + ')';
			}

			if (ratio >= 1) {
				current = (current + 1) % scenes.length;
				paint(current);
				elapsed = 0;
			}

			frame = window.requestAnimationFrame(tick);
		}

		function run() {
			if (!frame && playing && visible && !document.hidden) {
				last = 0;
				frame = window.requestAnimationFrame(tick);
			}
		}

		function halt() {
			if (frame) {
				window.cancelAnimationFrame(frame);
				frame = 0;
			}
			last = 0;
		}

		function go(next) {
			current = (next + scenes.length) % scenes.length;
			elapsed = 0;
			last = 0;
			paint(current);
			run();
		}

		function setPlaying(value) {
			playing = value;
			root.classList.toggle('is-paused', !playing);
			if (toggle) {
				toggle.setAttribute('aria-label', playing ? 'توقف پخش خودکار' : 'پخش خودکار');
			}
			if (playing) {
				run();
			} else {
				halt();
			}
		}

		tabs.forEach(function (tab) {
			tab.addEventListener('click', function () {
				go(parseInt(tab.getAttribute('data-fh-go'), 10) || 0);
			});
		});

		if (index) {
			index.addEventListener('keydown', function (event) {
				var step = 0;

				if (event.key === 'ArrowLeft') {
					step = 1;
				} else if (event.key === 'ArrowRight') {
					step = -1;
				} else {
					return;
				}

				event.preventDefault();
				var next = (current + step + scenes.length) % scenes.length;
				go(next);
				if (tabs[next]) {
					tabs[next].focus();
				}
			});
		}

		if (toggle) {
			toggle.addEventListener('click', function () {
				setPlaying(!playing);
			});
		}

		if ('IntersectionObserver' in window) {
			new window.IntersectionObserver(function (entries) {
				visible = entries[0].isIntersecting;
				if (visible) {
					run();
				} else {
					halt();
				}
			}, { threshold: 0.15 }).observe(root);
		}

		document.addEventListener('visibilitychange', function () {
			if (document.hidden) {
				halt();
			} else {
				run();
			}
		});

		if (stage && fine.matches && !motion.matches) {
			var mx = 0;
			var my = 0;
			var pframe = 0;

			var apply = function () {
				pframe = 0;
				root.style.setProperty('--fh-mx', mx.toFixed(3));
				root.style.setProperty('--fh-my', my.toFixed(3));
			};

			stage.addEventListener('pointermove', function (event) {
				var rect = stage.getBoundingClientRect();
				if (!rect.width || !rect.height) {
					return;
				}
				mx = ((event.clientX - rect.left) / rect.width) * 2 - 1;
				my = ((event.clientY - rect.top) / rect.height) * 2 - 1;
				if (!pframe) {
					pframe = window.requestAnimationFrame(apply);
				}
			}, { passive: true });

			stage.addEventListener('pointerleave', function () {
				mx = 0;
				my = 0;
				if (!pframe) {
					pframe = window.requestAnimationFrame(apply);
				}
			}, { passive: true });
		}

		if (stage) {
			var startX = 0;
			var startY = 0;
			var tracking = false;

			stage.addEventListener('touchstart', function (event) {
				if (event.touches.length !== 1) {
					return;
				}
				startX = event.touches[0].clientX;
				startY = event.touches[0].clientY;
				tracking = true;
			}, { passive: true });

			stage.addEventListener('touchend', function (event) {
				if (!tracking) {
					return;
				}
				tracking = false;

				var touch = event.changedTouches[0];
				if (!touch) {
					return;
				}

				var dx = touch.clientX - startX;
				var dy = touch.clientY - startY;

				if (Math.abs(dx) < SWIPE || Math.abs(dx) < Math.abs(dy)) {
					return;
				}

				go(current + (dx < 0 ? 1 : -1));
			}, { passive: true });
		}

		if (motion.addEventListener) {
			motion.addEventListener('change', function () {
				if (motion.matches) {
					setPlaying(false);
					root.style.setProperty('--fh-mx', '0');
					root.style.setProperty('--fh-my', '0');
				} else if (!root.classList.contains('is-paused')) {
					setPlaying(true);
				}
			});
		}

		setPlaying(playing);
		paint(0);
	}

	function boot() {
		var roots = document.querySelectorAll('[data-fh-hero]');
		for (var i = 0; i < roots.length; i++) {
			init(roots[i]);
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}

	document.addEventListener('fahar:view', boot);
})();
