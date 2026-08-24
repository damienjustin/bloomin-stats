<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Accès à la base de données : création de la table et requêtes de statistiques.
 */
class BS_DB {

	/**
	 * Nom complet (avec préfixe) de la table des visites.
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'bloomin_stats_visits';
	}

	/**
	 * Crée ou met à jour la table via dbDelta.
	 */
	public static function create_table() {
		global $wpdb;

		$table_name      = self::table();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			visit_id CHAR(32) NOT NULL,
			created_at DATETIME NOT NULL,
			url VARCHAR(255) NOT NULL DEFAULT '',
			title VARCHAR(255) NOT NULL DEFAULT '',
			referrer_domain VARCHAR(190) NOT NULL DEFAULT '',
			device VARCHAR(20) NOT NULL DEFAULT '',
			browser VARCHAR(30) NOT NULL DEFAULT '',
			platform VARCHAR(30) NOT NULL DEFAULT '',
			country VARCHAR(2) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY created_at (created_at),
			KEY visit_id (visit_id),
			KEY url (url(191)),
			KEY referrer_domain (referrer_domain)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Insère un événement de visite.
	 */
	public static function insert_event( array $data ) {
		global $wpdb;

		$wpdb->insert(
			self::table(),
			array(
				'visit_id'         => $data['visit_id'],
				'created_at'       => $data['created_at'],
				'url'              => $data['url'],
				'title'            => $data['title'],
				'referrer_domain'  => $data['referrer_domain'],
				'device'           => $data['device'],
				'browser'          => $data['browser'],
				'platform'         => $data['platform'],
				'country'          => $data['country'],
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		return $wpdb->insert_id;
	}

	/**
	 * Résumé chiffré (KPI) pour une période donnée.
	 */
	public static function get_summary( $start, $end ) {
		global $wpdb;
		$table = self::table();

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT
					COUNT(*) AS pageviews,
					COUNT(DISTINCT visit_id) AS visitors
				FROM {$table}
				WHERE created_at BETWEEN %s AND %s",
				$start,
				$end
			)
		);

		$pageviews = $row ? (int) $row->pageviews : 0;
		$visitors  = $row ? (int) $row->visitors : 0;

		// Taux de rebond : proportion de visiteurs (visit_id) n'ayant vu qu'une seule page.
		$single_page_visits = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM (
					SELECT visit_id FROM {$table}
					WHERE created_at BETWEEN %s AND %s
					GROUP BY visit_id
					HAVING COUNT(*) = 1
				) AS single_visits",
				$start,
				$end
			)
		);

		$bounce_rate     = $visitors > 0 ? round( ( $single_page_visits / $visitors ) * 100, 1 ) : 0.0;
		$pages_per_visit = $visitors > 0 ? round( $pageviews / $visitors, 2 ) : 0.0;

		return array(
			'pageviews'       => $pageviews,
			'visitors'        => $visitors,
			'pages_per_visit' => $pages_per_visit,
			'bounce_rate'     => $bounce_rate,
		);
	}

	/**
	 * Série temporelle (pages vues + visiteurs uniques par jour) pour le graphique.
	 */
	public static function get_timeseries( $start, $end ) {
		global $wpdb;
		$table = self::table();

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DATE(created_at) AS day, COUNT(*) AS pageviews, COUNT(DISTINCT visit_id) AS visitors
				FROM {$table}
				WHERE created_at BETWEEN %s AND %s
				GROUP BY DATE(created_at)
				ORDER BY day ASC",
				$start,
				$end
			),
			ARRAY_A
		);

		return $rows ? $rows : array();
	}

	/**
	 * Pages les plus vues sur la période.
	 */
	public static function get_top_pages( $start, $end, $limit = 10 ) {
		global $wpdb;
		$table = self::table();

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT url, MAX(title) AS title, COUNT(*) AS pageviews, COUNT(DISTINCT visit_id) AS visitors
				FROM {$table}
				WHERE created_at BETWEEN %s AND %s
				GROUP BY url
				ORDER BY pageviews DESC
				LIMIT %d",
				$start,
				$end,
				$limit
			),
			ARRAY_A
		);
	}

	/**
	 * Domaines référents les plus fréquents.
	 */
	public static function get_top_referrers( $start, $end, $limit = 10 ) {
		global $wpdb;
		$table = self::table();

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT referrer_domain, COUNT(*) AS visits
				FROM {$table}
				WHERE created_at BETWEEN %s AND %s AND referrer_domain != ''
				GROUP BY referrer_domain
				ORDER BY visits DESC
				LIMIT %d",
				$start,
				$end,
				$limit
			),
			ARRAY_A
		);
	}

	/**
	 * Répartition par colonne (device, browser, platform, country).
	 */
	public static function get_breakdown( $column, $start, $end, $limit = 8 ) {
		global $wpdb;
		$table = self::table();

		$allowed = array( 'device', 'browser', 'platform', 'country' );
		if ( ! in_array( $column, $allowed, true ) ) {
			return array();
		}

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT {$column} AS label, COUNT(*) AS pageviews
				FROM {$table}
				WHERE created_at BETWEEN %s AND %s AND {$column} != ''
				GROUP BY {$column}
				ORDER BY pageviews DESC
				LIMIT %d",
				$start,
				$end,
				$limit
			),
			ARRAY_A
		);
	}

	/**
	 * Nombre de visiteurs actifs sur les X dernières minutes.
	 */
	public static function get_realtime_visitors( $minutes = 5 ) {
		global $wpdb;
		$table = self::table();

		$since = gmdate( 'Y-m-d H:i:s', time() - ( $minutes * MINUTE_IN_SECONDS ) );

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT visit_id) FROM {$table} WHERE created_at >= %s",
				$since
			)
		);
	}

	/**
	 * Supprime les événements plus vieux que $days jours.
	 */
	public static function prune_old_data( $days ) {
		global $wpdb;
		$table = self::table();

		$days     = max( 1, (int) $days );
		$cutoff   = gmdate( 'Y-m-d H:i:s', time() - ( $days * DAY_IN_SECONDS ) );

		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created_at < %s", $cutoff ) );
	}

	/**
	 * Renvoie les lignes brutes pour un export CSV (bornées dans le temps).
	 */
	public static function get_rows_for_export( $start, $end ) {
		global $wpdb;
		$table = self::table();

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT created_at, url, title, referrer_domain, device, browser, platform, country
				FROM {$table}
				WHERE created_at BETWEEN %s AND %s
				ORDER BY created_at ASC",
				$start,
				$end
			),
			ARRAY_A
		);
	}

	/**
	 * Supprime entièrement la table (utilisé à la désinstallation).
	 */
	public static function drop_table() {
		global $wpdb;
		$table = self::table();
		$wpdb->query( "DROP TABLE IF EXISTS {$table}" );
	}
}
