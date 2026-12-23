/**
 * Поля в админке: выбор файла и фото из медиатеки, галерея с перетаскиванием,
 * таблицы строк (добавить, удалить, поменять порядок).
 * Разметку выводит inc/fields.php.
 */
( function ( $ ) {
	'use strict';

	let counter = 0;

	/* Один файл ------------------------------------------------------- */

	$( document ).on( 'click', '[data-blik-media-pick]', function ( event ) {
		event.preventDefault();
		const $field = $( this ).closest( '[data-blik-media]' );
		const library = $field.data( 'library' );
		const frame = wp.media( {
			title: $field.data( 'title' ),
			button: { text: $field.data( 'button' ) },
			library: library ? { type: library } : {},
			multiple: false,
		} );

		frame.on( 'select', function () {
			const file = frame.state().get( 'selection' ).first().toJSON();
			$field.find( 'input[type=hidden]' ).val( file.id );

			const $preview = $field.find( '[data-blik-media-preview]' ).empty();
			if ( file.type === 'image' ) {
				const size = file.sizes && ( file.sizes.thumbnail || file.sizes.full );
				$( '<img class="blik-media__thumb" alt="">' ).attr( 'src', size ? size.url : file.url ).appendTo( $preview );
			} else {
				const $link = $( '<a class="blik-media__file" target="_blank" rel="noopener"></a>' ).attr( 'href', file.url );
				$( '<span class="dashicons dashicons-media-document" aria-hidden="true"></span>' ).appendTo( $link );
				$link.append( document.createTextNode( file.filename ) );
				$preview.append( $link, ' ', $( '<span class="description"></span>' ).text( file.filesizeHumanReadable || '' ) );
			}
			$field.find( '[data-blik-media-clear]' ).prop( 'hidden', false );
		} );

		frame.open();
	} );

	$( document ).on( 'click', '[data-blik-media-clear]', function ( event ) {
		event.preventDefault();
		const $field = $( this ).closest( '[data-blik-media]' );
		$field.find( 'input[type=hidden]' ).val( '' );
		$field.find( '[data-blik-media-preview]' ).empty();
		$( this ).prop( 'hidden', true );
		$field.find( '[data-blik-media-pick]' ).trigger( 'focus' );
	} );

	/* Галерея --------------------------------------------------------- */

	function syncGallery( $gallery ) {
		const ids = $gallery.find( '[data-blik-gallery-list] > li' ).map( function () {
			return $( this ).data( 'id' );
		} ).get();
		$gallery.find( 'input[type=hidden]' ).val( ids.join( ',' ) );
	}

	$( document ).on( 'click', '[data-blik-gallery-add]', function ( event ) {
		event.preventDefault();
		const $gallery = $( this ).closest( '[data-blik-gallery]' );
		const $list = $gallery.find( '[data-blik-gallery-list]' );
		const frame = wp.media( {
			title: $gallery.data( 'title' ),
			button: { text: $gallery.data( 'button' ) },
			library: { type: 'image' },
			multiple: 'add',
		} );

		frame.on( 'select', function () {
			frame.state().get( 'selection' ).each( function ( attachment ) {
				const image = attachment.toJSON();
				if ( $list.find( '[data-id="' + image.id + '"]' ).length ) {
					return;
				}
				const size = image.sizes && ( image.sizes.thumbnail || image.sizes.full );
				const $item = $( '<li class="blik-gallery__item"></li>' ).attr( 'data-id', image.id );
				$( '<img alt="">' ).attr( 'src', size ? size.url : image.url ).appendTo( $item );
				$( '<button type="button" class="blik-gallery__remove" data-blik-gallery-remove>×</button>' )
					.attr( 'aria-label', 'Убрать фото из галереи' )
					.appendTo( $item );
				$list.append( $item );
			} );
			syncGallery( $gallery );
		} );

		frame.open();
	} );

	$( document ).on( 'click', '[data-blik-gallery-remove]', function ( event ) {
		event.preventDefault();
		const $gallery = $( this ).closest( '[data-blik-gallery]' );
		$( this ).closest( 'li' ).remove();
		syncGallery( $gallery );
		$gallery.find( '[data-blik-gallery-add]' ).trigger( 'focus' );
	} );

	/* Таблицы строк --------------------------------------------------- */

	$( document ).on( 'click', '[data-blik-rows-add]', function ( event ) {
		event.preventDefault();
		const $rows = $( this ).closest( '[data-blik-rows]' );
		const template = $rows.find( '[data-blik-rows-template]' ).get( 0 );
		const index = 'n' + Date.now() + ( counter++ );
		const html = template.innerHTML.replace( /__i__/g, index );
		const $row = $( html ).appendTo( $rows.find( '[data-blik-rows-body]' ) );
		$row.find( 'input, textarea' ).first().trigger( 'focus' );
	} );

	$( document ).on( 'click', '[data-blik-rows-remove]', function ( event ) {
		event.preventDefault();
		const $rows = $( this ).closest( '[data-blik-rows]' );
		$( this ).closest( 'tr' ).remove();
		$rows.find( '[data-blik-rows-add]' ).trigger( 'focus' );
	} );

	/* Перетаскивание -------------------------------------------------- */

	$( function () {
		$( '[data-blik-gallery-list]' ).sortable( {
			items: '> li',
			tolerance: 'pointer',
			update() {
				syncGallery( $( this ).closest( '[data-blik-gallery]' ) );
			},
		} );

		$( '[data-blik-rows-body]' ).sortable( {
			items: '> tr',
			handle: '.blik-rows__handle',
			axis: 'y',
			helper( event, $row ) {
				// Ширина ячеек не схлопывается, пока строку тащат.
				$row.children().each( function () {
					$( this ).width( $( this ).width() );
				} );
				return $row;
			},
		} );
	} );
}( jQuery ) );
