<?php
/**
 * Форма заявки: «Запросить расчёт» (объект, вид работ, класс напряжения, файл ТЗ)
 * или «Консультация» (имя, телефон, вопрос).
 *
 * Приём, защита от спама и письмо — inc/requests.php. С JavaScript форма
 * отправляется фоном и показывает ответ под кнопкой; без него — обычной
 * отправкой с возвратом на эту же страницу (браузер сам проверит поля).
 *
 * @var array $args {
 *     @type string $id     Префикс id полей, чтобы форма могла стоять на странице дважды.
 *     @type string $type   estimate | consult. По умолчанию estimate.
 *     @type string $anchor Якорь блока с формой: к нему вернёт отправка без JavaScript
 *                          и на нём покажется результат. Пусто — форма в модальном окне.
 * }
 */

defined( 'ABSPATH' ) || exit;

$prefix = sanitize_key( $args['id'] ?? 'request' );
$type   = $args['type'] ?? 'estimate';
$forms  = blikplus_request_forms();
$type   = isset( $forms[ $type ] ) ? $type : 'estimate';
$form   = $forms[ $type ];
$anchor = sanitize_key( $args['anchor'] ?? '' );
$has    = static fn( string $key ): bool => in_array( $key, $form['fields'], true );
$field  = static fn( string $name ): string => $prefix . '-' . $name;
$req    = '<span class="field__req" aria-hidden="true">*</span>';

// Куда вернуть после отправки без JavaScript: эта же страница, без прошлого результата.
$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
$home_path   = (string) wp_parse_url( home_url(), PHP_URL_PATH );
$request_uri = '' !== $home_path && str_starts_with( $request_uri, $home_path ) ? substr( $request_uri, strlen( $home_path ) ) : $request_uri;
$return      = remove_query_arg( array( 'request', 'request_fields' ), home_url( $request_uri ) ) . ( $anchor ? '#' . $anchor : '' );
$result      = $anchor ? blikplus_request_result() : null;

