<?php
/**
 * Заявки с сайта: формы «Запросить расчёт» и «Консультация».
 *
 * Как устроено:
 * - форма (template-parts/forms/request.php) отправляется на главную
 *   с ?blikplus_request=1: с JavaScript — фоном (ответ JSON), без него —
 *   обычной отправкой с возвратом на ту же страницу;
 * - сервер проверяет поля и защиту от спама: скрытое поле-ловушку, подписанную
 *   метку времени (не быстрее 3 секунд и не старше 2 суток), не больше
 *   5 заявок в час с одного IP и Яндекс SmartCaptcha, если ключи заданы;
 * - заявка сохраняется в админке («Заявки»), файл ТЗ — в закрытую папку
 *   под случайным именем; скачать его можно только из админки;
 * - письмо уходит на «Почту для заявок» (пусто — на почту компании). Если
 *   письмо не ушло, заявка всё равно остаётся в админке. Надёжнее слать через
 *   SMTP-ящик — его задают константы в wp-config.php (см. phpmailer_init ниже);
 * - раз в сутки заявки старше срока из настроек удаляются вместе с файлами.
 *
 * Админка заявок, скачивание файла и настройки — inc/requests-admin.php.
 */

defined( 'ABSPATH' ) || exit;

const BLIKPLUS_REQUEST_TYPE   = 'blik_request';
const BLIKPLUS_REQUEST_OPTION = 'blikplus_requests';
const BLIKPLUS_REQUEST_META   = '_blik_req_';
const BLIKPLUS_REQUEST_LIMIT  = 5;       // Заявок в час с одного IP.
const BLIKPLUS_REQUEST_MIN_S  = 3;       // Быстрее люди форму не заполняют.
const BLIKPLUS_REQUEST_MAX_S  = 172800;  // 2 суток: дольше страницу не держат открытой.
const BLIKPLUS_REQUEST_FILE   = 20 * MB_IN_BYTES;
const BLIKPLUS_REQUEST_ATTACH = 10 * MB_IN_BYTES; // Больше — в письмо не вкладываем, только ссылка.
const BLIKPLUS_CAPTCHA_HOST   = 'https://smartcaptcha.cloud.yandex.ru';

/*
 * ---------------------------------------------------------------------------
 * Формы и поля
 * ---------------------------------------------------------------------------
 */

/**
 * Виды форм. Поля — ключи из blikplus_request_fields().
 *
 * @return array<string, array{title: string, fields: string[], file: bool, message: string}>
 */
function blikplus_request_forms(): array {
	return array(
		'estimate' => array(
			'title'   => 'Запрос расчёта',
			'fields'  => array( 'name', 'phone', 'email', 'company', 'service', 'voltage', 'message' ),
			'file'    => true,
			'message' => 'Объект и задача',
		),
		'consult'  => array(
			'title'   => 'Консультация',
			'fields'  => array( 'name', 'phone', 'message' ),
			'file'    => false,
			'message' => 'Вопрос',
		),
	);
}

/**
 * Виды работ в списке формы.
 *
 * @return string[]
 */
function blikplus_request_services(): array {
	return array(
		'Подстанция до 220 кВ',
		'Воздушная линия 0,4–220 кВ',
		'Электромонтаж и пусконаладка',
		'Проектирование',
		'Высоковольтные испытания',
		'Другое / комплекс работ',
	);
}

/**
 * Классы напряжения в списке формы.
 *
 * @return string[]
 */
function blikplus_request_voltages(): array {
	return array( '0,4 кВ', '6–10 кВ', '35 кВ', '110 кВ', '220 кВ', 'Не знаю' );
}

/**
 * Поля заявки: подпись, длина, обязательность, текст ошибки.
 *
 * @return array<string, array{label: string, max?: int, required?: bool, options?: string[], error?: string}>
 */
function blikplus_request_fields(): array {
	return array(
		'name'    => array(
			'label'    => 'Имя',
			'max'      => 100,
			'required' => true,
			'error'    => 'Укажите, как к вам обращаться',
		),
		'phone'   => array(
			'label'    => 'Телефон',
			'max'      => 40,
			'required' => true,
			'error'    => 'Нужен номер, по которому можно перезвонить',
		),
		'email'   => array(
			'label' => 'Эл. почта',
			'max'   => 100,
			'error' => 'Проверьте адрес почты',
		),
		'company' => array(
			'label' => 'Организация',
			'max'   => 200,
		),
		'service' => array(
			'label'   => 'Вид работ',
			'options' => blikplus_request_services(),
		),
		'voltage' => array(
			'label'   => 'Класс напряжения',
			'options' => blikplus_request_voltages(),
		),
		'message' => array(
			'label' => 'Сообщение',
			'max'   => 5000,
			'error' => 'Слишком длинный текст: сократите до 5000 знаков или приложите файл',
		),
	);
}

