<?php
/**
 * Поисковики и соцсети: <title>, description, canonical, robots, Open Graph,
 * разметка организации и хлебных крошек (JSON-LD), карта сайта, robots.txt,
 * значок сайта, коды подтверждения Яндекс Вебмастера и Google Search Console.
 *
 * Всё работает и без настройки: заголовок — «Название — Блик+», описание —
 * лид записи, картинка для соцсетей — главное фото. Свои тексты:
 * - у страницы или записи — блок «Поисковики и соцсети» под основными полями;
 * - у главной и общие настройки — «Компания → Поиск и аналитика».
 *
 * Переадресация со старого сайта — inc/redirects.php, Яндекс Метрика — inc/analytics.php.
 */

defined( 'ABSPATH' ) || exit;

const BLIKPLUS_SEO_OPTION = 'blikplus_seo';

/**
 * Типы записей с адресом на сайте: у них есть блок «Поисковики и соцсети»
 * и они попадают в карту сайта.
 *
 * @return string[]
 */
function blikplus_seo_post_types(): array {
	return array( 'page', 'blik_service', 'blik_project', 'blik_news' );
}

/*
 * ---------------------------------------------------------------------------
 * Настройки: «Компания → Поиск и аналитика»
 * ---------------------------------------------------------------------------
 */

/**
 * Значения по умолчанию.
 *
 * @return array<string, mixed>
 */
function blikplus_seo_defaults(): array {
	return array(
		'home_title'          => 'Строительство подстанций и ЛЭП до 220 кВ — Блик+, Волгоград',
		'home_description'    => 'Подстанции и ЛЭП 0,4–220 кВ под ключ: проект, строительство, электромонтаж, пусконаладка и испытания своей электролабораторией. Юг России, с 2008 года.',
		'og_image'            => 0,
		'metrika_id'          => '34364130', // Счётчик старого сайта: история посещений сохраняется.
		'yandex_verification' => '',
		'google_verification' => '',
		'redirects'           => array(),
	);
}

/**
 * Блоки полей страницы настроек.
 *
 * @return array<int, array{title: string, intro?: string, fields: array}>
 */
function blikplus_seo_sections(): array {
	$defaults = blikplus_seo_defaults();

	return array(
		array(
			'title'  => 'Главная страница в поиске',
			'intro'  => 'Так главная выглядит в выдаче Яндекса и Google. У остальных страниц тексты задаются в блоке «Поисковики и соцсети» на странице редактирования, а если их нет — собираются сами из названия и лида.',
			'fields' => array(
				array(
					'key'         => 'home_title',
					'label'       => 'Заголовок (title)',
					'placeholder' => $defaults['home_title'],
					'help'        => 'До 60–70 знаков, главное — в начале: что делаете и где.',
					'wide'        => true,
				),
				array(
					'key'         => 'home_description',
					'type'        => 'textarea',
					'label'       => 'Описание (description)',
					'placeholder' => $defaults['home_description'],
					'help'        => '120–160 знаков: что получит заказчик. Поисковик может показать его под заголовком.',
					'wide'        => true,
				),
			),
		),
		array(
			'title'  => 'Картинка для соцсетей и мессенджеров',
			'fields' => array(
				array(
					'key'     => 'og_image',
					'type'    => 'media',
					'library' => 'image',
					'label'   => 'Картинка по умолчанию',
					'help'    => 'Появляется, когда ссылкой на сайт делятся в Telegram, WhatsApp, ВКонтакте. Лучше 1200×630 px. У проекта или новости вместо неё будет их главное фото. Пусто — фото первого экрана главной.',
					'wide'    => true,
				),
			),
		),
		array(
			'title'  => 'Яндекс Метрика',
			'intro'  => 'Счётчик загружается только у посетителей, которые нажали «Принять» в плашке про cookie. Цели для отчётов: <strong>request-estimate</strong> (отправлен запрос расчёта), <strong>request-consult</strong> (консультация), <strong>phone-click</strong> и <strong>email-click</strong> (нажали на телефон или почту) — их нужно один раз создать в Метрике как «JavaScript-событие».',
			'fields' => array(
				array(
					'key'         => 'metrika_id',
					'label'       => 'Номер счётчика',
					'placeholder' => '34364130',
					'help'        => 'Только цифры. Пусто — Метрика выключена.',
				),
			),
		),
		array(
			'title'  => 'Подтверждение прав на сайт',
			'intro'  => 'Коды из Яндекс Вебмастера и Google Search Console — способ «Метатег», только значение content (без кавычек и тега).',
			'fields' => array(
				array(
					'key'   => 'yandex_verification',
					'label' => 'Яндекс Вебмастер',
				),
				array(
					'key'   => 'google_verification',
					'label' => 'Google Search Console',
				),
			),
		),
		array(
			'title'  => 'Переадресация со старых адресов',
			'intro'  => 'Адреса старого сайта (страницы вида <strong>/kontakty.html</strong>, папки <strong>/images/…</strong>, карта партнёра) уже ведут на новые страницы — с кодом 301, поисковики переносят на них позиции. Здесь — дополнительные адреса, если найдутся ещё: например, из Яндекс Вебмастера, раздел «Индексирование → Страницы в поиске → Исключённые». Срабатывает, только если по старому адресу на новом сайте ничего нет. Звёздочка в конце — «и всё, что дальше»: <strong>/old-folder/*</strong>.',
			'fields' => array(
				array(
					'key'       => 'redirects',
					'type'      => 'rows',
					'label'     => 'Дополнительные адреса',
					'add_label' => 'Добавить адрес',
					'columns'   => array(
						array(
							'key'         => 'from',
							'label'       => 'Старый адрес',
							'placeholder' => '/staraya-stranitsa.html',
						),
						array(
							'key'         => 'to',
							'label'       => 'Новый адрес',
							'placeholder' => '/contacts/',
							'width'       => '35%',
						),
					),
				),
			),
		),
	);
}

