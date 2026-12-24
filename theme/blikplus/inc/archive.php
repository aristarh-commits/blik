<?php
/**
 * Внутренние страницы: хлебные крошки, фильтр проектов, постраничная
 * навигация, выборки для страниц разделов (связанные проекты, приборы,
 * география).
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------
 * Хлебные крошки
 * ---------------------------------------------------------------------- */

/**
 * Крошки для текущей страницы: «Главная / Раздел / Страница».
 * У последней крошки нет ссылки.
 *
 * @return array<int, array{title: string, url: string}>
 */
function blikplus_breadcrumbs(): array {
	$crumbs = array(
		array(
			'title' => __( 'Главная', 'blikplus' ),
			'url'   => home_url( '/' ),
		),
	);

	if ( is_singular() ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			if ( 'page' === $post->post_type ) {
				foreach ( array_reverse( get_post_ancestors( $post ) ) as $ancestor ) {
					$crumbs[] = array(
						'title' => get_the_title( $ancestor ),
						'url'   => (string) get_permalink( $ancestor ),
					);
				}
			} else {
				$type = get_post_type_object( $post->post_type );
				if ( $type && $type->has_archive ) {
					$crumbs[] = array(
						'title' => $type->labels->name,
						'url'   => (string) get_post_type_archive_link( $post->post_type ),
					);
				}
			}
			$crumbs[] = array(
				'title' => get_the_title( $post ),
				'url'   => '',
			);
		}
	} elseif ( is_post_type_archive() ) {
		$crumbs[] = array(
			'title' => post_type_archive_title( '', false ),
			'url'   => '',
		);
	} elseif ( is_404() ) {
		$crumbs[] = array(
			'title' => __( 'Страница не найдена', 'blikplus' ),
			'url'   => '',
		);
	}

	return $crumbs;
}

/**
 * Лид раздела-архива. Те же тексты, что у блоков главной: правятся
 * в «Компания → Главная страница».
 */
function blikplus_archive_lead( string $post_type ): string {
	$keys = array(
		'blik_service' => 'services_lead',
		'blik_project' => 'projects_lead',
		'blik_news'    => 'news_lead',
	);
	return isset( $keys[ $post_type ] ) ? (string) blikplus_home( $keys[ $post_type ] ) : '';
}

/**
 * Постраничная навигация списка: «← 1 2 3 →».
 */
function blikplus_pagination(): void {
	the_posts_pagination(
		array(
			'mid_size'           => 1,
			'prev_text'          => blikplus_icon( 'arrow-left' ) . '<span class="screen-reader-text">' . esc_html__( 'Предыдущая страница', 'blikplus' ) . '</span>',
			'next_text'          => blikplus_icon( 'arrow-right' ) . '<span class="screen-reader-text">' . esc_html__( 'Следующая страница', 'blikplus' ) . '</span>',
			'before_page_number' => '<span class="screen-reader-text">' . esc_html__( 'Страница', 'blikplus' ) . ' </span>',
			'screen_reader_text' => __( 'Страницы списка', 'blikplus' ),
			'aria_label'         => __( 'Страницы списка', 'blikplus' ),
			'class'              => 'pagination',
		)
	);
}

/* -------------------------------------------------------------------------
 * Фильтр проектов: /projects/?industry=solar&voltage=110
 * Обычные ссылки, без JavaScript: фильтр работает в любом браузере,
 * его можно отправить ссылкой, и поисковик видит каждую выборку.
 * ---------------------------------------------------------------------- */

/**
 * Параметры фильтра → подпись.
 *
 * @return array<string, string>
 */
function blikplus_project_filter_keys(): array {
	return array(
		'industry' => __( 'Отрасль', 'blikplus' ),
		'voltage'  => __( 'Напряжение', 'blikplus' ),
		'region'   => __( 'Регион', 'blikplus' ),
		'service'  => __( 'Вид работ', 'blikplus' ),
	);
}

add_filter(
	'query_vars',
	static fn( array $vars ): array => array_merge( $vars, array_keys( blikplus_project_filter_keys() ) )
);

/**
 * Выбранные значения фильтра. Неизвестный класс напряжения отбрасывается.
 *
 * @return array<string, string>
 */