/**
 * Допустимые файлы: расширение → какие типы может определить сервер по
 * содержимому. Офисные файлы, чертежи и архивы сервер часто видит как
 * «двоичный файл» или zip — это нормально.
 *
 * @return array<string, string[]>
 */
function blikplus_request_file_types(): array {
	$binary = array( 'application/octet-stream' );
	$ole    = array( 'application/CDFV2', 'application/x-ole-storage', 'application/vnd.ms-office', 'application/encrypted', 'application/CDFV2-encrypted' );
	$ooxml  = array( 'application/zip', 'application/encrypted', 'application/CDFV2-encrypted' );

	return array(
		'pdf'  => array( 'application/pdf' ),
		'doc'  => array_merge( array( 'application/msword' ), $ole, $binary ),
		'docx' => array_merge( array( 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' ), $ooxml, $binary ),
		'xls'  => array_merge( array( 'application/vnd.ms-excel' ), $ole, $binary ),
		'xlsx' => array_merge( array( 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' ), $ooxml, $binary ),
		'dwg'  => array_merge( array( 'image/vnd.dwg', 'image/x-dwg', 'application/acad', 'application/x-dwg' ), $binary ),
		'zip'  => array_merge( array( 'application/zip', 'application/x-zip-compressed' ), $binary ),
		'rar'  => array_merge( array( 'application/x-rar', 'application/vnd.rar', 'application/x-rar-compressed' ), $binary ),
		'jpg'  => array( 'image/jpeg' ),
		'jpeg' => array( 'image/jpeg' ),
		'png'  => array( 'image/png' ),
	);
}

/**
 * Наибольший размер файла: 20 МБ или меньше, если так ограничен сервер.
 */
function blikplus_request_max_size(): int {
	return (int) min( BLIKPLUS_REQUEST_FILE, wp_max_upload_size() ?: BLIKPLUS_REQUEST_FILE );
}

/*
 * ---------------------------------------------------------------------------
 * Настройки (страница «Заявки → Настройки», inc/requests-admin.php)
 * ---------------------------------------------------------------------------
 */

/**
 * Настройки заявок или одно значение.
 *
 * @param string|null $key Ключ; null — все настройки.
 * @return mixed
 */
function blikplus_requests_settings( ?string $key = null ) {
	$settings = array_replace(
		array(
			'emails'         => '',
			'captcha_client' => '',
			'captcha_server' => '',
			'keep_months'    => 12,
		),
		blikplus_options_saved( BLIKPLUS_REQUEST_OPTION, blikplus_requests_sections() )
	);
	if ( '' === $settings['keep_months'] ) {
		$settings['keep_months'] = 12; // Пустое поле — срок по умолчанию; 0 — не удалять.
	}
	return null === $key ? $settings : ( $settings[ $key ] ?? null );
}

/**
 * Куда слать заявки: адреса из настроек, а если их нет — почта компании.
 *
 * @return string[]
 */
function blikplus_request_recipients(): array {
	$emails = preg_split( '/[\s,;]+/', (string) blikplus_requests_settings( 'emails' ), -1, PREG_SPLIT_NO_EMPTY );
	$emails = array_values( array_unique( array_filter( array_map( 'sanitize_email', (array) $emails ), 'is_email' ) ) );

	if ( ! $emails && is_email( (string) blikplus_company( 'email' ) ) ) {
		$emails = array( (string) blikplus_company( 'email' ) );
	}
	return $emails;
}

/**
 * Строки из «Почты для заявок», которые не похожи на адрес (опечатки).
 *
 * @return string[]
 */
function blikplus_request_bad_emails(): array {
	$lines = preg_split( '/[\s,;]+/', (string) blikplus_requests_settings( 'emails' ), -1, PREG_SPLIT_NO_EMPTY );
	return array_values( array_filter( (array) $lines, static fn( string $line ): bool => ! is_email( $line ) ) );
}

/**
 * Ключ клиента SmartCaptcha, если капча включена (заданы оба ключа).
 */
function blikplus_captcha_key(): string {
	$client = trim( (string) blikplus_requests_settings( 'captcha_client' ) );
	$server = trim( (string) blikplus_requests_settings( 'captcha_server' ) );
	return '' !== $client && '' !== $server ? $client : '';
}

/**
 * Срок хранения заявок для текста политики: «не дольше 12 месяцев с момента
 * получения» или «до достижения целей обработки», если автоудаление выключено.
 */
function blikplus_request_keep_text(): string {
	$months = (int) blikplus_requests_settings( 'keep_months' );
	if ( $months <= 0 ) {
		return 'до достижения целей обработки';
	}
	// После «не дольше» — родительный падеж: 1 месяца, 2 месяцев, 21 месяца.
	$word = ( 1 === $months % 10 && 11 !== $months % 100 ) ? 'месяца' : 'месяцев';
	return sprintf( 'не дольше %d %s с момента получения', $months, $word );
}

/*
 * ---------------------------------------------------------------------------
 * Тип записи «Заявка» (только админка)
 * ---------------------------------------------------------------------------
 */

add_action(
	'init',
	static function (): void {
		register_post_type(
			BLIKPLUS_REQUEST_TYPE,
			array(
				'labels'              => array(
					'name'               => 'Заявки',
					'singular_name'      => 'Заявка',
					'menu_name'          => 'Заявки',
					'all_items'          => 'Все заявки',
					'edit_item'          => 'Заявка',
					'view_item'          => 'Заявка',
					'search_items'       => 'Найти заявку',
					'not_found'          => 'Заявок пока нет',
					'not_found_in_trash' => 'В корзине заявок нет',
					'item_updated'       => 'Заявка сохранена.',
				),
				'description'         => 'Заявки с форм сайта.',
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => false,
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'publicly_queryable'  => false,
				'query_var'           => false,
				'rewrite'             => false,
				'menu_position'       => 3,
				'menu_icon'           => 'dashicons-email-alt',
				'supports'            => false,
				// Видят и обрабатывают те, кто правит страницы (редактор и администратор).
				// Создать заявку в админке нельзя — только с сайта.
				'capability_type'     => 'page',
				'map_meta_cap'        => true,
				'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
				'delete_with_user'    => false,
			)
		);
	}
);

/**
 * Поле заявки.
 *
 * @param int    $id  ID заявки.
 * @param string $key Ключ без префикса.
 * @return mixed
 */
function blikplus_request_meta( int $id, string $key ) {
	return get_post_meta( $id, BLIKPLUS_REQUEST_META . $key, true );
}

/*
 * ---------------------------------------------------------------------------
 * Защита формы
 * ---------------------------------------------------------------------------
 */

/**
 * Подписанная метка времени для скрытого поля формы.
 */
function blikplus_request_token(): string {
	$time = (string) time();
	return $time . '.' . substr( wp_hash( 'blikplus-request|' . $time, 'nonce' ), 0, 20 );
}

/**
 * Проверка метки: подпись, не быстрее 3 секунд, не старше 2 суток.
 *
 * @return string '' — всё в порядке; иначе код ошибки (fast | expired | token).
 */
function blikplus_request_check_token( string $token ): string {
	$parts = explode( '.', $token );
	if ( 2 !== count( $parts ) || ! ctype_digit( $parts[0] ) ) {
		return 'token';
	}
	if ( ! hash_equals( substr( wp_hash( 'blikplus-request|' . $parts[0], 'nonce' ), 0, 20 ), $parts[1] ) ) {
		return 'token';
	}
	$age = time() - (int) $parts[0];
	if ( $age < BLIKPLUS_REQUEST_MIN_S ) {
		return 'fast';
	}
	return $age > BLIKPLUS_REQUEST_MAX_S ? 'expired' : '';
}

/**
 * IP посетителя. Заголовкам вроде X-Forwarded-For не верим: их легко подделать.
 * Если хостинг передаёт адрес иначе — фильтр blikplus_request_ip.
 */
function blikplus_request_ip(): string {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$ip = (string) apply_filters( 'blikplus_request_ip', $ip );
	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
}

/**
 * Лимит заявок с одного IP: не больше 5 в час.
 *
 * @param string $ip    IP.
 * @param bool   $count true — засчитать отправленную заявку.
 * @return bool true — можно принять ещё одну заявку.
 */
function blikplus_request_rate( string $ip, bool $count ): bool {
	$key   = 'blikplus_req_' . substr( wp_hash( 'rate|' . $ip ), 0, 20 );
	$times = array_filter(
		(array) get_transient( $key ),
		static fn( $time ): bool => is_int( $time ) && $time > time() - HOUR_IN_SECONDS
	);
	if ( $count ) {
		$times[] = time();
		set_transient( $key, array_values( $times ), HOUR_IN_SECONDS );
	}
	return count( $times ) < BLIKPLUS_REQUEST_LIMIT;
}

/**
 * Проверка Яндекс SmartCaptcha на сервере.
 *
 * Если сервис недоступен (ответ не 200), заявку пропускаем: так советует
 * документация Яндекса — человек не должен терять заявку из-за сбоя капчи.
 *
 * @return string ok | failed | unavailable | off (капча выключена).
 */
function blikplus_captcha_check( string $token, string $ip ): string {
	if ( '' === blikplus_captcha_key() ) {
		return 'off';
	}
	if ( '' === $token ) {
		return 'failed';
	}

	$response = wp_remote_post(
		BLIKPLUS_CAPTCHA_HOST . '/validate',
		array(
			'timeout' => 5,
			'body'    => array(
				'secret' => trim( (string) blikplus_requests_settings( 'captcha_server' ) ),
				'token'  => $token,
				'ip'     => $ip,
			),
		)
	);
	if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
		return 'unavailable';
	}
	$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
	return is_array( $body ) && 'ok' === ( $body['status'] ?? '' ) ? 'ok' : 'failed';
}

/*
 * ---------------------------------------------------------------------------
 * Приём заявки
 * ---------------------------------------------------------------------------
 */

/**
 * Тексты ответов посетителю по коду.
 *
 * @return array<string, string>
 */
function blikplus_request_messages(): array {
	$phone = blikplus_company_main_phone();
	$call  = $phone ? ' или позвоните: ' . $phone['display'] : '';

	return array(
		'sent'      => 'Спасибо! Заявка отправлена. Инженер свяжется с вами в рабочее время.',
		'invalid'   => 'Проверьте поля, отмеченные красным.',
		'fast'      => 'Форма отправлена слишком быстро. Подождите пару секунд и отправьте ещё раз.',
		'expired'   => 'Страница была открыта слишком долго. Обновите её и отправьте заявку ещё раз.',
		'token'     => 'Не удалось отправить заявку. Обновите страницу и попробуйте ещё раз' . $call . '.',
		'limit'     => 'С вашего адреса уже отправлено много заявок. Попробуйте через час' . $call . '.',
		'captcha'   => 'Не удалось пройти проверку от спама. Обновите страницу и попробуйте ещё раз' . $call . '.',
		'too_large' => 'Файл слишком большой: до ' . size_format( blikplus_request_max_size(), 0 ) . '. Уменьшите файл или пришлите его на почту после звонка инженера.',
		'server'    => 'На сайте произошла ошибка, заявка не сохранилась. Попробуйте ещё раз' . $call . '.',
	);
}

/**
 * Обработчик: POST на /?blikplus_request=1.
 */
add_action(
	'wp_loaded',
	static function (): void {
		// phpcs:ignore WordPress.Security.NonceVerification -- форма для гостей; защита — подписанная метка времени.
		if ( ! isset( $_GET['blikplus_request'] ) || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			return;
		}
		nocache_headers();
		blikplus_request_respond( blikplus_request_handle() );
	}
);

/**
 * Проверяет и сохраняет заявку.
 *
 * @return array{code: string, status: int, errors?: array<string, string>, id?: int}
 */
function blikplus_request_handle(): array {
	// Файл больше post_max_size: PHP отбрасывает всю форму, $_POST пустой.
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- см. blikplus_request_check_token().
	if ( empty( $_POST ) ) {
		return array(
			'code'   => (int) ( $_SERVER['CONTENT_LENGTH'] ?? 0 ) > 0 ? 'too_large' : 'token',
			'status' => 413,
		);
	}

	$post = wp_unslash( $_POST );
	// phpcs:enable

	// Ловушка для ботов: поле скрыто от людей. Бот получает «успех», заявка не сохраняется.
	if ( '' !== trim( (string) ( $post['website'] ?? '' ) ) ) {
		return array(
			'code'   => 'sent',
			'status' => 200,
		);
	}

	$token_error = blikplus_request_check_token( (string) ( $post['ts'] ?? '' ) );
	if ( '' !== $token_error ) {
		return array(
			'code'   => $token_error,
			'status' => 400,
		);
	}

	$ip = blikplus_request_ip();
	if ( ! blikplus_request_rate( $ip, false ) ) {
		return array(
			'code'   => 'limit',
			'status' => 429,
		);
	}

	$forms = blikplus_request_forms();
	$type  = (string) ( $post['form'] ?? '' );
	if ( ! isset( $forms[ $type ] ) ) {
		return array(
			'code'   => 'token',
			'status' => 400,
		);
	}

	$checked = blikplus_request_validate( $post, $type );
	$errors  = $checked['errors'];

	$file = null;
	if ( $forms[ $type ]['file'] ) {
		$file = blikplus_request_check_file();
		if ( is_string( $file ) ) {
			$errors['file'] = $file;
			$file           = null;
		}
	}

	if ( $errors ) {
		return array(
			'code'   => 'invalid',
			'status' => 422,
			'errors' => $errors,
		);
	}

	// Капчу проверяем последней: токен одноразовый, а поля человек может поправить.
	$captcha = blikplus_captcha_check( (string) ( $post['smart-token'] ?? '' ), $ip );
	if ( 'failed' === $captcha ) {
		return array(
			'code'   => 'captcha',
			'status' => 400,
		);
	}

	blikplus_request_rate( $ip, true );

	$id = blikplus_request_save( $type, $checked['data'], $file, $ip, $captcha, (string) ( $post['return'] ?? '' ) );
	if ( ! $id ) {
		return array(
			'code'   => 'server',
			'status' => 500,
		);
	}

	blikplus_request_mail( $id );

	return array(
		'code'   => 'sent',
		'status' => 200,
		'id'     => $id,
	);
}

/**
 * Проверка полей формы.
 *
 * @param array  $post Данные формы (без слешей).
 * @param string $type Вид формы.
 * @return array{data: array<string, string>, errors: array<string, string>}
 */
function blikplus_request_validate( array $post, string $type ): array {
	$fields = blikplus_request_fields();
	$data   = array();
	$errors = array();

	foreach ( blikplus_request_forms()[ $type ]['fields'] as $key ) {
		$field = $fields[ $key ];
		$raw   = is_scalar( $post[ $key ] ?? null ) ? (string) $post[ $key ] : '';
		$value = 'message' === $key ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
		$value = trim( $value );

		$valid = true;
		if ( '' === $value ) {
			$valid = empty( $field['required'] );
		} elseif ( isset( $field['max'] ) && mb_strlen( $value ) > $field['max'] ) {
			$valid = false;
		} elseif ( isset( $field['options'] ) ) {
			$valid = in_array( $value, $field['options'], true );
		} elseif ( 'phone' === $key ) {
			$digits = strlen( (string) preg_replace( '/\D+/', '', $value ) );
			$valid  = (bool) preg_match( '/^[0-9+\s()\-.]+$/', $value ) && $digits >= 10 && $digits <= 15;
		} elseif ( 'email' === $key ) {
			$valid = (bool) is_email( $value );
		}

		if ( $valid ) {
			$data[ $key ] = $value;
		} else {
			$errors[ $key ] = $field['error'] ?? 'Проверьте это поле';
		}
	}

	if ( empty( $post['consent'] ) ) {
		$errors['consent'] = 'Без согласия мы не можем принять заявку';
	}

	return array(
		'data'   => $data,
		'errors' => $errors,
	);
}

/**
 * Проверка файла из формы.
 *
 * @return array{tmp: string, name: string, ext: string, size: int, mime: string}|string|null
 *         Данные файла, текст ошибки или null, если файла нет.
 */
function blikplus_request_check_file() {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput -- проверяется ниже.
	$upload = $_FILES['file'] ?? null;
	if ( ! is_array( $upload ) || ! isset( $upload['error'] ) || is_array( $upload['error'] ) ) {
		return null;
	}

	$error = (int) $upload['error'];
	$limit = 'Файл слишком большой: можно до ' . size_format( blikplus_request_max_size(), 0 );
	if ( UPLOAD_ERR_NO_FILE === $error ) {
		return null;
	}
	if ( UPLOAD_ERR_INI_SIZE === $error || UPLOAD_ERR_FORM_SIZE === $error ) {
		return $limit;
	}
	if ( UPLOAD_ERR_OK !== $error || ! is_uploaded_file( (string) $upload['tmp_name'] ) ) {
		return 'Файл не загрузился. Попробуйте ещё раз';
	}

	$size = (int) $upload['size'];
	if ( $size > blikplus_request_max_size() ) {
		return $limit;
	}
	if ( $size <= 0 ) {
		return 'Файл пустой';
	}

	$name  = sanitize_file_name( wp_basename( (string) $upload['name'] ) );
	$ext   = strtolower( (string) pathinfo( $name, PATHINFO_EXTENSION ) );
	$types = blikplus_request_file_types();
	$wrong = 'Такой файл не подходит: нужен PDF, DOC, XLS, DWG, ZIP, RAR, JPG или PNG';
	if ( ! isset( $types[ $ext ] ) ) {
		return $wrong;
	}

	// Что внутри файла на самом деле, а не только как он назван.
	$mime = '';
	if ( class_exists( 'finfo' ) ) {
		$finfo = new finfo( FILEINFO_MIME_TYPE );
		$mime  = (string) $finfo->file( (string) $upload['tmp_name'] );
		if ( '' !== $mime && ! in_array( $mime, $types[ $ext ], true ) ) {
			return $wrong;
		}
	}

	if ( mb_strlen( $name ) > 150 ) {
		$name = mb_substr( pathinfo( $name, PATHINFO_FILENAME ), 0, 140 ) . '.' . $ext;
	}

	return array(
		'tmp'  => (string) $upload['tmp_name'],
		'name' => $name,
		'ext'  => $ext,
		'size' => $size,
		'mime' => $mime ? $mime : $types[ $ext ][0],
	);
}

/**
 * Закрытая папка для файлов из заявок. Доступ снаружи запрещён (.htaccess),
 * имена файлов случайные и без «исполняемых» расширений.
 *
 * @return string Путь без слеша на конце или '' при ошибке.
 */
function blikplus_request_dir(): string {
	$uploads = wp_upload_dir( null, false );
	$dir     = (string) apply_filters( 'blikplus_request_dir', trailingslashit( $uploads['basedir'] ) . 'blikplus-requests' );

	if ( ! wp_mkdir_p( $dir ) ) {
		return '';
	}

	$guards = array(
		'.htaccess' => "# Файлы из заявок с сайта: скачать можно только из админки.\n<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tOrder deny,allow\n\tDeny from all\n</IfModule>\n",
		'index.php' => "<?php\n// Silence is golden.\n",
	);
	foreach ( $guards as $file => $content ) {
		if ( ! file_exists( $dir . '/' . $file ) ) {
			file_put_contents( $dir . '/' . $file, $content ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- служебный файл.
		}
	}
	return untrailingslashit( $dir );
}

/**
 * Полный путь к файлу заявки или ''.
 */
function blikplus_request_file_path( int $id ): string {
	$file = blikplus_request_meta( $id, 'file' );
	if ( ! is_array( $file ) || empty( $file['stored'] ) || ! preg_match( '/^[a-f0-9]{32}\.upload$/', $file['stored'] ) ) {
		return '';
	}
	$path = blikplus_request_dir() . '/' . $file['stored'];
	return is_file( $path ) ? $path : '';
}

/**
 * Сохраняет заявку и файл.
 *
 * @param string     $type    Вид формы.
 * @param array      $data    Проверенные поля.
 * @param array|null $file    Файл из blikplus_request_check_file().
 * @param string     $ip      IP.
 * @param string     $captcha Результат капчи.
 * @param string     $page    Страница, с которой отправлена форма.
 * @return int ID заявки или 0.
 */
function blikplus_request_save( string $type, array $data, ?array $file, string $ip, string $captcha, string $page ): int {
	$title = $data['name'] . ( ! empty( $data['company'] ) ? ' — ' . $data['company'] : '' );

	$id = wp_insert_post(
		array(
			'post_type'    => BLIKPLUS_REQUEST_TYPE,
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_content' => $data['message'] ?? '',
			// Телефон и почта в «отрывке» — чтобы поиск в админке находил заявку по ним.
			'post_excerpt' => trim( ( $data['phone'] ?? '' ) . ' ' . ( $data['email'] ?? '' ) ),
			'post_author'  => 0,
		),
		true
	);
	if ( is_wp_error( $id ) || ! $id ) {
		return 0;
	}

	$consent = get_page_by_path( 'personal-data-consent', OBJECT, 'page' );
	$meta    = array(
		'form'    => $type,
		'status'  => 'new',
		'ip'      => $ip,
		'captcha' => $captcha,
		'page'    => wp_validate_redirect( esc_url_raw( strtok( $page, '#' ) ), '' ),
		// Когда и с какой редакцией текста человек согласился на обработку данных.
		'consent' => array(
			'time'    => time(),
			'version' => $consent ? $consent->post_modified : '',
			'url'     => $consent ? (string) get_permalink( $consent ) : '',
		),
	);
	foreach ( $data as $key => $value ) {
		$meta[ $key ] = $value;
	}

	if ( $file ) {
		$dir    = blikplus_request_dir();
		$stored = bin2hex( random_bytes( 16 ) ) . '.upload';
		if ( '' !== $dir && move_uploaded_file( $file['tmp'], $dir . '/' . $stored ) ) {
			chmod( $dir . '/' . $stored, 0640 ); // phpcs:ignore WordPress.WP.AlternativeFunctions
			$meta['file'] = array(
				'stored' => $stored,
				'name'   => $file['name'],
				'size'   => $file['size'],
				'mime'   => $file['mime'],
			);
		} else {
			$meta['file_error'] = 'Файл не сохранился на сервере (' . $file['name'] . ').';
		}
	}

	foreach ( $meta as $key => $value ) {
		update_post_meta( $id, BLIKPLUS_REQUEST_META . $key, wp_slash( $value ) );
	}

	/**
	 * Заявка сохранена: сюда можно подключить CRM или мессенджер.
	 *
	 * @param int $id ID заявки.
	 */
	do_action( 'blikplus_request_saved', $id );

	return (int) $id;
}

/**
 * Письмо о заявке на «Почту для заявок». Результат — в полях заявки.
 */
function blikplus_request_mail( int $id ): bool {
	$to = blikplus_request_recipients();
	if ( ! $to ) {
		update_post_meta( $id, BLIKPLUS_REQUEST_META . 'mail', 'failed' );
		update_post_meta( $id, BLIKPLUS_REQUEST_META . 'mail_error', 'Не задан адрес для заявок.' );
		return false;
	}

	$type   = (string) blikplus_request_meta( $id, 'form' );
	$form   = blikplus_request_forms()[ $type ] ?? blikplus_request_forms()['estimate'];
	$fields = blikplus_request_fields();
	$name   = (string) blikplus_request_meta( $id, 'name' );
	$host   = (string) wp_parse_url( home_url(), PHP_URL_HOST );

	$lines = array( $form['title'] . ' с сайта ' . $host, '' );
	foreach ( $form['fields'] as $key ) {
		$value = (string) blikplus_request_meta( $id, $key );
		if ( 'message' === $key || '' === $value ) {
			continue;
		}
		$lines[] = $fields[ $key ]['label'] . ': ' . $value;
	}

	$message = (string) blikplus_request_meta( $id, 'message' );
	if ( '' !== $message ) {
		array_push( $lines, '', $form['message'] . ':', $message );
	}

	$attachments = array();
	$file        = blikplus_request_meta( $id, 'file' );
	$path        = blikplus_request_file_path( $id );
	if ( is_array( $file ) && $path ) {
		$big = (int) $file['size'] > BLIKPLUS_REQUEST_ATTACH;
		array_push(
			$lines,
			'',
			'Файл: ' . $file['name'] . ' (' . blikplus_file_size( (int) $file['size'] ) . ') — '
				. ( $big ? 'большой для письма, скачайте его в админке по ссылке ниже.' : 'во вложении.' )
		);
		if ( ! $big ) {
			$attachments[ $file['name'] ] = $path;
		}
	}

	$page = (string) blikplus_request_meta( $id, 'page' );
	array_push(
		$lines,
		'',
		'Отправлена: ' . wp_date( 'j F Y, H:i', (int) get_post_timestamp( $id ) ) . ( $page ? ' со страницы ' . $page : '' ),
		'Заявка в админке: ' . admin_url( 'post.php?post=' . $id . '&action=edit' ),
		'',
		'Персональные данные: не пересылайте письмо за пределы компании и удаляйте, когда заявка обработана.'
	);

	$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
	$email   = (string) blikplus_request_meta( $id, 'email' );
	if ( is_email( $email ) ) {
		$headers[] = 'Reply-To: ' . str_replace( array( '"', "\r", "\n" ), '', $name ) . ' <' . $email . '>';
	}

	$company = (string) blikplus_request_meta( $id, 'company' );
	$subject = $form['title'] . ': ' . $name . ( '' !== $company ? ', ' . $company : '' );

	$error     = '';
	$catch     = static function ( WP_Error $wp_error ) use ( &$error ): void {
		$error = $wp_error->get_error_message();
	};
	$from_name = static fn(): string => 'Сайт ' . blikplus_company( 'brand' );
	add_action( 'wp_mail_failed', $catch );
	add_filter( 'wp_mail_from_name', $from_name );

	$sent = wp_mail( $to, $subject, implode( "\n", $lines ), $headers, $attachments );

	remove_action( 'wp_mail_failed', $catch );
	remove_filter( 'wp_mail_from_name', $from_name );

	update_post_meta( $id, BLIKPLUS_REQUEST_META . 'mail', $sent ? 'sent' : 'failed' );
	update_post_meta( $id, BLIKPLUS_REQUEST_META . 'mail_to', implode( ', ', $to ) );
	if ( $sent ) {
		delete_post_meta( $id, BLIKPLUS_REQUEST_META . 'mail_error' );
	} else {
		update_post_meta( $id, BLIKPLUS_REQUEST_META . 'mail_error', $error ? $error : 'Почта сервера не приняла письмо.' );
	}
	return $sent;
}

/*
 * Почта через SMTP. Без этого WordPress отправляет письма функцией mail()
 * хостинга, и mail.ru нередко кладёт их в спам. Ящик и пароль задаются
 * в wp-config.php (не в базе и не в теме):
 *   define( 'BLIKPLUS_SMTP_HOST', 'smtp.beget.com' );
 *   define( 'BLIKPLUS_SMTP_PORT', 465 );            // 465 — SSL, 587 или 2525 — STARTTLS.
 *   define( 'BLIKPLUS_SMTP_USER', 'site@blikplus.ru' );
 *   define( 'BLIKPLUS_SMTP_PASS', '…' );
 * Письма тогда уходят от имени этого ящика.
 */
add_action(
	'phpmailer_init',
	static function ( $mailer ): void {
		if ( ! defined( 'BLIKPLUS_SMTP_HOST' ) || ! defined( 'BLIKPLUS_SMTP_USER' ) || ! defined( 'BLIKPLUS_SMTP_PASS' ) ) {
			return;
		}
		$port = defined( 'BLIKPLUS_SMTP_PORT' ) ? (int) BLIKPLUS_SMTP_PORT : 465;

		$mailer->isSMTP();
		$mailer->Host       = (string) BLIKPLUS_SMTP_HOST; // phpcs:ignore WordPress.NamingConventions.ValidVariableName -- свойства PHPMailer.
		$mailer->Port       = $port; // phpcs:ignore WordPress.NamingConventions.ValidVariableName
		$mailer->SMTPSecure = 465 === $port ? 'ssl' : 'tls'; // phpcs:ignore WordPress.NamingConventions.ValidVariableName
		$mailer->SMTPAuth   = true; // phpcs:ignore WordPress.NamingConventions.ValidVariableName
		$mailer->Username   = (string) BLIKPLUS_SMTP_USER; // phpcs:ignore WordPress.NamingConventions.ValidVariableName
		$mailer->Password   = (string) BLIKPLUS_SMTP_PASS; // phpcs:ignore WordPress.NamingConventions.ValidVariableName
		$mailer->Timeout    = 15; // phpcs:ignore WordPress.NamingConventions.ValidVariableName
	}
);

// Отправитель — ящик SMTP: почтовый сервер не пропустит письмо от чужого адреса.
add_filter(
	'wp_mail_from',
	static fn( string $from ): string => defined( 'BLIKPLUS_SMTP_USER' ) && is_email( (string) BLIKPLUS_SMTP_USER ) ? (string) BLIKPLUS_SMTP_USER : $from
);

/**
 * Ответ посетителю: JSON для отправки фоном, иначе — возврат на страницу формы.
 *
 * @param array $result Результат blikplus_request_handle().
 */
function blikplus_request_respond( array $result ): void {
	$messages = blikplus_request_messages();
	$code     = $result['code'];

	if ( wp_is_json_request() ) {
		wp_send_json(
			array(
				'ok'      => 'sent' === $code,
				'code'    => $code,
				'message' => $messages[ $code ] ?? $messages['server'],
				'errors'  => (object) ( $result['errors'] ?? array() ),
			),
			$result['status']
		);
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- адрес возврата проверяется ниже.
	$return = isset( $_POST['return'] ) ? esc_url_raw( wp_unslash( (string) $_POST['return'] ) ) : '';
	$return = '' !== $return ? wp_validate_redirect( $return, '' ) : '';
	if ( '' === $return ) {
		$return = (string) wp_get_referer(); // Уже проверен на «свой сайт».
	}
	if ( '' === $return ) {
		$return = home_url( '/contacts/' );
	}

	$fragment = (string) wp_parse_url( $return, PHP_URL_FRAGMENT );
	$return   = strtok( $return, '#' );
	$args     = array( 'request' => $code );
	if ( ! empty( $result['errors'] ) ) {
		$args['request_fields'] = implode( ',', array_keys( $result['errors'] ) );
	}
	$return = add_query_arg( $args, remove_query_arg( array( 'request', 'request_fields' ), $return ) );

	wp_safe_redirect( $return . ( '' !== $fragment ? '#' . $fragment : '' ), 303 );
	exit;
}

/**
 * Итог отправки без JavaScript (?request=… после возврата на страницу).
 *
 * @return array{ok: bool, message: string}|null
 */
function blikplus_request_result(): ?array {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- только показываем сообщение.
	$code = isset( $_GET['request'] ) ? sanitize_key( wp_unslash( $_GET['request'] ) ) : '';
	if ( '' === $code ) {
		return null;
	}
	$messages = blikplus_request_messages();
	if ( ! isset( $messages[ $code ] ) ) {
		return null;
	}

	$message = $messages[ $code ];
	if ( 'invalid' === $code && isset( $_GET['request_fields'] ) ) {
		$fields = blikplus_request_fields() + array(
			'file'    => array( 'label' => 'Файл' ),
			'consent' => array( 'label' => 'Согласие на обработку данных' ),
		);
		$labels = array();
		foreach ( explode( ',', sanitize_text_field( wp_unslash( $_GET['request_fields'] ) ) ) as $key ) {
			if ( isset( $fields[ $key ] ) ) {
				$labels[] = $fields[ $key ]['label'];
			}
		}
		if ( $labels ) {
			$message = 'Заявка не отправлена. Проверьте: ' . implode( ', ', $labels ) . '.';
		}
	}
	// phpcs:enable

	return array(
		'ok'      => 'sent' === $code,
		'message' => $message,
	);
}

/*
 * ---------------------------------------------------------------------------
 * Хранение: автоудаление старых заявок и файлов
 * ---------------------------------------------------------------------------
 */

// Файл удаляется вместе с заявкой (при окончательном удалении, не при переносе в корзину).
add_action(
	'before_delete_post',
	static function ( int $post_id ): void {
		if ( BLIKPLUS_REQUEST_TYPE !== get_post_type( $post_id ) ) {
			return;
		}
		$path = blikplus_request_file_path( $post_id );
		if ( $path ) {
			wp_delete_file( $path );
		}
	}
);

// Раз в сутки удаляем заявки старше срока из настроек (по умолчанию 12 месяцев).
add_action(
	'init',
	static function (): void {
		if ( ! wp_next_scheduled( 'blikplus_requests_cleanup' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'blikplus_requests_cleanup' );
		}
	}
);

add_action(
	'blikplus_requests_cleanup',
	static function (): void {
		$months = (int) blikplus_requests_settings( 'keep_months' );
		if ( $months <= 0 ) {
			return;
		}
		$old = get_posts(
			array(
				'post_type'      => BLIKPLUS_REQUEST_TYPE,
				'post_status'    => 'any',
				'posts_per_page' => 200,
				'fields'         => 'ids',
				'date_query'     => array(
					array(
						'before' => gmdate( 'Y-m-d H:i:s', strtotime( '-' . $months . ' months' ) ),
						'column' => 'post_date_gmt',
					),
				),
			)
		);
		foreach ( $old as $id ) {
			wp_delete_post( (int) $id, true );
		}
	}
);

add_action( 'switch_theme', static fn() => wp_clear_scheduled_hook( 'blikplus_requests_cleanup' ) );