$captcha  = blikplus_captcha_key();
$max_size = blikplus_request_max_size();
$max_text = size_format( $max_size, 0 ); // «20 МБ», без «,0».
$exts     = array_keys( blikplus_request_file_types() );
$phone    = blikplus_company_main_phone();
?>
<form class="form" action="<?php echo esc_url( add_query_arg( 'blikplus_request', '1', home_url( '/' ) ) ); ?>" method="post" enctype="multipart/form-data" data-request-form<?php echo $phone ? ' data-phone="' . esc_attr( $phone['display'] ) . '"' : ''; ?><?php echo $captcha ? ' data-captcha="' . esc_attr( $captcha ) . '"' : ''; ?>>
	<input type="hidden" name="form" value="<?php echo esc_attr( $type ); ?>">
	<input type="hidden" name="ts" value="<?php echo esc_attr( blikplus_request_token() ); ?>">
	<input type="hidden" name="return" value="<?php echo esc_attr( $return ); ?>">

	<?php // Ловушка для ботов: людям поле не видно, программы заполняют всё подряд. ?>
	<div class="form__trap" aria-hidden="true">
		<label for="<?php echo esc_attr( $field( 'website' ) ); ?>"><?php esc_html_e( 'Сайт (не заполняйте)', 'blikplus' ); ?></label>
		<input id="<?php echo esc_attr( $field( 'website' ) ); ?>" name="website" type="text" tabindex="-1" autocomplete="off">
	</div>

	<div class="form__row">
		<div class="field">
			<label class="field__label" for="<?php echo esc_attr( $field( 'name' ) ); ?>"><?php esc_html_e( 'Имя', 'blikplus' ); ?> <?php echo $req; // phpcs:ignore WordPress.Security.EscapeOutput ?></label>
			<input class="field__control" id="<?php echo esc_attr( $field( 'name' ) ); ?>" name="name" type="text" autocomplete="name" required maxlength="100">
			<p class="field__error" id="<?php echo esc_attr( $field( 'name-error' ) ); ?>"><?php esc_html_e( 'Укажите, как к вам обращаться', 'blikplus' ); ?></p>
		</div>
		<div class="field">
			<label class="field__label" for="<?php echo esc_attr( $field( 'phone' ) ); ?>"><?php esc_html_e( 'Телефон', 'blikplus' ); ?> <?php echo $req; // phpcs:ignore WordPress.Security.EscapeOutput ?></label>
			<input class="field__control" id="<?php echo esc_attr( $field( 'phone' ) ); ?>" name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="+7 (___) ___-__-__" required maxlength="40" pattern="[0-9+\s\(\)\-\.]{10,}">
			<p class="field__error" id="<?php echo esc_attr( $field( 'phone-error' ) ); ?>"><?php esc_html_e( 'Нужен номер, по которому можно перезвонить', 'blikplus' ); ?></p>
		</div>
	</div>

	<?php if ( $has( 'email' ) ) : ?>
		<div class="form__row">
			<div class="field">
				<label class="field__label" for="<?php echo esc_attr( $field( 'email' ) ); ?>"><?php esc_html_e( 'Эл. почта', 'blikplus' ); ?></label>
				<input class="field__control" id="<?php echo esc_attr( $field( 'email' ) ); ?>" name="email" type="email" autocomplete="email" maxlength="100">
				<p class="field__error" id="<?php echo esc_attr( $field( 'email-error' ) ); ?>"><?php esc_html_e( 'Проверьте адрес почты', 'blikplus' ); ?></p>
			</div>
			<div class="field">
				<label class="field__label" for="<?php echo esc_attr( $field( 'company' ) ); ?>"><?php esc_html_e( 'Организация', 'blikplus' ); ?></label>
				<input class="field__control" id="<?php echo esc_attr( $field( 'company' ) ); ?>" name="company" type="text" autocomplete="organization" maxlength="200">
			</div>
		</div>
	<?php endif; ?>

	<?php if ( $has( 'service' ) ) : ?>
		<div class="form__row">
			<div class="field">
				<label class="field__label" for="<?php echo esc_attr( $field( 'service' ) ); ?>"><?php esc_html_e( 'Вид работ', 'blikplus' ); ?></label>
				<select class="field__control" id="<?php echo esc_attr( $field( 'service' ) ); ?>" name="service">
					<option value=""><?php esc_html_e( 'Выберите', 'blikplus' ); ?></option>
					<?php foreach ( blikplus_request_services() as $service ) : ?>
						<option><?php echo esc_html( $service ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="field">
				<label class="field__label" for="<?php echo esc_attr( $field( 'voltage' ) ); ?>"><?php esc_html_e( 'Класс напряжения', 'blikplus' ); ?></label>
				<select class="field__control" id="<?php echo esc_attr( $field( 'voltage' ) ); ?>" name="voltage">
					<option value=""><?php esc_html_e( 'Выберите', 'blikplus' ); ?></option>
					<?php foreach ( blikplus_request_voltages() as $voltage ) : ?>
						<option><?php echo esc_html( $voltage ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>
	<?php endif; ?>

	<div class="field">
		<label class="field__label" for="<?php echo esc_attr( $field( 'message' ) ); ?>"><?php echo esc_html( $form['message'] ); ?></label>
		<textarea class="field__control" id="<?php echo esc_attr( $field( 'message' ) ); ?>" name="message" rows="4" maxlength="5000" placeholder="<?php echo esc_attr( 'consult' === $type ? __( 'Например: какие документы нужны для техприсоединения ТП 10/0,4 кВ', 'blikplus' ) : __( 'Например: ПС 110/10 кВ для СЭС 60 МВт, Астраханская область, нужен проект и строительство', 'blikplus' ) ); ?>"></textarea>
		<p class="field__error" id="<?php echo esc_attr( $field( 'message-error' ) ); ?>"><?php esc_html_e( 'Слишком длинный текст: сократите до 5000 знаков или приложите файл', 'blikplus' ); ?></p>
	</div>

	<?php if ( $form['file'] ) : ?>
		<div class="field">
			<label class="field__label" for="<?php echo esc_attr( $field( 'file' ) ); ?>"><?php esc_html_e( 'Техническое задание или опросный лист', 'blikplus' ); ?></label>
			<input class="field__control" id="<?php echo esc_attr( $field( 'file' ) ); ?>" name="file" type="file" accept="<?php echo esc_attr( '.' . implode( ',.', $exts ) ); ?>" data-max-size="<?php echo esc_attr( (string) $max_size ); ?>" data-max-label="<?php echo esc_attr( (string) $max_text ); ?>" aria-describedby="<?php echo esc_attr( $field( 'file-hint' ) ); ?>">
			<p class="field__hint" id="<?php echo esc_attr( $field( 'file-hint' ) ); ?>">
				<?php
				/* translators: %s: наибольший размер файла, например «20 МБ» */
				echo esc_html( sprintf( __( 'PDF, DOC, XLS, DWG, ZIP или фото, до %s', 'blikplus' ), $max_text ) );
				?>
			</p>
			<p class="field__error" id="<?php echo esc_attr( $field( 'file-error' ) ); ?>"><?php esc_html_e( 'Такой файл не подходит: нужен PDF, DOC, XLS, DWG, ZIP, RAR, JPG или PNG', 'blikplus' ); ?></p>
		</div>
	<?php endif; ?>

	<div class="form__footer">
		<div class="field">
			<label class="check">
				<input type="checkbox" id="<?php echo esc_attr( $field( 'consent' ) ); ?>" name="consent" value="1" required>
				<span>
					<?php
					printf(
						/* translators: %s: ссылка на текст согласия на обработку персональных данных */
						esc_html__( 'Даю %s', 'blikplus' ),
						'<a href="' . esc_url( blikplus_page_link( 'personal-data-consent' ) ) . '" target="_blank">' . esc_html__( 'согласие на обработку персональных данных', 'blikplus' ) . blikplus_new_tab_note() . '</a>'
					);
					?>
				</span>
			</label>
			<p class="field__error" id="<?php echo esc_attr( $field( 'consent-error' ) ); ?>"><?php esc_html_e( 'Без согласия мы не можем принять заявку', 'blikplus' ); ?></p>
		</div>

		<?php if ( $captcha ) : ?>
			<div class="form__captcha" data-captcha-box></div>
			<noscript><p class="notice notice--error"><?php esc_html_e( 'Форму защищает капча: для отправки включите JavaScript или позвоните нам.', 'blikplus' ); ?></p></noscript>
		<?php endif; ?>

		<button class="btn btn--primary" type="submit">
			<span data-submit-label><?php echo esc_html( 'consult' === $type ? __( 'Жду звонка', 'blikplus' ) : __( 'Отправить заявку', 'blikplus' ) ); ?></span>
			<?php echo blikplus_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</button>

		<p class="notice<?php echo $result && ! $result['ok'] ? ' notice--error' : ''; ?>" role="status" tabindex="-1" data-form-status<?php echo $result ? '' : ' hidden'; ?>><?php echo $result ? esc_html( $result['message'] ) : ''; ?></p>

		<p class="form__note">
			<?php
			printf(
				/* translators: 1: звёздочка, 2: ссылка на политику обработки персональных данных */
				esc_html__( 'Поля со звёздочкой %1$s обязательны. Как мы храним и используем данные — в %2$s.', 'blikplus' ),
				'<span class="field__req">*</span>',
				'<a href="' . esc_url( blikplus_page_link( 'privacy-policy' ) ) . '" target="_blank">' . esc_html__( 'политике обработки персональных данных', 'blikplus' ) . blikplus_new_tab_note() . '</a>'
			);
			if ( $captcha ) {
				echo ' ';
				printf(
					/* translators: %s: ссылка на условия обработки данных сервисом SmartCaptcha */
					esc_html__( 'Форму защищает от спама Яндекс SmartCaptcha (%s).', 'blikplus' ),
					'<a href="https://yandex.ru/legal/smartcaptcha_notice/" target="_blank" rel="noopener">' . esc_html__( 'условия обработки данных', 'blikplus' ) . blikplus_new_tab_note() . '</a>'
				);
			}
			?>
		</p>
	</div>
</form>
