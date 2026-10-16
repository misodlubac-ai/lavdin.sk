function initSuperadminCampaigns() {
	// Only execute on superadmin campaigns page
	if (window.location.pathname.indexOf('/superadmin/campaigns') === -1 && window.location.search.indexOf('view=email') === -1) {
		return;
	}

	// 1. Copy Hours Logic
	if (!window._campaignsListenerAdded) {
		document.addEventListener('click', function (e) {
			if (e.target && e.target.id === 'btnCopyHours') {
				e.preventDefault();
				const container = e.target.closest('.modal-body') || document;
				const monOpen = container.querySelector('input[name="vendor_hours[1][open_time]"]').value;
				const monClose = container.querySelector('input[name="vendor_hours[1][close_time]"]').value;
				for (let i = 2; i <= 5; i++) {
					const openInput = container.querySelector(`input[name="vendor_hours[${i}][open_time]"]`);
					const closeInput = container.querySelector(`input[name="vendor_hours[${i}][close_time]"]`);
					if (openInput) openInput.value = monOpen;
					if (closeInput) closeInput.value = monClose;
				}
			}
		});
		window._campaignsListenerAdded = true;
	}

	// 2. Email Delete Forms
	const emailDeleteForms = document.querySelectorAll('.email-delete-form, .confirm-delete-form');
	emailDeleteForms.forEach(function (form) {
		if (form.hasAttribute('data-listener-attached')) return;
		form.addEventListener('submit', function (e) {
			const confirmMsg = this.getAttribute('data-confirm-text') || 'Naozaj chcete vykonať túto akciu? Táto akcia je nevratná.';
			if (!confirm(confirmMsg)) {
				e.preventDefault();
			}
		});
		form.setAttribute('data-listener-attached', 'true');
	});

	// 3. JSON Search Logic
	const btnToggleJson = document.getElementById('btnToggleJsonSearch');
	const jsonPanel = document.getElementById('jsonSearchPanel');
	const searchInput = document.getElementById('jsonSearchInput');
	const resultsContainer = document.getElementById('jsonSearchResults');

	if (btnToggleJson && jsonPanel) {
		if (!btnToggleJson.hasAttribute('data-listener-attached')) {
			btnToggleJson.addEventListener('click', function (e) {
				e.preventDefault();
				jsonPanel.style.display = jsonPanel.style.display === 'none' ? 'block' : 'none';
				if (jsonPanel.style.display === 'block' && resultsContainer.innerHTML.trim() === '') {
					fetchResults('');
				}
			});
			btnToggleJson.setAttribute('data-listener-attached', 'true');
		}

		function fetchResults(term) {
			resultsContainer.innerHTML = '<div class="text-center p-3"><i class="fas fa-spinner fa-spin text-primary"></i> Načítavam...</div>';
			const formData = new FormData();
			formData.append('action', 'search_json');
			formData.append('term', term);
			const csrfField = document.querySelector('input[name="csrf_token"]');
			if (csrfField) formData.append('csrf_token', csrfField.value);

			fetch('', {
				method: 'POST',
				body: formData
			}).then(r => r.json()).then(data => {
				renderResults(data);
			}).catch(err => {
				resultsContainer.innerHTML = '<div class="text-danger p-3">Chyba pri načítavaní dát.</div>';
			});
		}

		if (searchInput && !searchInput.hasAttribute('data-listener-attached')) {
			let debounceTimer;
			searchInput.addEventListener('input', function (e) {
				clearTimeout(debounceTimer);
				const term = e.target.value.trim();
				debounceTimer = setTimeout(() => {
					fetchResults(term);
				}, 300);
			});
			searchInput.setAttribute('data-listener-attached', 'true');
		}

		function renderResults(data) {
			resultsContainer.innerHTML = '';
			if (!Array.isArray(data) || data.length === 0) {
				resultsContainer.innerHTML = '<div class="p-3 text-muted text-center small">Žiadne výsledky neboli nájdené.</div>';
				return;
			}
			data.forEach((item) => {
				const div = document.createElement('div');
				div.className = 'json-result-item';
				div.innerHTML = `<div class="fw-bold text-dark">${item.nazov || 'Bez názvu'}</div>
													 <div class="small text-muted d-flex gap-2 mt-1">
															${item.mesto ? `<span><i class="fas fa-map-marker-alt"></i> ${item.mesto}</span>` : ''}
															${item.kategoria ? `<span><i class="fas fa-tag"></i> ${item.kategoria}</span>` : ''}
													 </div>`;
				div.addEventListener('click', () => fillForm(item));
				resultsContainer.appendChild(div);
			});
		}

		function fillForm(item) {
			if (item.email) { let el = document.querySelector('input[name="to_email"]'); if (el) el.value = item.email; }
			if (item.nazov) { let el = document.querySelector('input[name="new_company_name"]'); if (el) el.value = item.nazov; }
			if (item.kategoria) { let el = document.querySelector('input[name="new_company_category"]'); if (el) el.value = item.kategoria; }
			if (item.mesto) { let el = document.querySelector('input[name="new_company_city"]'); if (el) el.value = item.mesto; }
			if (item.ulica) { let el = document.querySelector('input[name="new_company_street"]'); if (el) el.value = item.ulica; }
			if (item.telefon) { let el = document.querySelector('input[name="new_company_phone"]'); if (el) el.value = item.telefon; }
			if (item.web) { let el = document.querySelector('input[name="new_company_web"]'); if (el) el.value = item.web; }

			// Auto-fill slug
			let slugEl = document.querySelector('input[name="new_company_slug"]');
			if (slugEl) {
				if (item.slug) {
					slugEl.value = item.slug;
				} else if (item.nazov) {
					slugEl.value = item.nazov.toLowerCase()
						.normalize("NFD").replace(/[\u0300-\u036f]/g, "")
						.replace(/[^a-z0-9]+/g, '-')
						.replace(/^-+|-+$/g, '');
				}
			}

			const dayMap = { 'pondelok': 1, 'utorok': 2, 'streda': 3, 'štvrtok': 4, 'piatok': 5, 'sobota': 6, 'nedeľa': 7 };
			if (item.otvaracie_hodiny) {
				let hasHours = false;
				for (let [dayName, hoursStr] of Object.entries(item.otvaracie_hodiny)) {
					let num = dayMap[dayName.toLowerCase()];
					if (num && hoursStr && !hoursStr.toLowerCase().includes('zatvorené')) {
						let parts = hoursStr.replace(/–|—| /g, '-').split('-');
						if (parts.length >= 2) {
							let open = parts[0].trim();
							let close = parts[1].trim();
							if (open.length === 4) open = '0' + open;
							if (close.length === 4) close = '0' + close;
							let inOpen = document.querySelector(`input[name="vendor_hours[${num}][open_time]"]`);
							let inClose = document.querySelector(`input[name="vendor_hours[${num}][close_time]"]`);
							if (inOpen && inClose) {
								inOpen.value = open;
								inClose.value = close;
								hasHours = true;
							}
						}
					}
				}
				if (hasHours) {
					const hoursCollapseEl = document.getElementById('hoursCollapse');
					if (hoursCollapseEl && typeof bootstrap !== 'undefined' && bootstrap.Collapse) {
						const bsCol = bootstrap.Collapse.getInstance(hoursCollapseEl) || new bootstrap.Collapse(hoursCollapseEl, { toggle: false });
						bsCol.show();
					}
				}
			}

			jsonPanel.style.display = 'none';
		}
	}

	// 4. SMTP Accounts Logic
	let jsonInput = document.getElementById('smtp_accounts_json');
	if (jsonInput) {
		let rawJson = jsonInput.value;
		let accounts = [];
		try {
			accounts = JSON.parse(rawJson);
		} catch (e) { }

		if (!Array.isArray(accounts)) accounts = [];

		window.smtpAccounts = accounts;
		renderSmtpTable();

		// Bidirectional sync: if raw JSON textarea is modified, update table
		if (!jsonInput.hasAttribute('data-listener-attached')) {
			jsonInput.addEventListener('input', function () {
				try {
					let parsed = JSON.parse(this.value);
					if (Array.isArray(parsed)) {
						window.smtpAccounts = parsed;
						renderSmtpTable();
					}
				} catch (e) { }
			});
			jsonInput.setAttribute('data-listener-attached', 'true');
		}

		// Add Row Event Listener
		let btnAdd = document.getElementById('btn_add_smtp');
		if (btnAdd && !btnAdd.hasAttribute('data-listener-attached')) {
			btnAdd.addEventListener('click', function () {
				let tbody = document.getElementById('smtp_tbody');
				if (tbody) {
					tbody.insertAdjacentHTML('beforeend', getSmtpRowHtml('smtp.m1.websupport.sk', '', '', 465, 'ssl'));
				}
			});
			btnAdd.setAttribute('data-listener-attached', 'true');
		}

		// Remove Row Event Delegation
		let tbody = document.getElementById('smtp_tbody');
		if (tbody) {
			// Prevent duplicate listeners if init is called multiple times on the same DOM (unlikely due to AJAX wipe, but safe)
			if (!tbody.hasAttribute('data-listener-attached')) {
				tbody.addEventListener('click', function (e) {
					let removeBtn = e.target.closest('.btn-remove-smtp');
					if (removeBtn) {
						removeBtn.closest('tr').remove();
					}
				});
				tbody.setAttribute('data-listener-attached', 'true');
			}
		}

		// Hook into form submit to gather inputs into JSON
		let form = jsonInput.closest('form');
		if (form && !form.hasAttribute('data-listener-attached')) {
			form.addEventListener('submit', function () {
				let finalAccounts = [];
				let rows = document.querySelectorAll('#smtp_tbody tr');
				rows.forEach(function (row) {
					let hostEl = row.querySelector('.s-host');
					let userEl = row.querySelector('.s-user');
					let passEl = row.querySelector('.s-pass');
					let portEl = row.querySelector('.s-port');
					let secureEl = row.querySelector('.s-secure');

					let host = hostEl ? hostEl.value.trim() : '';
					let user = userEl ? userEl.value.trim() : '';
					let pass = passEl ? passEl.value.trim() : '';
					let port = portEl ? portEl.value.trim() : '465';
					let secure = secureEl ? secureEl.value.trim() : 'ssl';

					if (host && user) {
						finalAccounts.push({
							host: host,
							user: user,
							pass: pass,
							port: parseInt(port) || 465,
							secure: secure
						});
					}
				});
				document.getElementById('smtp_accounts_json').value = finalAccounts.length > 0 ? JSON.stringify(finalAccounts, null, 2) : '';
			});
			form.setAttribute('data-listener-attached', 'true');
		}
	}

	// 5. Cron Confirm
	const btnConfirmCron = document.querySelector('.js-confirm-cron');
	if (btnConfirmCron && !btnConfirmCron.hasAttribute('data-listener-attached')) {
		btnConfirmCron.addEventListener('click', function (e) {
			if (!confirm('Naozaj chcete manuálne spustiť cron? Toto načíta JSON súbory a odošle emaily.')) {
				e.preventDefault();
			}
		});
		btnConfirmCron.setAttribute('data-listener-attached', 'true');
	}
}