/**
 * Настройка или все настройки.
 *
 * @param string|null $key Ключ; null — все.
 * @return mixed
 */
function blikplus_seo( ?string $key = null ) {
	static $settings = null;
	if ( null === $settings ) {
		$settings = array_replace( blikplus_seo_defaults(), blikplus_options_saved( BLIKPLUS_SEO_OPTION, blikplus_seo_sections() ) );
		// Пустой заголовок или описание главной — текст по умолчанию.
		foreach ( array( 'home_title', 'home_description' ) as $text ) {
			if ( '' === trim( (string) $settings[ $text ] ) ) {
				$settings[ $text ] = blikplus_seo_defaults()[ $text ];
			}
		}
	}
	return null === $key ? $settings : ( $settings[ $key ] ?? null );
}

add_filter(
	'blikplus_options_pages',
	static function ( array $pages ): array {
		$pages[] = array(
			'option'     => BLIKPLUS_SEO_OPTION,
			'slug'       => 'blikplus-seo',
			'parent'     => 'blikplus-company',
			'page_title' => 'Поиск и аналитика',
			'menu_title' => 'Поиск и аналитика',
			'lead'       => 'Как сайт выглядит в поисковиках и мессенджерах, счётчик Яндекс Метрики и переадресация со старых адресов. Карта сайта для поисковиков: <a href="' . esc_url( home_url( '/wp-sitemap.xml' ) ) . '">' . esc_html( home_url( '/wp-sitemap.xml' ) ) . '</a>.',
			'sections'   => blikplus_seo_sections(),
			'defaults'   => blikplus_seo_defaults(),
		);
		return $pages;
	}
);

/*
 * ---------------------------------------------------------------------------
 * Блок «Поисковики и соцсети» у страниц и записей
 * ---------------------------------------------------------------------------
 */

add_filter(
	'blikplus_meta_boxes',
	static function ( array $boxes ): array {
		foreach ( blikplus_seo_post_types() as $post_type ) {
			$boxes[ $post_type ][] = array(
				'id'       => 'seo',
				'title'    => 'Поисковики и соцсети',
				'priority' => 'low',
				'intro'    => 'Можно не заполнять: заголовок соберётся из названия («Название — Блик+»), описание — из лида.',
				'fields'   => array(
					array(
						'key'   => 'seo_title',
						'label' => 'Заголовок в поиске (title)',
						'help'  => 'Целиком, как в выдаче. До 60–70 знаков, главное — в начале.',
						'wide'  => true,
					),
					array(
						'key'   => 'seo_description',
						'type'  => 'textarea',
						'label' => 'Описание в поиске (description)',
						'help'  => '120–160 знаков: о чём страница и чем полезна заказчику.',
						'wide'  => true,
					),
					array(
						'key'   => 'seo_noindex',
						'type'  => 'checkbox',
						'label' => 'Скрыть от поисковиков',
						'help'  => 'Страница останется на сайте, но не попадёт в поиск и карту сайта.',
					),
				),
			);
		}
		return $boxes;
	}
);

