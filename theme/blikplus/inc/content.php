<?php
/**
 * Выборки контента для шаблонов: документы с учётом срока, допуски в подвале.
 */

defined( 'ABSPATH' ) || exit;

/** За сколько дней до окончания срока предупреждать в админке. */
const BLIKPLUS_SOON_DAYS = 60;

/**
 * Русское склонение после числа: 1 документ, 2 документа, 5 документов.
 */
function blikplus_plural( int $n, string $one, string $few, string $many ): string {
	$mod10  = $n % 10;
	$mod100 = $n % 100;
	if ( 1 === $mod10 && 11 !== $mod100 ) {
		return $one;
	}
	if ( $mod10 >= 2 && $mod10 <= 4 && ( $mod100 < 12 || $mod100 > 14 ) ) {
		return $few;
	}
	return $many;
}

/**
 * Статус срока по дате «действует до».
 *
 * Документ действует включительно по указанную дату и истекает со следующего дня.
 * Сегодняшняя дата — по часовому поясу сайта (Европа/Волгоград).
 *
 * @param string $date Дата Y-m-d; пусто — бессрочно.
 * @return string none | valid | soon | expired
 */
function blikplus_expiry_status( string $date ): string {
	if ( '' === $date ) {
		return 'none';
	}
	if ( $date < wp_date( 'Y-m-d' ) ) {
		return 'expired';
	}
	$soon = wp_date( 'Y-m-d', time() + BLIKPLUS_SOON_DAYS * DAY_IN_SECONDS );
	return $date <= $soon ? 'soon' : 'valid';
}

/**
 * Дата Y-m-d → «18.08.2026».
 */
function blikplus_format_date( string $ymd ): string {
	$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $ymd, wp_timezone() );
	return $date ? $date->format( 'd.m.Y' ) : $ymd;
}

/**
 * Опубликованные документы, срок которых не истёк.
 *
 * @param array $args {
 *     @type string $category Ярлык категории (blik_doc_type). Необязательно.
 *     @type int[]  $ids      Только эти документы, в этом порядке. Необязательно.
 *     @type bool   $badge    Только отмеченные «Показывать в подвале».
 * }
 * @return WP_Post[]
 */
function blikplus_documents( array $args = array() ): array {
	$args = wp_parse_args(
		$args,
		array(
			'category' => '',
			'ids'      => null,
			'badge'    => false,
		)
	);

	$meta_query = array(
		'relation' => 'AND',
		array(
			'relation' => 'OR',
			array(
				'key'     => BLIKPLUS_META_PREFIX . 'valid_until',
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => BLIKPLUS_META_PREFIX . 'valid_until',
				'value'   => wp_date( 'Y-m-d' ),
				'compare' => '>=',
				'type'    => 'DATE',
			),
		),
	);
	if ( $args['badge'] ) {
		$meta_query[] = array(
			'key'   => BLIKPLUS_META_PREFIX . 'badge',
			'value' => '1',
		);
	}

	$query = array(
		'post_type'      => 'blik_document',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'no_found_rows'  => true,
		'meta_query'     => $meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery -- документов десятки.
		'orderby'        => array(
			'menu_order' => 'ASC',
			'title'      => 'ASC',
		),
	);

	if ( $args['category'] ) {
		$query['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'taxonomy' => 'blik_doc_type',
				'field'    => 'slug',
				'terms'    => $args['category'],
			),
		);
	}
	if ( null !== $args['ids'] ) {
		if ( ! $args['ids'] ) {
			return array();
		}
		$query['post__in'] = array_map( 'absint', $args['ids'] );
		$query['orderby']  = 'post__in';
	}

	return get_posts( $query );
}

/**
 * Данные документа для карточки template-parts/cards/document.php.
 */
function blikplus_document_card( WP_Post $post ): array {
	$file = (int) blikplus_meta( 'file', $post );
	$meta = '';
	if ( $file ) {
		$path = get_attached_file( $file );
		$ext  = strtoupper( (string) pathinfo( (string) $path, PATHINFO_EXTENSION ) );
		$size = $path && file_exists( $path ) ? blikplus_file_size( (int) filesize( $path ) ) : '';
		$meta = trim( $ext . ( $size ? ', ' . $size : '' ), ', ' );
	}

	return array(
		'title'       => get_the_title( $post ),
		'number'      => blikplus_meta( 'number', $post ),
		'issued'      => blikplus_meta( 'issued', $post ),
		'valid_until' => blikplus_meta( 'valid_until', $post ) ?: null,
		'issuer'      => blikplus_meta( 'issuer', $post ),
		'file_url'    => $file ? (string) wp_get_attachment_url( $file ) : '',
		'file_meta'   => $meta,
	);
}

