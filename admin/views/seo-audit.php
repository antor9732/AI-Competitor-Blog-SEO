<?php
/**
 * SEO & Similarity Audit View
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
			<h1>SEO & Content Similarity Audit</h1>
		</div>
	</div>

	<div class="acbseo-card">
		<div class="acbseo-card-header">
			<h2>Run Content Diagnostic</h2>
		</div>
		<form id="acbseo-seo-audit-form">
			<div class="acbseo-grid acbseo-grid-audit">
				<div class="acbseo-form-group">
					<label for="seo-title">Article Title / Heading</label>
					<input type="text" id="seo-title" class="acbseo-input" placeholder="Enter post title" required />
				</div>
				<div class="acbseo-form-group">
					<label for="seo-kw">Primary Keyword</label>
					<input type="text" id="seo-kw" class="acbseo-input" placeholder="Primary target keyword" maxlength="255" />
				</div>
			</div>

			<div class="acbseo-form-group">
				<label for="seo-content">Article HTML / Text Body</label>
				<textarea id="seo-content" class="acbseo-textarea" rows="10" placeholder="Paste article HTML or text here..." required></textarea>
			</div>

			<button type="submit" class="acbseo-btn">🔍 Calculate ACBS SEO Score & Similarity</button>
		</form>
	</div>

	<div id="seo-results-box" class="acbseo-card" style="display:none;">
		<div class="acbseo-card-header">
			<h2>Diagnostic Report</h2>
		</div>
		<div class="acbseo-grid acbseo-grid-report">
			<div style="background:#0f172a;border:1px solid var(--acbseo-card-border);border-radius:12px;padding:24px;text-align:center;">
				<div style="font-size:13px;color:var(--acbseo-text-muted);">ACBS SEO Score</div>
				<div id="seo-score-display" style="font-size:42px;font-weight:800;color:var(--acbseo-success);margin:10px 0;">0 / 100</div>
				<div style="font-size:12px;color:var(--acbseo-text-muted);">Word Count: <span id="seo-word-count">0</span> words</div>
			</div>

			<div>
				<h3>Audit Summary</h3>
				<ul id="seo-checks"></ul>
				<p><strong>Similarity to competitor content:</strong> <span id="seo-similarity">-</span></p>
				<p style="color:var(--acbseo-text-muted);">Deterministic checklist across search intent, topic coverage, title/meta tags, headings, keyword density, internal links, and Jaccard n-gram similarity against competitor content.</p>
			</div>
		</div>
	</div>
</div>

