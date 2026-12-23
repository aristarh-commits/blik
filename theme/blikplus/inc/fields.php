<?php
/**
 * Свои поля в админке без плагинов: отрисовка, проверка, сохранение, чтение.
 *
 * Поля описываются массивами (inc/content-fields.php, inc/company-settings.php):
 *   key, type, label, help, placeholder и параметры типа.
 * Типы: text, email, textarea, number, date, select, checkbox, posts (галочки
 * с записями другого раздела), media (один файл), gallery (несколько фото),
 * rows (таблица строк с колонками), coords (точка на карте «широта, долгота»).
 *
 * В шаблонах значения читаются через blikplus_meta( 'ключ' ).
 */

defined( 'ABSPATH' ) || exit;

const BLIKPLUS_META_PREFIX = '_blik_';

/**
 * Поле с параметрами по умолчанию.
 */
function blikplus_field_normalize( array $field ): array {
	return $field + array(
		'type'        => 'text',
		'label'       => '',
		'help'        => '',
		'placeholder' => '',
		'options'     => array(),
		'columns'     => array(),
		'library'     => '',
		'post_type'   => '',
		'min'         => null,
		'max'         => null,
		'step'        => null,
		'suffix'      => '',
		'wide'        => false,
	);
}

/**
 * Пустое ли значение: такие не храним в базе.
 *
 * @param mixed $value Значение.
 */
function blikplus_field_is_empty( $value ): bool {
	return null === $value || '' === $value || array() === $value;
}

/**
 * Ошибки ввода текущего сохранения. Показываются уведомлением после перезагрузки.
 *
 * @param string|null $label   Название поля; null — вернуть накопленные ошибки.
 * @param string      $message Что не так.
 * @return string[]
 */
function blikplus_field_errors( ?string $label = null, string $message = '' ): array {
	static $errors = array();
	if ( null !== $label ) {
		$errors[] = sprintf( '«%s»: %s', $label, $message );
	}
	return $errors;
}

/**
 * Проверка и очистка значения из формы.
 *
 * @param array $field Поле.
 * @param mixed $raw   Значение из $_POST (уже без слешей).
 * @return mixed Чистое значение; '' или array() — пусто; null — ввод с ошибкой
 *               (ошибка записана в blikplus_field_errors, прежнее значение не трогаем).
 */
function blikplus_field_sanitize( array $field, $raw ) {
	$field = blikplus_field_normalize( $field );

	switch ( $field['type'] ) {
		case 'textarea':
			return is_scalar( $raw ) ? trim( sanitize_textarea_field( (string) $raw ) ) : '';

		case 'email':
			$email = is_scalar( $raw ) ? sanitize_email( (string) $raw ) : '';
			if ( '' === $email && is_scalar( $raw ) && '' !== trim( (string) $raw ) ) {
				blikplus_field_errors( $field['label'], 'адрес почты записан с ошибкой.' );
				return null;
			}
			return $email;

		case 'number':
			$value = is_scalar( $raw ) ? str_replace( array( ' ', ',' ), array( '', '.' ), trim( (string) $raw ) ) : '';
			if ( '' === $value ) {
				return '';
			}
			if ( ! is_numeric( $value ) ) {
				blikplus_field_errors( $field['label'], 'нужно число.' );
				return null;
			}
			$number = 0 + $value;
			if ( ( null !== $field['min'] && $number < $field['min'] ) || ( null !== $field['max'] && $number > $field['max'] ) ) {
				blikplus_field_errors( $field['label'], sprintf( 'число должно быть от %s до %s.', $field['min'], $field['max'] ) );
				return null;
			}
			return (string) $number;

		case 'date':
			$value = is_scalar( $raw ) ? trim( (string) $raw ) : '';
			if ( '' === $value ) {
				return '';
			}
			$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $value );
			if ( ! $date || $date->format( 'Y-m-d' ) !== $value ) {
				blikplus_field_errors( $field['label'], 'дата не распознана.' );
				return null;
			}
			return $value;

		case 'select':
			$value = is_scalar( $raw ) ? (string) $raw : '';
			return array_key_exists( $value, $field['options'] ) ? $value : '';

		case 'checkbox':
			return ! empty( $raw ) ? '1' : '';

		case 'posts':
			$ids = array_filter( array_map( 'absint', (array) $raw ) );
			$ids = array_filter( $ids, static fn( int $id ): bool => get_post_type( $id ) === $field['post_type'] );
			return array_values( array_unique( $ids ) );

		case 'media':
			$id = is_scalar( $raw ) ? absint( $raw ) : 0;
			return $id && 'attachment' === get_post_type( $id ) ? $id : '';

		case 'gallery':
			$ids = is_array( $raw ) ? $raw : explode( ',', (string) $raw );
			$ids = array_filter( array_map( 'absint', $ids ) );
			$ids = array_filter( $ids, static fn( int $id ): bool => wp_attachment_is_image( $id ) );
			return array_values( array_unique( $ids ) );

		case 'rows':
			$rows = array();
			foreach ( (array) $raw as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$clean = array();
				foreach ( $field['columns'] as $column ) {
					$column               = blikplus_field_normalize( $column );
					$cell                 = $row[ $column['key'] ] ?? '';
					$clean[ $column['key'] ] = 'textarea' === $column['type']
						? trim( sanitize_textarea_field( is_scalar( $cell ) ? (string) $cell : '' ) )
						: trim( sanitize_text_field( is_scalar( $cell ) ? (string) $cell : '' ) );
				}
				if ( implode( '', $clean ) !== '' ) {
					$rows[] = $clean;
				}
			}
			return $rows;

		case 'coords':
			$value = is_scalar( $raw ) ? trim( (string) $raw ) : '';
			if ( '' === $value ) {
				return '';
			}
			if ( preg_match( '/^(-?\d+(?:[.,]\d+)?)[\s,;]+(-?\d+(?:[.,]\d+)?)$/', $value, $m ) ) {
				$lat = (float) str_replace( ',', '.', $m[1] );
				$lng = (float) str_replace( ',', '.', $m[2] );
				if ( abs( $lat ) <= 90 && abs( $lng ) <= 180 ) {
					return sprintf( '%.6F, %.6F', $lat, $lng );
				}
			}
			blikplus_field_errors( $field['label'], 'нужны два числа «широта, долгота», например 48.786100, 44.779700.' );
			return null;

		default:
			return is_scalar( $raw ) ? trim( sanitize_text_field( (string) $raw ) ) : '';
	}
}