/*
 * ---------------------------------------------------------------------------
 * Тексты: title и description
 * ---------------------------------------------------------------------------
 */

/**
 * Обрезает текст до ~160 знаков по границе слова.
 */
function blikplus_seo_trim( string $text, int $limit = 160 ): string {
	$text = html_entity_decode( wp_strip_all_tags( strip_shortcodes( $text ) ), ENT_QUOTES, 'UTF-8' );
	$text = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	if ( mb_strlen( $text ) <= $limit ) {
		return $text;
	}
	$cut   = mb_substr( $text, 0, $limit - 1 );
	$space = mb_strrpos( $cut, ' ' );
	if ( false !== $space && $space > $limit * 0.6 ) {
		$cut = mb_substr( $cut, 0, $space );
	}
	return rtrim( $cut, " ,.;:—–-" ) . '…';
}

/**
 * Подписи выбранного фильтра проектов: «Солнечная энергетика, 110 кВ».
 */
function blikplus_seo_filter_labels(): string {
	if ( ! is_post_type_archive( 'blik_project' ) ) {
		return '';
	}
	$labels = array();
	foreach ( blikplus_project_filters() as $key => $value ) {
		$labels[] = blikplus_project_filter_label( $key, $value );
	}
	return implode( ', ', $labels );
}

add_filter( 'document_title_separator', static fn(): string => '—' );

add_filter(
	'document_title_parts',
	static function ( array $parts ): array {
		if ( isset( $parts['site'] ) ) {
			$parts['site'] = (string) blikplus_company( 'brand' );
		}
		unset( $parts['tagline'] );

		$filters = blikplus_seo_filter_labels();
		if ( '' !== $filters ) {
			$parts['title'] .= ': ' . $filters;
		}
		return $parts;
	}
);

add_filter(
	'pre_get_document_title',
	static function ( string $title ): string {
		if ( '' !== $title ) {
			return $title; // Уже задан (например, витрина компонентов).
		}
		if ( is_front_page() && ! is_paged() ) {
			return (string) blikplus_seo( 'home_title' );
		}
		if ( is_singular() ) {
			$custom = trim( (string) blikplus_meta( 'seo_title', get_queried_object() ) );
			if ( '' !== $custom ) {
				return $custom;
			}
		}
		return $title;
	},
	20
);

/**
 * Описание текущей страницы для <meta name="description"> и соцсетей.
 */
function blikplus_seo_description(): string {
	$text = '';

	if ( is_front_page() ) {
		$text = (string) blikplus_seo( 'home_description' );
	} elseif ( is_singular() ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			$text = (string) blikplus_meta( 'seo_description', $post );
			if ( '' === trim( $text ) ) {
				$text = '' !== trim( $post->post_excerpt ) ? $post->post_excerpt : $post->post_content;
			}
		}
	} elseif ( is_post_type_archive() ) {
		$type = get_queried_object();
		$text = $type instanceof WP_Post_Type ? blikplus_archive_lead( $type->name ) : '';
		if ( '' === trim( $text ) && $type instanceof WP_Post_Type && 'blik_news' === $type->name ) {
			$text = sprintf( 'Новости компании «%s»: построенные и введённые в работу объекты, новые допуски и свидетельства, события.', blikplus_company( 'brand' ) );
		}
		$filters = blikplus_seo_filter_labels();
		if ( '' !== $filters ) {
			$text = 'Проекты «Блик+»: ' . $filters . '. ' . $text;
		}
	}

	return blikplus_seo_trim( $text );
}

/**
 * Канонический адрес: без меток, фильтров и прочих параметров.
 * Отфильтрованный список проектов ссылается на весь список.
 */
