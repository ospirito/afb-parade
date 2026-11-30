import { useBlockProps } from "@wordpress/block-editor";
import { __, sprintf } from "@wordpress/i18n";

import { DEFAULT_HEX, hexToRgb, normalizeHex } from "./color-utils";

export default function save({ attributes }) {
	const hex = normalizeHex(attributes.hex) || DEFAULT_HEX;
	const name = attributes.name || __("Brand color", "afb-parade");
	const blockProps = useBlockProps.save();

	return (
		<div {...blockProps}>
			<button
				className="afb-brand-color__button"
				type="button"
				data-afb-copy-color="true"
				data-hex={hex}
				aria-label={sprintf(
					__("Copy %1$s color (%2$s) to clipboard", "afb-parade"),
					name,
					hex
				)}
			>
				<span
					className="afb-brand-color__swatch"
					style={{ backgroundColor: hex }}
					aria-hidden="true"
				/>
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
						{__("Click to copy the hex value", "afb-parade")}
					</span>
					<span
						className="afb-brand-color__feedback"
						role="status"
						aria-live="polite"
						aria-atomic="true"
					/>
				</span>
			</button>
		</div>
	);
}
