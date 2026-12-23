<?php
/**
 * Админка для сотрудника без кода: понятные колонки в списках, подсветка
 * просроченных документов и поверок, счётчик в меню, виджет сроков на консоли.
 * Лишние для сайта «Записи» и «Комментарии» спрятаны: новости ведутся в «Новостях».
 */

defined( 'ABSPATH' ) || exit;

/**
 * Поле с датой окончания срока у типа записи.
 */
function blikplus_deadline_key( string $post_type ): ?string {
	$keys = array(
		'blik_document' => 'valid_until',
		'blik_device'   => 'verified_until',
	);
	return $keys[ $post_type ] ?? null;
}

/**
 * Опубликованные записи, у которых срок истёк или скоро истечёт.
 *
 * @return array<int, array{post: WP_Post, date: string, status: string}>
 */
function blikplus_deadlines( string $post_type ): array {
	static $cache = array();
	if ( isset( $cache[ $post_type ] ) ) {
		return $cache[ $post_type ];
	}

	$key   = blikplus_deadline_key( $post_type );
	$items = array();
	if ( $key ) {
		$posts = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'no_found_rows'  => true,
				'meta_key'       => BLIKPLUS_META_PREFIX . $key, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => wp_date( 'Y-m-d', time() + BLIKPLUS_SOON_DAYS * DAY_IN_SECONDS ), // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_compare'   => '<=',
				'meta_type'      => 'DATE',
				'orderby'        => 'meta_value',
				'order'          => 'ASC',
			)
		);
		foreach ( $posts as $post ) {
			$date    = (string) blikplus_meta( $key, $post );
			$items[] = array(
				'post'   => $post,
				'date'   => $date,
				'status' => blikplus_expiry_status( $date ),
			);
		}
	}

	$cache[ $post_type ] = $items;
	return $items;
}

/**
 * Сколько записей с истёкшим сроком.
 */
function blikplus_expired_count( string $post_type ): int {
	return count( array_filter( blikplus_deadlines( $post_type ), static fn( array $item ): bool => 'expired' === $item['status'] ) );
}

/**
 * Плашка статуса срока для списков и виджета.
 */
function blikplus_status_badge( string $date, string $empty_text = 'Без срока' ): string {
	$status = blikplus_expiry_status( $date );
	switch ( $status ) {
		case 'expired':
			$text = 'Истёк ' . blikplus_format_date( $date );
			break;
		case 'soon':
			$today = new DateTimeImmutable( wp_date( 'Y-m-d' ), wp_timezone() );
			$end   = new DateTimeImmutable( $date, wp_timezone() );
			$days  = (int) $today->diff( $end )->days;
			$text  = 'До ' . blikplus_format_date( $date ) . ' · ' . ( 0 === $days ? 'последний день' : 'осталось ' . $days . ' ' . blikplus_plural( $days, 'день', 'дня', 'дней' ) );
			break;
		case 'valid':
			$text = 'До ' . blikplus_format_date( $date );
			break;
		default:
			$text = $empty_text;
	}
	return '<span class="blik-status blik-status--' . esc_attr( $status ) . '">' . esc_html( $text ) . '</span>';
}

/* Колонки в списках -------------------------------------------------- */

/**
 * Собрать колонки в нужном порядке: галочка, название, свои, справочники.
 *
 * @param array $columns Колонки WordPress.
 * @param array $custom  Свои колонки: ключ → заголовок.
 * @param array $before  Свои колонки перед названием.
 */
function blikplus_list_columns( array $columns, array $custom, array $before = array() ): array {
	$result = array( 'cb' => $columns['cb'] ?? '<input type="checkbox">' ) + $before;
	$result['title'] = $columns['title'] ?? 'Название';
	$result         += $custom;
	foreach ( $columns as $key => $label ) {
		if ( str_starts_with( $key, 'taxonomy-' ) ) {
			$result[ $key ] = $label;
		}
	}
	return $result;
}

add_filter(
	'manage_blik_document_posts_columns',
	static fn( array $columns ): array => blikplus_list_columns(
		$columns,
		array(
			'blik_number' => 'Номер',
			'blik_valid'  => 'Срок действия',
			'blik_badge'  => 'В подвале',
		)
	)
);

add_filter(
	'manage_blik_device_posts_columns',
	static fn( array $columns ): array => blikplus_list_columns(
		$columns,
		array(
			'blik_purpose'  => 'Назначение',
			'blik_verified' => 'Поверка',
		)
	)
);