/**
 * Допуски в подвале: документы с галочкой «Показывать в подвале», срок которых
 * не истёк. Если таких нет — номер СРО из «Настроек компании».
 *
 * @return array<int, array{label: string, number: string}>
 */
function blikplus_footer_badges(): array {
	$badges = array();
	foreach ( blikplus_documents( array( 'badge' => true ) ) as $document ) {
		$label    = (string) blikplus_meta( 'badge_label', $document );
		$badges[] = array(
			'label'  => $label ? $label : get_the_title( $document ),
			'number' => (string) blikplus_meta( 'number', $document ),
		);
	}

	if ( ! $badges && blikplus_company( 'sro' ) ) {
		$badges[] = array(
			'label'  => 'Член СРО «Строители Волгоградского региона»',
			'number' => (string) blikplus_company( 'sro' ),
		);
	}

	return $badges;
}

/**
 * Виды работ по полю «Порядок».
 *
 * @return WP_Post[]
 */
function blikplus_services(): array {
	return get_posts(
		array(
			'post_type'      => 'blik_service',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'no_found_rows'  => true,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
		)
	);
}

/**
 * Названия терминов записи.
 *
 * @return string[]
 */
function blikplus_term_names( WP_Post $post, string $taxonomy ): array {
	$terms = get_the_terms( $post, $taxonomy );
	return is_array( $terms ) ? wp_list_pluck( $terms, 'name' ) : array();
}

/**
 * «Астраханская область» → «Астраханская обл.» для коротких подписей.
 */
function blikplus_short_region( string $name ): string {
	return (string) preg_replace( '/\sобласть$/u', ' обл.', $name );
}

/**
 * Line-art проекта: рисунок отрасли (СЭС, ВЭС, железная дорога), иначе
 * первого вида работ, иначе подстанция. Так в ленте проектов заглушки
 * различаются, а не повторяют одну подстанцию.
 */
function blikplus_project_art( WP_Post $post ): string {
	$by_industry = (array) apply_filters(
		'blikplus_industry_art',
		array(
			'solar'   => 'art-solar',
			'wind'    => 'art-wind',
			'railway' => 'art-rail',
		)
	);
	$industries  = get_the_terms( $post, 'blik_industry' );
	foreach ( is_array( $industries ) ? $industries : array() as $term ) {
		if ( ! empty( $by_industry[ $term->slug ] ) ) {
			return (string) $by_industry[ $term->slug ];
		}
	}

	foreach ( (array) blikplus_meta( 'services', $post ) as $service_id ) {
		$art = (string) blikplus_meta( 'art', $service_id );
		if ( $art ) {
			return $art;
		}
	}
	return 'art-substation';
}

/**
 * Напряжение проекта для подписи: «110/10 кВ» или класс «110 кВ».
 */
function blikplus_project_voltage( WP_Post $post ): string {
	$label = (string) blikplus_meta( 'voltage_label', $post );
	if ( $label ) {
		return $label;
	}
	return blikplus_voltage_classes()[ (string) blikplus_meta( 'voltage', $post ) ] ?? '';
}

/**
 * Данные проекта для карточки template-parts/cards/project.php.
 * Генподрядчик и заказчик сюда не попадают: их показ — решение руководства (этап 4).
 */
