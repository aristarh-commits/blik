<?php
/**
 * Этапы работ 01, 02…: номер, название, пояснение.
 *
 * @var array $args {
 *     @type array $items [ [ 'title' => ..., 'text' => ... ], ... ].
 * }
 */

defined( 'ABSPATH' ) || exit;

$items = $args['items'] ?? array();
if ( ! $items ) {
	return;
}

// Колонок на широком экране — до пяти, ряды поровну: 8 этапов — 4 + 4, а не 5 + 3.
$count   = count( $items );
$columns = (int) ceil( $count / ceil( $count / 5 ) );
?>
<ol class="steps" data-reveal="line" style="--steps-columns: <?php echo esc_attr( (string) $columns ); ?>">
	<?php foreach ( $items as $index => $item ) : ?>
		<li class="step">
			<span class="step__num" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $index + 1 ) ); ?></span>
			<h3 class="step__title"<?php echo blikplus_fit( (string) ( $item['title'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- число собрано в blikplus_fit(). ?>><?php echo blikplus_caps( (string) ( $item['title'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_caps(). ?></h3>
			<?php if ( ! empty( $item['text'] ) ) : ?>
				<p class="step__text"><?php echo blikplus_text( $item['text'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?></p>
			<?php endif; ?>
		</li>
	<?php endforeach; ?>
</ol>