function blikplus_seo_canonical(): string {
	if ( is_404() || is_search() ) {
		return '';
	}
	if ( is_front_page() ) {
		return home_url( '/' );
	}
	if ( is_singular() ) {
		return (string) wp_get_canonical_url( get_queried_object() );
	}
	if ( is_post_type_archive() ) {
		$type = get_queried_object();
		if ( ! $type instanceof WP_Post_Type ) {
			return '';
		}
		$url   = (string) get_post_type_archive_link( $type->name );
		$paged = (int) get_query_var( 'paged' );
		if ( $paged > 1 && '' === blikplus_seo_filter_labels() ) {
			$url = trailingslashit( $url ) . user_trailingslashit( 'page/' . $paged, 'paged' );
		}
		return $url;
	}
	return '';
}

/**
 * Картинка для соцсетей: фото записи, иначе картинка из настроек, иначе фото первого экрана.
 *
 * @return array{url: string, width: int, height: int, alt: string}|null
 */
function blikplus_seo_image(): ?array {
	$ids = array();
	if ( is_singular() ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			$ids = 'blik_project' === $post->post_type ? blikplus_project_photos( $post ) : array( (int) get_post_thumbnail_id( $post ) );
		}
	}
	$ids[] = (int) blikplus_seo( 'og_image' );
	$ids[] = (int) blikplus_home( 'hero_image' );

	foreach ( array_filter( $ids ) as $id ) {
		$image = wp_get_attachment_image_src( $id, 'large' );
		if ( $image ) {
			return array(
				'url'    => (string) $image[0],
				'width'  => (int) $image[1],
				'height' => (int) $image[2],
				'alt'    => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
			);
		}
	}
	return null;
}

/*
 * ---------------------------------------------------------------------------
 * Вывод в <head>
 * ---------------------------------------------------------------------------
 */

// Свой canonical для всех страниц (у WordPress — только у записей).
remove_action( 'wp_head', 'rel_canonical' );

add_action(
	'wp_head',
	static function (): void {
		if ( blikplus_is_styleguide() ) {
			return; // Служебная витрина компонентов: закрыта от поисковиков, разметка не нужна.
		}

		$description = blikplus_seo_description();
		$canonical   = blikplus_seo_canonical();
		$brand       = (string) blikplus_company( 'brand' );

		if ( '' !== $description ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( $description ) );
		}
		if ( '' !== $canonical ) {
			printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $canonical ) );
		}

		foreach ( array(
			'yandex_verification' => 'yandex-verification',
			'google_verification' => 'google-site-verification',
		) as $key => $name ) {
			$code = trim( (string) blikplus_seo( $key ) );
			if ( '' !== $code ) {
				printf( '<meta name="%s" content="%s">' . "\n", esc_attr( $name ), esc_attr( $code ) );
			}
		}

		if ( is_404() ) {
			return;
		}

		// Open Graph: превью ссылки в Telegram, WhatsApp, ВКонтакте.
		$post  = is_singular() ? get_queried_object() : null;
		$title = html_entity_decode( wp_get_document_title(), ENT_QUOTES, 'UTF-8' );
		if ( ! is_front_page() ) {
			// Название сайта и так в og:site_name: «Контакты — Блик+» → «Контакты».
			$title = (string) preg_replace( '/\s+—\s+' . preg_quote( $brand, '/' ) . '$/u', '', $title );
		}
		$og    = array(
			'og:type'        => is_singular( 'blik_news' ) ? 'article' : 'website',
			'og:site_name'   => $brand,
			'og:locale'      => 'ru_RU',
			'og:title'       => wp_strip_all_tags( $title ),
			'og:description' => $description,
			'og:url'         => $canonical,
		);
		$image = blikplus_seo_image();
		if ( $image ) {
			$og['og:image']        = $image['url'];
			$og['og:image:width']  = (string) $image['width'];
			$og['og:image:height'] = (string) $image['height'];
			$og['og:image:alt']    = $image['alt'];
		}
		if ( $post instanceof WP_Post && 'blik_news' === $post->post_type ) {
			$og['article:published_time'] = (string) get_post_time( DATE_W3C, false, $post );
			$og['article:modified_time']  = (string) get_post_modified_time( DATE_W3C, false, $post );
		}
		$og['twitter:card'] = $image ? 'summary_large_image' : 'summary';

		foreach ( $og as $property => $content ) {
			if ( '' === $content ) {
				continue;
			}
			$attribute = str_starts_with( $property, 'twitter:' ) ? 'name' : 'property';
			printf( '<meta %s="%s" content="%s">' . "\n", esc_attr( $attribute ), esc_attr( $property ), esc_attr( $content ) );
		}

		// Разметка schema.org: организация (главная и контакты) и хлебные крошки.
		$graph = array();
		if ( is_front_page() || is_page( 'contacts' ) ) {
			$graph[] = blikplus_seo_organization();
		}
		if ( ! is_front_page() ) {
			$crumbs = blikplus_seo_breadcrumbs( $canonical );
			if ( $crumbs ) {
				$graph[] = $crumbs;
			}
		}
		if ( $graph ) {
			wp_print_inline_script_tag(
				(string) wp_json_encode(
					array(
						'@context' => 'https://schema.org',
						'@graph'   => $graph,
					),
					JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
				),
				array( 'type' => 'application/ld+json' )
			);
		}
	},
	2
);