function blikplus_project_card( WP_Post $post ): array {
	$tags  = array_slice( blikplus_term_names( $post, 'blik_industry' ), 0, 1 );
	$class = blikplus_voltage_classes()[ (string) blikplus_meta( 'voltage', $post ) ] ?? '';
	if ( $class ) {
		$tags[] = $class;
	}

	$meta    = array();
	$voltage = blikplus_project_voltage( $post );
	if ( $voltage && $voltage !== $class ) {
		$meta[] = $voltage;
	}
	$power = (string) blikplus_meta( 'power', $post );
	if ( $power ) {
		$meta[] = str_replace( '.', ',', $power ) . ' МВт';
	}
	$year = (string) blikplus_meta( 'year', $post );
	if ( $year ) {
		$meta[] = $year;
	}
	$place   = (string) blikplus_meta( 'place', $post );
	$regions = blikplus_term_names( $post, 'blik_region' );
	if ( $place ) {
		$meta[] = $place;
	} elseif ( $regions ) {
		$meta[] = blikplus_short_region( $regions[0] );
	}

	$image = (int) get_post_thumbnail_id( $post );
	if ( ! $image ) {
		$gallery = (array) blikplus_meta( 'gallery', $post );
		$image   = (int) ( $gallery[0] ?? 0 );
	}

	return array(
		'url'      => (string) get_permalink( $post ),
		'title'    => get_the_title( $post ),
		'image_id' => $image ? $image : null,
		'art'      => blikplus_project_art( $post ),
		'voltage'  => blikplus_project_voltage( $post ),
		'tags'     => $tags,
		'meta'     => $meta,
	);
}

/**
 * Проекты для главной: сначала отмеченные «Показывать на главной» (новые годы
 * первыми), затем последние добавленные — всего не больше $limit.
 *
 * @return WP_Post[]
 */
function blikplus_home_projects( int $limit = 4 ): array {
	$featured = get_posts(
		array(
			'post_type'      => 'blik_project',
			'post_status'    => 'publish',
			'posts_per_page' => 20,
			'no_found_rows'  => true,
			'meta_key'       => BLIKPLUS_META_PREFIX . 'featured', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	usort(
		$featured,
		static fn( WP_Post $a, WP_Post $b ): int => (int) blikplus_meta( 'year', $b ) <=> (int) blikplus_meta( 'year', $a )
	);
	$projects = array_slice( $featured, 0, $limit );

	if ( count( $projects ) < $limit ) {
		$projects = array_merge(
			$projects,
			get_posts(
				array(
					'post_type'      => 'blik_project',
					'post_status'    => 'publish',
					'posts_per_page' => $limit - count( $projects ),
					'no_found_rows'  => true,
					'post__not_in'   => wp_list_pluck( $projects, 'ID' ),
				)
			)
		);
	}

	return $projects;
}

/**
 * Отрасли с проектами — для блока «Отрасли»: больше проектов — выше.
 *
 * @return array<int, array{term: WP_Term, projects: WP_Post[], voltages: string[], url: string}>
 */
function blikplus_industries(): array {
	$terms = get_terms(
		array(
			'taxonomy'   => 'blik_industry',
			'hide_empty' => true,
			'orderby'    => 'count',
			'order'      => 'DESC',
		)
	);
	if ( ! is_array( $terms ) ) {
		return array();
	}

	$archive = (string) get_post_type_archive_link( 'blik_project' );
	$result  = array();
	foreach ( $terms as $term ) {
		$projects = get_posts(
			array(
				'post_type'      => 'blik_project',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'no_found_rows'  => true,
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'taxonomy' => 'blik_industry',
						'terms'    => $term->term_id,
					),
				),
			)
		);
		if ( ! $projects ) {
			continue;
		}

		$classes  = array_keys( blikplus_voltage_classes() );
		$voltages = array();
		foreach ( $projects as $project ) {
			$class    = (string) blikplus_meta( 'voltage', $project );
			$position = '' === $class ? false : array_search( $class, array_map( 'strval', $classes ), true );
			if ( false !== $position ) {
				$voltages[ $position ] = blikplus_voltage_classes()[ $class ];
			}
		}
		ksort( $voltages );

		$result[] = array(
			'term'     => $term,
			'projects' => $projects,
			'voltages' => array_values( $voltages ),
			'url'      => add_query_arg( 'industry', $term->slug, $archive ),
		);
	}

	return $result;
}

/**
 * Последние новости.
 *
 * @return WP_Post[]
 */
function blikplus_latest_news( int $limit = 4 ): array {
	return get_posts(
		array(
			'post_type'      => 'blik_news',
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
			'no_found_rows'  => true,
		)
	);
}

