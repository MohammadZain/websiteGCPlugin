(function () {
	'use strict';

	var list = document.getElementById('gcplugin-top-bar-button-list');
	var template = document.getElementById('gcplugin-top-bar-button-template');
	var addButton = document.getElementById('gcplugin-add-top-bar-button');

	if (!list || !template || !addButton) {
		return;
	}

	var nextIndex = parseInt(list.getAttribute('data-next-index'), 10);
	if (isNaN(nextIndex)) {
		nextIndex = 0;
	}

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
		var target = event.target;
		while (target && target !== list && !target.classList.contains('gcplugin-remove-top-bar-button')) {
			target = target.parentNode;
		}

		if (!target || target === list) {
			return;
		}

		event.preventDefault();
		var row = target.parentNode;

		if (row && row.classList.contains('gcplugin-top-bar-button-row')) {
			row.parentNode.removeChild(row);
		}
	});
}());
