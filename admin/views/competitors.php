<?php
/**
 * Competitors Management View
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
			<h1>Competitor Intelligence</h1>
		</div>
		<div>
			<button id="acbseo-btn-discover-comps" class="acbseo-btn">
				🔍 Discover Competitors with AI
			</button>
		</div>
	</div>

	<div id="acbseo-suggestions" class="acbseo-card" style="display:none;">
		<div class="acbseo-card-header">
			<h2>AI Suggestions</h2>
		</div>
		<div class="acbseo-table-wrap">
		<table class="acbseo-table">
			<thead>
				<tr><th>Domain</th><th>Name</th><th>Niche</th><th>Tier</th><th>Actions</th></tr>
			</thead>
			<tbody></tbody>
		</table>
		</div>
		<?php if ( 'sandbox' === ACBS_Settings::get( 'ai_mode', 'sandbox' ) ) : ?>
			<p style="color:var(--acbseo-text-muted);">Sandbox mode shows fixed sample suggestions.</p>
		<?php endif; ?>
	</div>

	<!-- Add Competitor Form -->
	<div class="acbseo-card">
		<div class="acbseo-card-header">
			<h2>+ Add Competitor Domain</h2>
		</div>
		<form id="acbseo-add-competitor-form">
			<div class="acbseo-grid acbseo-grid-competitor">
				<div class="acbseo-form-group" style="margin:0;">
					<label for="comp-domain">Domain</label>
					<input type="text" id="comp-domain" class="acbseo-input" placeholder="example.com" maxlength="255" required />
				</div>
				<div class="acbseo-form-group" style="margin:0;">
					<label for="comp-name">Name</label>
					<input type="text" id="comp-name" class="acbseo-input" placeholder="Example Blog" maxlength="255" />
				</div>
				<div class="acbseo-form-group" style="margin:0;">
					<label for="comp-niche">Niche / Category</label>
					<input type="text" id="comp-niche" class="acbseo-input" placeholder="WordPress & SEO" maxlength="255" />
				</div>
				<div class="acbseo-form-group" style="margin:0;">
					<label for="comp-level">Tier</label>
					<select id="comp-level" class="acbseo-select">
						<option value="top">TOP</option>
						<option value="medium" selected>MEDIUM</option>
						<option value="lower">LOWER</option>
					</select>
				</div>
				<div>
					<button type="submit" class="acbseo-btn" style="width:100%;">Save</button>
				</div>
			</div>
		</form>
	</div>

	<!-- TOP Tier -->
	<div class="acbseo-card">
		<div class="acbseo-card-header">
			<h2>TOP TIER COMPETITORS</h2>
			<span id="count-top" class="acbseo-badge acbseo-badge-sandbox">0 / 15</span>
		</div>
		<div class="acbseo-table-wrap">
		<table class="acbseo-table" id="tbl-competitors-top">
			<thead>
				<tr>
					<th>Domain</th>
					<th>Name</th>
					<th>Niche</th>
					<th>Last Crawled</th>
					<th>Actions</th>
				</tr>
			</thead>
			<tbody>
				<tr><td colspan="5">Loading top competitors...</td></tr>
			</tbody>
		</table>
		</div>
	</div>

	<!-- MEDIUM Tier -->
	<div class="acbseo-card">
		<div class="acbseo-card-header">
			<h2>MEDIUM TIER COMPETITORS</h2>
			<span id="count-medium" class="acbseo-badge acbseo-badge-sandbox">0 / 15</span>
		</div>
		<div class="acbseo-table-wrap">
		<table class="acbseo-table" id="tbl-competitors-medium">
			<thead>
				<tr>
					<th>Domain</th>
					<th>Name</th>
					<th>Niche</th>
					<th>Last Crawled</th>
					<th>Actions</th>
				</tr>
			</thead>
			<tbody>
				<tr><td colspan="5">Loading medium competitors...</td></tr>
			</tbody>
		</table>
		</div>
	</div>

	<!-- LOWER Tier -->
	<div class="acbseo-card">
		<div class="acbseo-card-header">
			<h2>LOWER TIER COMPETITORS</h2>
			<span id="count-lower" class="acbseo-badge acbseo-badge-sandbox">0 / 15</span>
		</div>
		<div class="acbseo-table-wrap">
		<table class="acbseo-table" id="tbl-competitors-lower">
			<thead>
				<tr>
					<th>Domain</th>
					<th>Name</th>
					<th>Niche</th>
					<th>Last Crawled</th>
					<th>Actions</th>
				</tr>
			</thead>
			<tbody>
				<tr><td colspan="5">Loading lower competitors...</td></tr>
			</tbody>
		</table>
		</div>
	</div>
</div>

