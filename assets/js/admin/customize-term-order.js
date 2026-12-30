/** Customizer control: drag-and-drop order, visibility and thumbnails for carousel categories. */
(() => {
	'use strict';

	if (!window.wp || !window.wp.customize) {
		return;
	}

	window.wp.customize.controlConstructor.fahar_term_order = window.wp.customize.Control.extend({
		ready() {
			const control = this;
			const $list = control.container.find('[data-fahar-term-order]');

			if (!$list.length) {
				return;
			}

			const save = () => {
				const rows = $list.children('[data-term-id]').map((index, item) => ({
					id: parseInt(item.dataset.termId, 10),
					on: item.querySelector('.fahar-term-order__toggle').checked ? 1 : 0,
					img: parseInt(item.dataset.imageId, 10) || 0,
				})).get();

				control.setting.set(JSON.stringify(rows));
			};

			$list.sortable({
				axis: 'y',
				handle: '.fahar-term-order__handle',
				containment: 'parent',
				tolerance: 'pointer',
				update: save,
			});

			$list.on('change', '.fahar-term-order__toggle', (event) => {
				event.currentTarget.closest('[data-term-id]').classList.toggle('is-disabled', !event.currentTarget.checked);
				save();
			});

			const setImage = (item, id, src) => {
				const image = item.querySelector('.fahar-term-order__pick img');
				const shown = src || item.dataset.autoSrc || '';

				item.dataset.imageId = String(id);
				item.classList.toggle('has-image', id > 0);
				image.src = shown;
				image.hidden = !shown;
				save();
			};

			let frame = null;
			let target = null;

			$list.on('click', '.fahar-term-order__pick', (event) => {
				if (!window.wp.media) {
					return;
				}

				target = event.currentTarget.closest('[data-term-id]');

				if (!frame) {
					frame = window.wp.media({
						library: { type: 'image' },
						multiple: false,
					});

					frame.on('select', () => {
						const attachment = frame.state().get('selection').first().toJSON();
						const sizes = attachment.sizes || {};
						const src = (sizes.thumbnail || sizes.medium || attachment).url;

						if (target) {
							setImage(target, attachment.id, src);
						}
					});
				}

				frame.open();
			});

			$list.on('click', '.fahar-term-order__clear', (event) => {
				setImage(event.currentTarget.closest('[data-term-id]'), 0, '');
			});

			$list.on('click', '.fahar-term-order__move', (event) => {
				const button = event.currentTarget;
				const item = button.closest('[data-term-id]');
				const sibling = 'up' === button.dataset.direction ? item.previousElementSibling : item.nextElementSibling;

				if (!sibling) {
					return;
				}

				if ('up' === button.dataset.direction) {
					sibling.before(item);
				} else {
					sibling.after(item);
				}

				button.focus();
				save();
			});
		},
	});
})();
