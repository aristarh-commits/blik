<?php
/**
 * Заявки в админке: список, карточка заявки, статус обработки, скачивание
 * файла ТЗ, счётчик новых в меню и страница «Заявки → Настройки».
 *
 * Приём заявок с сайта — inc/requests.php.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Статусы обработки.
 *
 * @return array<string, string>
 */
function blikplus_request_statuses(): array {
	return array(
		'new'  => 'Новая',
		'work' => 'В работе',
		'done' => 'Закрыта',
	);
}

/*
 * ---------------------------------------------------------------------------
 * Настройки: «Заявки → Настройки»
 * ---------------------------------------------------------------------------
 */

/**
 * Поля страницы настроек.
 *
 * @return array<int, array{title: string, intro?: string, fields: array}>
 */
function blikplus_requests_sections(): array {
	return array(
		array(
			'title'  => 'Куда приходят заявки',
			'fields' => array(
				array(
					'key'         => 'emails',
					'type'        => 'textarea',
					'label'       => 'Почта для заявок',
					'placeholder' => 'info.blik@mail.ru',
					'help'        => 'Один или несколько адресов — каждый с новой строки. Пусто — заявки придут на «Почту для связи» из «Данных компании». Письмо не дошло? Заявка всё равно сохранится в разделе «Заявки».',
					'wide'        => true,
				),
			),
		),
		array(
			'title'  => 'Защита от спама — Яндекс SmartCaptcha',
			'intro'  => 'Без капчи форму защищают скрытое поле-ловушка, проверка времени заполнения и лимит — не больше 5 заявок в час с одного адреса. Капча — дополнительная защита, если спам всё же пойдёт. Ключи выдаёт Яндекс: <a href="https://console.yandex.cloud/" target="_blank" rel="noopener">консоль Yandex Cloud</a> → SmartCaptcha → «Создать капчу», в списке доменов — адрес сайта. Капча включается, когда заполнены оба ключа.',
			'fields' => array(
				array(
					'key'   => 'captcha_client',
					'label' => 'Ключ клиента',
					'help'  => 'Начинается с ysc1_. Его видно в коде страницы — это нормально.',
				),
				array(
					'key'   => 'captcha_server',
					'label' => 'Ключ сервера',
					'help'  => 'Секретный: никому не пересылайте.',
				),
			),
		),
		array(
			'title'  => 'Хранение заявок',
			'fields' => array(
				array(
					'key'    => 'keep_months',
					'type'   => 'number',
					'label'  => 'Удалять заявки старше',
					'suffix' => 'месяцев',
					'min'    => 0,
					'max'    => 120,
					'help'   => 'Закон о персональных данных требует не хранить их дольше, чем нужно. Раз в сутки сайт удаляет заявки и файлы старше этого срока. Срок указан и в политике обработки данных. 0 — не удалять автоматически.',
				),
			),
		),
	);
}

add_filter(
	'blikplus_options_pages',
	static function ( array $pages ): array {
		$pages[] = array(
			'option'      => BLIKPLUS_REQUEST_OPTION,
			'slug'        => 'blikplus-requests',
			'parent'      => 'edit.php?post_type=' . BLIKPLUS_REQUEST_TYPE,
			'page_title'  => 'Настройки заявок',
			'menu_title'  => 'Настройки',
			'lead'        => 'Сейчас заявки приходят на: ' . esc_html( implode( ', ', blikplus_request_recipients() ) ?: 'адрес не задан' ) . '. '
				. ( blikplus_request_bad_emails() ? 'С ошибкой, заявки на них не придут: ' . esc_html( implode( ', ', blikplus_request_bad_emails() ) ) . '. ' : '' )
				. 'Капча ' . ( blikplus_captcha_key() ? 'включена' : 'выключена' ) . '.',
			'sections'    => blikplus_requests_sections(),
			'defaults'    => array( 'keep_months' => 12 ),
			'form_values' => static fn(): array => blikplus_requests_settings(),
		);
		return $pages;
	}
);

/*
 * ---------------------------------------------------------------------------
 * Список заявок
 * ---------------------------------------------------------------------------
 */

