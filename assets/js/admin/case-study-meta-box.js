/** Gallery media picker for the case study meta box. */
(() => {
	'use strict';

	jQuery(($) => {
		const input = document.getElementById('fahar-cs-gallery-input');
		const preview = document.getElementById('fahar-cs-gallery-preview');
		const button = document.getElementById('fahar-cs-gallery-button');

		if (!input || !preview || !button || !window.wp || !window.wp.media) {
			return;
		}

		const l10n = window.faharCaseStudyMediaL10n || {};
		let frame = null;

		const getIds = () => input.value.split(',').map((id) => parseInt(id, 10)).filter((id) => Number.isInteger(id) && id > 0);

		const setIds = (ids) => {
			input.value = ids.join(',');
		};

		const removeItem = (attachmentId) => {
			setIds(getIds().filter((id) => id !== attachmentId));
			const item = preview.querySelector(`[data-attachment-id="${attachmentId}"]`);
			if (item) {
				item.remove();
			}
		};

		const appendItem = (attachment) => {
			const item = document.createElement('span');
			item.className = 'fahar-cs-gallery-preview__item';
			item.dataset.attachmentId = String(attachment.id);

			const img = document.createElement('img');
			img.src = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;
			img.alt = '';

			const remove = document.createElement('button');
			remove.type = 'button';
			remove.className = 'button-link fahar-cs-gallery-preview__remove';
			remove.setAttribute('aria-label', 'حذف تصویر');
			remove.textContent = '×';
			remove.addEventListener('click', () => removeItem(attachment.id));

			item.append(img, remove);
			preview.append(item);
		};

		preview.querySelectorAll('.fahar-cs-gallery-preview__remove').forEach((removeButton) => {
			removeButton.addEventListener('click', () => {
				const item = removeButton.closest('[data-attachment-id]');
				const attachmentId = item ? parseInt(item.dataset.attachmentId, 10) : 0;
				if (attachmentId) {
					removeItem(attachmentId);
				}
			});
		});

		button.addEventListener('click', (event) => {
			event.preventDefault();

			if (!frame) {
				frame = window.wp.media({
					title: l10n.title || 'انتخاب تصاویر گالری',
					button: { text: l10n.button || 'افزودن به گالری' },
					multiple: true,
					library: { type: 'image' },
				});

				frame.on('select', () => {
					const selection = frame.state().get('selection');
					const existingIds = getIds();
					const nextIds = existingIds.slice();

					selection.each((attachment) => {
						const data = attachment.toJSON();
						if (!existingIds.includes(data.id)) {
							nextIds.push(data.id);
							appendItem(data);
						}
					});

					setIds(nextIds);
				});
			}

			frame.open();
		});
	});
})();
