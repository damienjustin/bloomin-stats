/**
 * Bloomin Stats — tableau de bord d'administration.
 * Vanilla JS, sans dépendance externe (graphique en SVG généré à la volée).
 */
( function () {
	'use strict';

	if ( typeof window.bloominStatsAdmin === 'undefined' ) {
		return;
	}

	var cfg   = window.bloominStatsAdmin;
	var i18n  = cfg.i18n || {};
	var state = { rangeDays: 30 };

	function formatDate( date ) {
		var y = date.getFullYear();
		var m = String( date.getMonth() + 1 ).padStart( 2, '0' );
		var d = String( date.getDate() ).padStart( 2, '0' );
		return y + '-' + m + '-' + d;
	}

	function getRange( days ) {
		var end   = new Date();
		var start = new Date();
		start.setDate( start.getDate() - ( days - 1 ) );
		return { start: formatDate( start ), end: formatDate( end ) };
	}

	function apiGet( path, params ) {
		var url = cfg.restUrl + path + '?' + new URLSearchParams( params ).toString();
		return fetch( url, {
			headers: { 'X-WP-Nonce': cfg.nonce },
			credentials: 'same-origin',
		} ).then( function ( res ) {
			if ( ! res.ok ) {
				throw new Error( 'request_failed' );
			}
			return res.json();
		} );
	}

	function el( tag, className, html ) {
		var node = document.createElement( tag );
		if ( className ) {
			node.className = className;
		}
		if ( typeof html !== 'undefined' ) {
			node.innerHTML = html;
		}
		return node;
	}

	function escapeHtml( str ) {
		var div = document.createElement( 'div' );
		div.textContent = str == null ? '' : String( str );
		return div.innerHTML;
	}

	/* ---------- KPI ---------- */

	function renderKpis( summary ) {
		document.querySelectorAll( '[data-kpi]' ).forEach( function ( node ) {
			var key = node.getAttribute( 'data-kpi' );
			var value = summary[ key ];
			if ( key === 'bounce_rate' ) {
				node.textContent = value + ' %';
			} else if ( key === 'pages_per_visit' ) {
				node.textContent = value;
			} else {
				node.textContent = Number( value ).toLocaleString();
			}
		} );
	}

	/* ---------- Graphique en ligne (SVG natif, sans librairie) ---------- */

	function renderChart( timeseries ) {
		var container = document.getElementById( 'bs-chart' );
		container.innerHTML = '';

		if ( ! timeseries.length ) {
			container.appendChild( el( 'p', 'bs-empty', escapeHtml( i18n.noData || '' ) ) );
			return;
		}

		var width  = container.clientWidth || 800;
		var height = 260;
		var padding = { top: 16, right: 16, bottom: 28, left: 16 };

		var maxViews = Math.max.apply( null, timeseries.map( function ( d ) { return parseInt( d.pageviews, 10 ); } ).concat( [ 1 ] ) );

		var chartWidth  = width - padding.left - padding.right;
		var chartHeight = height - padding.top - padding.bottom;
		var stepX       = timeseries.length > 1 ? chartWidth / ( timeseries.length - 1 ) : 0;

		function coords( values ) {
			return values.map( function ( value, index ) {
				var x = padding.left + stepX * index;
				var y = padding.top + chartHeight - ( value / maxViews ) * chartHeight;
				return [ x, y ];
			} );
		}

		var pvValues = timeseries.map( function ( d ) { return parseInt( d.pageviews, 10 ); } );
		var vValues  = timeseries.map( function ( d ) { return parseInt( d.visitors, 10 ); } );

		var pvCoords = coords( pvValues );
		var vCoords  = coords( vValues );

		function pathFrom( coordsList ) {
			return coordsList
				.map( function ( point, index ) {
					return ( index === 0 ? 'M' : 'L' ) + point[ 0 ].toFixed( 1 ) + ',' + point[ 1 ].toFixed( 1 );
				} )
				.join( ' ' );
		}

		var areaPath = pathFrom( pvCoords ) +
			' L' + pvCoords[ pvCoords.length - 1 ][ 0 ].toFixed( 1 ) + ',' + ( padding.top + chartHeight ) +
			' L' + pvCoords[ 0 ][ 0 ].toFixed( 1 ) + ',' + ( padding.top + chartHeight ) + ' Z';

		var svgNS = 'http://www.w3.org/2000/svg';
		var svg = document.createElementNS( svgNS, 'svg' );
		svg.setAttribute( 'viewBox', '0 0 ' + width + ' ' + height );
		svg.setAttribute( 'class', 'bs-chart-svg' );
		svg.setAttribute( 'preserveAspectRatio', 'none' );

		var area = document.createElementNS( svgNS, 'path' );
		area.setAttribute( 'd', areaPath );
		area.setAttribute( 'class', 'bs-chart-area' );
		svg.appendChild( area );

		var linePv = document.createElementNS( svgNS, 'path' );
		linePv.setAttribute( 'd', pathFrom( pvCoords ) );
		linePv.setAttribute( 'class', 'bs-chart-line bs-chart-line-pv' );
		svg.appendChild( linePv );

		var lineV = document.createElementNS( svgNS, 'path' );
		lineV.setAttribute( 'd', pathFrom( vCoords ) );
		lineV.setAttribute( 'class', 'bs-chart-line bs-chart-line-v' );
		svg.appendChild( lineV );

		pvCoords.forEach( function ( point, index ) {
			var dot = document.createElementNS( svgNS, 'circle' );
			dot.setAttribute( 'cx', point[ 0 ] );
			dot.setAttribute( 'cy', point[ 1 ] );
			dot.setAttribute( 'r', 3 );
			dot.setAttribute( 'class', 'bs-chart-dot' );

			var title = document.createElementNS( svgNS, 'title' );
			title.textContent = timeseries[ index ].day + ' — ' + timeseries[ index ].pageviews + ' ' + ( i18n.pageviews || '' ).toLowerCase() + ', ' + timeseries[ index ].visitors + ' ' + ( i18n.visitors || '' ).toLowerCase();
			dot.appendChild( title );

			svg.appendChild( dot );
		} );

		container.appendChild( svg );

		var legend = el( 'div', 'bs-chart-legend' );
		legend.innerHTML =
			'<span class="bs-legend-item"><i class="bs-legend-dot bs-legend-pv"></i>' + escapeHtml( i18n.pageviews || '' ) + '</span>' +
			'<span class="bs-legend-item"><i class="bs-legend-dot bs-legend-v"></i>' + escapeHtml( i18n.visitors || '' ) + '</span>';
		container.appendChild( legend );
	}

	/* ---------- Listes à barres (pages, référents, appareils, ...) ---------- */

	function renderBarList( containerId, rows, labelKey, valueKey, labelFallback ) {
		var container = document.getElementById( containerId );
		container.innerHTML = '';

		if ( ! rows || ! rows.length ) {
			container.appendChild( el( 'p', 'bs-empty', escapeHtml( i18n.noData || '' ) ) );
			return;
		}

		var max = Math.max.apply( null, rows.map( function ( r ) { return parseInt( r[ valueKey ], 10 ); } ) );

		rows.forEach( function ( row ) {
			var value = parseInt( row[ valueKey ], 10 );
			var pct   = max > 0 ? Math.round( ( value / max ) * 100 ) : 0;
			var label = row[ labelKey ] && row[ labelKey ].length ? row[ labelKey ] : ( labelFallback || '—' );

			var item = el( 'div', 'bs-bar-row' );
			item.innerHTML =
				'<div class="bs-bar-track"><div class="bs-bar-fill" style="width:' + pct + '%"></div>' +
				'<span class="bs-bar-label" title="' + escapeHtml( label ) + '">' + escapeHtml( label ) + '</span></div>' +
				'<span class="bs-bar-value">' + value.toLocaleString() + '</span>';
			container.appendChild( item );
		} );
	}

	/* ---------- Chargement des données ---------- */

	function loadStats() {
		var range = getRange( state.rangeDays );

		document.getElementById( 'bs-export-link' ).href =
			cfg.exportUrl + '&start=' + range.start + '&end=' + range.end;

		apiGet( '/stats', range )
			.then( function ( data ) {
				renderKpis( data.summary );
				renderChart( data.timeseries );
				renderBarList( 'bs-top-pages', data.top_pages, 'url', 'pageviews' );
				renderBarList( 'bs-referrers', data.referrers, 'referrer_domain', 'visits', i18n.direct );
				renderBarList( 'bs-devices', data.devices, 'label', 'pageviews' );
				renderBarList( 'bs-browsers', data.browsers, 'label', 'pageviews' );
				renderBarList( 'bs-platforms', data.platforms, 'label', 'pageviews' );
				renderBarList( 'bs-countries', data.countries, 'label', 'pageviews' );
			} )
			.catch( function () {
				var chart = document.getElementById( 'bs-chart' );
				if ( chart ) {
					chart.innerHTML = '<p class="bs-empty">' + escapeHtml( i18n.noData || '' ) + '</p>';
				}
			} );
	}

	function loadRealtime() {
		apiGet( '/realtime', {} )
			.then( function ( data ) {
				var node = document.getElementById( 'bs-realtime-count' );
				if ( node ) {
					node.textContent = data.visitors;
				}
			} )
			.catch( function () {} );
	}

	/* ---------- Initialisation ---------- */

	document.addEventListener( 'DOMContentLoaded', function () {
		var buttons = document.querySelectorAll( '.bs-range-btn' );
		buttons.forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				buttons.forEach( function ( b ) { b.classList.remove( 'is-active' ); } );
				btn.classList.add( 'is-active' );
				state.rangeDays = parseInt( btn.getAttribute( 'data-range' ), 10 );
				loadStats();
			} );
		} );

		loadStats();
		loadRealtime();
		setInterval( loadRealtime, 20000 );
		window.addEventListener( 'resize', debounce( loadStats, 300 ) );
	} );

	function debounce( fn, wait ) {
		var timeout;
		return function () {
			clearTimeout( timeout );
			timeout = setTimeout( fn, wait );
		};
	}
} )();