add_filter(
	'manage_' . BLIKPLUS_REQUEST_TYPE . '_posts_columns',
	static function ( array $columns ): array {
		return array(
			'cb'          => $columns['cb'] ?? '<input type="checkbox">',
			'title'       => 'Кто',
			'blik_phone'  => 'Телефон и почта',
			'blik_form'   => 'Форма',
			'blik_file'   => 'Файл',
			'blik_status' => 'Статус',
			'blik_mail'   => 'Письмо',
			'date'        => 'Получена',
		);
	}
);

add_action(
	'manage_' . BLIKPLUS_REQUEST_TYPE . '_posts_custom_column',
	static function ( string $column, int $id ): void {
		switch ( $column ) {
			case 'blik_phone':
				$phone = (string) blikplus_request_meta( $id, 'phone' );
				$email = (string) blikplus_request_meta( $id, 'email' );
				if ( $phone ) {
					printf( '<a href="tel:%s">%s</a>', esc_attr( blikplus_phone_to_tel( $phone ) ), esc_html( $phone ) );
				}
				if ( $email ) {
					printf( '<br><a href="mailto:%1$s">%1$s</a>', esc_html( $email ) );
				}
				break;

			case 'blik_form':
				$form = blikplus_request_forms()[ (string) blikplus_request_meta( $id, 'form' ) ] ?? null;
				echo esc_html( $form['title'] ?? '—' );
				$service = (string) blikplus_request_meta( $id, 'service' );
				$voltage = (string) blikplus_request_meta( $id, 'voltage' );
				if ( $service || $voltage ) {
					echo '<br><span class="description">' . esc_html( implode( ', ', array_filter( array( $service, $voltage ) ) ) ) . '</span>';
				}
				break;

			case 'blik_file':
				$file = blikplus_request_meta( $id, 'file' );
				if ( is_array( $file ) && blikplus_request_file_path( $id ) ) {
					printf( '<a href="%s">%s</a>', esc_url( blikplus_request_file_url( $id ) ), esc_html( $file['name'] ) );
				} else {
					echo '—';
				}
				break;

			case 'blik_status':
				$status = (string) blikplus_request_meta( $id, 'status' );
				$status = isset( blikplus_request_statuses()[ $status ] ) ? $status : 'new';
				printf( '<span class="blik-request-status blik-request-status--%s">%s</span>', esc_attr( $status ), esc_html( blikplus_request_statuses()[ $status ] ) );
				break;

			case 'blik_mail':
				$sent = 'sent' === blikplus_request_meta( $id, 'mail' );
				printf(
					'<span class="blik-status blik-status--%s">%s</span>',
					$sent ? 'valid' : 'expired',
					$sent ? 'Отправлено' : 'Не ушло'
				);
				break;
		}
	},
	10,
	2
);

// В колонке «Получена» — просто дата, без «Опубликовано».
add_filter(
	'post_date_column_status',
	static fn( string $status, WP_Post $post ): string => BLIKPLUS_REQUEST_TYPE === $post->post_type ? '' : $status,
	10,
	2
);

// Без «Свойств» и «Просмотра»: заявку не правят и на сайте её нет.
add_filter(
	'post_row_actions',
	static function ( array $actions, WP_Post $post ): array {
		if ( BLIKPLUS_REQUEST_TYPE === $post->post_type ) {
			unset( $actions['inline hide-if-no-js'], $actions['view'] );
			if ( isset( $actions['edit'] ) ) {
				$actions['edit'] = sprintf( '<a href="%s">Открыть</a>', esc_url( (string) get_edit_post_link( $post->ID ) ) );
			}
		}
		return $actions;
	},
	10,
	2
);

// Новые заявки — жирным, закрытые — бледнее.
add_filter(
	'post_class',
	static function ( array $classes, $css_class, int $post_id ): array {
		if ( is_admin() && BLIKPLUS_REQUEST_TYPE === get_post_type( $post_id ) ) {
			$status    = (string) blikplus_request_meta( $post_id, 'status' );
			$classes[] = 'blik-request-row--' . ( $status ? $status : 'new' );
		}
		return $classes;
	},
	10,
	3
);