/**
 * Организация для schema.org: название, реквизиты, контакты, адрес.
 *
 * @return array<string, mixed>
 */
function blikplus_seo_organization(): array {
	$company = blikplus_company();
	$address = (string) $company['office_address'];
	$postal  = preg_match( '/^\s*(\d{6}),\s*/u', $address, $match ) ? $match[1] : '';

	$organization = array(
		'@type'        => 'Organization',
		'@id'          => home_url( '/#organization' ),
		'name'         => (string) $company['brand'],
		'legalName'    => (string) $company['legal_name'],
		'url'          => home_url( '/' ),
		'logo'         => BLIKPLUS_URI . '/assets/img/apple-touch-icon.png',
		'description'  => (string) blikplus_seo( 'home_description' ),
		'email'        => (string) $company['email'],
		'telephone'    => array_values( array_filter( wp_list_pluck( (array) $company['phones'], 'tel' ) ) ),
		'taxID'        => (string) $company['inn'],
		'foundingDate' => (string) $company['founded'],
		'address'      => array(
			'@type'           => 'PostalAddress',
			'streetAddress'   => trim( (string) preg_replace( '/^\s*\d{6},\s*/u', '', $address ) ),
			'postalCode'      => $postal,
			'addressCountry'  => 'RU',
		),
	);
	return array_filter( $organization, static fn( $value ): bool => '' !== $value && array() !== $value );
}

/**
 * Хлебные крошки для schema.org.
 *
 * @param string $current Адрес текущей страницы.
 * @return array<string, mixed>|null
 */
function blikplus_seo_breadcrumbs( string $current ): ?array {
	$crumbs = blikplus_breadcrumbs();
	if ( count( $crumbs ) < 2 ) {
		return null;
	}
	$items = array();
	foreach ( array_values( $crumbs ) as $index => $crumb ) {
		$url = '' !== $crumb['url'] ? $crumb['url'] : $current;
		if ( '' === $url ) {
			continue;
		}
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => $index + 1,
			'name'     => html_entity_decode( wp_strip_all_tags( (string) $crumb['title'] ), ENT_QUOTES, 'UTF-8' ),
			'item'     => $url,
		);
	}
	return array(
		'@type'           => 'BreadcrumbList',
		'itemListElement' => $items,
	);
}

/*
 * ---------------------------------------------------------------------------
 * robots: «Скрыть от поисковиков», поиск, 404
 * ---------------------------------------------------------------------------
 */

add_filter(
	'wp_robots',
	static function ( array $robots ): array {
		$hide = is_search() || is_404();
		if ( is_singular() && blikplus_meta( 'seo_noindex', get_queried_object() ) ) {
			$hide = true;
		}
		if ( $hide ) {
			$robots['noindex'] = true;
			// Пока весь сайт закрыт (тестовый адрес), там уже nofollow — не спорим с ним.
			if ( empty( $robots['nofollow'] ) ) {
				$robots['follow'] = true;
			}
		}
		return $robots;
	}
);

/*
 * ---------------------------------------------------------------------------
 * Карта сайта (/wp-sitemap.xml, встроенная в WordPress) и robots.txt
 * ---------------------------------------------------------------------------
 */

