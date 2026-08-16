( function ( $ ) {
	'use strict';

	function metaBox() {
		return $( '.wtm-meta-box' );
	}

	$( document ).on( 'change', 'input[name="wtm-scope"]', function () {
		var $list = $( this ).closest( '.wtm-add-form' ).find( '.wtm-item-list' );
		$list.toggle( $( this ).val() === 'partial' );
	} );

	$( document ).on( 'click', '.wtm-add-entry', function () {
		var $box    = $( this ).closest( '.wtm-meta-box' );
		var $form   = $( this ).closest( '.wtm-add-form' );
		var orderId = $box.data( 'order-id' );
		var carrier = $form.find( '.wtm-carrier' ).val();
		var number  = $form.find( '.wtm-tracking-number' ).val();

		if ( ! carrier || ! number ) {
			$form.find( '.wtm-form-message' ).text( WTM_Admin.i18n.selectCarrier ).addClass( 'wtm-error' );
			return;
		}

		var itemIds = [];
		if ( $form.find( 'input[name="wtm-scope"]:checked' ).val() === 'partial' ) {
			$form.find( '.wtm-item-id:checked' ).each( function () {
				itemIds.push( $( this ).val() );
			} );
		}

		var $btn = $( this );
		$btn.prop( 'disabled', true );
		$form.find( '.wtm-spinner' ).addClass( 'is-active' );
		$form.find( '.wtm-form-message' ).text( '' ).removeClass( 'wtm-error' );

		$.post( WTM_Admin.ajaxUrl, {
			action: 'wtm_add_tracking',
			nonce: WTM_Admin.nonce,
			order_id: orderId,
			carrier: carrier,
			tracking_number: number,
			item_ids: itemIds,
			notify: $form.find( '#wtm-notify' ).is( ':checked' ) ? 1 : 0
		} ).done( function ( response ) {
			if ( response.success ) {
				$box.find( '.wtm-entries-list' ).html( response.data.html );
				$form.find( '.wtm-carrier' ).val( '' );
				$form.find( '.wtm-tracking-number' ).val( '' );
				$form.find( '.wtm-item-id' ).prop( 'checked', false );
			} else {
				$form.find( '.wtm-form-message' ).text( response.data.message ).addClass( 'wtm-error' );
			}
		} ).always( function () {
			$btn.prop( 'disabled', false );
			$form.find( '.wtm-spinner' ).removeClass( 'is-active' );
		} );
	} );

	$( document ).on( 'click', '.wtm-delete-entry', function () {
		if ( ! window.confirm( WTM_Admin.i18n.confirmDelete ) ) {
			return;
		}
		var $box     = $( this ).closest( '.wtm-meta-box' );
		var orderId  = $box.data( 'order-id' );
		var entryId  = $( this ).data( 'entry-id' );

		$.post( WTM_Admin.ajaxUrl, {
			action: 'wtm_delete_tracking',
			nonce: WTM_Admin.nonce,
			order_id: orderId,
			entry_id: entryId
		} ).done( function ( response ) {
			if ( response.success ) {
				$box.find( '.wtm-entries-list' ).html( response.data.html );
			}
		} );
	} );

	$( document ).on( 'click', '.wtm-resend-email', function () {
		var $btn     = $( this );
		var $box     = $btn.closest( '.wtm-meta-box' );
		var orderId  = $box.data( 'order-id' );
		var entryId  = $btn.data( 'entry-id' );
		var original = $btn.text();

		$btn.prop( 'disabled', true );

		$.post( WTM_Admin.ajaxUrl, {
			action: 'wtm_resend_email',
			nonce: WTM_Admin.nonce,
			order_id: orderId,
			entry_id: entryId
		} ).done( function ( response ) {
			$btn.text( response.success ? '✓' : original );
			setTimeout( function () {
				$btn.text( original ).prop( 'disabled', false );
			}, 1500 );
		} );
	} );
	$( document ).on( 'click', '.wtm-quickadd-toggle', function ( e ) {
		e.preventDefault();
		$( this ).siblings( '.wtm-quickadd-box' ).toggleClass( 'is-open' );
	} );

	$( document ).on( 'click', '.wtm-qa-save', function () {
		var $btn     = $( this );
		var $box     = $btn.closest( '.wtm-quickadd-box' );
		var $col     = $btn.closest( '.wtm-orders-col' );
		var orderId  = $col.data( 'order-id' );
		var carrier  = $box.find( '.wtm-qa-carrier' ).val();
		var number   = $box.find( '.wtm-qa-number' ).val();
		var notify   = $box.find( '.wtm-qa-notify' ).is( ':checked' ) ? 1 : 0;

		if ( ! carrier || ! number ) {
			$box.find( '.wtm-form-message' ).text( WTM_Admin.i18n.selectCarrier ).addClass( 'wtm-error' );
			return;
		}

		$btn.prop( 'disabled', true );
		$box.find( '.wtm-spinner' ).addClass( 'is-active' );

		$.post( WTM_Admin.ajaxUrl, {
			action: 'wtm_quickadd_tracking',
			nonce: WTM_Admin.nonce,
			order_id: orderId,
			carrier: carrier,
			tracking_number: number,
			notify: notify
		} ).done( function ( response ) {
			if ( response.success ) {
				var $newCol = $( response.data.html );
				$newCol.find( '.wtm-quickadd-box' ).addClass( 'is-open' );
				$col.replaceWith( $newCol );
			} else {
				$box.find( '.wtm-form-message' ).text( response.data.message ).addClass( 'wtm-error' );
				$btn.prop( 'disabled', false );
				$box.find( '.wtm-spinner' ).removeClass( 'is-active' );
			}
		} );
	} );
}( jQuery ) );
