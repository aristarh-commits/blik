<?php
/**
 * «Энергетический ландшафт» — живой знак (assets/landscape/README.md).
 * Разметка для сцены: атрибуты, по которым её запускает assets/js/energy.js,
 * и неподвижные кадры на случай, когда сцена не идёт.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Адрес файла из assets/landscape с версией по времени изменения.
 */
function blikplus_landscape_url( string $file ): string {
	$path = 'assets/landscape/' . $file;
	return add_query_arg( 'ver', blikplus_asset_version( $path ), BLIKPLUS_URI . '/' . $path );
}

/**
 * Атрибуты блока, в котором energy.js запускает сцену.
 *
 * @param string $view Вид: all, wind, solar, lines, yard, transformers.
 */
function blikplus_landscape_attributes( string $view = 'all' ): string {
	// Чёткие картинки крупных планов: на первом экране — для всех меток, на странице — своя.
	$near = array();
	foreach ( 'all' === $view ? array( 'wind', 'solar', 'lines', 'yard' ) : array( $view ) as $name ) {
		if ( is_readable( BLIKPLUS_DIR . '/assets/landscape/near-' . $name . '.webp' ) ) {
			$near[ $name ] = array(
				blikplus_landscape_url( 'near-' . $name . '.webp' ),
				blikplus_landscape_url( 'near-' . $name . '-small.webp' ),
			);
		}
	}
	return sprintf(
		'data-landscape="%s" data-world="%s" data-world-small="%s" data-near="%s" data-view="%s"',
		esc_url( blikplus_landscape_url( 'blik-landscape.js' ) ),
		esc_url( blikplus_landscape_url( 'world.webp' ) ),
		esc_url( blikplus_landscape_url( 'world-small.webp' ) ),
		esc_attr( (string) wp_json_encode( $near, JSON_UNESCAPED_SLASHES ) ),
		esc_attr( $view )
	);
}

/**
 * Крупный план знака: неподвижный кадр, поверх него на больших экранах — живая
 * сцена. Оформление, для скринридеров скрыто.
 */
function blikplus_landscape_view( string $view, string $css_class = '' ): string {
	$file = 'view-' . $view . '.webp';
	if ( ! is_readable( BLIKPLUS_DIR . '/assets/landscape/' . $file ) ) {
		return '';
	}
	return sprintf(
		'<div class="%s" %s aria-hidden="true"><img class="landscape__still" src="%s" width="1100" height="1100" alt="" decoding="async"></div>',
		esc_attr( trim( 'landscape ' . $css_class ) ),
		blikplus_landscape_attributes( $view ),
		esc_url( blikplus_landscape_url( $file ) )
	);
}

/**
 * Крупный план для вида работ (по адресу записи) или отрасли; '' — подходящего нет.
 */
function blikplus_landscape_view_for( string $slug ): string {
	$views = array(
		'substations'             => 'yard',
		'power-lines'             => 'lines',
		'electrical-installation' => 'transformers',
		'solar'                   => 'solar',
		'wind'                    => 'wind',
	);
	return $views[ $slug ] ?? '';
}

/**
 * Метки на знаке первого экрана: объект на знаке → отрасль или вид работ
 * с сайта. Чего на сайте нет, то не показываем.
 *
 * @return array<int, array{view: string, x: float, y: float, side: string, label: string, note: string, url: string, link: string}>
 */
function blikplus_landscape_pins(): array {
	$pins  = array();
	$place = static fn( float $x, float $y ): array => array(
		// Доли квадрата знака: его центр (320, 305), сторона 566.
		'x' => round( ( $x - 37 ) / 5.66, 2 ),
		'y' => round( ( $y - 22 ) / 5.66, 2 ),
	);

	$industries = array();
	foreach ( blikplus_industries() as $industry ) {
		$industries[ $industry['term']->slug ] = $industry;
	}
	$spots = array(
		'wind'  => array( 262, 150, 'left' ),
		'solar' => array( 236, 376, 'left' ),
	);
	foreach ( $spots as $slug => list( $x, $y, $side ) ) {
		if ( empty( $industries[ $slug ] ) ) {
			continue;
		}
		$count  = count( $industries[ $slug ]['projects'] );
		$pins[] = array(
			'view'  => blikplus_landscape_view_for( $slug ),
			'side'  => $side,
			'label' => $industries[ $slug ]['term']->name,
			'note'  => $count . ' ' . blikplus_plural( $count, 'объект', 'объекта', 'объектов' ),
			'url'   => $industries[ $slug ]['url'],
			'link'  => __( 'Смотреть проекты', 'blikplus' ),
		) + $place( $x, $y );
	}

	$spots = array(
		'power-lines' => array( 358, 430, 'left' ),
		'substations' => array( 268, 500, 'left' ),
	);
	foreach ( blikplus_services() as $service ) {
		if ( empty( $spots[ $service->post_name ] ) ) {
			continue;
		}
		list( $x, $y, $side ) = $spots[ $service->post_name ];
		$pins[]               = array(
			'view'  => blikplus_landscape_view_for( $service->post_name ),
			'side'  => $side,
			'label' => get_the_title( $service ),
			'note'  => __( 'Вид работ', 'blikplus' ),
			'url'   => (string) get_permalink( $service ),
			'link'  => __( 'Подробнее', 'blikplus' ),
		) + $place( $x, $y );
	}
	return $pins;
}
