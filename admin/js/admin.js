/**
 * AI Competitor Blog SEO - Admin Script
 */

(function($) {
	'use strict';

	const ACBS = {
		init: function() {
			this.bindEvents();
			this.loadTabContent();
		},

		bindEvents: function() {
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
							<td><strong>${item.domain}</strong></td>
							<td>${item.name}</td>
							<td><span class="acbseo-badge acbseo-badge-sandbox">${item.niche || 'General'}</span></td>
							<td>${item.last_crawled_at ? item.last_crawled_at : 'Never'}</td>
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

			$.ajax({
				url: acbsData.restUrl + 'competitors/' + id,
				method: 'DELETE',
				beforeSend: (xhr) => xhr.setRequestHeader('X-WP-Nonce', acbsData.nonce),
				success: (res) => {
					ACBS.showToast('Competitor removed.', 'success');
					ACBS.fetchCompetitors();
				}
			});
		},

		handleCrawlCompetitor: function() {
			const id = $(this).data('id');
			ACBS.showToast('Crawl job queued for competitor #' + id, 'info');

			$.ajax({
				url: acbsData.restUrl + `competitors/${id}/crawl`,
				method: 'POST',
				beforeSend: (xhr) => xhr.setRequestHeader('X-WP-Nonce', acbsData.nonce),
				success: (res) => {
					ACBS.showToast(res.data.message || 'Crawl job initiated.', 'success');
				}
			});
		},

		handleDiscoverCompetitors: function() {
			ACBS.showToast('AI competitor discovery initiated...', 'info');
			$.ajax({
				url: acbsData.restUrl + 'competitors/discover',
				method: 'POST',
				beforeSend: (xhr) => xhr.setRequestHeader('X-WP-Nonce', acbsData.nonce),
				success: (res) => {
					if (res.success && res.data.job_id) {
						ACBS.pollJob(res.data.job_id, (result) => {
							ACBS.showToast('AI Discovery Complete! Check logs/suggestions.', 'success');
						});
					}
				}
			});
		},

		handleTriggerBlogGen: function(e) {
			e.preventDefault();
			const topic = $('#blog-topic').val();
			const kw = $('#blog-kw').val();
			const status = $('#blog-status').val();
			const genImage = $('#blog-gen-img').is(':checked');

			$('#blog-gen-progress').show();
			$('#blog-progress-fill').css('width', '5%');
			$('#blog-progress-status').text('Queuing article generation job...');

			$.ajax({
				url: acbsData.restUrl + 'blog/generate',
				method: 'POST',
				beforeSend: (xhr) => xhr.setRequestHeader('X-WP-Nonce', acbsData.nonce),
				data: JSON.stringify({ topic, primary_keyword: kw, status, generate_image: genImage }),
				contentType: 'application/json',
				success: (res) => {
					if (res.success && res.data.job_id) {
						ACBS.pollJob(res.data.job_id, (job) => {
							$('#blog-progress-fill').css('width', '100%');
							$('#blog-progress-status').text('Article Generated Successfully! Post ID: ' + (job.result.post_id || 'Done'));
							ACBS.showToast('Article created successfully!', 'success');
						});
					}
				},
				error: (xhr) => {
					const msg = xhr.responseJSON ? xhr.responseJSON.message : 'Generation failed.';
					$('#blog-progress-status').text('Error: ' + msg);
					ACBS.showToast(msg, 'error');
				}
			});
		},

		pollJob: function(jobId, callback) {
			const timer = setInterval(() => {
				$.ajax({
					url: acbsData.restUrl + 'blog/jobs/' + jobId,
					method: 'GET',
					beforeSend: (xhr) => xhr.setRequestHeader('X-WP-Nonce', acbsData.nonce),
					success: (res) => {
						if (res.success) {
							const job = res.data;
							const prog = job.progress || 0;
							$('#blog-progress-fill').css('width', prog + '%');
							$('#blog-progress-status').text(`Job Status: ${job.status.toUpperCase()} (${prog}%)`);

							if (job.status === 'completed') {
								clearInterval(timer);
								if (callback) callback(job);
							} else if (job.status === 'failed') {
								clearInterval(timer);
								ACBS.showToast('Job Failed: ' + (job.error_message || 'Unknown error'), 'error');
							}
						}
					}
				});
			}, 1500);
		},

		handleRunSEOAudit: function(e) {
			e.preventDefault();
			const content = $('#seo-content').val();
			const title = $('#seo-title').val();
			const kw = $('#seo-kw').val();

			$.ajax({
				url: acbsData.restUrl + 'seo/analyze',
				method: 'POST',
				beforeSend: (xhr) => xhr.setRequestHeader('X-WP-Nonce', acbsData.nonce),
				data: JSON.stringify({ content, title, primary_keyword: kw }),
				contentType: 'application/json',
				success: (res) => {
					if (res.success) {
						const d = res.data;
						$('#seo-score-display').text(d.score + ' / 100');
						$('#seo-word-count').text(d.word_count);
						$('#seo-results-box').show();
						ACBS.showToast('SEO Audit Complete!', 'success');
					}
				}
			});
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
						$('#set-api-key').val(s.openai_api_key_masked || s.openai_api_key);
						$('#set-text-model').val(s.text_model);
						$('#set-image-model').val(s.image_model);
						$('#set-budget').val(s.monthly_budget);
						$('#set-gen-limit').val(s.daily_generation_limit);
						$('#set-img-limit').val(s.daily_image_limit);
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
				daily_image_limit: parseInt($('#set-img-limit').val())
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
					}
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
									<td><span class="acbseo-badge acbseo-badge-${l.provider === 'sandbox' ? 'sandbox' : 'premium'}">${l.provider}</span></td>
									<td>${l.operation}</td>
									<td>${l.model}</td>
									<td>${(l.total_tokens || 0).toLocaleString()}</td>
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
			window.location.href = acbsData.restUrl + 'settings/export?_wpnonce=' + acbsData.nonce;
		},

		handleImportSettings: function(e) {
			const file = e.target.files[0];
			if (!file) return;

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
						}
					});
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

