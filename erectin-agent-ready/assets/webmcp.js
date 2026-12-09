/* Erectin Agent Ready: WebMCP tool registration. Config: window.EAR_WEBMCP = { endpoint, tools }. */
(function () {
	'use strict';
	var cfg = window.EAR_WEBMCP;
	if (!cfg || !cfg.tools) { return; }
	var rpcId = 0;

	function callTool(name, args) {
		return fetch(cfg.endpoint, {
			method: 'POST',
			credentials: 'omit',
			headers: { 'Content-Type': 'application/json', 'Accept': 'application/json, text/event-stream' },
			body: JSON.stringify({ jsonrpc: '2.0', id: ++rpcId, method: 'tools/call', params: { name: name, arguments: args || {} } })
		}).then(function (res) { return res.json(); }).then(function (msg) {
			if (msg.error) {
				return { content: [{ type: 'text', text: msg.error.message }], isError: true };
			}
			return msg.result;
		}).catch(function (err) {
			return { content: [{ type: 'text', text: 'Request failed: ' + (err && err.message ? err.message : err) }], isError: true };
		});
	}

	function toWebMcpTool(def) {
		return {
			name: def.name,
			title: def.title,
			description: def.description,
			inputSchema: def.inputSchema,
			annotations: def.annotations,
			execute: function (input) { return callTool(def.name, input); }
		};
	}

	var done = false;
	function register() {
		var mc = navigator.modelContext;
		if (done || !mc) { return; }
		done = true;
		var tools = cfg.tools.map(toWebMcpTool);
		try {
			if (typeof mc.registerTool === 'function') {
				tools.forEach(function (tool) {
					try { mc.registerTool(tool); } catch (e) { /* already registered */ }
				});
			} else if (typeof mc.provideContext === 'function') {
				mc.provideContext({ tools: tools });
			}
		} catch (e) {
			if (window.console) { console.warn('WebMCP registration failed', e); }
		}
	}

	register();
	if (!done) {
		// Agents or polyfills may install navigator.modelContext after this script runs.
		document.addEventListener('DOMContentLoaded', register);
		window.addEventListener('load', register);
	}
})();
