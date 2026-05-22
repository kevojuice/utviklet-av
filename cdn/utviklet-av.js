/*!
 * Utviklet Av — CDN loader
 * https://github.com/kevojuice/utviklet-av
 *
 * Single self-contained script. Sites add ONE line:
 *
 *   <script src="https://cdn.jsdelivr.net/gh/kevojuice/utviklet-av@latest/cdn/utviklet-av.js" defer></script>
 *
 * The script will:
 *   1. Inject the widget CSS into <head>
 *   2. Build the widget DOM
 *   3. Mount it into:
 *        - an element with id="utviklet-av" if one exists, otherwise
 *        - an element matching a selector passed via data-target, otherwise
 *        - appended to <body> (centered, with a bit of padding)
 *
 * Per-site overrides (optional) — set on the <script> tag:
 *
 *   <script
 *     src="...utviklet-av.js"
 *     data-target="#site-footer .credits"
 *     data-pre="Laget av:"
 *     data-text="Vi snakkes!"
 *     data-url="https://utavboksen.no/kontakt"
 *     data-bg="#de5c26"
 *     data-color="#ffffff"
 *     data-width="120"
 *     data-target-blank="true"
 *     defer></script>
 *
 * Or via a global config object set BEFORE the script tag:
 *
 *   <script>window.UTVAV_CONFIG = { url: "https://utavboksen.no/nettside" };</script>
 *   <script src="...utviklet-av.js" defer></script>
 */