function blikplus_project_filters(): array {
	$filters = array();
	foreach ( array_keys( blikplus_project_filter_keys() ) as $key ) {
		$value = get_query_var( $key );
		if ( ! is_string( $value ) || '' === $value ) {
			continue;
		}
		if ( 'voltage' === $key ) {
			if ( array_key_exists( $value, blikplus_voltage_classes() ) ) {
				$filters[ $key ] = $value;
			}
			continue;
		}
		$filters[ $key ] = sanitize_title( $value );
	}
	return $filters;
}

add_action(
	'pre_get_posts',
	static function ( WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( $query->is_post_type_archive( 'blik_news' ) ) {
			$query->set( 'posts_per_page', 12 );
			return;
		}
		if ( $query->is_post_type_archive( 'blik_service' ) ) {
			$query->set( 'posts_per_page', -1 );
			$query->set( 'orderby', array( 'menu_order' => 'ASC', 'title' => 'ASC' ) );
			return;
		}
		if ( ! $query->is_post_type_archive( 'blik_project' ) ) {
			return;
		}

		$query->set( 'posts_per_page', 24 );
		$filters = blikplus_project_filters();

		foreach ( blikplus_project_filter_query( $filters ) as $key => $value ) {
			$query->set( $key, $value );
		}
	}
);

/*
 * У проектов и новостей с одинаковой датой порядок в базе не определён: карточки
 * менялись местами от загрузки к загрузке. При равной дате — в порядке добавления.
 */
add_action(
	'pre_get_posts',
	static function ( WP_Query $query ): void {
		$type = $query->get( 'post_type' );
		if ( is_admin() || ! in_array( $type, array( 'blik_project', 'blik_news' ), true ) ) {
			return;
		}
		if ( in_array( $query->get( 'orderby' ), array( '', 'date' ), true ) ) {
			$query->set( 'orderby', array( 'date' => $query->get( 'order' ) ? $query->get( 'order' ) : 'DESC', 'ID' => 'ASC' ) );
		}
	},
	20
);

/*
 * В разделе «Проекты» объекты с фотографиями стоят первыми: им достаются крупные
 * карточки. Внутри каждой группы порядок прежний — новые выше.
 */
add_filter(
	'the_posts',
	static function ( array $posts, WP_Query $query ): array {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( 'blik_project' ) ) {
			return $posts;
		}
		$rank = array();
		foreach ( $posts as $post ) {
			$rank[ $post->ID ] = has_post_thumbnail( $post ) || blikplus_meta( 'gallery', $post ) ? 0 : 1;
		}
		usort( $posts, static fn( WP_Post $a, WP_Post $b ): int => $rank[ $a->ID ] <=> $rank[ $b->ID ] );
		return $posts;
	},
	10,
	2
);

/**
 * Условия фильтра проектов для WP_Query: tax_query и meta_query.
 *
 * @param array<string, string> $filters Из blikplus_project_filters().
 * @return array<string, array>
 */
function blikplus_project_filter_query( array $filters ): array {
	$query = array();
	foreach ( array( 'industry' => 'blik_industry', 'region' => 'blik_region' ) as $key => $taxonomy ) {
		if ( isset( $filters[ $key ] ) ) {
			$query['tax_query'][] = array( // phpcs:ignore WordPress.DB.SlowDBQuery -- проектов десятки.
				'taxonomy' => $taxonomy,
				'field'    => 'slug',
				'terms'    => $filters[ $key ],
			);
		}
	}
	if ( isset( $filters['voltage'] ) ) {
		$query['meta_query'][] = array( // phpcs:ignore WordPress.DB.SlowDBQuery -- проектов десятки.
			'key'   => BLIKPLUS_META_PREFIX . 'voltage',
			'value' => $filters['voltage'],
		);
	}
	if ( isset( $filters['service'] ) ) {
		$service               = get_page_by_path( $filters['service'], OBJECT, 'blik_service' );
		$query['meta_query'][] = array( // phpcs:ignore WordPress.DB.SlowDBQuery -- проектов десятки.
			'key'   => BLIKPLUS_META_PREFIX . 'services',
			'value' => $service ? $service->ID : -1,
		);
	}
	return $query;
}

/**
 * Регионы, где есть проекты под такой фильтр: их зажигает карта в шапке «Проектов».
 *
 * @param array<string, string> $filters Из blikplus_project_filters().
 * @return string[] Названия регионов.
 */
