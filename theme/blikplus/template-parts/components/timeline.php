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
			<h3 class="timeline__title"><?php echo esc_html( $item['title'] ?? '' ); ?></h3>
			<?php if ( ! empty( $item['text'] ) ) : ?>
				<p class="timeline__text"><?php echo esc_html( $item['text'] ); ?></p>
			<?php endif; ?>
		</li>
	<?php endforeach; ?>
</ol>
