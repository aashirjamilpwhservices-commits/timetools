/**
 * Printable timesheet template: weekly/biweekly switch, optional dates, print.
 * Nothing is stored or sent anywhere. Bundled with engine.js into calculator.min.js.
 */
import { templateRows, periodLabel } from './engine.js';

function initTemplate(root) {
	const sheet = root.querySelector('[data-sheet]');
	const weeksSel = root.querySelector('#tt-ts-weeks');
	const start = root.querySelector('#tt-ts-start');
	const name = root.querySelector('#tt-ts-name');

	const update = () => {
		const weeks = Number(weeksSel.value) === 2 ? 2 : 1;
		sheet.dataset.weeks = String(weeks);
		const rows = templateRows(start.value, weeks);
		sheet.querySelectorAll('tbody tr[data-row]').forEach((tr) => {
			const r = rows[Number(tr.dataset.row)];
			if (!r) return;
			tr.querySelector('[data-date]').textContent = r.date;
			tr.querySelector('[data-weekday]').textContent = r.day;
		});
		sheet.querySelector('[data-period]').textContent = periodLabel(start.value, weeks);
		sheet.querySelector('[data-name]').textContent = name.value.trim();
	};

	root.querySelector('form').addEventListener('submit', (e) => e.preventDefault());
	[weeksSel, start, name].forEach((f) => f.addEventListener('input', update));
	weeksSel.addEventListener('change', update);
	root.querySelector('[data-action="print"]').addEventListener('click', () => {
		update();
		const home = sheet.parentElement;
		const marker = document.createComment('tt-sheet');
		home.insertBefore(marker, sheet);
		document.body.append(sheet);
		document.documentElement.classList.add('tt-ts-printing');
		const restore = () => {
			document.documentElement.classList.remove('tt-ts-printing');
			marker.replaceWith(sheet);
			window.removeEventListener('afterprint', restore);
		};
		window.addEventListener('afterprint', restore);
		window.print();
	});
	update();
}

document.querySelectorAll('[data-tt-template]').forEach(initTemplate);