add_filter(
	'manage_blik_project_posts_columns',
	static fn( array $columns ): array => blikplus_list_columns(
		$columns,
		array(
			'blik_voltage'  => 'Напряжение',
			'blik_year'     => 'Год',
			'blik_featured' => 'На главной',
		)
	)
);

add_filter(
	'manage_blik_service_posts_columns',
	static fn( array $columns ): array => blikplus_list_columns(
		$columns,
		array( 'blik_voltage' => 'Классы напряжения' ),
		array( 'blik_order' => '№' )
	)
);

add_action(
	'manage_posts_custom_column',
	static function ( string $column, int $post_id ): void {
		$post = get_post( $post_id );
		if ( ! $post || ! str_starts_with( $column, 'blik_' ) ) {
			return;
		}

		switch ( $column ) {
			case 'blik_number':
				echo esc_html( (string) blikplus_meta( 'number', $post ) );
				break;
			case 'blik_valid':
				echo blikplus_status_badge( (string) blikplus_meta( 'valid_until', $post ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в функции.
				break;
			case 'blik_verified':
				echo blikplus_status_badge( (string) blikplus_meta( 'verified_until', $post ), 'Дата не указана' ); // phpcs:ignore WordPress.Security.EscapeOutput
				break;
			case 'blik_purpose':
				echo esc_html( wp_trim_words( (string) blikplus_meta( 'purpose', $post ), 14 ) );
				break;
			case 'blik_badge':
			case 'blik_featured':
				$on = blikplus_meta( 'blik_badge' === $column ? 'badge' : 'featured', $post );
				echo $on ? '<span class="dashicons dashicons-yes blik-yes" aria-hidden="true"></span><span class="screen-reader-text">Да</span>' : '<span aria-hidden="true">—</span><span class="screen-reader-text">Нет</span>';
				break;
			case 'blik_voltage':
				if ( 'blik_project' === $post->post_type ) {
					$label = (string) blikplus_meta( 'voltage_label', $post );
					$class = (string) blikplus_meta( 'voltage', $post );
					echo esc_html( $label ? $label : ( blikplus_voltage_classes()[ $class ] ?? '—' ) );
				} else {
					echo esc_html( (string) blikplus_meta( 'voltage', $post ) );
				}
				break;
			case 'blik_year':
				echo esc_html( (string) blikplus_meta( 'year', $post ) );
				break;
			case 'blik_order':
				echo esc_html( sprintf( '%02d', (int) $post->menu_order ) );
				break;
		}
	},
	10,
	2
);

// Виды работ, документы и приборы — по полю «Порядок», как на сайте.
add_action(
	'pre_get_posts',
	static function ( WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() || $query->get( 'orderby' ) ) {
			return;
		}
		if ( in_array( $query->get( 'post_type' ), array( 'blik_service', 'blik_document', 'blik_device' ), true ) ) {
			$query->set(
				'orderby',
				array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				)
			);
		}
	}
);

// Строки с истёкшим (красным) и подходящим к концу (жёлтым) сроком.
add_filter(
	'post_class',
	static function ( array $classes, $css_class, int $post_id ): array {
		if ( ! is_admin() ) {
			return $classes;
		}
		$key = blikplus_deadline_key( (string) get_post_type( $post_id ) );
		if ( $key ) {
			$status = blikplus_expiry_status( (string) blikplus_meta( $key, $post_id ) );
			if ( 'expired' === $status || 'soon' === $status ) {
				$classes[] = 'blik-row--' . $status;
			}
		}
		return $classes;
	},
	10,
	3
);

/* Порядок меню: сначала то, что меняется часто ------------------------- */

add_filter( 'custom_menu_order', '__return_true' );
add_filter(
	'menu_order',
	static fn(): array => array(
		'index.php',
		'separator1',
		'edit.php?post_type=blik_news',
		'edit.php?post_type=blik_project',
		'edit.php?post_type=blik_service',
		'edit.php?post_type=blik_document',
		'edit.php?post_type=blik_device',
		'blikplus-company',
		'upload.php',
		'edit.php?post_type=page',
	)
);

/* Счётчик в меню и подсказка над списком ------------------------------ */