function blikplus_filtered_regions( array $filters ): array {
	$ids = get_posts(
		array(
			'post_type'      => 'blik_project',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		) + blikplus_project_filter_query( $filters )
	);
	if ( ! $ids ) {
		return array();
	}
	$names = wp_get_object_terms( $ids, 'blik_region', array( 'fields' => 'names' ) );
	return is_array( $names ) ? array_values( array_unique( $names ) ) : array();
}

/**
 * Регионы одного условия фильтра (вместе с уже выбранными) — ключами для карты.
 */
function blikplus_filter_region_keys( string $key, string $value = '' ): string {
	$filters = blikplus_project_filters();
	unset( $filters[ $key ] );
	if ( '' !== $value ) {
		$filters[ $key ] = $value;
	}
	return implode( ' ', array_map( 'blikplus_geo_key', blikplus_filtered_regions( $filters ) ) );
}

/**
 * Ссылка на список проектов с изменённым фильтром. Пустое значение снимает фильтр.
 * Номер страницы сбрасывается, якорь возвращает к фильтру.
 */
function blikplus_project_filter_url( string $key, string $value = '' ): string {
	$args = blikplus_project_filters();
	if ( '' === $value ) {
		unset( $args[ $key ] );
	} else {
		$args[ $key ] = $value;
	}
	return add_query_arg( $args, (string) get_post_type_archive_link( 'blik_project' ) ) . '#filter';
}

/**
 * Варианты фильтра: отрасли и классы напряжения, по которым есть проекты.
 *
 * @return array{industry: array<string, string>, voltage: array<string, string>}
 */
