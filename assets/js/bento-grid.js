/**
 * wpCodesLab Bento Grid for Elementor — square tile calculator.
 *
 * A CSS Grid column's width is fluid (%), but a row's height set in px
 * can never automatically match that. To make a 1x1 tile a true square
 * on every screen size, we measure the grid's actual rendered column
 * width and set that as the inline `grid-auto-rows`, which — being an
 * inline style — safely overrides any theme/Elementor stylesheet rule
 * without fighting CSS specificity.
 */
( function () {
	'use strict';

	function getColumnCount( grid ) {
		var template = getComputedStyle( grid ).getPropertyValue( 'grid-template-columns' );
		if ( ! template ) {
			return 0;
		}
		return template.trim().split( /\s+/ ).filter( Boolean ).length;
	}

	function getGap( grid ) {
		var style = getComputedStyle( grid );
		var gap = style.getPropertyValue( 'column-gap' ) || style.getPropertyValue( 'gap' );
		var parsed = parseFloat( gap );
		return isNaN( parsed ) ? 0 : parsed;
	}

	function squareUpGrid( grid ) {
		var columns = getColumnCount( grid );
		if ( ! columns ) {
			return;
		}

		var gap = getGap( grid );
		var totalGap = gap * ( columns - 1 );
		var unit = ( grid.clientWidth - totalGap ) / columns;

		if ( unit > 0 ) {
			grid.style.gridAutoRows = unit + 'px';
		}
	}

	function squareUpAll() {
		var grids = document.querySelectorAll( '.wpcodeslab-bge-grid.wpcodeslab-bge-square' );
		for ( var i = 0; i < grids.length; i++ ) {
			squareUpGrid( grids[ i ] );
		}
	}

	var rafId = null;
	function scheduleSquareUp() {
		if ( rafId ) {
			cancelAnimationFrame( rafId );
		}
		rafId = requestAnimationFrame( squareUpAll );
	}

	// Initial passes — covers normal page load and late-loading webfonts
	// or images that might shift layout.
	if ( 'loading' !== document.readyState ) {
		squareUpAll();
	}
	document.addEventListener( 'DOMContentLoaded', squareUpAll );
	window.addEventListener( 'load', squareUpAll );
	window.addEventListener( 'resize', scheduleSquareUp );

	// Recalculate whenever an Elementor bento-grid widget (re)renders —
	// this covers both the front end and live edits in the Elementor editor.
	if ( window.elementorFrontend && elementorFrontend.hooks ) {
		elementorFrontend.hooks.addAction( 'frontend/element_ready/wpcodeslab_bge.default', function () {
			scheduleSquareUp();
			// A second delayed pass in case images inside the tile are still loading.
			setTimeout( squareUpAll, 150 );
		} );
	}

	// Recompute if a grid's own size changes for reasons other than the
	// window resizing (e.g. a parent container/column width changes).
	if ( 'ResizeObserver' in window ) {
		var observer = new ResizeObserver( scheduleSquareUp );
		document.addEventListener( 'DOMContentLoaded', function () {
			var grids = document.querySelectorAll( '.wpcodeslab-bge-grid.wpcodeslab-bge-square' );
			for ( var i = 0; i < grids.length; i++ ) {
				observer.observe( grids[ i ] );
			}
		} );
	}
} )();
