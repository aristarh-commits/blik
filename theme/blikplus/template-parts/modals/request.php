<?php
/**
 * Модальное окно с формой. Открывается любой ссылкой или кнопкой
 * с data-modal-open="request" («Запросить расчёт»: шапка, первый экран, карточки)
 * или data-modal-open="consult" («Получите консультацию»). Использует <dialog>:
 * фокус удерживается внутри, Esc закрывает, фон затемняется.
 *
 * @var array $args { @type string $type estimate | consult. }
 */

defined( 'ABSPATH' ) || exit;

$type    = 'consult' === ( $args['type'] ?? '' ) ? 'consult' : 'estimate';
$modal   = 'consult' === $type ? 'modal-consult' : 'modal-request';
$title   = 'consult' === $type ? __( 'Получить консультацию', 'blikplus' ) : __( 'Запросить расчёт', 'blikplus' );
$lead    = 'consult' === $type
	? __( 'Оставьте телефон — инженер перезвонит и ответит на вопросы по вашему объекту.', 'blikplus' )
	: __( 'Опишите объект — инженер свяжется с вами, уточнит детали и подготовит коммерческое предложение.', 'blikplus' );
?>
<dialog class="modal" id="<?php echo esc_attr( $modal ); ?>" aria-labelledby="<?php echo esc_attr( $modal . '-title' ); ?>">
	<div class="modal__inner">
		<button class="modal__close" type="button" data-modal-close>
			<span class="screen-reader-text"><?php esc_html_e( 'Закрыть', 'blikplus' ); ?></span>
			<?php echo blikplus_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?>
		</button>
		<h2 class="h3 modal__title" id="<?php echo esc_attr( $modal . '-title' ); ?>"><?php echo esc_html( $title ); ?></h2>
		<p class="modal__lead"><?php echo esc_html( $lead ); ?></p>
		<?php
		get_template_part(
			'template-parts/forms/request',
			null,
			array(
				'id'   => $modal,
				'type' => $type,
			)
		);
		?>
	</div>
</dialog>
