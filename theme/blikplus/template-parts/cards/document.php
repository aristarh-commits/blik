<?php
/**
 * Карточка документа (свидетельство, лицензия, допуск) со статусом срока действия.
 * Статус считается от сегодняшней даты: «Действует до …» или «Срок истёк …».
 * Истёкшие документы blikplus_documents() на сайт не отдаёт, но карточка умеет
 * показать оба состояния (витрина). Данные записи → аргументы: blikplus_document_card().
 *
 * @var array $args {
 *     @type string      $title       Название документа.
 *     @type string      $number      Номер.
 *     @type string      $issued      Дата выдачи, Y-m-d.
 *     @type string|null $valid_until Срок действия, Y-m-d; null — бессрочный
 *                                    (если есть номер или дата выдачи).
 *     @type string      $issuer      Кем выдан. Необязательно.
 *     @type string      $file_url    Ссылка на PDF. Необязательно.
 *     @type string      $file_meta   «PDF, 1,2 МБ». Необязательно.
 * }
 */

defined( 'ABSPATH' ) || exit;

$args = wp_parse_args(
	$args,
	array(
		'title'       => '',
		'number'      => '',
		'issued'      => '',
		'valid_until' => null,
		'issuer'      => '',
		'file_url'    => '',
		'file_meta'   => '',
	)
);

$expired = 'expired' === blikplus_expiry_status( (string) $args['valid_until'] );
$format  = 'blikplus_format_date';
// «Бессрочно» — только у документа с номером или датой выдачи (допуск, лицензия).
// У грамоты или письма без реквизитов срок не пишем.
$status = $args['valid_until'] || $args['number'] || $args['issued'];
?>
<article class="card-doc">
	<?php echo blikplus_icon( 'file', 'card-doc__icon' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?>
	<div class="card-doc__main">
		<h3 class="card-doc__title"<?php echo blikplus_fit( $args['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- число собрано в blikplus_fit(). ?>><?php echo blikplus_caps( $args['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_caps(). ?></h3>
		<dl class="card-doc__meta">
			<?php if ( $args['number'] ) : ?>
				<div><dt><?php esc_html_e( 'Номер:', 'blikplus' ); ?></dt><dd><?php echo blikplus_text( $args['number'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?></dd></div>
			<?php endif; ?>
			<?php if ( $args['issued'] ) : ?>
				<div><dt><?php esc_html_e( 'Выдан:', 'blikplus' ); ?></dt><dd><?php echo esc_html( $format( $args['issued'] ) ); ?></dd></div>
			<?php endif; ?>
			<?php if ( $args['issuer'] ) : ?>
				<div><dt><?php esc_html_e( 'Кем:', 'blikplus' ); ?></dt><dd><?php echo blikplus_text( $args['issuer'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?></dd></div>
			<?php endif; ?>
		</dl>
	</div>

	<?php if ( $status || $args['file_url'] ) : ?>
	<div class="card-doc__footer">
		<?php if ( $expired ) : ?>
			<span class="status status--expired">
				<?php
				/* translators: %s: дата окончания срока */
				printf( esc_html__( 'Срок истёк %s', 'blikplus' ), esc_html( $format( $args['valid_until'] ) ) );
				?>
			</span>
		<?php elseif ( $args['valid_until'] ) : ?>
			<span class="status status--valid">
				<?php
				/* translators: %s: дата окончания срока */
				printf( esc_html__( 'Действует до %s', 'blikplus' ), esc_html( $format( $args['valid_until'] ) ) );
				?>
			</span>
		<?php elseif ( $status ) : ?>
			<span class="status status--valid"><?php esc_html_e( 'Бессрочно', 'blikplus' ); ?></span>
		<?php endif; ?>

		<?php if ( $args['file_url'] ) : ?>
			<a class="link-arrow" href="<?php echo esc_url( $args['file_url'] ); ?>">
				<?php echo blikplus_icon( 'download' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php esc_html_e( 'Скачать', 'blikplus' ); ?>
				<?php if ( $args['file_meta'] ) : ?>
					<span class="text-muted"><?php echo esc_html( $args['file_meta'] ); ?></span>
				<?php endif; ?>
			</a>
		<?php endif; ?>
	</div>
	<?php endif; ?>
</article>
