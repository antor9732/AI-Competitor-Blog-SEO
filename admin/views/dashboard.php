<?php
/**
 * Dashboard View
 *
 * @package AI_Competitor_Blog_SEO
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$mode = ACBS_Settings::get( 'ai_mode', 'sandbox' );
?>
<div class="acbseo-wrap">
	<div class="acbseo-header">
		<div class="acbseo-header-title">
			<h1>AI Competitor Blog SEO Dashboard</h1>
			<span class="acbseo-badge acbseo-badge-<?php echo 'sandbox' === $mode ? 'sandbox' : 'premium'; ?>">
				Mode: <?php echo esc_html( strtoupper( $mode ) ); ?>
			</span>
		</div>
		<div>
			<?php if ( ACBS_Permissions::check( ACBS_Permissions::CAP_GENERATE_CONTENT ) ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=acbseo-blog-generator' ) ); ?>" class="acbseo-btn">
					+ Generate New Article
				</a>
			<?php endif; ?>
		</div>
	</div>

	<div class="acbseo-grid-metrics">
		<div class="acbseo-card-metric">
			<div class="acbseo-metric-label">Articles Generated</div>
			<div class="acbseo-metric-val" id="val-articles-gen">0</div>
		</div>
		<div class="acbseo-card-metric">
			<div class="acbseo-metric-label">Articles Published</div>
			<div class="acbseo-metric-val" id="val-articles-pub">0</div>
		</div>
		<div class="acbseo-card-metric">
			<div class="acbseo-metric-label">Average SEO Score</div>
			<div class="acbseo-metric-val" id="val-avg-seo">0 / 100</div>
		</div>
		<div class="acbseo-card-metric">
			<div class="acbseo-metric-label">Tracked Competitors</div>
			<div class="acbseo-metric-val" id="val-total-comps">0</div>
		</div>
		<div class="acbseo-card-metric">
			<div class="acbseo-metric-label">Total AI Tokens Used</div>
			<div class="acbseo-metric-val" id="val-total-tokens">0</div>
		</div>
		<div class="acbseo-card-metric">
			<div class="acbseo-metric-label">Estimated AI Cost</div>
			<div class="acbseo-metric-val" id="val-total-cost">$0.00</div>
		</div>
		<div class="acbseo-card-metric">
			<div class="acbseo-metric-label">Average Similarity</div>
			<div class="acbseo-metric-val" id="val-avg-sim">0%</div>
		</div>
	</div>

	<div class="acbseo-card">
		<div class="acbseo-card-header">
			<h2>Quick Workflow Actions</h2>
		</div>
		<p style="color:var(--acbseo-text-muted);">Launch AI competitor discovery, crawl competitor RSS feeds, or generate high-ranking SEO content directly.</p>
		<div style="display:flex;flex-wrap:wrap;gap:12px;">
			<?php if ( ACBS_Permissions::check( ACBS_Permissions::CAP_MANAGE_COMPETITORS ) ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=acbseo-competitors' ) ); ?>" class="acbseo-btn acbseo-btn-secondary">
					Manage Competitors
				</a>
			<?php endif; ?>
			<?php if ( ACBS_Permissions::check( ACBS_Permissions::CAP_RUN_SEO_AUDIT ) ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=acbseo-seo-audit' ) ); ?>" class="acbseo-btn acbseo-btn-secondary">
					Run SEO & Similarity Audit
				</a>
			<?php endif; ?>
			<?php if ( ACBS_Permissions::check( ACBS_Permissions::CAP_MANAGE_SETTINGS ) ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=acbseo-settings' ) ); ?>" class="acbseo-btn acbseo-btn-secondary">
					Configure AI Provider Settings
				</a>
			<?php endif; ?>
		</div>
	</div>
</div>

