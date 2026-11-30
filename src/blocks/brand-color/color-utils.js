export const DEFAULT_HEX = "#F36523";

export function normalizeHex(value) {
	if (typeof value !== "string") {
		return null;
	}

	const hex = value.trim().replace(/^#/, "");
	if (/^[\da-f]{3}$/i.test(hex)) {
		return `#${hex
			.split("")
			.map((character) => `${character}${character}`)
			.join("")
			.toUpperCase()}`;
	}

	if (/^[\da-f]{6}$/i.test(hex)) {
		return `#${hex.toUpperCase()}`;
	}

	return null;
}

export function hexToRgb(value) {
	const hex = normalizeHex(value) || DEFAULT_HEX;
	return hex
		.slice(1)
		.match(/.{2}/g)
		.map((channel) => Number.parseInt(channel, 16))
		.join(", ");
}