// Только разделы с адресами на сайте; без авторов и справочников.
add_filter(
	'wp_sitemaps_add_provider',
	static fn( $provider, string $name ) => in_array( $name, array( 'users', 'taxonomies' ), true ) ? false : $provider,
	10,
	2
);

add_filter(
	'wp_sitemaps_post_types',
	static fn( array $post_types ): array => array_intersect_key( $post_types, array_flip( blikplus_seo_post_types() ) )
);

// Без страниц, скрытых от поисковиков.
add_filter(
	'wp_sitemaps_posts_query_args',
	static function ( array $args ): array {
		$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery -- записей немного, карта кешируется поисковиками.
			array(
				'key'     => BLIKPLUS_META_PREFIX . 'seo_noindex',
				'compare' => 'NOT EXISTS',
			),
		);
		return $args;
	}
);

// Списки разделов (/services/, /projects/, /news/): WordPress сам их в карту не добавляет.
add_action(
	'wp_sitemaps_init',
	static function ( WP_Sitemaps $sitemaps ): void {
		$sitemaps->registry->add_provider(
			'sections',
			new class() extends WP_Sitemaps_Provider {
				public function __construct() {
					$this->name        = 'sections';
					$this->object_type = 'sections';
				}

				public function get_url_list( $page_num, $object_subtype = '' ): array {
					$list = array();
					foreach ( array( 'blik_service', 'blik_project', 'blik_news' ) as $post_type ) {
						$latest = get_posts(
							array(
								'post_type'   => $post_type,
								'post_status' => 'publish',
								'numberposts' => 1,
								'orderby'     => 'modified',
							)
						);
						$link = get_post_type_archive_link( $post_type );
						if ( $latest && $link ) { // Пустой раздел — не показываем.
							$list[] = array(
								'loc'     => $link,
								'lastmod' => (string) get_post_modified_time( DATE_W3C, false, $latest[0] ),
							);
						}
					}
					return $list;
				}

				public function get_max_num_pages( $object_subtype = '' ): int {
					return 1;
				}
			}
		);
	}
);

add_filter(
	'robots_txt',
	static function ( string $output, $is_public ): string {
		if ( ! $is_public ) {
			return $output;
		}
		$rules = "Disallow: /*?s=\n"
			. "Disallow: /*?request=\n"
			. "Disallow: /*blikplus_request\n"
			. "Disallow: /styleguide/\n"
			// Яндекс: метки рекламы и рассылок — та же страница.
			. "Clean-param: utm_source&utm_medium&utm_campaign&utm_content&utm_term&yclid&gclid&fbclid&from\n";
		$allow = "Allow: /wp-admin/admin-ajax.php\n";
		return str_contains( $output, $allow ) ? str_replace( $allow, $allow . $rules, $output ) : $output . $rules;
	},
	20,
	2
);

/*
 * ---------------------------------------------------------------------------
 * Значок сайта (favicon). Временный «Б+» — до векторного логотипа;
 * перерисовать: scripts/make-favicon.py. Если в «Внешний вид → Настроить →
 * Свойства сайта» выбран свой значок, работает он.
 * ---------------------------------------------------------------------------
 */

/**
 * Ссылки на значок для <head>.
 */
function blikplus_favicon_links(): void {
	if ( has_site_icon() ) {
		return;
	}
	$img = BLIKPLUS_URI . '/assets/img/';
	printf( '<link rel="icon" href="%s" sizes="32x32">' . "\n", esc_url( $img . 'favicon.ico' ) );
	printf( '<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_url( $img . 'favicon.svg' ) );
	printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( $img . 'apple-touch-icon.png' ) );
}

add_action( 'wp_head', 'blikplus_favicon_links', 3 );
add_action( 'admin_head', 'blikplus_favicon_links' );
add_action( 'login_head', 'blikplus_favicon_links' );

// /favicon.ico — поисковики берут значок отсюда. Без этого WordPress отдал бы свой логотип.
add_action(
	'do_faviconico',
	static function (): void {
		if ( has_site_icon() ) {
			return;
		}
		header( 'Content-Type: image/x-icon' );
		header( 'Cache-Control: public, max-age=604800' );
		readfile( BLIKPLUS_DIR . '/assets/img/favicon.ico' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}
);
