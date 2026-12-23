<?php
/**
 * Страницы настроек в админке («Данные компании», «Главная страница»):
 * регистрация, меню, форма, проверка и сохранение. Поля — из inc/fields.php.
 *
 * Страница описывается массивом и добавляется фильтром blikplus_options_pages:
 *   option     — имя настройки в базе;
 *   slug       — адрес страницы в админке (admin.php?page=…);
 *   parent     — slug родительского пункта меню; пусто — пункт верхнего уровня;
 *   page_title, menu_title, icon, position, lead;
 *   sections   — блоки полей: [ [ 'title', 'intro', 'fields' ], … ];
 *   defaults   — значения по умолчанию: ключ → значение (для формы и сохранения);
 *   form_values — необязательно: функция, готовящая значения для формы.
 *
 * Править может и редактор, не только администратор (права edit_pages).
 */

defined( 'ABSPATH' ) || exit;

const BLIKPLUS_OPTIONS_CAP = 'edit_pages';

/**
 * Все страницы настроек темы.
 *
 * @return array<string, array> slug → страница.
 */
function blikplus_options_pages(): array {
	$pages = array();
	foreach ( (array) apply_filters( 'blikplus_options_pages', array() ) as $page ) {
		$pages[ $page['slug'] ] = $page;
	}
	return $pages;
}

/**
 * Поля страницы: ключ → поле.
 *
 * @param array $sections Блоки полей.
 * @return array<string, array>
 */
function blikplus_options_fields( array $sections ): array {
	$fields = array();
	foreach ( $sections as $section ) {
		foreach ( $section['fields'] as $field ) {
			$fields[ $field['key'] ] = blikplus_field_normalize( $field );
		}
	}
	return $fields;
}

/**
 * Сохранённые значения настройки — только известные поля.
 *
 * @param string $option   Имя настройки.
 * @param array  $sections Блоки полей.
 */
function blikplus_options_saved( string $option, array $sections ): array {
	$saved = get_option( $option );
	return is_array( $saved ) ? array_intersect_key( $saved, blikplus_options_fields( $sections ) ) : array();
}

/**
 * Открыта ли сейчас одна из страниц настроек темы.
 */
function blikplus_is_options_screen(): bool {
	// phpcs:ignore WordPress.Security.NonceVerification -- только определяем экран.
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	return is_admin() && '' !== $page && isset( blikplus_options_pages()[ $page ] );
}

add_action(
	'admin_init',
	static function (): void {
		foreach ( blikplus_options_pages() as $page ) {
			register_setting(
				$page['option'],
				$page['option'],
				array(
					'type'              => 'array',
					'default'           => array(),
					'sanitize_callback' => static function ( $input ) use ( $page ): array {
						static $reported = array();

						$input = is_array( $input ) ? $input : array();
						$old   = get_option( $page['option'] );
						$old   = is_array( $old ) && $old ? $old : $page['defaults'];
						$clean = array();
						foreach ( blikplus_options_fields( $page['sections'] ) as $key => $field ) {
							$value = blikplus_field_sanitize( $field, $input[ $key ] ?? null );
							// Ввод с ошибкой — оставляем прежнее значение.
							$clean[ $key ] = null === $value ? ( $old[ $key ] ?? '' ) : $value;
						}

						// WordPress вызывает проверку дважды при первом сохранении — не дублируем ошибки.
						foreach ( array_diff( array_unique( blikplus_field_errors() ), $reported ) as $error ) {
							add_settings_error( $page['option'], 'blikplus-field', $error . ' Оставлено прежнее значение.' );
							$reported[] = $error;
						}
						return $clean;
					},
				)
			);

			add_filter( 'option_page_capability_' . $page['option'], static fn(): string => BLIKPLUS_OPTIONS_CAP );
		}
	}
);

add_action(
	'admin_menu',
	static function (): void {
		$pages = blikplus_options_pages();

		foreach ( $pages as $page ) {
			if ( empty( $page['parent'] ) ) {
				add_menu_page(
					$page['page_title'],
					$page['menu_title'],
					BLIKPLUS_OPTIONS_CAP,
					$page['slug'],
					static fn() => blikplus_render_options_page( $page ),
					$page['icon'] ?? 'dashicons-admin-generic',
					$page['position'] ?? null
				);
				// Первый подпункт — сама страница, но со своим названием.
				add_submenu_page( $page['slug'], $page['page_title'], $page['submenu_title'] ?? $page['menu_title'], BLIKPLUS_OPTIONS_CAP, $page['slug'] );
			}
		}

		foreach ( $pages as $page ) {
			if ( ! empty( $page['parent'] ) ) {
				add_submenu_page(
					$page['parent'],
					$page['page_title'],
					$page['menu_title'],
					BLIKPLUS_OPTIONS_CAP,
					$page['slug'],
					static fn() => blikplus_render_options_page( $page )
				);
			}
		}
	}
);

/**
 * Страница настроек: блоки полей и кнопка «Сохранить».
 *
 * @param array $page Страница.
 */
function blikplus_render_options_page( array $page ): void {
	if ( ! current_user_can( BLIKPLUS_OPTIONS_CAP ) ) {
		return;
	}

	// Пока страницу не сохраняли, в полях — значения по умолчанию из темы.
	$values = isset( $page['form_values'] ) && is_callable( $page['form_values'] )
		? call_user_func( $page['form_values'] )
		: array_replace( $page['defaults'], blikplus_options_saved( $page['option'], $page['sections'] ) );
	?>
	<div class="wrap blik-settings">
		<h1><?php echo esc_html( $page['page_title'] ); ?></h1>
		<?php if ( ! empty( $page['lead'] ) ) : ?>
			<p class="blik-settings__lead"><?php echo wp_kses( $page['lead'], array( 'a' => array( 'href' => true ) ) ); ?></p>
		<?php endif; ?>
		<?php settings_errors( $page['option'] ); ?>

		<form method="post" action="options.php" novalidate>
			<?php settings_fields( $page['option'] ); ?>

			<?php foreach ( $page['sections'] as $index => $section ) : ?>
				<div class="postbox">
					<div class="postbox-header"><h2 id="<?php echo esc_attr( $page['slug'] . '-section-' . $index ); ?>"><?php echo esc_html( $section['title'] ); ?></h2></div>
					<div class="inside">
						<?php if ( ! empty( $section['intro'] ) ) : ?>
							<p class="blik-intro"><?php echo wp_kses( $section['intro'], array( 'a' => array( 'href' => true ), 'strong' => array() ) ); ?></p>
						<?php endif; ?>
						<div class="blik-fields">
							<?php
							foreach ( $section['fields'] as $field ) {
								$field = blikplus_field_normalize( $field );
								blikplus_render_field(
									$field,
									$page['option'] . '[' . $field['key'] . ']',
									'blik-' . $page['slug'] . '-' . $field['key'],
									blikplus_field_value( $field, $values[ $field['key'] ] ?? '' )
								);
							}
							?>
						</div>
					</div>
				</div>
			<?php endforeach; ?>

			<?php submit_button( 'Сохранить' ); ?>
		</form>
	</div>
	<?php
}

// После сохранения — «Сохранено» (страницы не в разделе «Настройки», сами WordPress его не покажет).
add_action(
	'admin_notices',
	static function (): void {
		if ( ! blikplus_is_options_screen() ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification -- только показ сообщения.
		$page = blikplus_options_pages()[ sanitize_key( wp_unslash( $_GET['page'] ) ) ];
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['settings-updated'] ) && ! get_settings_errors( $page['option'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>Сохранено. Изменения уже на сайте.</p></div>';
		}
	}
);
