(function () {
	let params = new URLSearchParams(window.location.search);
	let body = {};
	let bodyObj = JSON.parse(decodeURIComponent(spotifySettingsPayload.body));

	Object.entries(bodyObj).forEach(([adKey, param]) => {
		let value = param;

		if (param.startsWith("~")) {
			value = params.get(param.substring(1));
		}

		if (adKey.startsWith("#")) {
			adKey = adKey.substring(1);
			value = parseFloat(value);
		}

		body[adKey] = value;
	});

	(function (w, d) {
		let id = "spdt-capture";

		if (!d.getElementById(id)) {
			w.spdt =
				w.spdt ||
				function () {
					(w.spdt.q = w.spdt.q || []).push(arguments);
				};
			let script = d.createElement("script");
			script.id = id;
			script.async = true;
			script.src = "https://pixel.byspotify.com/ping.min.js";
			let firstScript = d.getElementsByTagName("script")[0];
			firstScript.parentNode.insertBefore(script, firstScript);
		}

		w.spdt("conf", { key: "be092fdb1a7c4f67a90abffe21a0a245" });
		w.spdt("purchase", body);
	})(window, document);

	console.info("Spotify Ads - Conversion recorded", body);
})();