function blikplus_project_filter_options(): array {
	$industries = array();
	$terms      = get_terms(
		array(
			'taxonomy'   => 'blik_industry',
			'hide_empty' => true,
			'orderby'    => 'count',
			'order'      => 'DESC',
		)
	);
	foreach ( is_array( $terms ) ? $terms : array() as $term ) {
		$industries[ $term->slug ] = $term->name;
	}

	$used = array();
	$ids  = get_posts(
		array(
			'post_type'      => 'blik_project',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
	foreach ( $ids as $id ) {
		$used[ (string) blikplus_meta( 'voltage', $id ) ] = true;
	}
	$voltages = array();
	foreach ( blikplus_voltage_classes() as $key => $label ) {
		if ( isset( $used[ (string) $key ] ) ) {
			$voltages[ (string) $key ] = $label;
		}
	}

	return array(
		'industry' => $industries,
		'voltage'  => $voltages,
	);
}

/**
 * Подпись выбранного значения фильтра: «solar» → «Солнечная энергетика».
 */
function blikplus_project_filter_label( string $key, string $value ): string {
	switch ( $key ) {
		case 'voltage':
			return blikplus_voltage_classes()[ $value ] ?? $value;
		case 'service':
			$service = get_page_by_path( $value, OBJECT, 'blik_service' );
			return $service ? get_the_title( $service ) : $value;
		default:
			$term = get_term_by( 'slug', $value, 'industry' === $key ? 'blik_industry' : 'blik_region' );
			return $term ? $term->name : $value;
	}
}

/* -------------------------------------------------------------------------
 * Выборки для страниц разделов
 * ---------------------------------------------------------------------- */

/**
 * Проекты, где выполнялся этот вид работ.
 *
 * @return WP_Post[]
 */
function blikplus_service_projects( int $service_id, int $limit = 6 ): array {
	return get_posts(
		array(
			'post_type'      => 'blik_project',
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
			'no_found_rows'  => true,
			'meta_key'       => BLIKPLUS_META_PREFIX . 'services', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $service_id, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
}

/**
 * Похожие проекты: той же отрасли, а если их мало — последние.
 *
 * @return WP_Post[]
 */
function blikplus_related_projects( WP_Post $post, int $limit = 3 ): array {
	$terms   = wp_get_post_terms( $post->ID, 'blik_industry', array( 'fields' => 'ids' ) );
	$related = array();
	if ( is_array( $terms ) && $terms ) {
		$related = get_posts(
			array(
				'post_type'      => 'blik_project',
				'post_status'    => 'publish',
				'posts_per_page' => $limit,
				'no_found_rows'  => true,
				'post__not_in'   => array( $post->ID ),
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'taxonomy' => 'blik_industry',
						'terms'    => $terms,
					),
				),
			)
		);
	}

	if ( count( $related ) < $limit ) {
		$related = array_merge(
			$related,
			get_posts(
				array(
					'post_type'      => 'blik_project',
					'post_status'    => 'publish',
					'posts_per_page' => $limit - count( $related ),
					'no_found_rows'  => true,
					'post__not_in'   => array_merge( array( $post->ID ), wp_list_pluck( $related, 'ID' ) ),
				)
			)
		);
	}

	return $related;
}

/**
 * Фото проекта: главное фото, затем галерея, без повторов.
 *
 * @return int[]
 */
function blikplus_project_photos( WP_Post $post ): array {
	$ids = array_merge( array( (int) get_post_thumbnail_id( $post ) ), (array) blikplus_meta( 'gallery', $post ) );
	return array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
}

/**
 * Строки таблицы «Параметры объекта». Генподрядчик и заказчик — только
 * если в проекте отмечено «Названия компаний можно показывать на сайте».
 *
 * @return array<int, array{0: string, 1: string}>
 */
function blikplus_project_spec( WP_Post $post ): array {
	$rows = array();
	$add  = static function ( string $label, string $value ) use ( &$rows ): void {
		if ( '' !== trim( $value ) ) {
			$rows[] = array( $label, $value );
		}
	};

	$add( 'Отрасль', implode( ', ', blikplus_term_names( $post, 'blik_industry' ) ) );
	$class = blikplus_voltage_classes()[ (string) blikplus_meta( 'voltage', $post ) ] ?? '';
	$add( 'Класс напряжения', $class );
	$label = (string) blikplus_meta( 'voltage_label', $post );
	if ( $label !== $class ) {
		$add( 'Напряжение', $label );
	}
	$power = (string) blikplus_meta( 'power', $post );
	$add( 'Мощность', $power ? str_replace( '.', ',', $power ) . ' МВт' : '' );
	$add( 'Год ввода', (string) blikplus_meta( 'year', $post ) );
	$add( 'Регион', implode( ', ', blikplus_term_names( $post, 'blik_region' ) ) );
	$add( 'Населённый пункт', (string) blikplus_meta( 'place', $post ) );
	if ( blikplus_meta( 'names_public', $post ) ) {
		$add( 'Генподрядчик', (string) blikplus_meta( 'contractor', $post ) );
		$add( 'Заказчик', (string) blikplus_meta( 'customer', $post ) );
	}

	return $rows;
}

/**
 * Ссылка на точку проекта в Яндекс Картах (только ссылка: сами карты
 * на сайт не встраиваем — без чужих скриптов и cookie).
 */
function blikplus_map_url( string $coords ): string {
	if ( ! preg_match( '/^(-?[\d.]+),\s*(-?[\d.]+)$/', $coords, $m ) ) {
		return '';
	}
	return 'https://yandex.ru/maps/?pt=' . rawurlencode( $m[2] . ',' . $m[1] ) . '&z=12&l=map';
}

/**
 * Приборы ЭТЛ для сайта: с действующей поверкой или без даты.
 * Прибор с истёкшей поверкой на сайт не выводится (в админке он подсвечен красным).
 *
 * @return WP_Post[]
 */
function blikplus_devices(): array {
	$devices = get_posts(
		array(
			'post_type'      => 'blik_device',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'no_found_rows'  => true,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
		)
	);
	return array_values(
		array_filter(
			$devices,
			static fn( WP_Post $device ): bool => 'expired' !== blikplus_expiry_status( (string) blikplus_meta( 'verified_until', $device ) )
		)
	);
}

/**
 * Документы по категориям для страницы «Документы и допуски». Пустые
 * категории пропускаются; документы без категории — в конце.
 *
 * @return array<int, array{slug: string, title: string, description: string, documents: WP_Post[]}>
 */
function blikplus_document_groups(): array {
	$groups = array();
	$seen   = array();
	$terms  = get_terms(
		array(
			'taxonomy'   => 'blik_doc_type',
			'hide_empty' => true,
			'orderby'    => 'term_id',
		)
	);

	foreach ( is_array( $terms ) ? $terms : array() as $term ) {
		$documents = blikplus_documents( array( 'category' => $term->slug ) );
		$documents = array_filter( $documents, static fn( WP_Post $doc ): bool => ! isset( $seen[ $doc->ID ] ) );
		if ( ! $documents ) {
			continue;
		}
		foreach ( $documents as $doc ) {
			$seen[ $doc->ID ] = true;
		}
		$groups[] = array(
			'slug'        => $term->slug,
			'title'       => $term->name,
			'description' => $term->description,
			'documents'   => array_values( $documents ),
		);
	}

	$rest = array_filter( blikplus_documents(), static fn( WP_Post $doc ): bool => ! isset( $seen[ $doc->ID ] ) );
	if ( $rest ) {
		$groups[] = array(
			'slug'        => '',
			'title'       => __( 'Другие документы', 'blikplus' ),
			'description' => '',
			'documents'   => array_values( $rest ),
		);
	}

	return $groups;
}

/**
 * Центры регионов для схемы «География работы»: название региона → [широта, долгота]
 * областного центра. Регион, которого здесь нет, попадёт в список без точки на схеме.
 *
 * @return array<string, array{0: float, 1: float, 2: string}>
 */
function blikplus_region_centers(): array {
	return array(
		'Волгоградская область'          => array( 48.708, 44.513, 'Волгоград' ),
		'Астраханская область'           => array( 46.347, 48.034, 'Астрахань' ),
		'Республика Калмыкия'            => array( 46.308, 44.256, 'Элиста' ),
		'Саратовская область'            => array( 51.533, 46.034, 'Саратов' ),
		'Ставропольский край'            => array( 45.044, 41.969, 'Ставрополь' ),
		'Ростовская область'             => array( 47.222, 39.720, 'Ростов-на-Дону' ),
		'Краснодарский край'             => array( 45.035, 38.975, 'Краснодар' ),
		'Воронежская область'            => array( 51.661, 39.200, 'Воронеж' ),
		'Самарская область'              => array( 53.195, 50.100, 'Самара' ),
		'Оренбургская область'           => array( 51.768, 55.097, 'Оренбург' ),
		'Пензенская область'             => array( 53.195, 45.018, 'Пенза' ),
		'Республика Дагестан'            => array( 42.983, 47.504, 'Махачкала' ),
		'Чеченская Республика'           => array( 43.318, 45.694, 'Грозный' ),
		'Республика Северная Осетия — Алания' => array( 43.020, 44.682, 'Владикавказ' ),
		'Кабардино-Балкарская Республика' => array( 43.485, 43.607, 'Нальчик' ),
		'Республика Крым'                => array( 44.952, 34.102, 'Симферополь' ),
		'Белгородская область'           => array( 50.595, 36.587, 'Белгород' ),
		'Тамбовская область'             => array( 52.721, 41.452, 'Тамбов' ),
		'Липецкая область'               => array( 52.603, 39.571, 'Липецк' ),
		'Ульяновская область'            => array( 54.314, 48.403, 'Ульяновск' ),
	);
}

/**
 * Регионы работы: число проектов, ссылка на отфильтрованный список,
 * координаты центра (если известны). Больше проектов — выше.
 *
 * @return array<int, array{name: string, count: int, url: string, point: array|null}>
 */
function blikplus_geography(): array {
	$terms = get_terms(
		array(
			'taxonomy'   => 'blik_region',
			'hide_empty' => true,
			'orderby'    => 'count',
			'order'      => 'DESC',
		)
	);
	if ( ! is_array( $terms ) ) {
		return array();
	}

	$centers = blikplus_region_centers();
	$regions = array();
	foreach ( $terms as $term ) {
		$regions[] = array(
			'name'  => $term->name,
			'count' => (int) $term->count,
			'url'   => add_query_arg( 'region', $term->slug, (string) get_post_type_archive_link( 'blik_project' ) ) . '#filter',
			'point' => $centers[ $term->name ] ?? null,
		);
	}
	return $regions;
}

/**
 * Волга от Самары до дельты — по городам на берегу: [ широта, долгота ].
 *
 * @return array<int, array{0: float, 1: float}>
 */
function blikplus_volga(): array {
	return array(
		array( 53.20, 50.10 ), array( 53.16, 48.47 ), array( 52.49, 48.10 ), array( 52.05, 47.38 ),
		array( 51.53, 46.03 ), array( 50.08, 45.40 ), array( 49.06, 44.83 ), array( 48.71, 44.51 ),
		array( 48.47, 44.77 ), array( 48.06, 46.11 ), array( 47.25, 47.07 ), array( 46.35, 48.03 ),
		array( 45.80, 48.55 ),
	);
}

/**
 * Короткий ключ региона: связывает пункт списка «География» с его точкой
 * на схеме (подсветка при наведении, main.js, раздел 11).
 *
 * @param string $name Название региона.
 */
function blikplus_geo_key( string $name ): string {
	return substr( md5( $name ), 0, 8 );
}
