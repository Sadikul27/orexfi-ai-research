(function () {
	'use strict';
	const form = document.getElementById('orexfi-form');
	const status = document.getElementById('orexfi-status');
	const resultWrap = document.getElementById('orexfi-result-wrap');
	const result = document.getElementById('orexfi-result');
	const submit = document.getElementById('orexfi-submit');

	function typeLabel(type) {
		const labels = { market: 'Market research', competitor: 'Competitor research', industry: 'Industry trends', business_idea: 'Business idea' };
		return labels[type] || 'Research';
	}

	function loadHistory() {
		const list = document.getElementById('orexfi-history-list');
		const loading = document.getElementById('orexfi-history-loading');
		const empty = document.getElementById('orexfi-history-empty');
		if (!list || !orexfiResearch.historyEndpoint) return;

		loading.hidden = false;
		empty.hidden = true;
		list.innerHTML = '';

		fetch(orexfiResearch.historyEndpoint, {
			method: 'GET',
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': orexfiResearch.nonce }
		})
		.then(response => response.json().then(data => ({ ok: response.ok, data })))
		.then(({ ok, data }) => {
			loading.hidden = true;
			if (!ok) throw new Error(data.message || 'Could not load history.');
			const items = Array.isArray(data.items) ? data.items : [];
			if (!items.length) { empty.hidden = false; return; }

			items.forEach(item => {
				const row = document.createElement('div');
				row.className = 'orexfi-history-row';

				const info = document.createElement('div');
				info.className = 'orexfi-history-info';
				const title = document.createElement('strong');
				title.textContent = item.query_text || 'Research report';
				const meta = document.createElement('span');
				meta.textContent = typeLabel(item.research_type) + ' · ' + item.created_at;
				info.appendChild(title);
				info.appendChild(meta);

				const view = document.createElement('button');
				view.type = 'button';
				view.className = 'orexfi-view-report';
				view.textContent = 'View report';
				view.addEventListener('click', () => showHistoryReport(item));

				row.appendChild(info);
				row.appendChild(view);
				list.appendChild(row);
			});
		})
		.catch(error => {
			loading.hidden = false;
			loading.textContent = error.message || 'Could not load history.';
		});
	}

	function showHistoryReport(item) {
		const panel = document.getElementById('orexfi-history-view');
		const title = document.getElementById('orexfi-history-report-title');
		const body = document.getElementById('orexfi-history-report');
		if (!panel || !body) return;
		title.textContent = item.query_text || 'Research report';
		body.textContent = item.result || 'No report content.';
		panel.hidden = false;
		panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
	}

	if (form) {
		form.addEventListener('submit', async function (event) {
			event.preventDefault();
			const query = document.getElementById('orexfi-query').value.trim();
			const type = document.getElementById('orexfi-type').value;
			if (query.length < 8) { status.textContent = 'Please enter a more detailed research question.'; return; }

			submit.disabled = true;
			submit.textContent = 'Researching…';
			status.textContent = 'Preparing your report. This may take a little while.';
			if (resultWrap) resultWrap.hidden = true;

			try {
				const response = await fetch(orexfiResearch.endpoint, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': orexfiResearch.nonce },
					body: JSON.stringify({ query, type })
				});
				const data = await response.json();
				if (!response.ok) throw new Error(data.message || 'Research could not be completed.');
				result.textContent = data.report || 'No report was returned.';
				resultWrap.hidden = false;
				status.textContent = 'Your report is ready and has been saved to your research history.';
				loadHistory();
			} catch (error) {
				status.textContent = error.message || 'Something went wrong. Please try again.';
			} finally {
				submit.disabled = false;
				submit.innerHTML = 'Generate research <span aria-hidden="true">→</span>';
			}
		});
	}

	const copyButton = document.getElementById('orexfi-copy');
	if (copyButton) {
		copyButton.addEventListener('click', async function () {
			try {
				await navigator.clipboard.writeText(result.textContent);
				copyButton.textContent = 'Copied!';
				window.setTimeout(() => { copyButton.textContent = 'Copy report'; }, 1800);
			} catch (error) { copyButton.textContent = 'Copy unavailable'; }
		});
	}

	const refresh = document.getElementById('orexfi-refresh-history');
	if (refresh) refresh.addEventListener('click', loadHistory);
	const close = document.getElementById('orexfi-close-history');
	if (close) close.addEventListener('click', () => { document.getElementById('orexfi-history-view').hidden = true; });

	if (document.getElementById('orexfi-history-list')) loadHistory();
})();
