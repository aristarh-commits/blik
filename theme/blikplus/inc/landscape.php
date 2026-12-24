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
 * @param string $view Вид: all или крупный план из VIEWS в energy.js.
 */
function blikplus_landscape_attributes( string $view = 'all' ): string {
	// Чёткие картинки крупных планов: на первом экране — для всех меток, на странице — своя.
	$near = array();
	foreach ( 'all' === $view ? array( 'wind', 'solar', 'lines', 'yard', 'design', 'transformers' ) : array( $view ) as $name ) {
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
 * Виды работ — для меток первого экрана: в шапках их страниц стоят чертежи (inc/holo.php).
 */
function blikplus_landscape_view_for( string $slug ): string {
	$views = array(
		'design'                  => 'design',
		'electrical-installation' => 'transformers',
		'power-lines'             => 'lines',
		'testing'                 => 'testing',
		'substations'             => 'yard',
		'solar'                   => 'solar',
		'wind'                    => 'wind',
	);
	return $views[ $slug ] ?? '';
}

/**
 * Метки на знаке первого экрана: слева — отрасли, справа — все виды работ сверху
 * вниз, от проекта до готовой подстанции. Чего на сайте нет, то не показываем.
 * Порядок — сверху вниз, а на одной высоте слева направо: в нём объекты листают
 * стрелками вблизи. Из всех таких порядков у этого самый короткий путь камеры.
 *
 * reach — длина выноски вбок, rise — её подъём над меткой; оба в долях стороны знака.
 *
 * @return array<int, array{view: string, x: float, y: float, side: string, reach: float, rise: float, label: string, note: string, url: string, link: string}>
 */
function blikplus_landscape_pins(): array {
	$pins  = array();
	$place = static fn( float $x, float $y ): array => array(
		// Доли квадрата знака: его центр (320, 305), сторона 566.
		'x' => round( ( $x - 37 ) / 5.66, 2 ),
		'y' => round( ( $y - 22 ) / 5.66, 2 ),
	);

	// Метка, затем край ленты, за которым начинается подпись, и подъём подписи.
	$spots    = array(
		'design'                  => array( 420, 97, 441, 0 ),
		'electrical-installation' => array( 436, 268, 448, 28 ),
		'power-lines'             => array( 451, 350, 487, 0 ),
		'testing'                 => array( 403, 438, 450, 0 ),
		'substations'             => array( 301, 513, 379, 0 ),
	);
	$services = array_column( blikplus_services(), null, 'post_name' );
	foreach ( $spots as $slug => list( $x, $y, $edge, $rise ) ) {
		$service = $services[ $slug ] ?? null;
		if ( ! $service ) {
			continue;
		}
		$pins[] = array(
			'view'  => blikplus_landscape_view_for( $slug ),
			'side'  => $rise ? 'rise' : 'right',
			'reach' => round( ( $edge - $x ) / 566, 4 ),
			'rise'  => round( $rise / 566, 4 ),
			'label' => get_the_title( $service ),
			'note'  => __( 'Вид работ', 'blikplus' ),
			'url'   => (string) get_permalink( $service ),
			'link'  => __( 'Подробнее', 'blikplus' ),
		) + $place( $x, $y );
	}

	$industries = array();
	foreach ( blikplus_industries() as $industry ) {
		$industries[ $industry['term']->slug ] = $industry;
	}
	$spots = array(
		'solar' => array( 236, 376, 'left' ),
		'wind'  => array( 262, 150, 'left' ),
	);
	foreach ( $spots as $slug => list( $x, $y, $side ) ) {
		if ( empty( $industries[ $slug ] ) ) {
			continue;
		}
		$count  = count( $industries[ $slug ]['projects'] );
		$pins[] = array(
			'view'  => blikplus_landscape_view_for( $slug ),
			'side'  => $side,
			'reach' => 0.0,
			'rise'  => 0.0,
			'label' => $industries[ $slug ]['term']->name,
			'note'  => $count . ' ' . blikplus_plural( $count, 'объект', 'объекта', 'объектов' ),
			'url'   => $industries[ $slug ]['url'],
			'link'  => __( 'Проекты', 'blikplus' ),
		) + $place( $x, $y );
	}

	$order = array_flip( array( 'wind', 'design', 'transformers', 'solar', 'lines', 'testing', 'yard' ) );
	usort( $pins, static fn( array $a, array $b ): int => $order[ $a['view'] ] <=> $order[ $b['view'] ] );
	return $pins;
}
