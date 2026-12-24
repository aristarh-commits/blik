<?php
/**
 * Чертежи под напряжением: объёмные рисунки из светящихся линий там, где на странице
 * нет живого знака. Рисует их assets/js/holo.js, линии моделей лежат в assets/holo/*.js.
 * Скрипты подключаются только на страницах, где чертёж есть. Без JavaScript, WebGL
 * и при настройке «уменьшить движение» виден неподвижный кадр assets/holo/*.webp,
 * а у карты проектов — рисунок blikplus_holo_map_still().
 * Откуда модели и как устроен их формат — assets/holo/README.md.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Чертежи сайта: ключ → поведение (MODES в holo.js), модели и неподвижный кадр.
 *
 * @return array<string, array{mode: string, models: string[], still: string}>
 */
function blikplus_holos(): array {
	return array(
		'works'                   => array(
			'mode'   => 'works',
			'models' => array( 'substation' ),
			'still'  => 'substation',
		),
		// Страницы видов работ — в одном стиле: лист с размерами поднимается в объём.
		'design'                  => array(
			'mode'   => 'plan',
			'models' => array( 'plan' ),
			'still'  => 'plan',
		),
		'substations'             => array(
			'mode'   => 'plan',
			'models' => array( 'substation' ),
			'still'  => 'plan-substation',
		),
		'power-lines'             => array(
			'mode'   => 'plan',
			'models' => array( 'pylon' ),
			'still'  => 'plan-pylon',
		),
		'electrical-installation' => array(
			'mode'   => 'plan',
			'models' => array( 'cabinet' ),
			'still'  => 'plan-cabinet',
		),
		'testing'                 => array(
			'mode'   => 'probe',
			'models' => array( 'gap' ),
			'still'  => 'plan-gap',
		),
		'laboratory'              => array(
			'mode'   => 'gap',
			'models' => array( 'gap' ),
			'still'  => 'gap',
		),
		'process'                 => array(
			'mode'   => 'stand',
			'models' => array( 'substation' ),
			'still'  => 'substation',
		),
		'build'                   => array(
			'mode'   => 'build',
			'models' => array( 'build' ),
			'still'  => 'build',
		),
		'company'                 => array(
			'mode'   => 'line',
			'models' => array( 'line' ),
			'still'  => 'line',
		),
		'equipment'               => array(
			'mode'   => 'parts',
			'models' => array( 'transformer' ),
			'still'  => 'transformer',
		),
		'contacts'                => array(
			'mode'   => 'wire',
			'models' => array( 'pylon' ),
			'still'  => 'pylon',
		),
		// Листы рисует сам holo.js: модели нет.
		'documents'               => array(
			'mode'   => 'papers',
			'models' => array(),
			'still'  => 'papers',
		),
		'map'                     => array(
			'mode'   => 'map',
			'models' => array(),
			'still'  => '',
		),
		'broken-line'             => array(
			'mode'   => 'broken',
			'models' => array( 'broken' ),
			'still'  => 'broken',
		),
		'substation'              => array(
			'mode'   => 'stand',
			'models' => array( 'substation' ),
			'still'  => 'substation',
		),
		'railway'                 => array(
			'mode'   => 'scene',
			'models' => array( 'railway' ),
			'still'  => 'railway',
		),
		'airfield'                => array(
			'mode'   => 'scene',
			'models' => array( 'airfield' ),
			'still'  => 'airfield',
		),
	);
}

/**
 * Разметка чертежа. Оформление: для скринридеров скрыто, всё важное стоит рядом текстом.
 *
 * @param string               $name      Ключ из blikplus_holos().
 * @param string               $css_class Дополнительные классы блока.
 * @param array<string, mixed> $data      Данные для скрипта: имя → значение, массив уходит как JSON.
 *                                        models — свой набор моделей.
 */
function blikplus_holo( string $name, string $css_class = '', array $data = array() ): string {
	$holo = blikplus_holos()[ $name ] ?? null;
	if ( ! $holo ) {
		return '';
	}

	$models = $data['models'] ?? $holo['models'];
	unset( $data['models'] );
	$handles = array( 'blikplus-energy' );
	foreach ( array_unique( $models ) as $model ) {
		$handles[] = blikplus_holo_script( $model, 'assets/holo/' . $model . '.js' );
	}
	blikplus_holo_script( '', 'assets/js/holo.js', $handles );

	$attributes = '';
	foreach ( $data as $key => $value ) {
		$attributes .= sprintf( ' data-%s="%s"', esc_attr( $key ), esc_attr( is_array( $value ) ? (string) wp_json_encode( $value, JSON_UNESCAPED_UNICODE ) : (string) $value ) );
	}

	// Кадр (~100 КБ) качают только те, кому он нужен: при «уменьшить движение» его берёт
	// <picture>, без JavaScript — <noscript>, без WebGL адрес из data-still подставит holo.js.
	$still = 'assets/holo/' . $holo['still'] . '.webp';
	$image = '';
	if ( $holo['still'] && is_readable( BLIKPLUS_DIR . '/' . $still ) ) {
		$url         = esc_url( add_query_arg( 'ver', blikplus_asset_version( $still ), BLIKPLUS_URI . '/' . $still ) );
		$image       = sprintf(
			'<picture><source media="(prefers-reduced-motion: reduce)" srcset="%1$s"><img class="holo__still" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" width="1200" height="960" alt="" decoding="async"></picture><noscript><img class="holo__still" src="%1$s" width="1200" height="960" alt="" decoding="async"></noscript>',
			$url
		);
		$attributes .= ' data-still="' . $url . '"';
	} elseif ( ! empty( $data['map'] ) ) {
		$image = blikplus_holo_map_still( $data['map'] );
	}

	return sprintf(
		'<div class="%s" data-holo="%s" data-models="%s"%s aria-hidden="true">%s</div>',
		esc_attr( trim( 'holo ' . $css_class ) ),
		esc_attr( $holo['mode'] ),
		esc_attr( implode( ' ', $models ) ),
		$attributes,
		$image
	);
}

