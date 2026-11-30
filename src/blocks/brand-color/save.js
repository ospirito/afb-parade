import { useBlockProps } from "@wordpress/block-editor";
import { __, sprintf } from "@wordpress/i18n";

import { DEFAULT_HEX, hexToRgb, normalizeHex } from "./color-utils";

export default function save({ attributes }) {
	const hex = normalizeHex(attributes.hex) || DEFAULT_HEX;
	const textHex = normalizeHex(attributes.textHex);
	const useTextColor = attributes.useTextColor && Boolean(textHex);
	const name = attributes.name || __("Brand color", "afb-parade");
	const blockProps = useBlockProps.save();
	const CardTag = useTextColor ? "div" : "button";
	const copyCardProps = useTextColor
		? {}
		: {
				type: "button",
				"data-afb-copy-color": "true",
				"data-hex": hex,
				"data-copy-label": __("HEX", "afb-parade"),
				"aria-label": sprintf(
					__("Copy %1$s color (%2$s) to clipboard", "afb-parade"),
					name,
					hex,
				),
			};

	return (
		<div {...blockProps}>
			<CardTag className="afb-brand-color__card" {...copyCardProps}>
				<div
					className="afb-brand-color__swatch"
					style={{ backgroundColor: hex }}
				>
					{useTextColor && (
						<>
							<span
								className="afb-brand-color__text-label"
								style={{ color: textHex }}
							>
								Text Color
								<br />
								{textHex}
							</span>
							<div className="afb-brand-color__copy-actions">
								<button
									className="afb-brand-color__copy-action"
									type="button"
									data-afb-copy-color="true"
									data-hex={hex}
									data-copy-label={__("Background", "afb-parade")}
									aria-label={sprintf(
										__("Copy background color %s to clipboard", "afb-parade"),
										hex,
									)}
									title={sprintf(
										__("Copy background color %s", "afb-parade"),
										hex,
									)}
								>
									<span aria-hidden="true">BG</span>
								</button>
								<button
									className="afb-brand-color__copy-action"
									type="button"
									data-afb-copy-color="true"
									data-hex={textHex}
									data-copy-label={__("Text", "afb-parade")}
									aria-label={sprintf(
										__("Copy text color %s to clipboard", "afb-parade"),
										textHex,
									)}
									title={sprintf(
										__("Copy text color %s", "afb-parade"),
										textHex,
									)}
								>
									<span aria-hidden="true">T</span>
								</button>
							</div>
						</>
					)}
				</div>
				<span className="afb-brand-color__content">
					<strong className="afb-brand-color__name">{name}</strong>
					{attributes.guidelines && (
						<span className="afb-brand-color__guidelines">
							{attributes.guidelines}
						</span>
					)}
					<span className="afb-brand-color__values">
						<span>
							<strong>{__("HEX", "afb-parade")}</strong> {hex}
						</span>
						<span>
							<strong>{__("RGB", "afb-parade")}</strong> {hexToRgb(hex)}
						</span>
					</span>
					<span className="afb-brand-color__instruction">
						{useTextColor
							? __("Hover the swatch and choose BG or T to copy.", "afb-parade")
							: __("Click to copy the hex value", "afb-parade")}
					</span>
					<span
						className="afb-brand-color__feedback"
						role="status"
						aria-live="polite"
						aria-atomic="true"
					/>
				</span>
			</CardTag>
		</div>
	);
}
