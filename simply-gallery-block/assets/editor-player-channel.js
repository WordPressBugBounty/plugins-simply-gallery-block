(() => {
	window.pgcSgbEditorPlayerChannel = (params) => {
		const value = params.get('parentOrigin');
		if (!value || window.parent === window) return null;

		let parentOrigin;
		try {
			parentOrigin = new URL(value).origin;
		} catch (error) {
			return null;
		}
		if (parentOrigin !== value || !/^https?:\/\//.test(parentOrigin)) return null;

		const channel = 'pgc-sgb-editor-player';
		// Gutenberg runs the skin in the editor window above its canvas.
		const commandSource = params.get('commandSource') === 'host'
			? window.parent.parent : window.parent;
		return {
			sendStatus(status) {
				window.parent.postMessage({ channel, status }, parentOrigin);
			},
			sendTime(seconds) {
				window.parent.postMessage({ channel, seconds }, parentOrigin);
			},
			onCommand(handler, commands = ['play', 'pause']) {
				window.addEventListener('message', ({ origin, source, data }) => {
					if (origin !== parentOrigin || source !== commandSource || data?.channel !== channel) return;
					if (commands.includes(data.command)) handler(data.command);
				});
			},
		};
	};
})();
