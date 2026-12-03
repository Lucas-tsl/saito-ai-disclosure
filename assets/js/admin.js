/**
 * Saito AI Disclosure : liste des mentions (ajout / suppression de lignes)
 * et sélecteur de couleur de la page Saito > Mentions IA.
 */
(function () {
	"use strict";

	var settings = window.saitoAiDisclosureAdmin || {};

	function init() {
		var table = document.querySelector(".saito-ai-disclosure-mentions tbody");
		var template = document.getElementById("saito-ai-disclosure-row-template");
		var addButton = document.querySelector(".saito-ai-disclosure-add");

		if (table && template && addButton) {
			addButton.addEventListener("click", function () {
				var html = template.innerHTML.replace(/__INDEX__/g, String(Date.now()));
				table.insertAdjacentHTML("beforeend", html);
				var inputs = table.lastElementChild ? table.lastElementChild.querySelectorAll("input") : [];
				if (inputs.length > 1) {
					inputs[1].focus();
				}
			});

			table.addEventListener("click", function (event) {
				var button = event.target.closest(".saito-ai-disclosure-remove");
				if (!button) {
					return;
				}
				var row = button.closest("tr");
				var key = row.querySelector(".saito-ai-disclosure-key");
				if (key && key.value && settings.confirmRemove && !window.confirm(settings.confirmRemove)) {
					return;
				}
				row.remove();
				addButton.focus();
			});
		}

		if (window.jQuery && window.jQuery.fn.wpColorPicker) {
			window.jQuery(".saito-ai-disclosure-color").wpColorPicker();
		}
	}

	if (document.readyState === "loading") {
		document.addEventListener("DOMContentLoaded", init);
	} else {
		init();
	}
})();
