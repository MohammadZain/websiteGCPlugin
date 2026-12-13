(function () {
	'use strict';

	var selectButton = document.getElementById('gcplugin-news-select-image');
	var removeButton = document.getElementById('gcplugin-news-remove-image');
	var imageIdField = document.getElementById('gcplugin-news-image-id');
	var imagePreview = document.getElementById('gcplugin-news-image-preview');

	if (!selectButton || !removeButton || !imageIdField || !imagePreview || !window.wp || !wp.media) {
		return;
	}

	var mediaFrame;

	selectButton.addEventListener('click', function (event) {
		event.preventDefault();

		if (!mediaFrame) {
			mediaFrame = wp.media({
				title: gcpluginNewsMedia.title,
				button: { text: gcpluginNewsMedia.button },
				library: { type: 'image' },
				multiple: false
			});

			mediaFrame.on('select', function () {
				var attachment = mediaFrame.state().get('selection').first().toJSON();
				imageIdField.value = attachment.id;
				imagePreview.src = attachment.sizes && attachment.sizes.medium
					? attachment.sizes.medium.url
					: attachment.url;
				imagePreview.style.display = 'block';
				removeButton.disabled = false;
			});
		}

		mediaFrame.open();
	});

	removeButton.addEventListener('click', function (event) {
		event.preventDefault();
		imageIdField.value = '';
		imagePreview.removeAttribute('src');
		imagePreview.style.display = 'none';
		removeButton.disabled = true;
	});
}());