// Фильтр по статусу над списком: «Новая (3) | В работе (1) | Закрыта (5)».
add_filter(
	'views_edit-' . BLIKPLUS_REQUEST_TYPE,
	static function ( array $views ): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- только фильтр списка.
		$current = isset( $_GET['blik_status'] ) ? sanitize_key( wp_unslash( $_GET['blik_status'] ) ) : '';
		foreach ( blikplus_request_statuses() as $status => $label ) {
			$count = blikplus_request_count( $status );
			if ( ! $count ) {
				continue;
			}
			$views[ 'blik-' . $status ] = sprintf(
				'<a href="%1$s"%2$s>%3$s <span class="count">(%4$d)</span></a>',
				esc_url( add_query_arg( 'blik_status', $status, admin_url( 'edit.php?post_type=' . BLIKPLUS_REQUEST_TYPE ) ) ),
				$current === $status ? ' class="current" aria-current="page"' : '',
				esc_html( $label ),
				$count
			);
		}
		if ( $current && isset( $views['all'] ) ) {
			$views['all'] = str_replace( array( ' class="current"', ' aria-current="page"' ), '', $views['all'] );
		}
		unset( $views['publish'], $views['mine'] ); // «Опубликованные» и «Мои» для заявок не имеют смысла.
		return $views;
	}
);

