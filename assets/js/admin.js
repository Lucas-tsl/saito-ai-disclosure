/**
 * Saito AI Disclosure : page Saito > Mentions IA. Ajout / suppression de
 * mentions, choix de l'icône (icônes de l'UE ou image de la médiathèque)
 * avec aperçu, sélecteur de couleur.
 */
(function () {
	"use strict";

	var settings = window.saitoAiDisclosureAdmin || {};

	function setPreview(cell, src) {
		var preview = cell.querySelector(".saito-ai-disclosure-preview");
		if (!preview) {
			return;
		}
		preview.src = src || "";
		preview.hidden = !src;
	}

	function onIconChange(select) {
		var cell = select.closest(".saito-ai-disclosure-display-cell");
		var media = cell.querySelector(".saito-ai-disclosure-media");
		var isCustom = select.value === "custom";
		media.hidden = !isCustom;
		if (isCustom) {
			setPreview(cell, media.getAttribute("data-src") || "");
		} else {
			setPreview(cell, select.options[select.selectedIndex].getAttribute("data-src"));
		}
	}

	function openMedia(button) {
		if (!window.wp || !window.wp.media) {
			return;
		}
		var cell = button.closest(".saito-ai-disclosure-display-cell");
		var media = cell.querySelector(".saito-ai-disclosure-media");
		var frame = window.wp.media({
			title: settings.mediaTitle,
			button: { text: settings.mediaButton },
			library: { type: "image" },
			multiple: false,
		});
		frame.on("select", function () {
			var attachment = frame.state().get("selection").first().toJSON();
			var sizes = attachment.sizes || {};
			var src = (sizes.thumbnail || sizes.medium || attachment).url;
			cell.querySelector(".saito-ai-disclosure-icon-id").value = attachment.id;
			media.setAttribute("data-src", src);
			setPreview(cell, src);
		});
		frame.open();
	}

	function init() {
		var table = document.querySelector(".saito-ai-disclosure-mentions");
		var template = document.getElementById("saito-ai-disclosure-row-template");
		var addButton = document.querySelector(".saito-ai-disclosure-add");

		if (table && template && addButton) {
			table.querySelectorAll(".saito-ai-disclosure-media").forEach(function (media) {
				var preview = media.closest(".saito-ai-disclosure-display-cell").querySelector(".saito-ai-disclosure-preview");
				if (!media.hidden && preview && preview.getAttribute("src")) {
					media.setAttribute("data-src", preview.getAttribute("src"));
				}
			});

			addButton.addEventListener("click", function () {
				var html = template.innerHTML.replace(/__INDEX__/g, String(Date.now()));
				table.insertAdjacentHTML("beforeend", html);
				var first = table.lastElementChild ? table.lastElementChild.querySelector(".saito-ai-disclosure-label-input") : null;
				if (first) {
					first.focus();
				}
			});

			table.addEventListener("input", function (event) {
				if (event.target.classList.contains("saito-ai-disclosure-label-input")) {
					var title = event.target.closest(".saito-ai-disclosure-row").querySelector(".saito-ai-disclosure-row__title");
					title.textContent = event.target.value.trim() || title.getAttribute("data-empty");
					return;
				}
				if (!event.target.classList.contains("saito-ai-disclosure-size-input")) {
					return;
				}
				var cell = event.target.closest(".saito-ai-disclosure-display-cell");
				var preview = cell.querySelector(".saito-ai-disclosure-preview");
				var size = parseInt(event.target.value || event.target.placeholder, 10);
				if (preview && size >= 12 && size <= 120) {
					preview.style.height = size + "px";
				}
			});

			table.addEventListener("change", function (event) {
				if (event.target.classList.contains("saito-ai-disclosure-icon-select")) {
					onIconChange(event.target);
				}
			});

			table.addEventListener("click", function (event) {
				var choose = event.target.closest(".saito-ai-disclosure-media-choose");
				if (choose) {
					openMedia(choose);
					return;
				}
				var button = event.target.closest(".saito-ai-disclosure-remove");
				if (!button) {
					return;
				}
				var row = button.closest(".saito-ai-disclosure-row");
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