/**
 * Значение из базы в удобном для шаблона виде.
 *
 * @param array $field Поле.
 * @param mixed $value Сохранённое значение.
 * @return mixed
 */
function blikplus_field_value( array $field, $value ) {
	switch ( $field['type'] ?? 'text' ) {
		case 'checkbox':
			return (bool) $value;
		case 'media':
			// Файл могли удалить из медиатеки — тогда поля как будто нет.
			$id = absint( $value );
			return $id && 'attachment' === get_post_type( $id ) ? $id : 0;
		case 'gallery':
			$ids = array_filter( array_map( 'absint', (array) $value ) );
			return array_values( array_filter( $ids, static fn( int $id ): bool => 'attachment' === get_post_type( $id ) ) );
		case 'posts':
			return array_values( array_filter( array_map( 'absint', (array) $value ) ) );
		case 'rows':
			return is_array( $value ) ? $value : array();
		default:
			return is_scalar( $value ) ? (string) $value : '';
	}
}

/**
 * Размер файла по-русски: «193 Б», «1,2 МБ».
 */
function blikplus_file_size( int $bytes ): string {
	return (string) size_format( $bytes, $bytes < KB_IN_BYTES ? 0 : 1 );
}

/**
 * Превью вложения: картинка или имя файла с размером.
 */
function blikplus_media_preview( int $id ): string {
	if ( ! $id || 'attachment' !== get_post_type( $id ) ) {
		return '';
	}
	if ( wp_attachment_is_image( $id ) ) {
		return wp_get_attachment_image( $id, 'thumbnail', false, array( 'class' => 'blik-media__thumb' ) );
	}

	$path = get_attached_file( $id );
	$size = $path && file_exists( $path ) ? blikplus_file_size( (int) filesize( $path ) ) : '';

	return sprintf(
		'<a class="blik-media__file" href="%1$s" target="_blank" rel="noopener"><span class="dashicons dashicons-media-document" aria-hidden="true"></span>%2$s</a> <span class="description">%3$s</span>',
		esc_url( (string) wp_get_attachment_url( $id ) ),
		esc_html( $path ? wp_basename( $path ) : get_the_title( $id ) ),
		esc_html( (string) $size )
	);
}

/**
 * Отрисовка одного поля.
 *
 * @param array  $field Поле.
 * @param string $name  Имя в форме, например blik[voltage].
 * @param string $id    HTML id.
 * @param mixed  $value Текущее значение (как из blikplus_field_value).
 */
