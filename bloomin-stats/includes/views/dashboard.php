<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap bloomin-stats-wrap">
	<div class="bs-header">
		<h1>
			<span class="dashicons dashicons-chart-area"></span>
			<?php esc_html_e( 'Bloomin Stats', 'bloomin-stats' ); ?>
		</h1>
		<div class="bs-realtime" id="bs-realtime">
			<span class="bs-realtime-dot"></span>
			<span id="bs-realtime-count">0</span>
			<span><?php esc_html_e( 'visiteur(s) actif(s) en ce moment', 'bloomin-stats' ); ?></span>
		</div>
	</div>

	<div class="bs-toolbar">
		<div class="bs-ranges" id="bs-ranges">
			<button type="button" class="bs-range-btn" data-range="7"><?php esc_html_e( '7 jours', 'bloomin-stats' ); ?></button>
			<button type="button" class="bs-range-btn is-active" data-range="30"><?php esc_html_e( '30 jours', 'bloomin-stats' ); ?></button>
			<button type="button" class="bs-range-btn" data-range="90"><?php esc_html_e( '90 jours', 'bloomin-stats' ); ?></button>
			<button type="button" class="bs-range-btn" data-range="365"><?php esc_html_e( '12 mois', 'bloomin-stats' ); ?></button>
		</div>
		<a href="#" id="bs-export-link" class="button"><?php esc_html_e( 'Exporter en CSV', 'bloomin-stats' ); ?></a>
	</div>

	<div class="bs-kpis" id="bs-kpis">
		<div class="bs-kpi">
			<span class="bs-kpi-label"><?php esc_html_e( 'Pages vues', 'bloomin-stats' ); ?></span>
			<span class="bs-kpi-value" data-kpi="pageviews">—</span>
		</div>
		<div class="bs-kpi">
			<span class="bs-kpi-label"><?php esc_html_e( 'Visiteurs uniques', 'bloomin-stats' ); ?></span>
			<span class="bs-kpi-value" data-kpi="visitors">—</span>
		</div>
		<div class="bs-kpi">
			<span class="bs-kpi-label"><?php esc_html_e( 'Pages / visite', 'bloomin-stats' ); ?></span>
			<span class="bs-kpi-value" data-kpi="pages_per_visit">—</span>
		</div>
		<div class="bs-kpi">
			<span class="bs-kpi-label"><?php esc_html_e( 'Taux de rebond', 'bloomin-stats' ); ?></span>
			<span class="bs-kpi-value" data-kpi="bounce_rate">—</span>
		</div>
	</div>

	<div class="bs-card bs-chart-card">
		<h2><?php esc_html_e( 'Évolution', 'bloomin-stats' ); ?></h2>
		<div id="bs-chart" class="bs-chart"></div>
	</div>

	<div class="bs-grid">
		<div class="bs-card">
			<h2><?php esc_html_e( 'Pages les plus vues', 'bloomin-stats' ); ?></h2>
			<div id="bs-top-pages" class="bs-list"></div>
		</div>
		<div class="bs-card">
			<h2><?php esc_html_e( 'Provenance du trafic', 'bloomin-stats' ); ?></h2>
			<div id="bs-referrers" class="bs-list"></div>
		</div>
	</div>

	<div class="bs-grid bs-grid-4">
		<div class="bs-card">
			<h2><?php esc_html_e( 'Appareils', 'bloomin-stats' ); ?></h2>
			<div id="bs-devices" class="bs-list bs-list-compact"></div>
		</div>
		<div class="bs-card">
			<h2><?php esc_html_e( 'Navigateurs', 'bloomin-stats' ); ?></h2>
			<div id="bs-browsers" class="bs-list bs-list-compact"></div>
		</div>
		<div class="bs-card">
			<h2><?php esc_html_e( 'Systèmes', 'bloomin-stats' ); ?></h2>
			<div id="bs-platforms" class="bs-list bs-list-compact"></div>
		</div>
		<div class="bs-card">
			<h2><?php esc_html_e( 'Pays', 'bloomin-stats' ); ?></h2>
			<div id="bs-countries" class="bs-list bs-list-compact"></div>
		</div>
	</div>
</div>
