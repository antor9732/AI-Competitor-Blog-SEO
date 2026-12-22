/**
 * AI Competitor Blog SEO - Admin Script
 */

(function($) {
	'use strict';

	const esc = (v) => String(v === null || v === undefined ? '' : v)
		.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
		.replace(/"/g, '&quot;').replace(/'/g, '&#39;');

	// One request helper: sends the nonce and always reports failures.
	const api = (path, method, data, success, fail) => $.ajax({
		url: acbsData.restUrl + path,
		method: method,
		beforeSend: (xhr) => xhr.setRequestHeader('X-WP-Nonce', acbsData.nonce),
		data: data ? JSON.stringify(data) : undefined,
		contentType: data ? 'application/json' : undefined,
		success: success,
		error: (xhr) => {
			const msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Request failed.';
			ACBS.showToast(msg, 'error');
			if (fail) fail(msg);
		}
	});

	const ACBS = {
		init: function() {
			this.bindEvents();
			this.loadTabContent();
		},

		bindEvents: function() {
			$(document).on('click', '.acbseo-btn-add-suggestion', this.handleAddSuggestion);
			$(document).on('submit', '#acbseo-settings-form', this.handleSettingsSave);
			$(document).on('click', '#acbseo-btn-test-conn', this.handleTestConnection);
			$(document).on('submit', '#acbseo-add-competitor-form', this.handleAddCompetitor);
			$(document).on('click', '.acbseo-btn-delete-comp', this.handleDeleteCompetitor);
			$(document).on('click', '.acbseo-btn-crawl-comp', this.handleCrawlCompetitor);
			$(document).on('click', '#acbseo-btn-discover-comps', this.handleDiscoverCompetitors);
			$(document).on('submit', '#acbseo-blog-gen-form', this.handleTriggerBlogGen);
			$(document).on('submit', '#acbseo-seo-audit-form', this.handleRunSEOAudit);
			$(document).on('click', '#acbseo-btn-export-settings', this.handleExportSettings);
			$(document).on('change', '#acbseo-import-file-input', this.handleImportSettings);
		},

		loadTabContent: function() {
			const tab = acbsData.currentTab;

			if (tab === 'acbseo-dashboard') {
				this.fetchDashboard();
			} else if (tab === 'acbseo-competitors') {
				this.fetchCompetitors();
			} else if (tab === 'acbseo-usage') {
				this.fetchUsageLogs();
			} else if (tab === 'acbseo-settings') {
				this.fetchSettings();
			}
		},

		showToast: function(msg, type = 'info') {
			let $toast = $('#acbseo-toast');
			if (!$toast.length) {
				$toast = $('<div id="acbseo-toast" class="acbseo-toast"></div>').appendTo('body');
			}
			$toast.text(msg).css('border-color', type === 'error' ? '#ef4444' : '#3b82f6').fadeIn(200);
			setTimeout(() => $toast.fadeOut(400), 4000);
		},

		fetchDashboard: function() {
			$.ajax({
				url: acbsData.restUrl + 'dashboard',
				method: 'GET',
				beforeSend: (xhr) => xhr.setRequestHeader('X-WP-Nonce', acbsData.nonce),
				success: (res) => {
					if (res.success) {
						const d = res.data;
						$('#val-articles-gen').text(d.articles_generated || 0);
						$('#val-articles-pub').text(d.articles_published || 0);
						$('#val-avg-seo').text((d.average_seo_score || 0) + ' / 100');
						$('#val-total-comps').text(d.total_competitors || 0);
						$('#val-total-tokens').text((d.total_tokens_used || 0).toLocaleString());
						$('#val-total-cost').text('$' + (d.total_ai_cost || 0));
						$('#val-avg-sim').text((d.avg_similarity || 0) + '%');
					}
				}
			});
		},

		fetchCompetitors: function() {
			$.ajax({
				url: acbsData.restUrl + 'competitors',
				method: 'GET',
				beforeSend: (xhr) => xhr.setRequestHeader('X-WP-Nonce', acbsData.nonce),
				success: (res) => {
					if (res.success) {
						this.renderCompetitorsTable(res.data);
					}
				}
			});
		},

		renderCompetitorsTable: function(data) {
			const tiers = ['top', 'medium', 'lower'];
			tiers.forEach(tier => {
				const items = data[tier] || [];
				const $container = $(`#tbl-competitors-${tier} tbody`).empty();
				$(`#count-${tier}`).text(`${items.length} / 15`);

				if (items.length === 0) {
					$container.append(`<tr><td colspan="5" style="color:var(--acbseo-text-muted);">No ${tier} tier competitors registered.</td></tr>`);
					return;
				}

				items.forEach(item => {
					$container.append(`
						<tr>
							<td><strong>${esc(item.domain)}</strong></td>
							<td>${esc(item.name)}</td>
							<td><span class="acbseo-badge acbseo-badge-sandbox">${esc(item.niche || 'General')}</span></td>
							<td>${esc(item.last_crawled_at || 'Never')}</td>
							<td>
								<button class="acbseo-btn acbseo-btn-secondary acbseo-btn-crawl-comp" data-id="${item.id}" style="padding:4px 10px;font-size:12px;">Crawl</button>
								<button class="acbseo-btn acbseo-btn-secondary acbseo-btn-delete-comp" data-id="${item.id}" style="padding:4px 10px;font-size:12px;background:#ef4444;">Delete</button>
							</td>
						</tr>
					`);
				});
			});
		},

		handleAddCompetitor: function(e) {
			e.preventDefault();
			const domain = $('#comp-domain').val();
			const name = $('#comp-name').val();
			const niche = $('#comp-niche').val();
			const level = $('#comp-level').val();

			$.ajax({
				url: acbsData.restUrl + 'competitors',
				method: 'POST',
				beforeSend: (xhr) => xhr.setRequestHeader('X-WP-Nonce', acbsData.nonce),
				data: JSON.stringify({ domain, name, niche, level }),
				contentType: 'application/json',
				success: (res) => {
					if (res.success) {
						ACBS.showToast(res.data.message || 'Competitor added.', 'success');
						$('#comp-domain').val('');
						$('#comp-name').val('');
						ACBS.fetchCompetitors();
					}
				},
				error: (xhr) => {
					const err = xhr.responseJSON ? xhr.responseJSON.message : 'Error adding competitor.';
					ACBS.showToast(err, 'error');
				}
			});
		},

		handleDeleteCompetitor: function() {
			const id = $(this).data('id');
			if (!confirm('Are you sure you want to remove this competitor?')) return;

			api('competitors/' + id, 'DELETE', null, () => {
				ACBS.showToast('Competitor removed.', 'success');
				ACBS.fetchCompetitors();
			});
		},

		handleCrawlCompetitor: function() {
			const $btn = $(this).prop('disabled', true).text('Crawling...');
			const id = $btn.data('id');
			const reset = () => $btn.prop('disabled', false).text('Crawl');

			api(`competitors/${id}/crawl`, 'POST', null, (res) => {
				ACBS.pollJob(res.data.job_id, {
					done: (job) => {
						ACBS.showToast(job.result.message || 'Crawl complete.', 'success');
						ACBS.fetchCompetitors();
					},
					fail: reset
				});
			}, reset);
		},

		handleDiscoverCompetitors: function() {
			const $btn = $(this).prop('disabled', true);
			const reset = () => $btn.prop('disabled', false);
			ACBS.showToast('AI competitor discovery initiated...', 'info');

			api('competitors/discover', 'POST', null, (res) => {
				ACBS.pollJob(res.data.job_id, {
					done: (job) => {
						reset();
						ACBS.renderSuggestions(job.result.suggestions || []);
					},
					fail: reset
				});
			}, reset);
		},

		renderSuggestions: function(list) {
			const $tbody = $('#acbseo-suggestions tbody').empty();
			if (!list.length) {
				$tbody.append('<tr><td colspan="5">No suggestions returned.</td></tr>');
			}
			list.forEach(s => {
				const $row = $(`
					<tr>
						<td><strong>${esc(s.domain)}</strong></td>
						<td>${esc(s.name)}</td>
						<td>${esc(s.niche)}</td>
						<td>${esc(s.level)}</td>
						<td><button type="button" class="acbseo-btn acbseo-btn-secondary acbseo-btn-add-suggestion">Add</button></td>
					</tr>
				`);
				$row.find('button').data('suggestion', s);
				$tbody.append($row);
			});
			$('#acbseo-suggestions').show();
		},

		handleAddSuggestion: function() {
			const $btn = $(this).prop('disabled', true);
			const s = $btn.data('suggestion');

			api('competitors', 'POST', { domain: s.domain, name: s.name, niche: s.niche, level: s.level }, (res) => {
				$btn.text('Added');
				ACBS.showToast(res.data.message, 'success');
				ACBS.fetchCompetitors();
			}, () => $btn.prop('disabled', false));
		},

		handleTriggerBlogGen: function(e) {
			e.preventDefault();
			const $btn = $(this).find('button[type="submit"]').prop('disabled', true);
			const reset = () => $btn.prop('disabled', false);
			const payload = {
				topic: $('#blog-topic').val(),
				primary_keyword: $('#blog-kw').val() || $('#blog-topic').val(),
				status: $('#blog-status').val(),
				generate_image: $('#blog-gen-img').is(':checked')
			};

			$('#blog-gen-progress').show();
			$('#blog-progress-fill').css('width', '5%');
			$('#blog-progress-status').text('Queuing article generation job...');

			const fail = (msg) => {
				reset();
				$('#blog-progress-status').text('Error: ' + msg);
			};

			api('blog/generate', 'POST', payload, (res) => {
				ACBS.pollJob(res.data.job_id, {
					progress: (job) => {
						const prog = job.progress || 0;
						$('#blog-progress-fill').css('width', prog + '%');
						$('#blog-progress-status').text(`Job Status: ${job.status.toUpperCase()} (${prog}%)`);
					},
					done: (job) => {
						reset();
						const r = job.result || {};
						const $status = $('#blog-progress-status').text('Article Generated Successfully! Post ID: ' + r.post_id + ' ');
						if (r.edit_url) {
							$('<a></a>').attr('href', r.edit_url).text('Edit post').appendTo($status);
						}
						if (r.image_error) {
							ACBS.showToast('Article created, but: ' + r.image_error, 'error');
						} else {
							ACBS.showToast('Article created successfully!', 'success');
						}
					},
					fail: fail
				});
			}, fail);
		},

		// Polls a job until it finishes; gives up after ~10 minutes.
		pollJob: function(jobId, handlers) {
			let tries = 0;
			let errors = 0;
			const giveUp = (msg) => {
				ACBS.showToast(msg, 'error');
				if (handlers.fail) handlers.fail(msg);
			};
			const tick = () => {
				$.ajax({
					url: acbsData.restUrl + 'blog/jobs/' + jobId,
					method: 'GET',
					beforeSend: (xhr) => xhr.setRequestHeader('X-WP-Nonce', acbsData.nonce),
					success: (res) => {
						errors = 0;
						const job = res.data;
						if (handlers.progress) handlers.progress(job);
						if (job.status === 'completed') {
							if (handlers.done) handlers.done(job);
						} else if (job.status === 'failed') {
							giveUp('Job failed: ' + (job.error_message || 'Unknown error'));
						} else if (++tries >= 400) {
							giveUp('The job is still running. Check again later.');
						} else {
							setTimeout(tick, 1500);
						}
					},
					error: () => {
						if (++errors >= 5) {
							giveUp('Could not read the job status.');
						} else {
							setTimeout(tick, 3000);
						}
					}
				});
			};
			setTimeout(tick, 1000);
		},

		handleRunSEOAudit: function(e) {
			e.preventDefault();
			const content = $('#seo-content').val();
			const title = $('#seo-title').val();
			const kw = $('#seo-kw').val();

			$('#seo-similarity').text('Checking...');
			$('#seo-checks').empty();

			api('seo/analyze', 'POST', { content, title, primary_keyword: kw }, (res) => {
				const d = res.data;
				$('#seo-score-display').text(d.score + ' / 100');
				$('#seo-word-count').text(d.word_count);
				d.checks.forEach(c => {
					$('#seo-checks').append(`<li>${c.passed ? '✅' : '⚠️'} <strong>${esc(c.name)}</strong> (${c.score}/${c.max}): ${esc(c.msg)}</li>`);
				});
				$('#seo-results-box').show();
				ACBS.showToast('SEO Audit Complete!', 'success');
			});

			api('similarity/check', 'POST', { content }, (res) => {
				const m = res.data.highest_match;
				$('#seo-similarity').text(res.data.similarity_score + '%' + (m ? ' (closest: ' + m.url + ')' : ''));
			}, () => $('#seo-similarity').text('Not available'));
		},

		fetchSettings: function() {
			$.ajax({
				url: acbsData.restUrl + 'settings',
				method: 'GET',
				beforeSend: (xhr) => xhr.setRequestHeader('X-WP-Nonce', acbsData.nonce),
				success: (res) => {
					if (res.success) {
						const s = res.data;
						$('#set-ai-mode').val(s.ai_mode);
						$('#set-ai-provider').val(s.ai_provider);
						$('#set-api-key').val(s.openai_api_key_masked);
						$('#set-text-model').val(s.text_model);
						$('#set-image-model').val(s.image_model);
						$('#set-budget').val(s.monthly_budget);
						$('#set-gen-limit').val(s.daily_generation_limit);
						$('#set-img-limit').val(s.daily_image_limit);
						$('#set-delete-data').prop('checked', !!Number(s.delete_data_on_uninstall));
					}
				}
			});
		},

		handleSettingsSave: function(e) {
			e.preventDefault();
			const payload = {
				ai_mode: $('#set-ai-mode').val(),
				ai_provider: $('#set-ai-provider').val(),
				openai_api_key: $('#set-api-key').val(),
				text_model: $('#set-text-model').val(),
				image_model: $('#set-image-model').val(),
				monthly_budget: parseFloat($('#set-budget').val()),
				daily_generation_limit: parseInt($('#set-gen-limit').val()),
				daily_image_limit: parseInt($('#set-img-limit').val()),
				delete_data_on_uninstall: $('#set-delete-data').is(':checked') ? 1 : 0
			};

			$.ajax({
				url: acbsData.restUrl + 'settings',
				method: 'POST',
				beforeSend: (xhr) => xhr.setRequestHeader('X-WP-Nonce', acbsData.nonce),
				data: JSON.stringify(payload),
				contentType: 'application/json',
				success: (res) => {
					if (res.success) {
						ACBS.showToast('Settings saved successfully.', 'success');
						ACBS.fetchSettings();
					}
				},
				error: (xhr) => {
					ACBS.showToast(xhr.responseJSON ? xhr.responseJSON.message : 'Saving failed.', 'error');
				}
			});
		},

		handleTestConnection: function() {
			ACBS.showToast('Testing AI provider connection...', 'info');
			$.ajax({
				url: acbsData.restUrl + 'settings/test-connection',
				method: 'POST',
				beforeSend: (xhr) => xhr.setRequestHeader('X-WP-Nonce', acbsData.nonce),
				success: (res) => {
					if (res.success) {
						ACBS.showToast(`Connection Test OK! Provider: ${res.data.provider}`, 'success');
					}
				},
				error: (xhr) => {
					const msg = xhr.responseJSON ? xhr.responseJSON.message : 'Connection test failed.';
					ACBS.showToast(msg, 'error');
				}
			});
		},

		fetchUsageLogs: function() {
			$.ajax({
				url: acbsData.restUrl + 'usage',
				method: 'GET',
				beforeSend: (xhr) => xhr.setRequestHeader('X-WP-Nonce', acbsData.nonce),
				success: (res) => {
					if (res.success) {
						const $tbody = $('#tbl-usage-logs tbody').empty();
						const logs = res.data.logs || [];
						if (logs.length === 0) {
							$tbody.append('<tr><td colspan="7">No API usage logs recorded yet.</td></tr>');
							return;
						}
						logs.forEach(l => {
							$tbody.append(`
								<tr>
									<td>#${l.id}</td>
									<td><span class="acbseo-badge acbseo-badge-${l.provider === 'sandbox' ? 'sandbox' : 'premium'}">${esc(l.provider)}</span></td>
									<td>${esc(l.operation)}${l.status === 'failed' ? ' (failed)' : ''}</td>
									<td>${esc(l.model)}</td>
									<td>${Number(l.total_tokens || 0).toLocaleString()}</td>
									<td>$${parseFloat(l.estimated_cost || 0).toFixed(4)}</td>
									<td>${l.created_at}</td>
								</tr>
							`);
						});
					}
				}
			});
		},

		handleExportSettings: function() {
			api('settings/export', 'GET', null, (res) => {
				const blob = new Blob([JSON.stringify(res.data, null, 2)], { type: 'application/json' });
				const link = document.createElement('a');
				link.href = URL.createObjectURL(blob);
				link.download = 'acbs-settings-backup.json';
				document.body.appendChild(link);
				link.click();
				link.remove();
				setTimeout(() => URL.revokeObjectURL(link.href), 1000);
			});
		},

		handleImportSettings: function(e) {
			const file = e.target.files[0];
			if (!file) return;

			const input = e.target;
			const reader = new FileReader();
			reader.onload = function(evt) {
				try {
					const json = JSON.parse(evt.target.result);
					$.ajax({
						url: acbsData.restUrl + 'settings/import',
						method: 'POST',
						beforeSend: (xhr) => xhr.setRequestHeader('X-WP-Nonce', acbsData.nonce),
						data: JSON.stringify(json),
						contentType: 'application/json',
						success: (res) => {
							if (res.success) {
								ACBS.showToast(res.data.message || 'Import successful.', 'success');
								ACBS.fetchSettings();
							}
						},
						error: (xhr) => {
							ACBS.showToast(xhr.responseJSON ? xhr.responseJSON.message : 'Import failed.', 'error');
						}
					});
					input.value = '';
				} catch (err) {
					ACBS.showToast('Invalid JSON file format.', 'error');
				}
			};
			reader.readAsText(file);
		}
	};

	$(document).ready(function() {
		ACBS.init();
	});

})(jQuery);