function blikplus_render_field( array $field, string $name, string $id, $value ): void {
	$field   = blikplus_field_normalize( $field );
	$type    = $field['type'];
	$classes = 'blik-field blik-field--' . $type . ( $field['wide'] ? ' blik-field--wide' : '' );
	$help_id = $field['help'] ? $id . '-help' : '';
	$describ = $help_id ? ' aria-describedby="' . esc_attr( $help_id ) . '"' : '';
	$is_set  = in_array( $type, array( 'posts', 'gallery', 'rows', 'checkbox', 'media' ), true );

	echo '<div class="' . esc_attr( $classes ) . '">';

	if ( $is_set && 'checkbox' !== $type ) {
		echo '<fieldset><legend class="blik-label">' . esc_html( $field['label'] ) . '</legend>';
	} elseif ( 'checkbox' !== $type ) {
		echo '<label class="blik-label" for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] ) . '</label>';
	}

	switch ( $type ) {
		case 'textarea':
			printf(
				'<textarea class="widefat" id="%1$s" name="%2$s" rows="3" placeholder="%3$s"%4$s>%5$s</textarea>',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( $field['placeholder'] ),
				$describ, // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано выше.
				esc_textarea( (string) $value )
			);
			break;

		case 'number':
			printf(
				'<span class="blik-number"><input type="text" inputmode="decimal" class="small-text" id="%1$s" name="%2$s" value="%3$s" placeholder="%4$s"%5$s>%6$s</span>',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( str_replace( '.', ',', (string) $value ) ),
				esc_attr( $field['placeholder'] ),
				$describ, // phpcs:ignore WordPress.Security.EscapeOutput
				$field['suffix'] ? ' <span class="blik-suffix">' . esc_html( $field['suffix'] ) . '</span>' : ''
			);
			break;

		case 'date':
			printf(
				'<input type="date" id="%1$s" name="%2$s" value="%3$s"%4$s>',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( (string) $value ),
				$describ // phpcs:ignore WordPress.Security.EscapeOutput
			);
			break;

		case 'select':
			printf( '<select id="%1$s" name="%2$s"%3$s>', esc_attr( $id ), esc_attr( $name ), $describ ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<option value="">— не выбрано —</option>';
			foreach ( $field['options'] as $option_value => $option_label ) {
				printf(
					'<option value="%1$s"%2$s>%3$s</option>',
					esc_attr( (string) $option_value ),
					selected( (string) $value, (string) $option_value, false ),
					esc_html( $option_label )
				);
			}
			echo '</select>';
			break;

		case 'checkbox':
			printf(
				'<label class="blik-check" for="%1$s"><input type="checkbox" id="%1$s" name="%2$s" value="1"%3$s%4$s> %5$s</label>',
				esc_attr( $id ),
				esc_attr( $name ),
				checked( (bool) $value, true, false ),
				$describ, // phpcs:ignore WordPress.Security.EscapeOutput
				esc_html( $field['label'] )
			);
			break;

		case 'posts':
			$posts = get_posts(
				array(
					'post_type'      => $field['post_type'],
					'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
					'posts_per_page' => -1,
					'orderby'        => array(
						'menu_order' => 'ASC',
						'title'      => 'ASC',
					),
				)
			);
			if ( ! $posts ) {
				$type_object = get_post_type_object( $field['post_type'] );
				printf(
					'<p class="description">Пока пусто. Сначала добавьте записи в разделе <a href="%1$s">«%2$s»</a>.</p>',
					esc_url( admin_url( 'post-new.php?post_type=' . $field['post_type'] ) ),
					esc_html( $type_object ? $type_object->labels->name : $field['post_type'] )
				);
				break;
			}
			echo '<ul class="blik-checklist">';
			foreach ( $posts as $item ) {
				$status = 'publish' === $item->post_status ? '' : ' <span class="description">— ' . esc_html( get_post_status_object( $item->post_status )->label ?? $item->post_status ) . '</span>';
				printf(
					'<li><label><input type="checkbox" name="%1$s[]" value="%2$d"%3$s> %4$s</label>%5$s</li>',
					esc_attr( $name ),
					(int) $item->ID,
					checked( in_array( $item->ID, (array) $value, true ), true, false ),
					esc_html( $item->post_title ? $item->post_title : '(без названия)' ),
					$status // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано выше.
				);
			}
			echo '</ul>';
			break;

		case 'media':
			$is_image = 'image' === $field['library'];
			printf(
				'<div class="blik-media" data-blik-media data-library="%1$s" data-title="%2$s" data-button="%3$s">',
				esc_attr( $field['library'] ),
				esc_attr( $field['label'] ),
				esc_attr__( 'Выбрать', 'blikplus' )
			);
			printf( '<input type="hidden" name="%1$s" value="%2$s">', esc_attr( $name ), esc_attr( $value ? (string) $value : '' ) );
			echo '<div class="blik-media__preview" data-blik-media-preview>' . blikplus_media_preview( (int) $value ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в функции.
			printf(
				'<p class="blik-media__actions"><button type="button" class="button" data-blik-media-pick%3$s>%1$s</button> <button type="button" class="button-link button-link-delete" data-blik-media-clear%2$s>%4$s</button></p>',
				esc_html( $is_image ? 'Выбрать фото' : 'Выбрать файл' ),
				$value ? '' : ' hidden',
				$describ, // phpcs:ignore WordPress.Security.EscapeOutput
				esc_html__( 'Убрать', 'blikplus' )
			);
			echo '</div>';
			break;

		case 'gallery':
			$ids = (array) $value;
			printf(
				'<div class="blik-gallery" data-blik-gallery data-title="%1$s" data-button="%2$s">',
				esc_attr( $field['label'] ),
				esc_attr__( 'Добавить в галерею', 'blikplus' )
			);
			printf( '<input type="hidden" name="%1$s" value="%2$s">', esc_attr( $name ), esc_attr( implode( ',', $ids ) ) );
			echo '<ul class="blik-gallery__list" data-blik-gallery-list>';
			foreach ( $ids as $image_id ) {
				if ( ! wp_attachment_is_image( $image_id ) ) {
					continue;
				}
				printf(
					'<li class="blik-gallery__item" data-id="%1$d">%2$s<button type="button" class="blik-gallery__remove" data-blik-gallery-remove aria-label="%3$s">×</button></li>',
					(int) $image_id,
					wp_get_attachment_image( $image_id, 'thumbnail' ),
					esc_attr__( 'Убрать фото из галереи', 'blikplus' )
				);
			}
			echo '</ul>';
			printf( '<p><button type="button" class="button" data-blik-gallery-add%1$s>Добавить фото</button></p>', $describ ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo '</div>';
			break;

		case 'rows':
			$rows = (array) $value;
			if ( ! $rows ) {
				$rows = array( array() );
			}
			$columns = array_map( 'blikplus_field_normalize', $field['columns'] );
			$render_row = static function ( string $index, array $row ) use ( $columns, $name ): string {
				$html = '<tr><td class="blik-rows__handle" title="Перетащите, чтобы поменять порядок"><span class="dashicons dashicons-menu" aria-hidden="true"></span></td>';
				foreach ( $columns as $column ) {
					$cell_name = $name . '[' . $index . '][' . $column['key'] . ']';
					$cell      = (string) ( $row[ $column['key'] ] ?? '' );
					$html     .= '<td>';
					if ( 'textarea' === $column['type'] ) {
						$html .= sprintf(
							'<textarea class="widefat" rows="2" name="%1$s" aria-label="%2$s" placeholder="%3$s">%4$s</textarea>',
							esc_attr( $cell_name ),
							esc_attr( $column['label'] ),
							esc_attr( $column['placeholder'] ),
							esc_textarea( $cell )
						);
					} else {
						$html .= sprintf(
							'<input type="text" class="widefat" name="%1$s" value="%2$s" aria-label="%3$s" placeholder="%4$s">',
							esc_attr( $cell_name ),
							esc_attr( $cell ),
							esc_attr( $column['label'] ),
							esc_attr( $column['placeholder'] )
						);
					}
					$html .= '</td>';
				}
				$html .= '<td class="blik-rows__actions"><button type="button" class="button-link button-link-delete" data-blik-rows-remove aria-label="Удалить строку"><span class="dashicons dashicons-trash" aria-hidden="true"></span></button></td></tr>';
				return $html;
			};

			echo '<div class="blik-rows" data-blik-rows><table class="widefat striped blik-rows__table"><thead><tr><th class="blik-rows__handle-col"><span class="screen-reader-text">Порядок</span></th>';
			foreach ( $columns as $column ) {
				$width = ! empty( $column['width'] ) ? ' style="width:' . esc_attr( $column['width'] ) . '"' : '';
				echo '<th scope="col"' . $width . '>' . esc_html( $column['label'] ) . '</th>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '<th class="blik-rows__actions-col"><span class="screen-reader-text">Удалить</span></th></tr></thead><tbody data-blik-rows-body>';
			foreach ( array_values( $rows ) as $index => $row ) {
				echo $render_row( (string) $index, (array) $row ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в замыкании.
			}
			echo '</tbody></table>';
			echo '<template data-blik-rows-template>' . $render_row( '__i__', array() ) . '</template>'; // phpcs:ignore WordPress.Security.EscapeOutput
			printf(
				'<p><button type="button" class="button" data-blik-rows-add%2$s><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> %1$s</button></p></div>',
				esc_html( $field['add_label'] ?? 'Добавить строку' ),
				$describ // phpcs:ignore WordPress.Security.EscapeOutput
			);
			break;

		default: // text, email, coords.
			printf(
				'<input type="%1$s" class="widefat" id="%2$s" name="%3$s" value="%4$s" placeholder="%5$s"%6$s>',
				'email' === $type ? 'email' : 'text',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( (string) $value ),
				esc_attr( $field['placeholder'] ),
				$describ // phpcs:ignore WordPress.Security.EscapeOutput
			);
	}

	if ( $field['help'] ) {
		echo '<p class="description blik-help" id="' . esc_attr( $help_id ) . '">' . wp_kses( $field['help'], array( 'a' => array( 'href' => true ), 'strong' => array() ) ) . '</p>';
	}

	if ( $is_set && 'checkbox' !== $type ) {
		echo '</fieldset>';
	}
	echo '</div>';
}

/* -------------------------------------------------------------------------
 * Поля записей: метабоксы, сохранение, чтение.
 * ---------------------------------------------------------------------- */

/**
 * Все поля типа записи: ключ → поле.
 *
 * @return array<string, array>
 */
function blikplus_post_fields( string $post_type ): array {
	$fields = array();
	foreach ( blikplus_meta_boxes()[ $post_type ] ?? array() as $box ) {
		foreach ( $box['fields'] as $field ) {
			$fields[ $field['key'] ] = blikplus_field_normalize( $field );
		}
	}
	return $fields;
}

/**
 * Значение поля записи.
 *
 * @param string           $key  Ключ поля без префикса.
 * @param int|WP_Post|null $post Запись; по умолчанию текущая.
 * @return mixed
 */
function blikplus_meta( string $key, $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return null;
	}
	$field = blikplus_post_fields( $post->post_type )[ $key ] ?? array( 'type' => 'text' );
	$multi = 'posts' === $field['type'];
	$value = get_post_meta( $post->ID, BLIKPLUS_META_PREFIX . $key, ! $multi );

	return blikplus_field_value( $field, $value );
}

/**
 * Показывать ли метабокс у этой записи. Метабокс с ключом 'template' — только
 * у страницы с этим шаблоном (например, «Этапы» — у «Как мы работаем»).
 */
function blikplus_box_applies( array $box, WP_Post $post ): bool {
	return empty( $box['template'] ) || get_page_template_slug( $post ) === $box['template'];
}

add_action(
	'add_meta_boxes',
	static function ( string $post_type, $post ): void {
		foreach ( blikplus_meta_boxes()[ $post_type ] ?? array() as $box ) {
			if ( $post instanceof WP_Post && ! blikplus_box_applies( $box, $post ) ) {
				continue;
			}
			add_meta_box(
				'blik-' . $box['id'],
				$box['title'],
				'blikplus_render_meta_box',
				$post_type,
				$box['context'] ?? 'normal',
				$box['priority'] ?? 'default',
				array( 'box' => $box )
			);
		}
	},
	10,
	2
);

/**
 * Содержимое метабокса.
 *
 * @param WP_Post $post Запись.
 * @param array   $meta Аргументы метабокса.
 */
function blikplus_render_meta_box( WP_Post $post, array $meta ): void {
	static $nonce_printed = false;
	if ( ! $nonce_printed ) {
		wp_nonce_field( 'blikplus_save_fields', 'blikplus_fields_nonce' );
		$nonce_printed = true;
	}

	$box = $meta['args']['box'];
	// Сохраняем только показанные метабоксы: поля скрытого не должны стереться.
	echo '<input type="hidden" name="blik_boxes[]" value="' . esc_attr( $box['id'] ) . '">';
	if ( ! empty( $box['intro'] ) ) {
		echo '<p class="blik-intro">' . wp_kses( $box['intro'], array( 'a' => array( 'href' => true ), 'strong' => array() ) ) . '</p>';
	}

	echo '<div class="blik-fields' . ( 'side' === ( $box['context'] ?? 'normal' ) ? ' blik-fields--side' : '' ) . '">';
	foreach ( $box['fields'] as $field ) {
		blikplus_render_field(
			$field,
			'blik[' . $field['key'] . ']',
			'blik-' . $field['key'],
			blikplus_meta( $field['key'], $post )
		);
	}
	echo '</div>';
}

add_action(
	'save_post',
	static function ( int $post_id, WP_Post $post ): void {
		if ( ! isset( $_POST['blikplus_fields_nonce'], $_POST['blik_boxes'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['blikplus_fields_nonce'] ) ), 'blikplus_save_fields' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- каждое поле чистится ниже по своему типу.
		$input = isset( $_POST['blik'] ) && is_array( $_POST['blik'] ) ? wp_unslash( $_POST['blik'] ) : array();
		$shown = array_map( 'sanitize_key', (array) wp_unslash( $_POST['blik_boxes'] ) );

		$fields = array();
		foreach ( blikplus_meta_boxes()[ $post->post_type ] ?? array() as $box ) {
			if ( in_array( $box['id'], $shown, true ) ) {
				foreach ( $box['fields'] as $field ) {
					$fields[ $field['key'] ] = blikplus_field_normalize( $field );
				}
			}
		}

		foreach ( $fields as $key => $field ) {
			$meta_key = BLIKPLUS_META_PREFIX . $key;
			$value    = blikplus_field_sanitize( $field, $input[ $key ] ?? null );

			if ( null === $value ) {
				continue; // Ввод с ошибкой: оставляем прежнее значение.
			}
			if ( 'posts' === $field['type'] ) {
				// Связи храним отдельными строками, чтобы по ним можно было искать.
				delete_post_meta( $post_id, $meta_key );
				foreach ( $value as $related_id ) {
					add_post_meta( $post_id, $meta_key, $related_id );
				}
			} elseif ( blikplus_field_is_empty( $value ) ) {
				delete_post_meta( $post_id, $meta_key );
			} else {
				update_post_meta( $post_id, $meta_key, $value );
			}
		}

		$errors = blikplus_field_errors();
		if ( $errors ) {
			set_transient( 'blikplus_field_errors_' . get_current_user_id(), $errors, MINUTE_IN_SECONDS );
		}
	},
	10,
	2
);

// Ошибки ввода — после перезагрузки страницы редактирования.
add_action(
	'admin_notices',
	static function (): void {
		$key    = 'blikplus_field_errors_' . get_current_user_id();
		$errors = get_transient( $key );
		if ( ! $errors ) {
			return;
		}
		delete_transient( $key );
		echo '<div class="notice notice-error"><p><strong>Эти поля не сохранились, в них осталось прежнее значение:</strong></p><ul class="ul-disc">';
		foreach ( (array) $errors as $error ) {
			echo '<li>' . esc_html( $error ) . '</li>';
		}
		echo '</ul></div>';
	}
);

/**
 * Скрипты и стили полей: только на экранах редактирования разделов темы
 * и на страницах настроек («Данные компании», «Главная страница»).
 */
add_action(
	'admin_enqueue_scripts',
	static function ( string $hook ): void {
		$screen  = get_current_screen();
		$is_post = $screen && 'post' === $screen->base && ( 'page' === $screen->post_type || in_array( $screen->post_type, blikplus_content_types(), true ) );
		$is_list = $screen && 'edit' === $screen->base && in_array( $screen->post_type, blikplus_content_types(), true );

		if ( $is_post || $is_list || blikplus_is_options_screen() || 'index.php' === $hook ) {
			wp_enqueue_style( 'blikplus-admin', BLIKPLUS_URI . '/assets/css/admin.css', array(), blikplus_asset_version( 'assets/css/admin.css' ) );
		}

		if ( $is_post || blikplus_is_options_screen() ) {
			wp_enqueue_media();
			wp_enqueue_script(
				'blikplus-admin',
				BLIKPLUS_URI . '/assets/js/admin.js',
				array( 'jquery', 'jquery-ui-sortable' ),
				blikplus_asset_version( 'assets/js/admin.js' ),
				true
			);
		}
	}
);
