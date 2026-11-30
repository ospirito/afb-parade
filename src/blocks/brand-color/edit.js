import { useEffect, useState } from "@wordpress/element";
import { InspectorControls, useBlockProps } from "@wordpress/block-editor";
import {
	ColorPicker,
	PanelBody,
	TextControl,
	TextareaControl,
	ToggleControl,
} from "@wordpress/components";
import { __ } from "@wordpress/i18n";

import { DEFAULT_HEX, hexToRgb, normalizeHex } from "./color-utils";

export default function Edit({ attributes, setAttributes }) {
	const hex = normalizeHex(attributes.hex) || DEFAULT_HEX;
	const textHex = normalizeHex(attributes.textHex) || "#FFFFFF";
	const [hexInput, setHexInput] = useState(hex);
	const [textHexInput, setTextHexInput] = useState(textHex);

	useEffect(() => {
		setHexInput(hex);
	}, [hex]);

	useEffect(() => {
		setTextHexInput(textHex);
	}, [textHex]);

	const updateHex = (value) => {
		setHexInput(value);
		const normalizedHex = normalizeHex(value);
		if (normalizedHex) {
			setAttributes({ hex: normalizedHex });
		}
	};

	const updateTextHex = (value) => {
		setTextHexInput(value);
		const normalizedHex = normalizeHex(value);
		if (normalizedHex) {
			setAttributes({ textHex: normalizedHex });
		}
	};

	const blockProps = useBlockProps();

	return (
		<div {...blockProps}>
			<InspectorControls>
				<PanelBody title={__("Brand color", "afb-parade")}>
					<TextControl
						label={__("Color name", "afb-parade")}
						value={attributes.name}
						onChange={(name) => setAttributes({ name })}
					/>
					<TextControl
						label={__("Hex value", "afb-parade")}
						value={hexInput}
						onChange={updateHex}
						help={
							hexInput && !normalizeHex(hexInput)
								? __("Enter a valid 3- or 6-digit hex value.", "afb-parade")
								: undefined
						}
					/>
					<ColorPicker
						color={hex}
						onChange={updateHex}
						enableAlpha={false}
					/>
					<ToggleControl
						label={__("Use with text color", "afb-parade")}
						checked={attributes.useTextColor}
						onChange={(useTextColor) => setAttributes({ useTextColor })}
					/>
					{attributes.useTextColor && (
						<>
							<TextControl
								label={__("Text color hex", "afb-parade")}
								value={textHexInput}
								onChange={updateTextHex}
								help={
									textHexInput && !normalizeHex(textHexInput)
										? __("Enter a valid 3- or 6-digit hex value.", "afb-parade")
										: undefined
								}
							/>
							<ColorPicker
								color={textHex}
								onChange={updateTextHex}
								enableAlpha={false}
							/>
						</>
					)}
					<TextareaControl
						label={__("Usage guidelines", "afb-parade")}
						value={attributes.guidelines}
						onChange={(guidelines) => setAttributes({ guidelines })}
						placeholder={__(
							"Describe when and how this color should be used.",
							"afb-parade"
						)}
					/>
				</PanelBody>
			</InspectorControls>
			<div className="afb-brand-color__preview">
				<div
					className="afb-brand-color__swatch"
					style={{ backgroundColor: hex }}
				>
					{attributes.useTextColor && normalizeHex(attributes.textHex) && (
						<span
							className="afb-brand-color__text-label"
							style={{ color: textHex }}
						>
							Text Color
							<br />
							{textHex}
						</span>
					)}
					{attributes.useTextColor && (
						<div className="afb-brand-color__copy-actions" aria-hidden="true">
							<span className="afb-brand-color__copy-action">BG</span>
							<span className="afb-brand-color__copy-action">T</span>
						</div>
					)}
				</div>
				<div className="afb-brand-color__content">
					<strong className="afb-brand-color__name">
						{attributes.name || __("Brand color", "afb-parade")}
					</strong>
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
						{attributes.useTextColor
							? __("Hover the swatch and choose BG or T to copy.", "afb-parade")
							: __("Click to copy the hex value", "afb-parade")}
					</span>
				</div>
			</div>
		</div>
	);
}