add_action(
	'admin_menu',
	static function (): void {
		global $menu;

		remove_menu_page( 'edit.php' );
		remove_menu_page( 'edit-comments.php' );

		foreach ( array( 'blik_document', 'blik_device' ) as $post_type ) {
			$count = blikplus_expired_count( $post_type );
			if ( ! $count ) {
				continue;
			}
			foreach ( (array) $menu as $index => $item ) {
				if ( ( $item[2] ?? '' ) === 'edit.php?post_type=' . $post_type ) {
					$menu[ $index ][0] .= sprintf(
						' <span class="awaiting-mod count-%1$d"><span class="pending-count" aria-hidden="true">%1$d</span><span class="screen-reader-text">%2$s</span></span>',
						$count,
						esc_html( sprintf( '%d с истёкшим сроком', $count ) )
					);
				}
			}
		}
	},
	999
);

add_action(
	'admin_notices',
	static function (): void {
		$screen = get_current_screen();
		if ( ! $screen || 'edit' !== $screen->base ) {
			return;
		}

		if ( 'blik_document' === $screen->post_type ) {
			$count = blikplus_expired_count( 'blik_document' );
			if ( $count ) {
				printf(
					'<div class="notice notice-error"><p><strong>%1$s</strong> Такие строки подсвечены красным, на сайте эти документы уже не показываются. Откройте документ, загрузите новый PDF и поменяйте дату «Действует до».</p></div>',
					esc_html( sprintf( 'Документов с истёкшим сроком: %d.', $count ) )
				);
			}
		}

		if ( 'blik_device' === $screen->post_type ) {
			$count = blikplus_expired_count( 'blik_device' );
			if ( $count ) {
				printf(
					'<div class="notice notice-error"><p><strong>%1$s</strong> Такие строки подсвечены красным. После новой поверки поменяйте дату «Поверка действует до».</p></div>',
					esc_html( sprintf( 'Приборов с истёкшей поверкой: %d.', $count ) )
				);
			}
		}
	}
);

/* Консоль ------------------------------------------------------------- */

add_action(
	'wp_dashboard_setup',
	static function (): void {
		remove_meta_box( 'dashboard_quick_press', 'dashboard', 'side' );
		remove_meta_box( 'dashboard_primary', 'dashboard', 'side' );

		wp_add_dashboard_widget( 'blikplus_deadlines', 'Сроки документов и поверок', 'blikplus_render_deadlines_widget' );

		// Наверх левой колонки: это первое, что нужно увидеть.
		global $wp_meta_boxes;
		$normal = $wp_meta_boxes['dashboard']['normal']['core'] ?? array();
		if ( isset( $normal['blikplus_deadlines'] ) ) {
			$wp_meta_boxes['dashboard']['normal']['core'] = array( 'blikplus_deadlines' => $normal['blikplus_deadlines'] ) + $normal; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		}
	}
);

/**
 * Виджет «Сроки документов и поверок».
 */
function blikplus_render_deadlines_widget(): void {
	$groups = array(
		'blik_document' => array( 'Документы', 'valid_until' ),
		'blik_device'   => array( 'Поверка приборов ЭТЛ', 'verified_until' ),
	);
	$any    = false;

	foreach ( $groups as $post_type => list( $title, $key ) ) {
		$items = blikplus_deadlines( $post_type );
		if ( ! $items ) {
			continue;
		}
		$any = true;
		echo '<h3><strong>' . esc_html( $title ) . '</strong></h3><ul class="blik-deadlines">';
		foreach ( $items as $item ) {
			printf(
				'<li><a href="%1$s">%2$s</a> %3$s</li>',
				esc_url( (string) get_edit_post_link( $item['post'] ) ),
				esc_html( get_the_title( $item['post'] ) ),
				blikplus_status_badge( $item['date'] ) // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в функции.
			);
		}
		echo '</ul>';
	}

	if ( ! $any ) {
		printf(
			'<p>Все документы и поверки в порядке. Если срок станет подходить к концу, документ появится здесь за %d дней.</p>',
			(int) BLIKPLUS_SOON_DAYS
		);
	} else {
		echo '<p class="description">Документ с истёкшим сроком уже не показывается на сайте. Приборы остаются, но их нужно поверить.</p>';
	}
}

/* Кнопка «+ Добавить» в верхней панели ведёт к новости, а не к «Записи». */
add_action(
	'admin_bar_menu',
	static function ( WP_Admin_Bar $bar ): void {
		$bar->remove_node( 'new-post' );
		$bar->remove_node( 'comments' );
		$node = $bar->get_node( 'new-content' );
		if ( $node ) {
			$node->href = admin_url( 'post-new.php?post_type=blik_news' );
			$bar->add_node( (array) $node );
		}
	},
	999
);

// Комментарии на сайте не нужны.
add_filter( 'comments_open', '__return_false', 20 );
add_filter( 'pings_open', '__return_false', 20 );