function renderSmtpTable() {
	let tbody = document.getElementById('smtp_tbody');
	if (!tbody) return;
	tbody.innerHTML = '';
	if (window.smtpAccounts && window.smtpAccounts.length > 0) {
		window.smtpAccounts.forEach(function (acc) {
			tbody.insertAdjacentHTML('beforeend', getSmtpRowHtml(acc.host, acc.user, acc.pass, acc.port, acc.secure));
		});
	} else {
		// Initialize with one empty row if no accounts exist
		tbody.insertAdjacentHTML('beforeend', getSmtpRowHtml('smtp.m1.websupport.sk', '', '', 465, 'ssl'));
	}
}

function getSmtpRowHtml(host, user, pass, port, secure) {
	host = escapeSmtpHtml(host || '');
	user = escapeSmtpHtml(user || '');
	pass = escapeSmtpHtml(pass || '');
	port = escapeSmtpHtml(port || '465');
	let isSsl = secure === 'ssl' ? 'selected' : '';
	let isTls = secure === 'tls' ? 'selected' : '';
	let isNone = (!isSsl && !isTls) ? 'selected' : '';

	return `<tr>
	<td class="p-1"><input type="text" class="form-control form-control-sm s-host bg-dark text-light border-secondary" value="${host}" placeholder="smtp.websupport.sk"></td>
	<td class="p-1"><input type="text" class="form-control form-control-sm s-user bg-dark text-light border-secondary" value="${user}" placeholder="info@lavdin.sk"></td>
	<td class="p-1"><input type="text" class="form-control form-control-sm s-pass bg-dark text-light border-secondary" value="${pass}" placeholder="heslo"></td>
	<td class="p-1"><input type="number" class="form-control form-control-sm s-port bg-dark text-light border-secondary text-center px-1" value="${port}"></td>
	<td class="p-1">
			<select class="form-select form-select-sm s-secure bg-dark text-light border-secondary px-1 text-center">
					<option value="ssl" ${isSsl}>ssl</option>
					<option value="tls" ${isTls}>tls</option>
					<option value="" ${isNone}>žiadne</option>
			</select>
	</td>
	<td class="p-1"><button type="button" class="btn btn-sm btn-outline-danger px-2 btn-remove-smtp"><i class="fas fa-times"></i></button></td>
</tr>`;
}

function escapeSmtpHtml(unsafe) {
	return (unsafe || '').toString()
		.replace(/&/g, "&amp;")
		.replace(/</g, "&lt;")
		.replace(/>/g, "&gt;")
		.replace(/"/g, "&quot;")
		.replace(/'/g, "&#039;");
}

// Attach to standard DOMContentLoaded for initial page loads
document.addEventListener('DOMContentLoaded', initSuperadminCampaigns);

// Attach to Lavdin's custom AJAX page load event for SPA transitions
window.addEventListener('lavdin:pageLoaded', initSuperadminCampaigns);

