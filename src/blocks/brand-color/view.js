import { __, sprintf } from "@wordpress/i18n";

function fallbackCopy(text) {
	const textarea = document.createElement("textarea");
	textarea.value = text;
	textarea.setAttribute("readonly", "");
	textarea.style.position = "fixed";
	textarea.style.opacity = "0";
	document.body.appendChild(textarea);

	try {
		textarea.select();
		if (!document.execCommand("copy")) {
			throw new Error("The browser could not copy the color value.");
		}
	} finally {
		textarea.remove();
	}
}

async function copyToClipboard(text) {
	if (navigator.clipboard && navigator.clipboard.writeText) {
		try {
			await navigator.clipboard.writeText(text);
			return;
		} catch {
			fallbackCopy(text);
			return;
		}
	}

	fallbackCopy(text);
}

document.addEventListener("click", (event) => {
	if (!(event.target instanceof Element)) {
		return;
	}

	const button = event.target.closest("[data-afb-copy-color]");
	if (!button || button.dataset.copying === "true") {
		return;
	}

	const block = button.closest(".wp-block-aosp-brand-color");
	const feedback = block?.querySelector(".afb-brand-color__feedback");
	const hex = button.dataset.hex;
	const copyLabel = button.dataset.copyLabel || __("HEX", "afb-parade");
	if (!feedback || !hex) {
		return;
	}

	button.dataset.copying = "true";
	button.classList.remove("is-copied", "is-copy-error");
	feedback.textContent = "";

	copyToClipboard(hex)
		.then(() => {
			button.classList.add("is-copied");
			feedback.textContent = sprintf(__("Copied %1$s (%2$s) to clipboard", "afb-parade"), copyLabel, hex);
			window.setTimeout(() => {
				button.classList.remove("is-copied");
				feedback.textContent = "";
			}, 2200);
		})
		.catch((error) => {
			console.error("Could not copy the brand color.", error);
			button.classList.add("is-copy-error");
			feedback.textContent = sprintf(
				__(
					"Could not copy %1$s (%2$s). Please copy the hex value manually.",
					"afb-parade"
				),
				copyLabel,
				hex
			);
		})
		.finally(() => {
			delete button.dataset.copying;
		});
});
