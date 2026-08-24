<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fonctions utilitaires : réglages par défaut, détection UA, anonymisation, robots.
 */
class BS_Helpers {

	/**
	 * Réglages par défaut du plugin.
	 */
	public static function default_settings() {
		return array(
			'excluded_roles'       => array( 'administrator' ),
			'respect_dnt'          => true,
			'track_query_strings'  => false,
			'retention_days'       => 395,
			'delete_on_uninstall'  => false,
		);
	}

	public static function get_settings() {
		$saved = get_option( 'bloomin_stats_settings', array() );
		return wp_parse_args( $saved, self::default_settings() );
	}

	public static function get_setting( $key ) {
		$settings = self::get_settings();
		return isset( $settings[ $key ] ) ? $settings[ $key ] : null;
	}

	/**
	 * Secret unique au site, généré à l'activation, utilisé pour hacher les visiteurs.
	 * Jamais exposé, jamais transmis : seul le hash quotidien qui en résulte est stocké.
	 */
	public static function get_salt() {
		$salt = get_option( 'bloomin_stats_salt' );
		if ( ! $salt ) {
			$salt = wp_generate_password( 64, true, true );
			update_option( 'bloomin_stats_salt', $salt, false );
		}
		return $salt;
	}

	/**
	 * Calcule un identifiant de visite anonyme et non ré-identifiable, qui change chaque jour.
	 * L'IP n'est jamais stockée : elle ne sert qu'en mémoire, le temps du calcul du hash.
	 */
	public static function get_visit_id( $ip, $user_agent, $date ) {
		return substr( hash( 'sha256', self::get_salt() . '|' . $ip . '|' . $user_agent . '|' . $date ), 0, 32 );
	}

	/**
	 * Récupère l'adresse IP du visiteur (usage transitoire uniquement, jamais persistée).
	 */
	public static function get_client_ip() {
		$headers = array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' );

		foreach ( $headers as $header ) {
			if ( ! empty( $_SERVER[ $header ] ) ) {
				$ip = sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) );
				// X-Forwarded-For peut contenir une liste : on prend la première IP.
				if ( strpos( $ip, ',' ) !== false ) {
					$parts = explode( ',', $ip );
					$ip    = trim( $parts[0] );
				}
				if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
					return $ip;
				}
			}
		}

		return '0.0.0.0';
	}

	/**
	 * Code pays à deux lettres si un CDN/proxy le transmet déjà (aucune IP n'est jamais utilisée pour de la géolocalisation).
	 */
	public static function get_country_code() {
		$candidates = array( 'HTTP_CF_IPCOUNTRY', 'HTTP_X_COUNTRY_CODE', 'HTTP_X_APPENGINE_COUNTRY' );
		foreach ( $candidates as $header ) {
			if ( ! empty( $_SERVER[ $header ] ) ) {
				$code = strtoupper( sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) ) );
				if ( preg_match( '/^[A-Z]{2}$/', $code ) && 'XX' !== $code ) {
					return $code;
				}
			}
		}
		return '';
	}

	/**
	 * Détection très légère des robots/crawlers connus, sans dépendance externe.
	 */
	public static function is_bot( $user_agent ) {
		if ( empty( $user_agent ) ) {
			return true;
		}

		$pattern = '/bot|crawl|slurp|spider|mediapartners|facebookexternalhit|whatsapp|telegrambot|preview|headless|curl|wget|python-requests|go-http-client|scrapy|ahrefs|semrush|mj12bot|dotbot|petalbot|bingpreview|pingdom|uptimerobot|lighthouse|pagespeed|monitoring/i';

		return (bool) preg_match( $pattern, $user_agent );
	}

	/**
	 * Détection simplifiée du type d'appareil.
	 */
	public static function detect_device( $user_agent ) {
		if ( preg_match( '/iPad|Tablet(?!.*Mobile)/i', $user_agent ) ) {
			return 'tablet';
		}
		if ( preg_match( '/Mobi|Android.*Mobile|iPhone|iPod/i', $user_agent ) ) {
			return 'mobile';
		}
		return 'desktop';
	}

	/**
	 * Détection simplifiée du navigateur.
	 */
	public static function detect_browser( $user_agent ) {
		$map = array(
			'Edg/'      => 'Edge',
			'OPR/'      => 'Opera',
			'Opera'     => 'Opera',
			'Firefox/'  => 'Firefox',
			'Chrome/'   => 'Chrome',
			'CriOS/'    => 'Chrome',
			'Safari/'   => 'Safari',
			'MSIE'      => 'Internet Explorer',
			'Trident/'  => 'Internet Explorer',
		);

		foreach ( $map as $needle => $label ) {
			if ( false !== stripos( $user_agent, $needle ) ) {
				// Chrome et Edge/Opera contiennent aussi "Safari" : Chrome/Edg/OPR doivent être testés avant Safari (déjà le cas ci-dessus).
				return $label;
			}
		}

		return 'Autre';
	}

	/**
	 * Détection simplifiée du système d'exploitation.
	 */
	public static function detect_platform( $user_agent ) {
		$map = array(
			'Windows'          => 'Windows',
			'Android'          => 'Android',
			'iPhone|iPad|iPod' => 'iOS',
			'Mac OS X'         => 'macOS',
			'CrOS'             => 'ChromeOS',
			'Linux'            => 'Linux',
		);

		foreach ( $map as $needle => $label ) {
			if ( preg_match( '/' . $needle . '/i', $user_agent ) ) {
				return $label;
			}
		}

		return 'Autre';
	}

	/**
	 * Extrait uniquement le nom de domaine d'une URL de provenance (jamais l'URL complète).
	 */
	public static function get_referrer_domain( $referrer, $site_host ) {
		if ( empty( $referrer ) ) {
			return '';
		}

		$host = wp_parse_url( $referrer, PHP_URL_HOST );
		if ( empty( $host ) ) {
			return '';
		}

		$host = strtolower( preg_replace( '/^www\./', '', $host ) );

		if ( $host === strtolower( preg_replace( '/^www\./', '', (string) $site_host ) ) ) {
			return ''; // Trafic interne : on ne le compte pas comme un référent.
		}

		return substr( $host, 0, 190 );
	}

	/**
	 * Vérifie si le rôle de l'utilisateur courant doit être exclu du suivi.
	 */
	public static function is_current_user_excluded() {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		$excluded = (array) self::get_setting( 'excluded_roles' );
		if ( empty( $excluded ) ) {
			return false;
		}

		$user = wp_get_current_user();
		foreach ( (array) $user->roles as $role ) {
			if ( in_array( $role, $excluded, true ) ) {
				return true;
			}
		}

		return false;
	}
}
