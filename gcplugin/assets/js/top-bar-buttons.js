(function () {
	'use strict';

	var list = document.getElementById('gcplugin-top-bar-button-list');
	var template = document.getElementById('gcplugin-top-bar-button-template');
	var addButton = document.getElementById('gcplugin-add-top-bar-button');

	if (!list || !template || !addButton) {
		return;
	}

	var nextIndex = parseInt(list.getAttribute('data-next-index'), 10) || 0;

	addButton.addEventListener('click', function (event) {
		event.preventDefault();

		var rowMarkup = template.innerHTML.replace(/__INDEX__/g, String(nextIndex));
		var holder = document.createElement('div');
		holder.innerHTML = rowMarkup;

		if (holder.firstElementChild) {
			list.appendChild(holder.firstElementChild);
			nextIndex += 1;
		}
	});

	list.addEventListener('click', function (event) {
		if (!event.target.classList.contains('gcplugin-remove-top-bar-button')) {
			return;
		}

		event.preventDefault();
		var row = event.target.parentNode;

		if (row && row.classList.contains('gcplugin-top-bar-button-row')) {
			row.parentNode.removeChild(row);
		}
	});
}());
