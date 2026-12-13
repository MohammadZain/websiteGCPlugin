(function () {
	'use strict';

	var selectButton = document.getElementById('gcplugin-news-select-image');
	var removeButton = document.getElementById('gcplugin-news-remove-image');
	var imageIdField = document.getElementById('gcplugin-news-image-id');
	var imagePreview = document.getElementById('gcplugin-news-image-preview');
	var contentImagesButton = document.getElementById('gcplugin-news-add-content-images');
	var contentImageList = document.getElementById('gcplugin-news-content-image-list');

	if (!selectButton || !removeButton || !imageIdField || !imagePreview || !window.wp || !wp.media) {
		return;
	}

	var mediaFrame;
	var contentMediaFrame;

	function addContentImage(attachment) {
		if (contentImageList.querySelector('[data-photo-id="' + attachment.id + '"]')) {
			return;
		}

		var photo = document.createElement('div');
		photo.className = 'gcplugin-news-content-image';
		photo.setAttribute('data-photo-id', attachment.id);
		photo.style.cssText = 'position:relative;';

		var preview = document.createElement('img');
		preview.src = attachment.sizes && attachment.sizes.thumbnail
			? attachment.sizes.thumbnail.url
			: attachment.url;
		preview.alt = attachment.alt || '';
		preview.style.cssText = 'display:block;width:100px;height:100px;object-fit:cover;border:1px solid #dcdcde;';

		var imageId = document.createElement('input');
		imageId.type = 'hidden';
		imageId.name = 'news_content_images[]';
		imageId.value = attachment.id;

		var removeButton = document.createElement('button');
		removeButton.className = 'button gcplugin-news-remove-content-image';
		removeButton.type = 'button';
		removeButton.textContent = gcpluginNewsMedia.removeContentImage;
		removeButton.setAttribute('aria-label', gcpluginNewsMedia.removeContentImage);
		removeButton.style.cssText = 'position:absolute;right:4px;top:4px;';

		photo.appendChild(preview);
		photo.appendChild(imageId);
		photo.appendChild(removeButton);
		contentImageList.appendChild(photo);
	}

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

	if (contentImagesButton && contentImageList) {
		contentImagesButton.addEventListener('click', function (event) {
			event.preventDefault();

			if (!contentMediaFrame) {
				contentMediaFrame = wp.media({
					title: gcpluginNewsMedia.contentTitle,
					button: { text: gcpluginNewsMedia.contentButton },
					library: { type: 'image' },
					multiple: true
				});

				contentMediaFrame.on('select', function () {
					contentMediaFrame.state().get('selection').each(function (attachmentModel) {
						addContentImage(attachmentModel.toJSON());
					});
				});
			}

			contentMediaFrame.open();
		});

		contentImageList.addEventListener('click', function (event) {
			if (!event.target.classList.contains('gcplugin-news-remove-content-image')) {
				return;
			}

			event.preventDefault();
			contentImageList.removeChild(event.target.parentNode);
		});
	}
}());