(function () {
	"use strict";

	if (window.__utvavMounted) return;
	window.__utvavMounted = true;

	// -----------------------------------------------------------------
	// Defaults — change these here, push to GitHub, and every site
	// using @latest will pick up the change automatically.
	// -----------------------------------------------------------------
	var CDN_BASE = "https://cdn.jsdelivr.net/gh/kevojuice/utviklet-av@latest";

	var DEFAULTS = {
		logo:        CDN_BASE + "/cdn/ut-av-boksen-logo.svg",
		width:       100,
		pre:         "Utviklet av:",
		text:        "Skal vi jobbe sammen?",
		url:         "https://utavboksen.no/nettside",
		targetBlank: true,
		bg:          "#03aca8",
		color:       "#ffffff",
		target:      null      // CSS selector for the mount container
	};

	// -----------------------------------------------------------------
	// Resolve config: defaults < window.UTVAV_CONFIG < data-* attrs
	// -----------------------------------------------------------------
	function getScriptEl() {
		// document.currentScript is reliable when the script is sync;
		// with defer we fall back to the last <script> matching our filename.
		if (document.currentScript) return document.currentScript;
		var all = document.getElementsByTagName("script");
		for (var i = all.length - 1; i >= 0; i--) {
			if (all[i].src && /utviklet-av\.js/.test(all[i].src)) return all[i];
		}
		return null;
	}

	function bool(v, fallback) {
		if (v == null) return fallback;
		var s = String(v).trim().toLowerCase();
		return !(s === "false" || s === "0" || s === "no");
	}

	function num(v, fallback) {
		var n = parseInt(v, 10);
		return isNaN(n) ? fallback : n;
	}

	function readConfig() {
		var cfg = {};
		for (var k in DEFAULTS) cfg[k] = DEFAULTS[k];

		var g = window.UTVAV_CONFIG;
		if (g && typeof g === "object") {
			for (var k2 in g) if (k2 in cfg) cfg[k2] = g[k2];
		}

		var s = getScriptEl();
		if (s && s.dataset) {
			var d = s.dataset;
			if (d.logo)        cfg.logo        = d.logo;
			if (d.width)       cfg.width       = num(d.width, cfg.width);
			if (d.pre != null) cfg.pre         = d.pre;
			if (d.text)        cfg.text        = d.text;
			if (d.url)         cfg.url         = d.url;
			if (d.bg)          cfg.bg          = d.bg;
			if (d.color)       cfg.color       = d.color;
			if (d.target)      cfg.target      = d.target;
			if (d.targetBlank != null) cfg.targetBlank = bool(d.targetBlank, cfg.targetBlank);
		}

		return cfg;
	}

	// -----------------------------------------------------------------
	// Style injection
	// -----------------------------------------------------------------
	var CSS = [
		".utvav-wrap{display:inline-flex;align-items:center;gap:.5rem;font-family:inherit;line-height:1.25}",
		".utvav-pre{font-size:14px;color:inherit}",
		".utvav-tip{position:relative;display:inline-block;outline:none}",
		".utvav-logo-link{display:inline-block;line-height:0}",
		".utvav-tip img{width:var(--utvav-logo-w,100px);height:auto;vertical-align:middle;display:inline-block}",
		".utvav-tooltip{position:absolute;bottom:calc(100% + 12px);left:50%;transform:translate3d(-50%,10px,0);",
		"background:var(--utvav-bg,#03aca8);color:var(--utvav-text,#fff);",
		"font-family:'Open Sans',system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;",
		"font-size:13px;line-height:1.25;text-align:center;white-space:nowrap;padding:8px 12px;border-radius:6px;",
		"visibility:hidden;opacity:0;transition:opacity .2s ease,transform .2s ease,visibility 0s linear .2s;z-index:1000;pointer-events:none}",
		".utvav-tooltip a{color:var(--utvav-text,#fff);text-decoration:none;display:inline-block}",
		".utvav-tooltip a:hover,.utvav-tooltip a:focus{text-decoration:underline}",
		".utvav-tooltip::after{content:'';position:absolute;top:100%;left:50%;transform:translateX(-50%);",
		"border:6px solid transparent;border-top-color:var(--utvav-bg,#03aca8)}",
		".utvav-tip:hover .utvav-tooltip,.utvav-tip:focus .utvav-tooltip,.utvav-tip:focus-within .utvav-tooltip{",
		"visibility:visible;opacity:1;transform:translate3d(-50%,0,0);pointer-events:auto;",
		"transition:opacity .2s ease,transform .2s ease,visibility 0s linear 0s}",
		".utvav-auto-footer{text-align:center;padding:1rem;width:100%}"
	].join("");

	function injectStyles() {
		if (document.getElementById("utvav-styles")) return;
		var s = document.createElement("style");
		s.id = "utvav-styles";
		s.appendChild(document.createTextNode(CSS));
		document.head.appendChild(s);
	}

	// -----------------------------------------------------------------
	// DOM
	// -----------------------------------------------------------------
	function buildWidget(cfg) {
		var wrap = document.createElement("div");
		wrap.className = "utvav-wrap";
		wrap.style.setProperty("--utvav-bg",     cfg.bg);
		wrap.style.setProperty("--utvav-text",   cfg.color);
		wrap.style.setProperty("--utvav-logo-w", cfg.width + "px");

		var targetAttr = cfg.targetBlank ? ' target="_blank" rel="noopener noreferrer"' : "";
		var altText    = (cfg.pre || "") + " Ut av Boksen";

		wrap.innerHTML =
			(cfg.pre ? '<span class="utvav-pre">' + escapeHtml(cfg.pre) + '</span>' : '') +
			'<span class="utvav-tip" tabindex="0">' +
				'<a class="utvav-logo-link" href="' + escapeAttr(cfg.url) + '"' + targetAttr + '>' +
					'<img src="' + escapeAttr(cfg.logo) + '" alt="' + escapeAttr(altText) + '" />' +
				'</a>' +
				'<span class="utvav-tooltip" role="tooltip">' +
					'<a href="' + escapeAttr(cfg.url) + '"' + targetAttr + '>' +
						escapeHtml(cfg.text) +
					'</a>' +
				'</span>' +
			'</span>';

		return wrap;
	}

	function escapeHtml(s) {
		return String(s).replace(/[&<>"']/g, function (c) {
			return { "&":"&amp;", "<":"&lt;", ">":"&gt;", '"':"&quot;", "'":"&#39;" }[c];
		});
	}
	function escapeAttr(s) { return escapeHtml(s); }

	// -----------------------------------------------------------------
	// Mount point selection
	// -----------------------------------------------------------------
	function findMount(cfg) {
		// 1. explicit selector via data-target
		if (cfg.target) {
			var el = document.querySelector(cfg.target);
			if (el) return el;
		}
		// 2. element with id="utviklet-av"
		var idEl = document.getElementById("utviklet-av");
		if (idEl) return idEl;

		// 3. fallback: append a wrapper to <body>
		var fallback = document.createElement("div");
		fallback.className = "utvav-auto-footer";
		document.body.appendChild(fallback);
		return fallback;
	}

	function mount() {
		var cfg    = readConfig();
		injectStyles();
		var widget = buildWidget(cfg);
		var host   = findMount(cfg);
		host.appendChild(widget);
	}

	if (document.readyState === "loading") {
		document.addEventListener("DOMContentLoaded", mount);
	} else {
		mount();
	}
})();
