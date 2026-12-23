<?php
/**
 * История компании: год, событие, пояснение. На широком экране — в линию
 * слева направо, на телефоне — столбиком с линией слева.
 *
 * @var array $args { @type array $items [ [ 'year' => '2008', 'title' => ..., 'text' => ... ], ... ]. }
 */

defined( 'ABSPATH' ) || exit;

$items = $args['items'] ?? array();
if ( ! $items ) {
	return;
}
?>
<ol class="timeline" role="list" data-reveal="line">
	<?php foreach ( $items as $item ) : ?>
		<li class="timeline__item">
			<?php if ( ! empty( $item['year'] ) ) : ?>
				<span class="timeline__year"><?php echo esc_html( $item['year'] ); ?></span>
			<?php endif; ?>
			<h3 class="timeline__title"<?php echo blikplus_fit( (string) ( $item['title'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- число собрано в blikplus_fit(). ?>><?php echo blikplus_caps( (string) ( $item['title'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_caps(). ?></h3>
			<?php if ( ! empty( $item['text'] ) ) : ?>
				<p class="timeline__text"><?php echo blikplus_text( $item['text'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?></p>
			<?php endif; ?>
		</li>
	<?php endforeach; ?>
</ol>