/**
 * Неразрывный пробел между числом и единицей («110 кВ», «60 МВт») и после «№»:
 * такие пары не разъезжаются по разным строкам. Работает для заголовков,
 * текстов, лидов и подписей к фото, а в шаблонах — для заголовков разделов,
 * таблиц параметров и этапов.
 *
 * @param mixed $text Текст.
 * @return mixed
 */
function blikplus_nbsp( $text ) {
	if ( ! is_string( $text ) ) {
		return $text; // Фильтры иногда отдают не строку — не трогаем.
	}
	$text = (string) preg_replace( '/(\d) (?=(?:кВ|кВА|кВт|МВт|МВА|км|ч)(?![\p{L}\d]))/u', "$1\u{00A0}", $text );
	return str_replace( '№ ', "№\u{00A0}", $text );
}

foreach ( array( 'the_title', 'the_content', 'get_the_excerpt', 'wp_get_attachment_caption' ) as $blikplus_filter ) {
	add_filter( $blikplus_filter, 'blikplus_nbsp', 20 );
}
unset( $blikplus_filter );

/**
 * Заголовок с ключевым словом цветом тока: «Электроснабжение под ключ *до 220 кВ*»
 * → <em>до 220 кВ</em>. Без звёздочек выделяется класс напряжения в конце
 * («…до 220 кВ»), если он есть. Возвращает безопасный HTML.
 *
 * @param string $text Текст заголовка (из настроек или записи).
 * @param bool   $auto Искать класс напряжения, если звёздочек нет.
 */
function blikplus_accent( string $text, bool $auto = true ): string {
	$html = esc_html( (string) blikplus_nbsp( $text ) );
	if ( str_contains( $html, '*' ) ) {
		$html = (string) preg_replace( '/\*([^*]+)\*/u', '<em>$1</em>', $html );
	} elseif ( $auto ) {
		$html = (string) preg_replace( '/((?:до|0,4–)\s*\d+[\s\x{00A0}]*кВ)\s*$/u', '<em>$1</em>', $html, 1 );
	}
	return blikplus_units( $html );
}

/**
 * Единицы со строчными буквами («кВ», «кВт», «МВт», «кВА») в обёртке
 * <span class="unit">: в заголовках прописными (text-transform: uppercase)
 * они остаются «кВ», а не превращаются в «КВ» и «МВТ». На вход — уже
 * экранированный HTML.
 *
 * @param string $html Экранированный текст.
 */
function blikplus_units( string $html ): string {
	return (string) preg_replace( '/(?<![\p{L}\d])(кВА|кВт|кВ|МВт)(?![\p{L}\d])/u', '<span class="unit">$1</span>', $html );
}

/**
 * Текст для подписи прописными: экранирует, ставит неразрывные пробелы,
 * сохраняет регистр единиц. Возвращает безопасный HTML.
 *
 * @param string $text Текст (не HTML).
 */
function blikplus_caps( string $text ): string {
	return blikplus_units( esc_html( (string) blikplus_nbsp( $text ) ) );
}

/**
 * Адрес без висячих сокращений: «г.», «ул.», «д.», «х.» не отрываются от
 * названия, «обл.» и «р-н» — от области и района, номер — от слова за ним
 * («40 лет Победы», «офис 122»). Возвращает текст, не HTML.
 *
 * @param string $text Адрес.
 */
function blikplus_address( string $text ): string {
	$nbsp = "\u{00A0}";
	$text = (string) preg_replace( '/(?<![\p{L}])(г|ул|д|х|пос|пр|пер|наб|стр|корп|оф)\. /u', '$1.' . $nbsp, $text );
	$text = (string) preg_replace( '/ (обл\.|р-н)/u', $nbsp . '$1', $text );
	$text = (string) preg_replace( '/(\d) (?=\p{Ll})/u', '$1' . $nbsp, $text );
	return (string) preg_replace( '/(офис|кв\.) (?=\d)/u', '$1' . $nbsp, $text );
}

/**
 * Текст без звёздочек-выделений (для title, alt и подписей).
 */
function blikplus_plain( string $text ): string {
	return trim( str_replace( '*', '', $text ) );
}

/**
 * Пометка для экранного диктора у ссылки, которая открывается в новой вкладке.
 */
function blikplus_new_tab_note(): string {
	return '<span class="screen-reader-text"> ' . esc_html__( '(откроется в новой вкладке)', 'blikplus' ) . '</span>';
}
