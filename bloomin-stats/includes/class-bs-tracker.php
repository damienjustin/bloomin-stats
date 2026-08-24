<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Injecte le script de suivi en façade et enregistre l'endpoint de collecte (admin-ajax).
 *
 * admin-ajax.php est utilisé plutôt que l'API REST : contrairement à la REST API, il n'est
 * pas soumis à la vérification de nonce liée aux cookies, ce qui évite tout souci avec les
 * pages mises en cache (un nonce imprimé dans une page cachée deviendrait invalide).
 */
class BS_Tracker {

	public function register_hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_tracker' ) );

		add_action( 'wp_ajax_bloomin_stats_collect', array( $this, 'handle_collect' ) );
		add_action( 'wp_ajax_nopriv_bloomin_stats_collect', array( $this, 'handle_collect' ) );
	}

	/**
	 * Détermine si la page courante doit être instrumentée.
	 */
	protected function should_track() {
		if ( is_admin() || wp_doing_ajax() || is_feed() || is_preview() || is_robots() || is_trackback() ) {
			return false;
		}

		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return false;
		}

		if ( BS_Helpers::is_current_user_excluded() ) {
			return false;
		}

		/**
		 * Permet de désactiver le suivi sur certaines pages via un filtre personnalisé.
		 *
		 * @param bool $should_track
		 */
		return (bool) apply_filters( 'bloomin_stats_should_track', true );
	}

	public function enqueue_tracker() {
		if ( ! $this->should_track() ) {
			return;
		}

		wp_enqueue_script(
			'bloomin-stats-tracker',
			BLOOMIN_STATS_URL . 'assets/js/tracker.js',
			array(),
			BLOOMIN_STATS_VERSION,
			true
		);

		wp_localize_script(
			'bloomin-stats-tracker',
			'bloominStatsData',
			array(
				'endpoint'    => admin_url( 'admin-ajax.php' ),
				'trackQuery'  => (bool) BS_Helpers::get_setting( 'track_query_strings' ),
				'respectDnt'  => (bool) BS_Helpers::get_setting( 'respect_dnt' ),
			)
		);

		$tag = 'wp_script_add_data';
		if ( function_exists( $tag ) ) {
			wp_script_add_data( 'bloomin-stats-tracker', 'strategy', 'defer' );
		}
	}

	/**
	 * Callback admin-ajax : enregistre une visite. Répond toujours 204, y compris en cas
	 * de rejet (bot, DNT, quota...), pour ne jamais générer d'erreur visible côté navigateur.
	 */
	public function handle_collect() {
		nocache_headers();

		$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';

		$respond_and_exit = function () {
			status_header( 204 );
			exit;
		};

		if ( empty( $user_agent ) || BS_Helpers::is_bot( $user_agent ) ) {
			$respond_and_exit();
		}

		if ( BS_Helpers::get_setting( 'respect_dnt' ) && ! empty( $_SERVER['HTTP_DNT'] ) && '1' === $_SERVER['HTTP_DNT'] ) {
			$respond_and_exit();
		}

		if ( BS_Helpers::is_current_user_excluded() ) {
			$respond_and_exit();
		}

		$ip = BS_Helpers::get_client_ip();

		if ( $this->is_rate_limited( $ip ) ) {
			$respond_and_exit();
		}

		$raw_url      = isset( $_POST['url'] ) ? sanitize_text_field( wp_unslash( $_POST['url'] ) ) : '';
		$raw_title    = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$raw_referrer = isset( $_POST['referrer'] ) ? esc_url_raw( wp_unslash( $_POST['referrer'] ) ) : '';

		if ( '' === $raw_url ) {
			$respond_and_exit();
		}

		// On ne conserve que le chemin (+ query facultative) : jamais un domaine externe.
		$path = wp_parse_url( $raw_url, PHP_URL_PATH );
		$path = $path ? $path : '/';
		if ( BS_Helpers::get_setting( 'track_query_strings' ) ) {
			$query = wp_parse_url( $raw_url, PHP_URL_QUERY );
			if ( $query ) {
				$path .= '?' . $query;
			}
		}
		$path = substr( $path, 0, 255 );

		$site_host = wp_parse_url( home_url(), PHP_URL_HOST );
		$now       = current_time( 'mysql' );
		$today     = current_time( 'Y-m-d' );

		$data = array(
			'visit_id'        => BS_Helpers::get_visit_id( $ip, $user_agent, $today ),
			'created_at'      => $now,
			'url'             => $path,
			'title'           => substr( $raw_title, 0, 255 ),
			'referrer_domain' => BS_Helpers::get_referrer_domain( $raw_referrer, $site_host ),
			'device'          => BS_Helpers::detect_device( $user_agent ),
			'browser'         => BS_Helpers::detect_browser( $user_agent ),
			'platform'        => BS_Helpers::detect_platform( $user_agent ),
			'country'         => BS_Helpers::get_country_code(),
		);

		BS_DB::insert_event( $data );

		$respond_and_exit();
	}

	/**
	 * Limite basique anti-abus : ~120 requêtes/minute par IP (l'IP elle-même n'est jamais stockée).
	 */
	protected function is_rate_limited( $ip ) {
		$key   = 'bs_rl_' . md5( $ip );
		$count = (int) get_transient( $key );

		if ( $count >= 120 ) {
			return true;
		}

		set_transient( $key, $count + 1, MINUTE_IN_SECONDS );

		return false;
	}
}
