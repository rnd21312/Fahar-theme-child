/**
 * Watch page: the player, its queue, sharing and download.
 *
 * The page works without this script: PHP prints a <video> with native
 * controls (or the provider's frame when no file could be resolved). With the
 * script the native controls are replaced by the theme's own, modelled on
 * YouTube's player: scrubbing with a preview time, keyboard shortcuts, tap
 * zones on touch screens, speed and quality, picture in picture, fullscreen,
 * autoplay and an "up next" countdown.
 *
 * Page-wide listeners end with the view (`window.faharApp.signal`); the page is
 * set up again for each view the shell swaps in (`fahar:view`).
 */
(() => {
	'use strict';

	const lang = document.documentElement.lang || 'fa';
	const digits = new Intl.NumberFormat(lang, { useGrouping: false });
	const fine = window.matchMedia('(hover: hover) and (pointer: fine)');
	const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

	const TEXT = {
		play: 'پخش',
		pause: 'توقف',
		replay: 'پخش دوباره',
		mute: 'قطع صدا',
		unmute: 'وصل صدا',
		fullscreen: 'تمام‌صفحه',
		exitFullscreen: 'خروج از تمام‌صفحه',
		speed: 'سرعت پخش',
		quality: 'کیفیت',
		auto: 'خودکار',
		normal: 'عادی',
		more: 'بیشتر',
		less: 'کمتر',
		copied: 'کپی شد',
		downloading: 'در حال دانلود…',
		downloaded: 'دانلود انجام شد.',
		downloadFailed: 'دانلود مستقیم ممکن نشد؛ فایل در زبانه جدید باز شد.',
	};

	const ICONS = {
		play: '<path d="M8 5.5v13l11-6.5z" />',
		pause: '<path d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z" />',
		replay: '<path d="M12 5V2L7 6l5 4V7a6 6 0 1 1-6 6H4a8 8 0 1 0 8-8z" />',
		volume: '<path d="M4 9.5v5h3.5L12 18.5v-13L7.5 9.5zM15.5 8.5a5 5 0 0 1 0 7M17.8 6a8.5 8.5 0 0 1 0 12" class="s" />',
		mute: '<path d="M4 9.5v5h3.5L12 18.5v-13L7.5 9.5zM16 9.5l5 5m0-5-5 5" class="s" />',
		fullscreen: '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5" class="s" />',
		exit: '<path d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5" class="s" />',
		check: '<path d="m5 12.5 4.5 4.5L19 7.5" class="s" />',
		chevron: '<path d="m10 6 6 6-6 6" class="s" />',
	};

	const SPEEDS = [0.25, 0.5, 0.75, 1, 1.25, 1.5, 1.75, 2];
	const STACK_KEY = 'fahar-watch-stack';
	const STACK_MAX = 30;
	const UPNEXT_SECONDS = 5;
	const SKIP_SECONDS = 10;
	const IDLE_MS = 2800;

	/* Preferences survive reloads; storage can be unavailable, so every access is guarded. */
	const prefs = {
		read(key, fallback) {
			try {
				const value = window.localStorage.getItem(`fahar-player-${key}`);

				return null === value ? fallback : JSON.parse(value);
			} catch (error) {
				return fallback;
			}
		},
		write(key, value) {
			try {
				window.localStorage.setItem(`fahar-player-${key}`, JSON.stringify(value));
			} catch (error) {
				// Private mode: the choice simply lasts for this page.
			}
		},
	};

	const readStack = () => {
		try {
			const stack = JSON.parse(window.sessionStorage.getItem(STACK_KEY) || '[]');

			return Array.isArray(stack) ? stack.filter((entry) => 'string' === typeof entry) : [];
		} catch (error) {
			return [];
		}
	};

	const writeStack = (stack) => {
		try {
			window.sessionStorage.setItem(STACK_KEY, JSON.stringify(stack.slice(-STACK_MAX)));
		} catch (error) {
			// The previous-video button just stays off.
		}
	};

	const clamp = (value, min, max) => Math.min(max, Math.max(min, value));

	const formatTime = (seconds) => {
		const total = Math.max(0, Math.floor(Number.isFinite(seconds) ? seconds : 0));
		const hours = Math.floor(total / 3600);
		const minutes = Math.floor((total % 3600) / 60);
		const rest = total % 60;
		const pad = (value) => digits.format(value).padStart(2, digits.format(0));

		return hours
			? `${digits.format(hours)}:${pad(minutes)}:${pad(rest)}`
			: `${digits.format(minutes)}:${pad(rest)}`;
	};

	const setIcon = (button, name) => {
		const svg = button ? button.querySelector('svg') : null;

		if (svg && ICONS[name]) {
			svg.innerHTML = ICONS[name];
		}
	};

	const setLabel = (button, label) => {
		if (button) {
			button.setAttribute('aria-label', label);
			button.setAttribute('title', label);
		}
	};

	const viewSignal = () => (window.faharApp ? window.faharApp.signal : undefined);

	const pathOf = (url) => {
		try {
			return new URL(url, window.location.href).pathname.replace(/\/+$/, '') || '/';
		} catch (error) {
			return url;
		}
	};

	const goTo = (url) => {
		if (window.faharApp && 'function' === typeof window.faharApp.navigate) {
			window.faharApp.navigate(url);
		} else {
			window.location.assign(url);
		}
	};

	/* The queue: "previous" walks back through what was watched; "next" is the top of the list. */
	const initQueue = (root, config) => {
		const here = new URL(config.url, window.location.href).pathname;
		const reference = window.faharApp ? window.faharApp.referrer : document.referrer;
		let stack = readStack();
		const at = stack.map(pathOf).lastIndexOf(pathOf(here));

		if (at >= 0) {
			// Back or forward in history landed here: forget what came after.
			stack = stack.slice(0, at + 1);
		} else if (stack.length && pathOf(stack[stack.length - 1]) === pathOf(reference || '')) {
			stack.push(here);
		} else {
			// Arrived from somewhere other than a watch page: a fresh queue.
			stack = [here];
		}

		writeStack(stack);

		const list = root.querySelector('[data-fahar-list]');
		const items = list ? Array.from(list.querySelectorAll('[data-fahar-watch-item]')) : [];
		const seen = new Set(stack.map(pathOf));
		const upNext = items.find((item) => {
			const link = item.querySelector('a');

			return link && !seen.has(pathOf(link.href));
		}) || items[0] || null;

		if (upNext && list && upNext !== list.firstElementChild) {
			list.prepend(upNext);
		}

		if (upNext) {
			upNext.classList.add('is-next');
		}

		const nextLink = upNext ? upNext.querySelector('a') : null;
		const previousPath = stack.length > 1 ? stack[stack.length - 2] : '';

		return {
			next: nextLink ? { url: nextLink.href, title: nextLink.dataset.faharItemTitle || '' } : null,
			previous: previousPath ? { url: new URL(previousPath, window.location.origin).href } : null,
		};
	};

	const initPlayer = (root, config, queue, signal) => {
		const player = root.querySelector('[data-fahar-player]');
		const video = player ? player.querySelector('[data-fahar-video]') : null;
		const chrome = player ? player.querySelector('[data-fahar-chrome]') : null;

		if (!player || !video || !chrome || !config.sources || !config.sources.length) {
			return null;
		}

		const $ = (selector) => chrome.querySelector(selector);
		const surface = $('[data-fahar-surface]');
		const toggles = Array.from(chrome.querySelectorAll('[data-fahar-toggle], [data-fahar-toggle-small]'));
		const muteButton = $('[data-fahar-mute]');
		const volumeRange = $('[data-fahar-volume]');
		const timeline = $('[data-fahar-timeline]');
		const played = $('[data-fahar-played]');
		const buffered = $('[data-fahar-buffered]');
		const hoverBar = $('[data-fahar-hover]');
		const thumb = $('[data-fahar-thumb]');
		const tip = $('[data-fahar-tip]');
		const currentLabel = $('[data-fahar-current]');
		const totalLabel = $('[data-fahar-total]');
		const fullscreenButton = $('[data-fahar-fullscreen]');
		const pipButton = $('[data-fahar-pip]');
		const settingsButton = $('[data-fahar-settings]');
		const menu = $('[data-fahar-menu]');
		const upNextBox = $('[data-fahar-upnext]');
		const nextButtons = Array.from(chrome.querySelectorAll('[data-fahar-next], [data-fahar-next-small]'));
		const prevButtons = Array.from(chrome.querySelectorAll('[data-fahar-prev], [data-fahar-prev-small]'));
		const switches = Array.from(root.querySelectorAll('[data-fahar-autoplay]'));
		const flashes = {
			back: $('[data-fahar-flash="back"]'),
			fwd: $('[data-fahar-flash="fwd"]'),
		};

		let sources = config.sources.slice().sort((a, b) => a.height - b.height);
		let quality = prefs.read('quality', 'auto');
		let autoplay = false !== prefs.read('autoplay', true);
		let scrubbing = false;
		let scrubTime = 0;
		let idleTimer = 0;
		let frame = 0;
		let countdown = 0;
		let refreshing = false;
		let recoveries = 0;
		let menuView = 'root';
		let lastTap = { time: 0, side: '' };
		let tapTimer = 0;

		const isRtl = () => 'rtl' === window.getComputedStyle(player).direction;
		const duration = () => (Number.isFinite(video.duration) && video.duration > 0 ? video.duration : config.duration || 0);
		const playing = () => !video.paused && !video.ended;

		/* Choosing a file ------------------------------------------------ */

		const sourceFor = (choice) => {
			if ('auto' !== choice) {
				const exact = sources.find((source) => source.height === choice);

				if (exact) {
					return exact;
				}
			}

			const connection = navigator.connection || {};
			let cap = 1080;

			if (connection.saveData || /(^|-)2g$/.test(connection.effectiveType || '')) {
				cap = 360;
			} else if ('3g' === connection.effectiveType) {
				cap = 480;
			}

			const wanted = (player.clientWidth || 640) * 0.5625 * Math.min(window.devicePixelRatio || 1, 2);
			const allowed = sources.filter((source) => !source.height || source.height <= cap);
			const pool = allowed.length ? allowed : sources;

			return pool.find((source) => source.height >= wanted * 0.9) || pool[pool.length - 1];
		};

		const load = (source, resumeAt, resumePlaying, force) => {
			if (!source || (!force && video.getAttribute('src') === source.url)) {
				return;
			}

			const target = Number.isFinite(resumeAt) ? resumeAt : 0;

			video.src = source.url;

			video.addEventListener(
				'loadedmetadata',
				() => {
					if (target > 0) {
						video.currentTime = Math.min(target, Math.max(0, duration() - 0.25));
					}

					if (resumePlaying) {
						video.play().catch(() => {});
					}
				},
				{ once: true }
			);
		};

		/* Signed film links expire: ask for fresh ones once, then fall back to the provider's frame. */
		const recover = async () => {
			if (refreshing) {
				return;
			}

			// Two fresh sets that both fail: the files are not the problem, so the provider's frame takes over.
			if (recoveries >= 2) {
				useFrame();

				return;
			}

			recoveries += 1;
			refreshing = true;

			const resumeAt = video.currentTime;
			const resumePlaying = playing();

			try {
				const response = await window.fetch(config.refresh, { credentials: 'same-origin', signal });
				const data = response.ok ? await response.json() : null;

				if (data && Array.isArray(data.sources) && data.sources.length) {
					sources = data.sources.slice().sort((a, b) => a.height - b.height);
					video.removeAttribute('src');
					load(sourceFor(quality), resumeAt, resumePlaying);
					refreshing = false;

					return;
				}
			} catch (error) {
				// Falls through to the frame.
			}

			useFrame();
		};

		const useFrame = () => {
			player.classList.add('is-frame');

			if (config.embed) {
				const frameElement = document.createElement('iframe');

				frameElement.className = 'fahar-player__frame';
				frameElement.src = config.embed;
				frameElement.title = config.title;
				frameElement.allow = 'autoplay; fullscreen; picture-in-picture';
				frameElement.allowFullscreen = true;
				player.prepend(frameElement);
			}

			video.pause();
			video.remove();
			chrome.remove();
		};

		/* Painting state ------------------------------------------------- */

		const paintProgress = (time) => {
			const total = duration();
			const ratio = total ? clamp(time / total, 0, 1) : 0;

			timeline.style.setProperty('--fahar-played', `${ratio * 100}%`);
			timeline.setAttribute('aria-valuenow', String(Math.round(ratio * 100)));
			timeline.setAttribute('aria-valuetext', `${formatTime(time)} / ${formatTime(total)}`);
			currentLabel.textContent = formatTime(time);
		};

		const paintBuffered = () => {
			const total = duration();
			let end = 0;

			for (let index = 0; index < video.buffered.length; index += 1) {
				if (video.buffered.start(index) <= video.currentTime + 0.5) {
					end = Math.max(end, video.buffered.end(index));
				}
			}

			timeline.style.setProperty('--fahar-buffered', `${total ? clamp(end / total, 0, 1) * 100 : 0}%`);
		};

		const paintPlayState = () => {
			const ended = video.ended;
			const label = ended ? TEXT.replay : video.paused ? TEXT.play : TEXT.pause;
			const icon = ended ? 'replay' : video.paused ? 'play' : 'pause';

			player.classList.toggle('is-playing', playing());
			player.classList.toggle('is-paused', video.paused);
			player.classList.toggle('is-ended', ended);

			toggles.forEach((button) => {
				setIcon(button, icon);
				setLabel(button, label);
			});
		};

		const paintVolume = () => {
			const silent = video.muted || 0 === video.volume;

			setIcon(muteButton, silent ? 'mute' : 'volume');
			setLabel(muteButton, silent ? TEXT.unmute : TEXT.mute);
			volumeRange.value = silent ? '0' : String(video.volume);
			volumeRange.style.setProperty('--fahar-level', `${(silent ? 0 : video.volume) * 100}%`);
		};

		const paintSwitches = () => {
			switches.forEach((control) => control.setAttribute('aria-checked', autoplay ? 'true' : 'false'));
		};

		const tick = () => {
			if (!scrubbing) {
				paintProgress(video.currentTime);
			}

			frame = playing() ? window.requestAnimationFrame(tick) : 0;
		};

		/* Showing and hiding the controls --------------------------------- */

		function hideChromeSoon(delay) {
			window.clearTimeout(idleTimer);
			idleTimer = window.setTimeout(() => {
				if (playing() && menu.hidden && !scrubbing) {
					player.classList.add('is-idle');
				}
			}, delay);
		}

		const showChrome = () => {
			player.classList.remove('is-idle');
			hideChromeSoon(IDLE_MS);
		};

		/* Actions -------------------------------------------------------- */

		const seekTo = (time) => {
			const total = duration();

			video.currentTime = clamp(time, 0, total ? Math.max(0, total - 0.05) : time);
			paintProgress(video.currentTime);
		};

		const toggle = () => {
			if (video.ended) {
				video.currentTime = 0;
			}

			if (video.paused || video.ended) {
				video.play().catch(() => {});
			} else {
				video.pause();
			}
		};

		const flash = (side) => {
			const element = flashes[side];

			if (!element || reducedMotion.matches) {
				return;
			}

			element.classList.remove('is-on');
			// Restart the animation when taps follow one another.
			void element.offsetWidth;
			element.classList.add('is-on');
		};

		const skip = (seconds) => {
			seekTo(video.currentTime + seconds);
			flash(seconds < 0 ? 'back' : 'fwd');
		};

		const setVolume = (value) => {
			video.volume = clamp(value, 0, 1);
			video.muted = 0 === video.volume;
		};

		const fullscreenElement = () => document.fullscreenElement || document.webkitFullscreenElement || null;

		const toggleFullscreen = async () => {
			try {
				if (fullscreenElement()) {
					await (document.exitFullscreen || document.webkitExitFullscreen).call(document);
				} else if (player.requestFullscreen || player.webkitRequestFullscreen) {
					await (player.requestFullscreen || player.webkitRequestFullscreen).call(player);
				} else if (video.webkitEnterFullscreen) {
					// iPhone Safari only fullscreens the bare video, with the system's own controls.
					video.webkitEnterFullscreen();
				}
			} catch (error) {
				// Refused by the browser: nothing to restore.
			}
		};

		const syncFullscreen = () => {
			const on = fullscreenElement() === player;

			player.classList.toggle('is-fullscreen', on);
			setIcon(fullscreenButton, on ? 'exit' : 'fullscreen');
			setLabel(fullscreenButton, on ? TEXT.exitFullscreen : TEXT.fullscreen);

			if (!fine.matches && window.screen.orientation && window.screen.orientation.lock) {
				if (on) {
					window.screen.orientation.lock('landscape').catch(() => {});
				} else if (window.screen.orientation.unlock) {
					window.screen.orientation.unlock();
				}
			}
		};

		const togglePip = async () => {
			try {
				if (document.pictureInPictureElement) {
					await document.exitPictureInPicture();
				} else {
					await video.requestPictureInPicture();
				}
			} catch (error) {
				// Not available for this file.
			}
		};

		/* Up next -------------------------------------------------------- */

		const stopCountdown = () => {
			window.clearInterval(countdown);
			countdown = 0;
			upNextBox.hidden = true;
			player.classList.remove('is-upnext');
		};

		const advance = (target) => {
			if (!target) {
				return;
			}

			stopCountdown();
			goTo(target.url);
		};

		const startCountdown = () => {
			if (!queue.next) {
				return;
			}

			const title = upNextBox.querySelector('[data-fahar-upnext-title]');
			const count = upNextBox.querySelector('[data-fahar-count]');
			const startedAt = Date.now();

			title.textContent = queue.next.title;
			upNextBox.hidden = false;
			player.classList.add('is-upnext');

			const step = () => {
				const left = UPNEXT_SECONDS - (Date.now() - startedAt) / 1000;

				count.textContent = digits.format(Math.max(0, Math.ceil(left)));
				upNextBox.style.setProperty('--fahar-count', String(clamp(1 - left / UPNEXT_SECONDS, 0, 1)));

				if (left <= 0) {
					advance(queue.next);
				}
			};

			step();
			countdown = window.setInterval(step, 100);
		};

		/* Settings menu -------------------------------------------------- */

		const speedLabel = (rate) => (1 === rate ? TEXT.normal : `${digits.format(rate)}×`);
		const qualityLabel = (choice) => {
			if ('auto' === choice) {
				const chosen = sourceFor('auto');

				return chosen && chosen.height ? `${TEXT.auto} (${digits.format(chosen.height)}p)` : TEXT.auto;
			}

			return `${digits.format(choice)}p`;
		};

		const row = (label, value, onClick, options = {}) => {
			const button = document.createElement('button');

			button.type = 'button';
			button.className = 'fahar-player__menu-row';
			button.setAttribute('role', options.radio ? 'menuitemradio' : 'menuitem');

			if (options.radio) {
				button.setAttribute('aria-checked', options.checked ? 'true' : 'false');
			}

			if (options.radio) {
				const mark = document.createElementNS('http://www.w3.org/2000/svg', 'svg');

				mark.setAttribute('viewBox', '0 0 24 24');
				mark.setAttribute('class', 'fahar-icon fahar-player__menu-check');
				mark.setAttribute('aria-hidden', 'true');
				mark.innerHTML = ICONS.check;
				button.append(mark);
			}

			const text = document.createElement('span');

			text.className = 'fahar-player__menu-label';
			text.textContent = label;
			button.append(text);

			if (value) {
				const detail = document.createElement('span');

				detail.className = 'fahar-player__menu-value';
				detail.textContent = value;
				button.append(detail);
			}

			if (options.forward) {
				const arrow = document.createElementNS('http://www.w3.org/2000/svg', 'svg');

				arrow.setAttribute('viewBox', '0 0 24 24');
				arrow.setAttribute('class', 'fahar-icon fahar-player__menu-arrow');
				arrow.setAttribute('aria-hidden', 'true');
				arrow.innerHTML = ICONS.chevron;
				button.append(arrow);
			}

			button.addEventListener('click', onClick);

			return button;
		};

		const renderMenu = () => {
			menu.replaceChildren();

			if ('root' === menuView) {
				menu.append(
					row(TEXT.speed, speedLabel(video.playbackRate), () => {
						menuView = 'speed';
						renderMenu();
					}, { forward: true }),
					row(TEXT.quality, qualityLabel(quality), () => {
						menuView = 'quality';
						renderMenu();
					}, { forward: true })
				);

				return;
			}

			const back = row('speed' === menuView ? TEXT.speed : TEXT.quality, '', () => {
				menuView = 'root';
				renderMenu();
			});

			back.classList.add('fahar-player__menu-back');
			menu.append(back);

			if ('speed' === menuView) {
				SPEEDS.forEach((rate) => {
					menu.append(
						row(speedLabel(rate), '', () => {
							video.playbackRate = rate;
							prefs.write('rate', rate);
							closeMenu();
						}, { radio: true, checked: rate === video.playbackRate })
					);
				});

				return;
			}

			const choices = ['auto', ...sources.slice().reverse().map((source) => source.height).filter(Boolean)];

			choices.forEach((choice) => {
				menu.append(
					row(qualityLabel(choice), '', () => {
						quality = choice;
						prefs.write('quality', choice);
						load(sourceFor(choice), video.currentTime, playing());
						closeMenu();
					}, { radio: true, checked: choice === quality })
				);
			});
		};

		function closeMenu() {
			menu.hidden = true;
			settingsButton.setAttribute('aria-expanded', 'false');
			menuView = 'root';

			if (playing()) {
				hideChromeSoon(IDLE_MS);
			}
		}

		const openMenu = () => {
			menuView = 'root';
			renderMenu();
			menu.hidden = false;
			settingsButton.setAttribute('aria-expanded', 'true');
			showChrome();
		};

		/* Timeline ------------------------------------------------------- */

		const timeAtPointer = (event) => {
			const rect = timeline.getBoundingClientRect();
			const offset = clamp(event.clientX - rect.left, 0, rect.width);
			const ratio = rect.width ? offset / rect.width : 0;

			return { time: (isRtl() ? 1 - ratio : ratio) * duration(), offset, ratio };
		};

		const paintTip = (event) => {
			const { time, offset, ratio } = timeAtPointer(event);
			const rect = timeline.getBoundingClientRect();
			const tipWidth = tip.offsetWidth || 48;

			tip.textContent = formatTime(time);
			tip.style.insetInlineStart = 'auto';
			tip.style.left = `${clamp(offset - tipWidth / 2, 0, Math.max(0, rect.width - tipWidth))}px`;
			timeline.style.setProperty('--fahar-hover', `${(isRtl() ? 1 - ratio : ratio) * 100}%`);

			return time;
		};

		timeline.addEventListener('pointermove', (event) => {
			const time = paintTip(event);

			if (scrubbing) {
				scrubTime = time;
				paintProgress(time);
			}
		});

		timeline.addEventListener('pointerdown', (event) => {
			if (0 !== event.button && 'mouse' === event.pointerType) {
				return;
			}

			scrubbing = true;
			scrubTime = timeAtPointer(event).time;
			timeline.setPointerCapture(event.pointerId);
			player.classList.add('is-scrubbing');
			paintTip(event);
			paintProgress(scrubTime);
		});

		const endScrub = (event) => {
			if (!scrubbing) {
				return;
			}

			scrubbing = false;
			player.classList.remove('is-scrubbing');
			seekTo(timeAtPointer(event).time);
			hideChromeSoon(IDLE_MS);
		};

		timeline.addEventListener('pointerup', endScrub);
		timeline.addEventListener('pointercancel', () => {
			scrubbing = false;
			player.classList.remove('is-scrubbing');
		});

		timeline.addEventListener('keydown', (event) => {
			const steps = { ArrowLeft: -5, ArrowRight: 5, ArrowDown: -5, ArrowUp: 5, PageDown: -30, PageUp: 30 };

			if (event.key in steps) {
				event.preventDefault();
				seekTo(video.currentTime + steps[event.key]);
			} else if ('Home' === event.key) {
				event.preventDefault();
				seekTo(0);
			} else if ('End' === event.key) {
				event.preventDefault();
				seekTo(duration());
			}
		});

		/* Pointer on the picture ----------------------------------------- */

		surface.addEventListener('click', (event) => {
			// Touch screens use the tap zones below; a click there only follows them.
			if (fine.matches) {
				toggle();
			}
		});

		surface.addEventListener('dblclick', () => {
			if (fine.matches) {
				toggleFullscreen();
			}
		});

		surface.addEventListener('pointerup', (event) => {
			if ('mouse' === event.pointerType) {
				return;
			}

			const rect = surface.getBoundingClientRect();
			const third = (event.clientX - rect.left) / rect.width;
			const side = third < 0.33 ? 'back' : third > 0.67 ? 'fwd' : 'center';
			const now = Date.now();
			const chained = now - lastTap.time < 350 && lastTap.side === side;

			lastTap = { time: now, side };

			if (chained && 'center' !== side) {
				// Double tap: skip, and keep skipping while taps keep coming.
				window.clearTimeout(tapTimer);
				skip('back' === side ? -SKIP_SECONDS : SKIP_SECONDS);
				showChrome();
				tapTimer = window.setTimeout(() => {
					lastTap = { time: 0, side: '' };
				}, 700);

				return;
			}

			if (player.classList.contains('is-idle') || video.paused) {
				showChrome();
			} else {
				player.classList.add('is-idle');
			}
		});

		const poke = () => {
			if (!player.classList.contains('is-idle') && !playing()) {
				return;
			}

			showChrome();
			hideChromeSoon(IDLE_MS);
		};

		player.addEventListener('pointermove', (event) => {
			if ('mouse' === event.pointerType) {
				poke();
			}
		});

		player.addEventListener('pointerleave', (event) => {
			if ('mouse' === event.pointerType && playing() && menu.hidden) {
				hideChromeSoon(600);
			}
		});

		player.addEventListener('focusin', () => {
			showChrome();
			hideChromeSoon(IDLE_MS * 2);
		});

		/* Wiring controls ------------------------------------------------ */

		toggles.forEach((button) => button.addEventListener('click', toggle));
		muteButton.addEventListener('click', () => {
			if (video.muted || 0 === video.volume) {
				video.muted = false;

				if (0 === video.volume) {
					video.volume = 0.6;
				}
			} else {
				video.muted = true;
			}
		});
		volumeRange.addEventListener('input', () => setVolume(Number(volumeRange.value)));
		fullscreenButton.addEventListener('click', toggleFullscreen);
		settingsButton.addEventListener('click', () => (menu.hidden ? openMenu() : closeMenu()));

		if (pipButton) {
			if (document.pictureInPictureEnabled && video.requestPictureInPicture) {
				pipButton.addEventListener('click', togglePip);
			} else {
				pipButton.hidden = true;
			}
		}

		nextButtons.forEach((button) => {
			button.disabled = !queue.next;
			button.addEventListener('click', () => advance(queue.next));
		});

		prevButtons.forEach((button) => {
			button.hidden = !queue.previous && button.hasAttribute('data-fahar-prev-small');
			button.disabled = !queue.previous;
			button.addEventListener('click', () => {
				// Past the first few seconds, "previous" restarts the film, as in YouTube.
				if (video.currentTime > 3) {
					seekTo(0);
				} else {
					advance(queue.previous);
				}
			});
		});

		switches.forEach((control) => {
			control.addEventListener('click', () => {
				autoplay = !autoplay;
				prefs.write('autoplay', autoplay);
				paintSwitches();

				if (!autoplay) {
					stopCountdown();
				}
			});
		});

		upNextBox.querySelector('[data-fahar-upnext-go]').addEventListener('click', () => advance(queue.next));
		upNextBox.querySelector('[data-fahar-upnext-cancel]').addEventListener('click', stopCountdown);

		document.addEventListener(
			'pointerdown',
			(event) => {
				if (!menu.hidden && event.target instanceof Node && !menu.contains(event.target) && !settingsButton.contains(event.target)) {
					closeMenu();
				}
			},
			{ signal }
		);

		/* Media events --------------------------------------------------- */

		video.addEventListener('play', () => {
			stopCountdown();
			paintPlayState();
			hideChromeSoon(IDLE_MS);

			if (!frame) {
				frame = window.requestAnimationFrame(tick);
			}
		});
		video.addEventListener('pause', () => {
			paintPlayState();
			showChrome();
		});
		video.addEventListener('ended', () => {
			paintPlayState();
			showChrome();

			if (autoplay && queue.next) {
				startCountdown();
			}
		});
		video.addEventListener('playing', () => {
			recoveries = 0;
			player.classList.remove('is-waiting');
			player.classList.add('is-started');
		});
		video.addEventListener('waiting', () => player.classList.add('is-waiting'));
		video.addEventListener('seeking', () => player.classList.add('is-waiting'));
		video.addEventListener('canplay', () => player.classList.remove('is-waiting'));
		video.addEventListener('seeked', () => {
			player.classList.remove('is-waiting');
			paintProgress(video.currentTime);
			paintBuffered();
		});
		video.addEventListener('timeupdate', () => {
			if (!frame) {
				paintProgress(video.currentTime);
			}
		});
		video.addEventListener('progress', paintBuffered);
		video.addEventListener('durationchange', () => {
			totalLabel.textContent = formatTime(duration());
			paintProgress(video.currentTime);
		});
		video.addEventListener('loadedmetadata', () => {
			totalLabel.textContent = formatTime(duration());

			if (video.videoWidth && video.videoHeight) {
				const ratio = video.videoWidth / video.videoHeight;

				player.style.setProperty('--fahar-player-ratio', ratio.toFixed(4));
			}
		});
		video.addEventListener('volumechange', () => {
			paintVolume();
			prefs.write('volume', video.volume);
			prefs.write('muted', video.muted);
		});
		video.addEventListener('ratechange', () => {
			if (!menu.hidden) {
				renderMenu();
			}
		});
		video.addEventListener('error', () => {
			if (video.getAttribute('src')) {
				recover();
			}
		});
		video.addEventListener('enterpictureinpicture', () => player.classList.add('is-pip'));
		video.addEventListener('leavepictureinpicture', () => player.classList.remove('is-pip'));

		document.addEventListener('fullscreenchange', syncFullscreen, { signal });
		document.addEventListener('webkitfullscreenchange', syncFullscreen, { signal });

		/* Keyboard ------------------------------------------------------- */

		document.addEventListener(
			'keydown',
			(event) => {
				const target = event.target instanceof Element ? event.target : null;
				const typing = target && target.closest('input:not([type="range"]), textarea, select, [contenteditable="true"]');
				const dialogOpen = root.querySelector('dialog[open]');

				if (typing || dialogOpen || event.metaKey || event.ctrlKey || event.altKey) {
					return;
				}

				if (config.inline && !player.contains(target) && !player.matches(':hover') && fullscreenElement() !== player) { return; }
				const engaged = player.contains(target) || player.matches(':hover') || fullscreenElement() === player || target === document.body;
				const onControl = target && target.closest('button, a, [role="slider"], [role="switch"], input');
				const key = event.key;
				const lower = key.length === 1 ? key.toLowerCase() : key;
				let handled = true;

				if (' ' === key && engaged && !onControl) {
					toggle();
				} else if ('k' === lower) {
					toggle();
				} else if ('j' === lower) {
					skip(-SKIP_SECONDS);
				} else if ('l' === lower) {
					skip(SKIP_SECONDS);
				} else if ('ArrowLeft' === key && engaged && !onControl) {
					skip(-5);
				} else if ('ArrowRight' === key && engaged && !onControl) {
					skip(5);
				} else if ('ArrowUp' === key && engaged && !onControl) {
					setVolume((video.muted ? 0 : video.volume) + 0.05);
				} else if ('ArrowDown' === key && engaged && !onControl) {
					setVolume((video.muted ? 0 : video.volume) - 0.05);
				} else if ('m' === lower) {
					muteButton.click();
				} else if ('f' === lower) {
					toggleFullscreen();
				} else if ('i' === lower && pipButton && !pipButton.hidden) {
					togglePip();
				} else if (/^[0-9]$/.test(key) && !event.shiftKey) {
					seekTo((Number(key) / 10) * duration());
				} else if ('<' === key) {
					video.playbackRate = SPEEDS[Math.max(0, SPEEDS.indexOf(video.playbackRate) - 1)];
				} else if ('>' === key) {
					video.playbackRate = SPEEDS[Math.min(SPEEDS.length - 1, SPEEDS.indexOf(video.playbackRate) + 1)];
				} else if ('N' === key && event.shiftKey) {
					advance(queue.next);
				} else if ('P' === key && event.shiftKey) {
					advance(queue.previous);
				} else if ('Escape' === key && !menu.hidden) {
					closeMenu();
				} else {
					handled = false;
				}

				if (handled) {
					event.preventDefault();
					showChrome();
					hideChromeSoon(IDLE_MS);
				}
			},
			{ signal }
		);

		/* Lock screen and headphone controls ----------------------------- */

		if ('mediaSession' in navigator) {
			const session = navigator.mediaSession;
			const poster = video.getAttribute('poster');
			const bind = (action, handler) => {
				try {
					session.setActionHandler(action, handler);
				} catch (error) {
					// Unsupported action on this browser.
				}
			};

			try {
				session.metadata = new window.MediaMetadata({
					title: config.title,
					artist: document.title.split(/[|–-]/).pop().trim(),
					artwork: poster ? [{ src: poster }] : [],
				});
			} catch (error) {
				// Metadata is a nicety.
			}

			bind('play', () => video.play().catch(() => {}));
			bind('pause', () => video.pause());
			bind('seekbackward', () => skip(-SKIP_SECONDS));
			bind('seekforward', () => skip(SKIP_SECONDS));
			bind('seekto', (details) => seekTo(details.seekTime));
			bind('nexttrack', queue.next ? () => advance(queue.next) : null);
			bind('previoustrack', queue.previous ? () => advance(queue.previous) : null);
		}

		/* Start ---------------------------------------------------------- */

		video.controls = false;
		video.removeAttribute('controls');
		chrome.hidden = false;
		player.classList.add('is-enhanced');

		const savedVolume = prefs.read('volume', 1);

		video.volume = clamp(Number(savedVolume) || 0, 0, 1) || 1;
		video.muted = true === prefs.read('muted', false);
		video.playbackRate = SPEEDS.includes(prefs.read('rate', 1)) ? prefs.read('rate', 1) : 1;

		/*
		 * The server printed a src, so the browser started loading it before this
		 * script ran. Either its failure event was missed, or the element was built
		 * inside the shell's parsed copy of the page, which has no media pipeline and
		 * leaves it in an error state. Whenever it has not produced metadata, load it
		 * again from here, so a player that looks ready always is.
		 */
		load(sourceFor(quality), 0, false, 0 === video.readyState || Boolean(video.error));

		const startAt = Number(new URL(window.location.href).searchParams.get('t'));

		if (startAt > 0) {
			video.addEventListener('loadedmetadata', () => seekTo(startAt), { once: true });
		}

		paintVolume();
		paintPlayState();
		paintSwitches();
		paintProgress(0);
		totalLabel.textContent = formatTime(duration());
		showChrome();

		// A click that brought the visitor here counts: the shell keeps the page, and its activation, alive.
		const activated = navigator.userActivation ? navigator.userActivation.hasBeenActive : false;

		if (activated || startAt > 0) {
			video.play().catch(() => {});
		}

		signal && signal.addEventListener('abort', () => {
			window.cancelAnimationFrame(frame);
			window.clearTimeout(idleTimer);
			window.clearInterval(countdown);
			video.pause();

			if (fullscreenElement() === player && document.exitFullscreen) {
				document.exitFullscreen().catch(() => {});
			}
		});

		return {
			currentTime: () => video.currentTime,
			sources: () => sources,
			refreshSources: recover,
			pause: () => video.pause(),
		};
	};

	/* Sharing -------------------------------------------------------------- */

	const initShare = (root, config, controller, signal) => {
		const dialog = root.querySelector('[data-fahar-share-dialog]');
		const opener = root.querySelector('[data-fahar-share-open]');

		if (!dialog || !opener) {
			return;
		}

		const input = dialog.querySelector('[data-fahar-share-input]');
		const startRow = dialog.querySelector('[data-fahar-startat]');
		const startInput = dialog.querySelector('[data-fahar-startat-input]');
		const startTime = dialog.querySelector('[data-fahar-startat-time]');
		const copy = dialog.querySelector('[data-fahar-copy]');
		const targets = Array.from(dialog.querySelectorAll('[data-fahar-share-target]'));

		const shareUrl = () => {
			const url = new URL(config.url);

			if (controller && startInput.checked) {
				url.searchParams.set('t', String(Math.floor(controller.currentTime())));
			}

			return url.href;
		};

		const refresh = () => {
			const url = shareUrl();

			input.value = url;
			targets.forEach((link) => {
				link.href = link.dataset.template
					.replace('{url}', encodeURIComponent(url))
					.replace('{text}', encodeURIComponent(config.title));
			});
		};

		const close = () => {
			if ('function' === typeof dialog.close) {
				dialog.close();
			} else {
				dialog.removeAttribute('open');
			}
		};

		opener.addEventListener('click', async () => {
			// Phones have a better sheet than ours.
			if (!fine.matches && navigator.share) {
				try {
					await navigator.share({ title: config.title, url: config.url });

					return;
				} catch (error) {
					if ('AbortError' === error.name) {
						return;
					}
				}
			}

			const time = controller ? Math.floor(controller.currentTime()) : 0;

			startRow.hidden = time < 5;
			startInput.checked = false;
			startTime.textContent = formatTime(time);
			refresh();

			if ('function' === typeof dialog.showModal) {
				dialog.showModal();
			} else {
				dialog.setAttribute('open', '');
			}

			input.select();
		});

		startInput.addEventListener('change', refresh);

		copy.addEventListener('click', async () => {
			refresh();

			try {
				await navigator.clipboard.writeText(input.value);
			} catch (error) {
				input.select();
				document.execCommand('copy');
			}

			copy.classList.add('is-copied');
			window.setTimeout(() => copy.classList.remove('is-copied'), 2000);
		});

		dialog.addEventListener('click', (event) => {
			if (event.target === dialog || event.target.closest('[data-fahar-dialog-close]')) {
				close();
			}
		});

		signal && signal.addEventListener('abort', close);
	};

	/* Download ------------------------------------------------------------- */

	const initDownload = (root, config, controller, signal) => {
		const dialog = root.querySelector('[data-fahar-download-dialog]');
		const opener = root.querySelector('[data-fahar-download-open]');

		if (!dialog || !opener) {
			return;
		}

		const list = dialog.querySelector('[data-fahar-download-list]');
		const status = dialog.querySelector('[data-fahar-download-status]');
		const MAX_IN_MEMORY = 600 * 1024 * 1024;
		const slug = (config.title || 'video').trim().replace(/[\\/:*?"<>|]+/g, '').replace(/\s+/g, '-').slice(0, 80) || 'video';

		const close = () => {
			if ('function' === typeof dialog.close) {
				dialog.close();
			} else {
				dialog.removeAttribute('open');
			}
		};

		const download = async (source, button) => {
			const name = `${slug}${source.height ? `-${source.height}p` : ''}.mp4`;

			button.disabled = true;
			status.hidden = false;
			status.textContent = TEXT.downloading;

			try {
				const response = await window.fetch(source.url, { signal });
				const total = Number(response.headers.get('content-length')) || 0;

				if (!response.ok || !response.body || total > MAX_IN_MEMORY) {
					throw new Error('direct');
				}

				const reader = response.body.getReader();
				const chunks = [];
				let received = 0;

				for (;;) {
					const { done, value } = await reader.read();

					if (done) {
						break;
					}

					chunks.push(value);
					received += value.length;
					status.textContent = total
						? `${TEXT.downloading} ${digits.format(Math.round((received / total) * 100))}٪`
						: TEXT.downloading;
				}

				const href = URL.createObjectURL(new Blob(chunks, { type: 'video/mp4' }));
				const link = document.createElement('a');

				link.href = href;
				link.download = name;
				link.hidden = true;
				document.body.append(link);
				link.click();
				link.remove();
				window.setTimeout(() => URL.revokeObjectURL(href), 60000);
				status.textContent = TEXT.downloaded;
			} catch (error) {
				// Cross-origin refusal or a very large file: let the browser fetch it itself.
				if (error && 'AbortError' === error.name) {
					return;
				}

				window.open(source.url, '_blank', 'noopener');
				status.textContent = TEXT.downloadFailed;
			} finally {
				button.disabled = false;
			}
		};

		opener.addEventListener('click', () => {
			const sources = (controller ? controller.sources() : config.sources).slice().reverse();

			list.replaceChildren();
			status.hidden = true;

			sources.forEach((source) => {
				const item = document.createElement('li');
				const button = document.createElement('button');
				const label = document.createElement('span');
				const size = document.createElement('span');

				button.type = 'button';
				button.className = 'fahar-watch__quality';
				label.textContent = source.height ? `${digits.format(source.height)}p` : 'MP4';
				size.textContent = (source.size || '').replace(/[0-9]/g, (digit) => digits.format(Number(digit)));
				button.append(label, size);
				button.addEventListener('click', () => download(source, button));
				item.append(button);
				list.append(item);
			});

			if ('function' === typeof dialog.showModal) {
				dialog.showModal();
			} else {
				dialog.setAttribute('open', '');
			}
		});

		dialog.addEventListener('click', (event) => {
			if (event.target === dialog || event.target.closest('[data-fahar-dialog-close]')) {
				close();
			}
		});

		signal && signal.addEventListener('abort', close);
	};

	/* The description folds to a few lines, as YouTube's does. ------------ */

	const initTitle = (root) => {
		const title = root.querySelector('.fahar-watch__title');

		if (title) {
			title.addEventListener('click', () => title.classList.toggle('is-open'));
		}
	};

	const initDescription = (root) => {
		const box = root.querySelector('[data-fahar-description]');
		const body = box ? box.querySelector('[data-fahar-description-body]') : null;
		const toggle = box ? box.querySelector('[data-fahar-description-toggle]') : null;

		if (!box || !body || !toggle) {
			return;
		}

		const measure = () => {
			if (box.classList.contains('is-open')) {
				return;
			}

			toggle.hidden = body.scrollHeight <= body.clientHeight + 2;
			box.classList.toggle('is-clamped', !toggle.hidden);
		};

		const set = (open) => {
			box.classList.toggle('is-open', open);
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			setLabel(toggle, open ? TEXT.less : TEXT.more);
		};

		toggle.addEventListener('click', () => set(!box.classList.contains('is-open')));
		box.addEventListener('click', (event) => {
			if (box.classList.contains('is-clamped') && !box.classList.contains('is-open') && !event.target.closest('a, button')) {
				set(true);
			}
		});

		measure();
		window.requestAnimationFrame(measure);

		if ('ResizeObserver' in window) {
			new window.ResizeObserver(measure).observe(box);
		}
	};

	window.faharWatchPlayer = { mount(root, config, signal) { return initPlayer(root, config, {next:null, previous:null}, signal); } };
	document.dispatchEvent(new Event('fahar:player-ready'));

	const initialize = () => {
		document.querySelectorAll('[data-fahar-watch]').forEach((root) => {
			if (root.dataset.faharWatchReady) {
				return;
			}

			root.dataset.faharWatchReady = '1';

			const player = root.querySelector('[data-fahar-player]');
			let config = {};

			try {
				config = JSON.parse(player.dataset.faharWatchConfig || '{}');
			} catch (error) {
				return;
			}

			const signal = viewSignal();
			const queue = initQueue(root, config);
			const controller = initPlayer(root, config, queue, signal);

			initShare(root, config, controller, signal);
			initDownload(root, config, controller, signal);
			initDescription(root);
			initTitle(root);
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
