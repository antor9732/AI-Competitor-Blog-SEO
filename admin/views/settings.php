<?php
/**
 * Plugin Settings & Backup View
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="acbseo-wrap">
	<div class="acbseo-header">
		<div class="acbseo-header-title">
			<h1>AI Settings & Data Backup</h1>
		</div>
		<div>
			<button id="acbseo-btn-test-conn" class="acbseo-btn acbseo-btn-secondary">
				🔌 Test Connection
			</button>
		</div>
	</div>

	<div class="acbseo-card">
		<div class="acbseo-card-header">
			<h2>AI Provider & Cost Configuration</h2>
		</div>
		<form id="acbseo-settings-form">
			<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
				<div class="acbseo-form-group">
					<label>AI Mode</label>
					<select id="set-ai-mode" class="acbseo-select">
						<option value="sandbox">Sandbox (No API Key, $0 Cost)</option>
						<option value="premium">Premium (Own API Key)</option>
					</select>
				</div>
				<div class="acbseo-form-group">
					<label>AI Provider</label>
					<select id="set-ai-provider" class="acbseo-select">
						<option value="openai" selected>OpenAI</option>
					</select>
				</div>
			</div>

			<div class="acbseo-form-group">
				<label>OpenAI API Key</label>
				<input type="password" id="set-api-key" class="acbseo-input" placeholder="sk-proj-..." autocomplete="off" />
				<small style="color:var(--acbseo-text-muted);">The saved key stays on the server; only its last 4 characters are shown here.</small>
			</div>

			<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
				<div class="acbseo-form-group">
					<label>Text Model</label>
					<input type="text" id="set-text-model" class="acbseo-input" placeholder="gpt-6-luna" />
				</div>
				<div class="acbseo-form-group">
					<label>Image Model</label>
					<input type="text" id="set-image-model" class="acbseo-input" placeholder="gpt-image-2.6-flare" />
				</div>
			</div>

			<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:20px;">
				<div class="acbseo-form-group">
					<label>Monthly AI Budget ($)</label>
					<input type="number" id="set-budget" class="acbseo-input" step="0.01" value="50.00" />
				</div>
				<div class="acbseo-form-group">
					<label>Daily Generation Limit</label>
					<input type="number" id="set-gen-limit" class="acbseo-input" value="10" />
				</div>
				<div class="acbseo-form-group">
					<label>Daily Image Limit</label>
					<input type="number" id="set-img-limit" class="acbseo-input" value="10" />
				</div>
			</div>

			<div class="acbseo-form-group">
				<label for="set-delete-data"><input type="checkbox" id="set-delete-data" value="1" /> Delete all plugin data when the plugin is deleted</label>
			</div>

			<div style="margin-top:20px;">
				<button type="submit" class="acbseo-btn">Save Settings</button>
			</div>
		</form>
	</div>

	<div class="acbseo-card">
		<div class="acbseo-card-header">
			<h2>Settings Backup & Restore</h2>
		</div>
		<p style="color:var(--acbseo-text-muted);">Export configuration payload into JSON format or restore from existing backup file.</p>
		<div style="display:flex;gap:16px;align-items:center;">
			<button id="acbseo-btn-export-settings" class="acbseo-btn acbseo-btn-secondary">
				📥 Export Settings (JSON)
			</button>

			<label class="acbseo-btn acbseo-btn-secondary" style="margin:0;cursor:pointer;">
				📤 Import Settings Backup (JSON)
				<input type="file" id="acbseo-import-file-input" accept=".json" style="display:none;" />
			</label>
		</div>
	</div>
</div>