/**
 * Неподвижная карта для шапки «Проектов»: её точки зависят от базы, поэтому рисует её
 * сервер, а не файл .webp. Та же картина, что в holo.js (режим map): Волга, кольца
 * и столбы над регионами; горят те, что подходят под фильтр.
 *
 * @param array{regions: array<int, array<string, mixed>>, river: array<int, array{0: float, 1: float}>} $map Данные blikplus_holo_map().
 */
function blikplus_holo_map_still( array $map ): string {
	$lats   = array_map( static fn( array $region ): float => (float) $region['at'][0], $map['regions'] );
	$lons   = array_map( static fn( array $region ): float => (float) $region['at'][1], $map['regions'] );
	$middle = ( max( $lats ) + min( $lats ) ) / 2;
	$center = ( max( $lons ) + min( $lons ) ) / 2;
	$shrink = cos( deg2rad( $middle ) );
	$scale  = 400 / max( ( max( $lons ) - min( $lons ) + 1.6 ) * $shrink, max( $lats ) - min( $lats ) );
	$put    = static fn( array $at ): array => array(
		round( 300 + ( $at[1] - $center ) * $shrink * $scale, 1 ),
		round( 300 + ( $middle - $at[0] ) * $scale * 0.72, 1 ),
	);

	$river = array();
	foreach ( $map['river'] as $at ) {
		if ( $at[0] < max( $lats ) + 0.9 && $at[0] > min( $lats ) - 0.9 ) {
			$river[] = implode( ' ', $put( $at ) );
		}
	}

	// Дальние регионы (севернее) — раньше: ближние столбы стоят поверх них.
	usort( $map['regions'], static fn( array $a, array $b ): int => $b['at'][0] <=> $a['at'][0] );
	$towers = '';
	$frame  = array( INF, INF, -INF, -INF ); // рамка рисунка: столбы вместе с подписями
	foreach ( $map['regions'] as $region ) {
		list( $x, $y ) = $put( $region['at'] );
		$tall          = round( 34 + 26 * sqrt( (float) $region['count'] ) );
		$half          = 4 + 4.6 * mb_strlen( $region['name'] );
		$frame         = array( min( $frame[0], $x - $half ), min( $frame[1], $y - $tall - 32 ), max( $frame[2], $x + $half ), max( $frame[3], $y + 16 ) );
		$towers       .= sprintf(
			'<g class="holo__region%1$s" transform="translate(%2$s %3$s)"><ellipse rx="25" ry="11"/><ellipse rx="14" ry="6"/><path d="M-5 0V-%4$s M5 0V-%4$s M0 2V-%4$s"/><ellipse cy="-%4$s" rx="5" ry="2.2"/><circle cy="-%4$s" r="3"/><text y="-%5$s">%6$s</text></g>',
			$region['on'] ? '' : ' is-off',
			$x,
			$y,
			$tall,
			$tall + 14,
			esc_html( $region['name'] )
		);
	}

	return sprintf(
		'<svg class="holo__still holo__map" viewBox="%s" preserveAspectRatio="xMidYMid meet" focusable="false">%s%s</svg>',
		implode( ' ', array_map( 'round', array( $frame[0], $frame[1], $frame[2] - $frame[0], $frame[3] - $frame[1] ) ) ),
		$river ? '<path class="holo__river" d="M' . implode( 'L', $river ) . '"/>' : '',
		$towers
	);
}

/**
 * Подключает скрипт чертежей в подвале страницы. holo.js ждёт все модели страницы,
 * поэтому новые модели добавляются к его зависимостям.
 *
 * @param string   $model   Имя модели; '' — сам holo.js.
 * @param string   $path    Файл в папке темы.
 * @param string[] $handles Что должно загрузиться раньше.
 */
