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

	var svgCache = {};

	function fieldValue(id, fallback) {
		var field = document.getElementById(id);
		return field && field.value ? field.value : fallback;
	}

	// Variante réglée pour les icônes sous les contenus.
	function contentVariant() {
		return fieldValue("saito-ai-disclosure-icon_variant", "black");
	}

	// Icône de l'UE aux couleurs personnalisées : même principe que le site
	// (formes officielles, fond = cls-1, lettres = cls-2).
	function customIconSrc(file) {
		var url = settings.iconBase + file + "-black.svg";
		if (!svgCache[url]) {
			svgCache[url] = window.fetch(url).then(function (response) {
				return response.text();
			});
		}
		var bg = fieldValue("saito-ai-disclosure-icon-bg", "#000000");
		var text = fieldValue("saito-ai-disclosure-icon-text", "#ffffff");
		var opacity = fieldValue("saito-ai-disclosure-icon-opacity", "100") === "50" ? "0.5" : "1";
		return svgCache[url].then(function (svg) {
			var style = "<style>.cls-1{fill-rule:evenodd;fill:" + bg + ";fill-opacity:" + opacity + "}.cls-2{fill:" + text + "}</style>";
			return "data:image/svg+xml;charset=utf-8," + encodeURIComponent(svg.replace(/<style[^>]*>[\s\S]*?<\/style>/, style));
		});
	}

	// Source d'une icône de l'UE dans la variante réglée.
	function euIconSrc(icon, variant) {
		var file = (settings.iconFiles || {})[icon];
		if (!file) {
			return Promise.resolve("");
		}
		if (variant === "custom") {
			return customIconSrc(file);
		}
		return Promise.resolve(settings.iconBase + file + "-" + variant + ".svg");
	}

	function refreshCard(cell) {
		var select = cell.querySelector(".saito-ai-disclosure-icon-select");
		var media = cell.querySelector(".saito-ai-disclosure-media");
		var box = cell.querySelector(".saito-ai-disclosure-preview-box");
		var variant = contentVariant();
		if (!select) {
			return;
		}
		media.hidden = select.value !== "custom";
		if (box) {
			box.classList.toggle("saito-ai-disclosure-preview-box--dark", select.value !== "custom" && variant.indexOf("white") === 0);
		}
		if (select.value === "custom") {
			setPreview(cell, media.getAttribute("data-src") || "");
			return;
		}
		var wanted = select.value + "|" + variant;
		cell.setAttribute("data-preview", wanted);
		euIconSrc(select.value, variant).then(function (src) {
			if (cell.getAttribute("data-preview") === wanted) {
				setPreview(cell, src);
			}
		});
	}

	function refreshAll() {
		document.querySelectorAll(".saito-ai-disclosure-display-cell").forEach(refreshCard);
		var sample = document.querySelector(".saito-ai-disclosure-sample");
		if (sample) {
			customIconSrc((settings.iconFiles || {}).eu_ai_generated || "ai-generated").then(function (src) {
				sample.src = src;
			});
		}
	}

	function onIconChange(select) {
		refreshCard(select.closest(".saito-ai-disclosure-display-cell"));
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

		["saito-ai-disclosure-icon_variant", "saito-ai-disclosure-icon-opacity"].forEach(function (id) {
			var field = document.getElementById(id);
			if (field) {
				field.addEventListener("change", refreshAll);
			}
		});

		if (window.jQuery && window.jQuery.fn.wpColorPicker) {
			var later = function () {
				window.setTimeout(refreshAll, 0);
			};
			window.jQuery(".saito-ai-disclosure-color").wpColorPicker({ change: later, clear: later });
		}

		if (window.fetch && window.Promise) {
			refreshAll();
		}
	}

	if (document.readyState === "loading") {
		document.addEventListener("DOMContentLoaded", init);
	} else {
		init();
	}
})();