add_action(
	'pre_get_posts',
	static function ( WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() || BLIKPLUS_REQUEST_TYPE !== $query->get( 'post_type' ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- только фильтр списка.
		$status = isset( $_GET['blik_status'] ) ? sanitize_key( wp_unslash( $_GET['blik_status'] ) ) : '';
		if ( isset( blikplus_request_statuses()[ $status ] ) ) {
			$query->set( 'meta_key', BLIKPLUS_REQUEST_META . 'status' ); // phpcs:ignore WordPress.DB.SlowDBQuery -- заявок немного.
			$query->set( 'meta_value', $status ); // phpcs:ignore WordPress.DB.SlowDBQuery
		}
	}
);

/**
 * Сколько заявок с этим статусом (без корзины).
 */
function blikplus_request_count( string $status ): int {
	$query = new WP_Query(
		array(
			'post_type'              => BLIKPLUS_REQUEST_TYPE,
			'post_status'            => 'publish',
			'posts_per_page'         => 1,
			'fields'                 => 'ids',
			'meta_key'               => BLIKPLUS_REQUEST_META . 'status', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'             => $status, // phpcs:ignore WordPress.DB.SlowDBQuery
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);
	return (int) $query->found_posts;
}

// Счётчик новых заявок в меню.
add_action(
	'admin_menu',
	static function (): void {
		global $menu;

		$count = blikplus_request_count( 'new' );
		if ( ! $count ) {
			return;
		}
		foreach ( (array) $menu as $index => $item ) {
			if ( ( $item[2] ?? '' ) === 'edit.php?post_type=' . BLIKPLUS_REQUEST_TYPE ) {
				$menu[ $index ][0] .= sprintf( // phpcs:ignore WordPress.WP.GlobalVariablesOverride
					' <span class="awaiting-mod count-%1$d"><span class="pending-count" aria-hidden="true">%1$d</span><span class="screen-reader-text">%2$s</span></span>',
					$count,
					esc_html( sprintf( 'новых: %d', $count ) )
				);
			}
		}
	},
	999
);

/*
 * ---------------------------------------------------------------------------
 * Карточка заявки
 * ---------------------------------------------------------------------------
 */

add_action(
	'add_meta_boxes_' . BLIKPLUS_REQUEST_TYPE,
	static function (): void {
		remove_meta_box( 'submitdiv', BLIKPLUS_REQUEST_TYPE, 'side' );
		add_meta_box( 'blikplus-request', 'Заявка', 'blikplus_render_request_box', BLIKPLUS_REQUEST_TYPE, 'normal', 'high' );
		add_meta_box( 'blikplus-request-status', 'Обработка', 'blikplus_render_request_status_box', BLIKPLUS_REQUEST_TYPE, 'side', 'high' );
	}
);

/**
 * Ссылка на скачивание файла заявки (только из админки, с проверкой прав).
 */
function blikplus_request_file_url( int $id ): string {
	return wp_nonce_url(
		admin_url( 'admin-post.php?action=blikplus_request_file&request=' . $id ),
		'blikplus_request_file_' . $id
	);
}

/**
 * Основной блок: все поля заявки.
 */
function blikplus_render_request_box( WP_Post $post ): void {
	$id     = $post->ID;
	$type   = (string) blikplus_request_meta( $id, 'form' );
	$form   = blikplus_request_forms()[ $type ] ?? blikplus_request_forms()['estimate'];
	$fields = blikplus_request_fields();
	$rows   = array();

	foreach ( $form['fields'] as $key ) {
		if ( 'message' === $key ) {
			continue;
		}
		$value = (string) blikplus_request_meta( $id, $key );
		if ( '' === $value ) {
			$rows[ $fields[ $key ]['label'] ] = '<span class="description">—</span>';
		} elseif ( 'phone' === $key ) {
			$rows[ $fields[ $key ]['label'] ] = sprintf( '<a href="tel:%s">%s</a>', esc_attr( blikplus_phone_to_tel( $value ) ), esc_html( $value ) );
		} elseif ( 'email' === $key ) {
			$rows[ $fields[ $key ]['label'] ] = sprintf( '<a href="mailto:%1$s">%1$s</a>', esc_html( $value ) );
		} else {
			$rows[ $fields[ $key ]['label'] ] = esc_html( $value );
		}
	}

	$message                  = (string) blikplus_request_meta( $id, 'message' );
	$rows[ $form['message'] ] = '' !== $message ? nl2br( esc_html( $message ) ) : '<span class="description">—</span>';

	if ( $form['file'] ) {
		$file = blikplus_request_meta( $id, 'file' );
		if ( is_array( $file ) && blikplus_request_file_path( $id ) ) {
			$rows['Файл'] = sprintf(
				'<a class="button" href="%s">Скачать «%s»</a> <span class="description">%s</span>',
				esc_url( blikplus_request_file_url( $id ) ),
				esc_html( $file['name'] ),
				esc_html( blikplus_file_size( (int) $file['size'] ) )
			);
		} elseif ( blikplus_request_meta( $id, 'file_error' ) ) {
			$rows['Файл'] = '<span class="blik-status blik-status--expired">' . esc_html( (string) blikplus_request_meta( $id, 'file_error' ) ) . '</span>';
		} else {
			$rows['Файл'] = '<span class="description">не приложен</span>';
		}
	}
	?>
	<table class="form-table blik-request" role="presentation">
		<tbody>
			<?php foreach ( $rows as $label => $html ) : ?>
				<tr>
					<th scope="row"><?php echo esc_html( $label ); ?></th>
					<td><?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- собрано с экранированием выше. ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

/**
 * Боковой блок: статус, письмо, согласие, служебные сведения, кнопки.
 */
function blikplus_render_request_status_box( WP_Post $post ): void {
	$id      = $post->ID;
	$status  = (string) blikplus_request_meta( $id, 'status' );
	$consent = blikplus_request_meta( $id, 'consent' );
	$mail    = (string) blikplus_request_meta( $id, 'mail' );
	$page    = (string) blikplus_request_meta( $id, 'page' );
	$captcha = array(
		'ok'          => 'пройдена',
		'unavailable' => 'сервис Яндекса не ответил, заявка пропущена',
		'off'         => 'выключена',
	)[ (string) blikplus_request_meta( $id, 'captcha' ) ] ?? '—';

	wp_nonce_field( 'blikplus_request_status', 'blikplus_request_status_nonce' );
	?>
	<input type="hidden" name="post_status" value="<?php echo esc_attr( $post->post_status ); ?>">
	<p>
		<label class="blik-label" for="blik-request-status">Статус</label>
		<select id="blik-request-status" name="blik_request_status" class="widefat">
			<?php foreach ( blikplus_request_statuses() as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>"<?php selected( $status ? $status : 'new', $value ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
	</p>
	<p><button type="submit" name="save" class="button button-primary">Сохранить статус</button></p>

	<ul class="blik-request-meta">
		<li><strong>Получена:</strong> <?php echo esc_html( wp_date( 'j F Y, H:i', (int) get_post_timestamp( $post ) ) ); ?></li>
		<li>
			<strong>Письмо:</strong>
			<?php if ( 'sent' === $mail ) : ?>
				отправлено на <?php echo esc_html( (string) blikplus_request_meta( $id, 'mail_to' ) ); ?>
			<?php else : ?>
				<span class="blik-status blik-status--expired">не ушло</span>
				<?php echo esc_html( (string) blikplus_request_meta( $id, 'mail_error' ) ); ?>
			<?php endif; ?>
		</li>
		<?php if ( is_array( $consent ) && ! empty( $consent['time'] ) ) : ?>
			<li>
				<strong>Согласие на обработку ПД:</strong> дано <?php echo esc_html( wp_date( 'j F Y, H:i', (int) $consent['time'] ) ); ?>
				<?php if ( ! empty( $consent['url'] ) ) : ?>
					(<a href="<?php echo esc_url( $consent['url'] ); ?>" target="_blank">текст</a><?php echo ! empty( $consent['version'] ) ? esc_html( ', редакция от ' . mysql2date( 'j.m.Y', $consent['version'] ) ) : ''; ?>)
				<?php endif; ?>
			</li>
		<?php endif; ?>
		<?php if ( $page ) : ?>
			<li><strong>Страница:</strong> <a href="<?php echo esc_url( $page ); ?>" target="_blank"><?php echo esc_html( (string) wp_parse_url( $page, PHP_URL_PATH ) ); ?></a></li>
		<?php endif; ?>
		<li><strong>Капча:</strong> <?php echo esc_html( $captcha ); ?></li>
		<li><strong>IP:</strong> <?php echo esc_html( (string) blikplus_request_meta( $id, 'ip' ) ); ?></li>
	</ul>

	<?php if ( current_user_can( 'delete_post', $id ) ) : ?>
		<p><a class="submitdelete deletion" href="<?php echo esc_url( (string) get_delete_post_link( $id ) ); ?>">Удалить в корзину</a></p>
	<?php endif; ?>
	<p class="description">Обработанные заявки удаляйте: персональные данные не должны храниться дольше, чем нужно.</p>
	<?php
}

add_action(
	'save_post_' . BLIKPLUS_REQUEST_TYPE,
	static function ( int $id ): void {
		if ( ! isset( $_POST['blikplus_request_status_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['blikplus_request_status_nonce'] ) ), 'blikplus_request_status' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		$status = isset( $_POST['blik_request_status'] ) ? sanitize_key( wp_unslash( $_POST['blik_request_status'] ) ) : '';
		if ( isset( blikplus_request_statuses()[ $status ] ) ) {
			update_post_meta( $id, BLIKPLUS_REQUEST_META . 'status', $status );
		}
	}
);

// После сохранения — «Статус сохранён», а не «Запись обновлена. Просмотреть».
add_filter(
	'post_updated_messages',
	static function ( array $messages ): array {
		$messages[ BLIKPLUS_REQUEST_TYPE ] = array_fill( 0, 11, '' );
		$messages[ BLIKPLUS_REQUEST_TYPE ][1] = 'Статус сохранён.';
		$messages[ BLIKPLUS_REQUEST_TYPE ][4] = 'Статус сохранён.';
		return $messages;
	}
);

/*
 * ---------------------------------------------------------------------------
 * Скачивание файла ТЗ
 * ---------------------------------------------------------------------------
 */

add_action(
	'admin_post_blikplus_request_file',
	static function (): void {
		$id = isset( $_GET['request'] ) ? absint( $_GET['request'] ) : 0;
		check_admin_referer( 'blikplus_request_file_' . $id );

		if ( ! $id || BLIKPLUS_REQUEST_TYPE !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			wp_die( 'Нет доступа к файлу.', 'Нет доступа', array( 'response' => 403 ) );
		}

		$file = blikplus_request_meta( $id, 'file' );
		$path = blikplus_request_file_path( $id );
		if ( ! is_array( $file ) || ! $path ) {
			wp_die( 'Файл не найден: возможно, заявку уже удалили.', 'Нет файла', array( 'response' => 404 ) );
		}

		$name  = (string) $file['name'];
		$ascii = 'zayavka-' . $id . '.' . pathinfo( $name, PATHINFO_EXTENSION ); // Для старых браузеров без filename*.

		nocache_headers();
		header( 'Content-Type: application/octet-stream' );
		header( 'Content-Disposition: attachment; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode( $name ) );
		header( 'Content-Length: ' . filesize( $path ) );
		header( 'X-Content-Type-Options: nosniff' );
		readfile( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}
);

// Стили админки темы — и на экранах заявок.
add_action(
	'admin_enqueue_scripts',
	static function (): void {
		$screen = get_current_screen();
		if ( $screen && BLIKPLUS_REQUEST_TYPE === $screen->post_type ) {
			wp_enqueue_style( 'blikplus-admin', BLIKPLUS_URI . '/assets/css/admin.css', array(), blikplus_asset_version( 'assets/css/admin.css' ) );
		}
	}
);
