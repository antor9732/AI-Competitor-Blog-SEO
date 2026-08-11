<?php
/**
 * AI Blog Generator View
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
			<h1>AI Blog Generator</h1>
		</div>
	</div>

	<div class="acbseo-card">
		<div class="acbseo-card-header">
			<h2>Article Generation Pipeline</h2>
		</div>
		<form id="acbseo-blog-gen-form">
			<div class="acbseo-form-group">
				<label>Article Topic / Title Idea</label>
				<input type="text" id="blog-topic" class="acbseo-input" placeholder="e.g. How to optimize WordPress Core Web Vitals" required />
			</div>

			<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
				<div class="acbseo-form-group">
					<label>Target Primary Keyword</label>
					<input type="text" id="blog-kw" class="acbseo-input" placeholder="e.g. wordpress core web vitals" />
				</div>
				<div class="acbseo-form-group">
					<label>Post Status Workflow</label>
					<select id="blog-status" class="acbseo-select">
						<option value="draft" selected>Save as Draft (Recommended)</option>
						<option value="pending">Pending Review</option>
						<option value="publish">Publish Immediately</option>
					</select>
				</div>
			</div>

			<div class="acbseo-form-group" style="display:flex;align-items:center;gap:10px;">
				<input type="checkbox" id="blog-gen-img" value="1" checked style="width:18px;height:18px;" />
				<label for="blog-gen-img" style="margin:0;cursor:pointer;">Generate & Attach AI Featured Image</label>
			</div>

			<div style="margin-top:24px;">
				<button type="submit" class="acbseo-btn" style="padding:12px 28px;font-size:15px;">
					⚡ Start AI Article Generation
				</button>
			</div>
		</form>

		<div id="blog-gen-progress" style="display:none;margin-top:30px;padding-top:20px;border-top:1px solid var(--acbseo-card-border);">
			<h3 style="margin-bottom:8px;">Background Generation Status</h3>
			<div id="blog-progress-status" style="font-weight:600;color:var(--acbseo-primary);">Queuing job...</div>
			<div class="acbseo-progress-bar">
				<div id="blog-progress-fill" class="acbseo-progress-fill"></div>
			</div>
		</div>
	</div>
</div>

