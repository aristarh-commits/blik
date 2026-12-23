<?php
/**
 * Ресурсы и направления карточками 01–06: номер, название, пояснение.
 * «Что обеспечивает результат», «Виды испытаний». Отличается от этапов
 * (steps) рамкой вокруг: это не последовательность, а набор.
 *
 * @var array $args {
 *     @type array  $items   [ [ 'title' => ..., 'text' => ... ], ... ].
 *     @type string $heading Тег названия, по умолчанию h3.
 * }
 */

defined( 'ABSPATH' ) || exit;

$items = $args['items'] ?? array();
if ( ! $items ) {
	return;
}
$heading = in_array( $args['heading'] ?? 'h3', array( 'h2', 'h3', 'h4' ), true ) ? ( $args['heading'] ?? 'h3' ) : 'h3';
?>
<ol class="features" role="list">
	<?php foreach ( $items as $index => $item ) : ?>
		<li class="feature">
			<span class="feature__num" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $index + 1 ) ); ?></span>
			<<?php echo esc_html( $heading ); ?> class="feature__title"<?php echo blikplus_fit( (string) ( $item['title'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- число собрано в blikplus_fit(). ?>><?php echo blikplus_caps( (string) ( $item['title'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_caps(). ?></<?php echo esc_html( $heading ); ?>>
			<?php if ( ! empty( $item['text'] ) ) : ?>
				<p class="feature__text"><?php echo blikplus_text( $item['text'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?></p>
			<?php endif; ?>
		</li>
	<?php endforeach; ?>
</ol>
