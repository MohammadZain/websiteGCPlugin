(function () {
	'use strict';

	var list = document.getElementById('gcplugin-games-list');
	var template = document.getElementById('gcplugin-game-template');
	var addButton = document.getElementById('gcplugin-add-game');

	if (!list || !template || !addButton) {
		return;
	}

	var nextIndex = parseInt(list.getAttribute('data-next-index'), 10);
	if (isNaN(nextIndex)) {
		nextIndex = 0;
	}

	function findParentWithClass(element, className) {
		while (element && element !== list && !element.classList.contains(className)) {
			element = element.parentNode;
		}

		return element === list ? null : element;
	}

	addButton.addEventListener('click', function (event) {
		event.preventDefault();

		var rowMarkup = template.innerHTML
			.replace(/__INDEX__/g, String(nextIndex))
			.replace(/__POSITION__/g, String(nextIndex + 1));
		var holder = document.createElement('div');
		holder.innerHTML = rowMarkup;

		if (holder.firstElementChild) {
			list.appendChild(holder.firstElementChild);
			nextIndex += 1;
		}
	});

	list.addEventListener('click', function (event) {
		var selectButton = findParentWithClass(event.target, 'gcplugin-game-select-image');
		if (selectButton) {
			event.preventDefault();

			if (!window.wp || !wp.media) {
				return;
			}

			var imageRow = findParentWithClass(selectButton, 'gcplugin-game-row');
			var mediaFrame = wp.media({
				title: gcpluginGamesMedia.title,
				button: { text: gcpluginGamesMedia.button },
				library: { type: 'image' },
				multiple: false
			});

			mediaFrame.on('select', function () {
				var attachment = mediaFrame.state().get('selection').first().toJSON();
				var imageId = imageRow.querySelector('.gcplugin-game-image-id');
				var preview = imageRow.querySelector('.gcplugin-game-image-preview');
				var removeImage = imageRow.querySelector('.gcplugin-game-remove-image');

				imageId.value = attachment.id;
				preview.src = attachment.sizes && attachment.sizes.medium
					? attachment.sizes.medium.url
					: attachment.url;
				preview.style.display = 'block';
				removeImage.disabled = false;
			});

			mediaFrame.open();
			return;
		}

		var removeImageButton = findParentWithClass(event.target, 'gcplugin-game-remove-image');
		if (removeImageButton) {
			event.preventDefault();
			var imageRow = findParentWithClass(removeImageButton, 'gcplugin-game-row');
			imageRow.querySelector('.gcplugin-game-image-id').value = '';
			imageRow.querySelector('.gcplugin-game-image-preview').removeAttribute('src');
			imageRow.querySelector('.gcplugin-game-image-preview').style.display = 'none';
			removeImageButton.disabled = true;
			return;
		}

		var removeGameButton = findParentWithClass(event.target, 'gcplugin-remove-game');
		if (removeGameButton) {
			event.preventDefault();
			var gameRow = findParentWithClass(removeGameButton, 'gcplugin-game-row');
			gameRow.parentNode.removeChild(gameRow);
		}
	});
}());