function blikplus_holo_script( string $model, string $path, array $handles = array() ): string {
	$handle  = $model ? 'blikplus-holo-' . $model : 'blikplus-holo';
	$scripts = wp_scripts();
	if ( isset( $scripts->registered[ $handle ] ) ) {
		$scripts->registered[ $handle ]->deps = array_values( array_unique( array_merge( $scripts->registered[ $handle ]->deps, $handles ) ) );
	} else {
		wp_register_script(
			$handle,
			BLIKPLUS_URI . '/' . $path,
			$handles,
			blikplus_asset_version( $path ),
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
	}
	wp_enqueue_script( $handle );
	return $handle;
}

/**
 * Кнопка паузы: показывается, когда чертёж ожил (WCAG 2.2.2). Ставится рядом с чертежом.
 */
function blikplus_holo_pause(): string {
	return sprintf(
		'<button class="hero__pause holo__pause" type="button" data-holo-pause aria-pressed="false" hidden><span class="screen-reader-text">%s</span></button>',
		esc_html__( 'Остановить анимацию', 'blikplus' )
	);
}

/**
 * Модели для раздела «Виды работ» — по одной на карточку, в том же порядке.
 *
 * @param WP_Post[] $services Виды работ.
 * @return string[]
 */
function blikplus_holo_works( array $services ): array {
	$models = array(
		'substations'             => 'substation',
		'power-lines'             => 'pylon',
		'electrical-installation' => 'cabinet',
		'design'                  => 'plan',
		'testing'                 => 'gap',
	);
	return array_map( static fn( WP_Post $service ): string => $models[ $service->post_name ] ?? 'transformer', $services );
}

/**
 * Чертёж в шапке: вид работ — по адресу записи (у нового вида — как у проектирования),
 * обычная страница — по адресу страницы.
 */
function blikplus_holo_for( WP_Post $post ): string {
	if ( 'blik_service' === $post->post_type ) {
		$own = array( 'substations', 'power-lines', 'electrical-installation', 'design', 'testing' );
		return in_array( $post->post_name, $own, true ) ? $post->post_name : 'design';
	}
	return 'equipment' === $post->post_name ? 'equipment' : '';
}

/**
 * Листы для шапки «Документы и допуски»: по одному на раздел страницы, под листом —
 * название раздела. Вид бланка — по ярлыку категории, у новой категории — письмо.
 *
 * @param array<int, array<string, mixed>> $groups Разделы из blikplus_document_groups().
 * @return array<int, array{kind: string, title: string}>
 */
function blikplus_holo_papers( array $groups ): array {
	$kinds = array(
		'permits'  => 'permit',
		'lab'      => 'permit',
		'awards'   => 'award',
		'partners' => 'factory',
	);
	return array_map(
		static fn( array $group ): array => array(
			'kind'  => $kinds[ $group['slug'] ] ?? 'letter',
			'title' => $group['title'],
		),
		$groups
	);
}

/**
 * Чертёж вместо фото на странице проекта — по отрасли.
 */
function blikplus_holo_for_industry( string $slug ): string {
	$holos = array(
		'railway' => 'railway',
		'defense' => 'airfield',
	);
	return $holos[ $slug ] ?? 'substation';
}

/**
 * Годы для ряда опор в шапке «О компании»: даты из истории компании по порядку
 * и «Сегодня» на последней опоре.
 *
 * @return string[]
 */
function blikplus_holo_years(): array {
	$years = array();
	foreach ( (array) blikplus_company( 'history' ) as $row ) {
		$year = trim( (string) ( $row['year'] ?? '' ) );
		if ( preg_match( '/^\d{4}$/', $year ) ) {
			$years[] = $year;
		}
	}
	$years = array_values( array_unique( $years ) );
	sort( $years );
	return $years ? array_merge( array_slice( $years, 0, 7 ), array( __( 'Сегодня', 'blikplus' ) ) ) : array();
}

/**
 * Данные карты в шапке «Проекты»: регионы с объектами; горят те, где есть проекты,
 * подходящие под выбранный фильтр.
 *
 * @return array{regions: array<int, array<string, mixed>>, river: array<int, array{0: float, 1: float}>}|array{}
 */
function blikplus_holo_map(): array {
	$lit     = blikplus_project_filters() ? blikplus_filtered_regions( blikplus_project_filters() ) : null;
	$regions = array();
	foreach ( blikplus_geography() as $region ) {
		if ( empty( $region['point'] ) ) {
			continue;
		}
		$regions[] = array(
			'key'   => blikplus_geo_key( $region['name'] ),
			'name'  => str_replace( array( 'Республика ', ' край', ' область' ), array( '', ' кр.', ' обл.' ), $region['name'] ),
			'at'    => array( $region['point'][0], $region['point'][1] ),
			'count' => $region['count'],
			'on'    => null === $lit || in_array( $region['name'], $lit, true ),
		);
	}
	return count( $regions ) > 1 ? array(
		'regions' => $regions,
		'river'   => blikplus_volga(),
	) : array();
}
