<?php
/**
 * Usage Logs View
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
			<h1>AI Token & Cost Usage Logs</h1>
		</div>
	</div>

	<div class="acbseo-card">
		<div class="acbseo-card-header">
			<h2>Recent API Operations & Token Log</h2>
		</div>
		<div class="acbseo-table-wrap">
		<table class="acbseo-table" id="tbl-usage-logs">
			<thead>
				<tr>
					<th>ID</th>
					<th>Provider</th>
					<th>Operation</th>
					<th>Model</th>
					<th>Total Tokens</th>
					<th>Est. Cost (USD)</th>
					<th>Timestamp</th>
				</tr>
			</thead>
			<tbody>
				<tr><td colspan="7">Loading usage logs...</td></tr>
			</tbody>
		</table>
		</div>
	</div>
</div>

