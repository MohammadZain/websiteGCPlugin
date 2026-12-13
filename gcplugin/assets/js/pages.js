(function () {
	'use strict';

	var selectButton = document.getElementById('gcplugin-page-select-photos');
	var photoList = document.getElementById('gcplugin-page-photo-list');

	if (!selectButton || !photoList) {
		return;
	}

	function addPhoto(attachment) {
		if (photoList.querySelector('[data-photo-id="' + attachment.id + '"]')) {
			return;
		}

		var photo = document.createElement('div');
		photo.className = 'gcplugin-page-photo';
		photo.setAttribute('data-photo-id', attachment.id);
		photo.style.cssText = 'display:inline-flex;position:relative;margin:0 12px 12px 0;vertical-align:top;';

		var preview = document.createElement('img');
		preview.src = attachment.sizes && attachment.sizes.thumbnail
			? attachment.sizes.thumbnail.url
			: attachment.url;
		preview.alt = attachment.alt || '';
		preview.style.cssText = 'display:block;width:100px;height:100px;object-fit:cover;border:1px solid #dcdcde;';

		var imageId = document.createElement('input');
		imageId.type = 'hidden';
		imageId.name = 'gcplugin_page_photos[]';
		imageId.value = attachment.id;

		var removeButton = document.createElement('button');
		removeButton.className = 'button-link-delete gcplugin-page-remove-photo';
		removeButton.type = 'button';
		removeButton.textContent = gcpluginPageMedia.remove;
		removeButton.setAttribute('aria-label', gcpluginPageMedia.remove);
		removeButton.style.cssText = 'position:absolute;right:4px;top:4px;padding:2px 6px;background:#fff;';

		photo.appendChild(preview);
		photo.appendChild(imageId);
		photo.appendChild(removeButton);
		photoList.appendChild(photo);
	}

	selectButton.addEventListener('click', function (event) {
		event.preventDefault();

		if (!window.wp || !wp.media) {
			return;
		}

		var mediaFrame = wp.media({
			title: gcpluginPageMedia.title,
			button: { text: gcpluginPageMedia.button },
			library: { type: 'image' },
			multiple: true
		});

		mediaFrame.on('select', function () {
			mediaFrame.state().get('selection').each(function (attachmentModel) {
				addPhoto(attachmentModel.toJSON());
			});
		});

		mediaFrame.open();
	});

	photoList.addEventListener('click', function (event) {
		if (!event.target.classList.contains('gcplugin-page-remove-photo')) {
			return;
		}

		event.preventDefault();
		var photo = event.target.parentNode;
		photoList.removeChild(photo);
	});
}());
