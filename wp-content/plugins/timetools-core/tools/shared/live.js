/**
 * Shared screen-reader live region for the tools (inlined by bin/build-assets.mjs).
 *
 * The region never holds a value that is no longer on screen:
 *   - update(text): the result changed. If the region says something else, it is emptied at
 *     once (an empty region is not read out), and the new text is written once typing pauses
 *     for LIVE_DELAY ms, so a screen reader hears the settled result, not every keystroke.
 *   - say(text): written at once (Clear, Copy, errors after leaving a field, mode switches).
 *   - flush(): write a pending update now (on change events, when a field is left).
 *   - cancel(): drop a pending update (page load: nothing is announced).
 */
export const LIVE_DELAY = 300;

export function liveRegion(live, delay = LIVE_DELAY) {
	let timer = 0;
	let pending = null;
	const write = (text) => {
		if (live.textContent !== text) live.textContent = text;
	};
	const cancel = () => {
		clearTimeout(timer);
		pending = null;
	};
	return {
		update(text) {
			if (pending === null && live.textContent === text) return;
			if (live.textContent !== text) live.textContent = '';
			pending = text;
			clearTimeout(timer);
			timer = setTimeout(() => {
				const next = pending;
				pending = null;
				if (next !== null) write(next);
			}, delay);
		},
		say(text) {
			cancel();
			write(text);
		},
		flush() {
			if (pending === null) return;
			const next = pending;
			cancel();
			write(next);
		},
		cancel,
		get text() {
			return pending !== null ? pending : live.textContent;
		},
	};
}
