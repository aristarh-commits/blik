<?php
/**
 * Цифры-доказательства: крупное число в фирменном цвете и подпись.
 * Числа от 10 (кроме годов) при появлении набираются от нуля.
 *
 * @var array $args {
 *     @type array $items [ [ 'value' => '20', 'prefix' => '>', 'suffix' => 'кВ', 'label' => '…' ], ... ].
 * }
 */

defined( 'ABSPATH' ) || exit;

$items = $args['items'] ?? array();
if ( ! $items ) {
	return;
}
?>
<dl class="stats" data-reveal="line">
	<?php
	foreach ( $items as $item ) :
		// Число «набирается» при появлении (main.js, раздел 12), как у «ПКБ БЛИК+».
		// Годы и однозначные числа не считаем: «с 0 до 2008» звучит странно.
		$value = (string) ( $item['value'] ?? '' );
		$count = preg_match( '/^\d+$/', $value ) && (int) $value >= 10 && ( (int) $value < 1900 || (int) $value > 2100 );
		?>
		<div class="stat">
			<dt class="stat__label"><?php echo esc_html( blikplus_glue( blikplus_nbsp( (string) ( $item['label'] ?? '' ) ), true ) ); ?></dt>
			<dd class="stat__value">
				<?php if ( ! empty( $item['prefix'] ) ) : ?>
					<span class="stat__affix"><?php echo esc_html( $item['prefix'] ); ?></span>
				<?php endif; ?>
				<span<?php echo $count ? ' data-count' : ''; ?>><?php echo esc_html( $value ); ?></span>
				<?php if ( ! empty( $item['suffix'] ) ) : ?>
					<span class="stat__affix"><?php echo esc_html( $item['suffix'] ); ?></span>
				<?php endif; ?>
			</dd>
		</div>
	<?php endforeach; ?>
</dl>
