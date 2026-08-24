/**
 * Bloomin Stats — script de suivi façade.
 * Très léger (< 1 Ko), sans cookie, sans dépendance.
 */
( function () {
	'use strict';

	if ( typeof window.bloominStatsData === 'undefined' ) {
		return;
	}

	var config = window.bloominStatsData;

	if ( config.respectDnt && ( navigator.doNotTrack === '1' || window.doNotTrack === '1' || navigator.msDoNotTrack === '1' ) ) {
		return;
	}

	function buildUrl() {
		var url = window.location.pathname;
		if ( config.trackQuery && window.location.search ) {
			url += window.location.search;
		}
		return url;
	}

	function send() {
		var payload = {
			action: 'bloomin_stats_collect',
			url: buildUrl(),
			title: document.title || '',
			referrer: document.referrer || '',
		};

		var body = Object.keys( payload )
			.map( function ( key ) {
				return encodeURIComponent( key ) + '=' + encodeURIComponent( payload[ key ] );
			} )
			.join( '&' );

		if ( navigator.sendBeacon ) {
			var blob = new Blob( [ body ], { type: 'application/x-www-form-urlencoded' } );
			var ok = navigator.sendBeacon( config.endpoint, blob );
			if ( ok ) {
				return;
			}
		}

		if ( window.fetch ) {
			fetch( config.endpoint, {
				method: 'POST',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: body,
				credentials: 'same-origin',
				keepalive: true,
			} ).catch( function () {} );
		}
	}

	if ( document.readyState === 'complete' ) {
		send();
	} else {
		window.addEventListener( 'load', send );
	}
} )();
