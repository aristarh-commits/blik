<?php
/**
 * Карточка новости: дата, заголовок, стрелка. Вся карточка — ссылка.
 *
 * @var array $args {
 *     @type string $url     Ссылка.
 *     @type string $title   Заголовок новости.
 *     @type string $date    Дата в формате Y-m-d.
 *     @type string $heading Тег заголовка, по умолчанию h3.
 * }
 */

defined( 'ABSPATH' ) || exit;

$args = wp_parse_args(
	$args,
	array(
		'url'     => '',
		'title'   => '',
		'date'    => '',
		'heading' => 'h3',
	)
);

$heading   = in_array( $args['heading'], array( 'h2', 'h3', 'h4' ), true ) ? $args['heading'] : 'h3';
$timestamp = $args['date'] ? strtotime( $args['date'] ) : false;
?>
<a class="card-news" href="<?php echo esc_url( $args['url'] ); ?>">
	<div>
		<?php if ( $timestamp ) : ?>
			<time class="card-news__date" datetime="<?php echo esc_attr( gmdate( 'Y-m-d', $timestamp ) ); ?>">
				<?php echo esc_html( wp_date( 'j F Y', $timestamp ) ); ?>
			</time>
		<?php endif; ?>
		<<?php echo esc_html( $heading ); ?> class="card-news__title"<?php echo blikplus_fit( $args['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- число собрано в blikplus_fit(). ?>><?php echo blikplus_caps( $args['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_caps(). ?></<?php echo esc_html( $heading ); ?>>
	</div>
	<span class="card-news__more"><?php echo blikplus_icon( 'arrow-up-right' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?></span>
</a>
