import { registerBlockType } from "@wordpress/blocks";

import "./style.scss";
import Edit from "./edit";
import save from "./save";
import deprecatedSave from "./deprecated-save";
import metadata from "./block.json";

registerBlockType(metadata.name, {
	edit: Edit,
	save,
	deprecated: [
		{
			attributes: {
				name: { type: "string", default: "Brand color" },
				hex: { type: "string", default: "#F36523" },
				guidelines: { type: "string", default: "" },
			},
			save: deprecatedSave,
			migrate: (attributes) => ({
				...attributes,
				useTextColor: false,
				textHex: "#FFFFFF",
			}),
		},
	],
});
