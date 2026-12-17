/**
 * wpCodesLab Bento Grid for Elementor — Editor Panel helpers.
 *
 * Dynamically caps each tile's "Column Span" select options (desktop, tablet,
 * and mobile) to the corresponding "Columns" setting for that device.
 */
( function () {
	'use strict';

	var MIN_COLUMNS = 1;
	var MAX_COLUMNS = 14;
	var activeCleanup = null;

	var DEVICE_CONFIG = [
		{ setting: 'col_span',        colKeys: [ 'columns' ],                                   fallback: 4 },
		{ setting: 'col_span_tablet', colKeys: [ 'columns_tablet', 'columns' ],                 fallback: 2 },
		{ setting: 'col_span_mobile', colKeys: [ 'columns_mobile', 'columns_tablet', 'columns' ], fallback: 1 },
	];

	function getMaxColumnsForKeys( settingsModel, colKeys, fallback ) {
		for ( var i = 0; i < colKeys.length; i++ ) {
			var cols = settingsModel.get( colKeys[ i ] );
			if ( cols && cols.size !== '' && cols.size !== undefined && cols.size !== null ) {
				var parsed = parseInt( cols.size, 10 );
				if ( ! isNaN( parsed ) ) {
					return Math.max( MIN_COLUMNS, Math.min( MAX_COLUMNS, parsed ) );
				}
			}
		}
		return fallback;
	}

	function syncSelectElement( select, maxCols ) {
		var rawVal = select.value;
		var currentVal = parseInt( rawVal, 10 ) || 1;
		var clampedVal = Math.min( currentVal, maxCols );

		var needsRebuild = select.options.length !== maxCols;
		if ( ! needsRebuild ) {
			for ( var i = 0; i < maxCols; i++ ) {
				if ( parseInt( select.options[ i ].value, 10 ) !== i + 1 ) {
					needsRebuild = true;
					break;
				}
			}
		}

		if ( needsRebuild ) {
			select.innerHTML = '';
			for ( var n = 1; n <= maxCols; n++ ) {
				var option = document.createElement( 'option' );
				option.value = String( n );
				option.textContent = String( n );
				select.appendChild( option );
			}
		}

		select.value = String( clampedVal );

		if ( rawVal !== '' && clampedVal !== currentVal ) {
			select.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}
	}

	function clampTileModels( settingsModel, settingKey, maxCols ) {
		var tiles = settingsModel.get( 'tiles' );
		if ( ! tiles || ! tiles.each ) {
			return;
		}
		tiles.each( function ( tileModel ) {
			var raw = tileModel.get( settingKey );
			if ( ! raw ) {
				return;
			}
			var span = parseInt( raw, 10 );
			if ( ! isNaN( span ) && span > maxCols ) {
				tileModel.set( settingKey, String( maxCols ) );
			}
		} );
	}

	function initPanelSync( panel, model ) {
		if ( activeCleanup ) {
			activeCleanup();
			activeCleanup = null;
		}

		var settingsModel = model.get( 'settings' );
		if ( ! settingsModel || ! panel || ! panel.el ) {
			return;
		}

		var syncAll = function () {
			for ( var d = 0; d < DEVICE_CONFIG.length; d++ ) {
				var cfg = DEVICE_CONFIG[ d ];
				var maxCols = getMaxColumnsForKeys( settingsModel, cfg.colKeys, cfg.fallback );
				var selects = panel.el.querySelectorAll( 'select[data-setting="' + cfg.setting + '"]' );
				for ( var i = 0; i < selects.length; i++ ) {
					syncSelectElement( selects[ i ], maxCols );
				}
			}
		};

		var onColumnsChange = function () {
			for ( var d = 0; d < DEVICE_CONFIG.length; d++ ) {
				var cfg = DEVICE_CONFIG[ d ];
				var maxCols = getMaxColumnsForKeys( settingsModel, cfg.colKeys, cfg.fallback );
				clampTileModels( settingsModel, cfg.setting, maxCols );
			}
			syncAll();
		};

		settingsModel.on( 'change:columns change:columns_tablet change:columns_mobile', onColumnsChange );

		var observer = new MutationObserver( function () {
			syncAll();
		} );
		observer.observe( panel.el, { childList: true, subtree: true } );

		syncAll();

		activeCleanup = function () {
			settingsModel.off( 'change:columns change:columns_tablet change:columns_mobile', onColumnsChange );
			observer.disconnect();
		};
	}

	function registerHook() {
		if ( window.elementor && elementor.hooks ) {
			elementor.hooks.addAction( 'panel/open_editor/widget/wpcodeslab_bge', initPanelSync );
		}
	}

	if ( window.elementor && elementor.hooks ) {
		registerHook();
	} else {
		window.addEventListener( 'elementor:init', registerHook );
	}
} )();
