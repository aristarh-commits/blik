<?php
/**
 * Линия электропередачи на горизонте — фон блока «Получите консультацию».
 * Три опоры уходят вдаль, между ними провисают провода, по проводам бегут
 * импульсы. В верхушки опор ([data-strike]) бьёт молния из energy.js: на миг
 * линия вспыхивает (.is-charged). Только оформление.
 */

defined( 'ABSPATH' ) || exit;

// Опоры: x основания, y земли, высота. Крайние — за краем рисунка, к ним уходят провода.
$pylons = array(
	array( 140, 452, 70 ),
	array( 300, 462, 135 ),
	array( 540, 486, 235 ),
	array( 900, 520, 420 ),
	array( 1620, 600, 860 ),
);
// Траверсы: высота от верха и вылет — в долях высоты опоры.
$arms = array( array( 0.1, 0.115 ), array( 0.2, 0.16 ), array( 0.3, 0.135 ) );
$n    = static fn( float $value ): string => (string) round( $value, 1 );

// Куда крепится провод: опора, траверса, сторона (−1 или 1), гирлянда изоляторов.
$hook = static function ( array $pylon, array $arm, int $side ): array {
	list( $x, $ground, $height ) = $pylon;
	return array( $x + $side * $arm[1] * $height, $ground - $height + ( $arm[0] + 0.045 ) * $height );
};

$wires = array();
foreach ( $arms as $arm ) {
	foreach ( array( -1, 1 ) as $side ) {
		$path = '';
		foreach ( $pylons as $index => $pylon ) {
			list( $x, $y ) = $hook( $pylon, $arm, $side );
			if ( 0 === $index ) {
				$path = 'M' . $n( $x ) . ' ' . $n( $y );
				continue;
			}
			list( $px, $py ) = $hook( $pylons[ $index - 1 ], $arm, $side );
			$sag             = ( $x - $px ) * 0.2;
			$path           .= 'Q' . $n( $px + ( $x - $px ) * 0.45 ) . ' ' . $n( ( $py + $y ) / 2 + $sag ) . ' ' . $n( $x ) . ' ' . $n( $y );
		}
		$wires[] = $path;
	}
}
?>
<svg class="power-line" viewBox="0 0 1400 520" fill="none" stroke="currentColor" aria-hidden="true" focusable="false">
	<g class="power-line__wires">
		<?php foreach ( $wires as $wire ) : ?>
			<path d="<?php echo esc_attr( $wire ); ?>"/>
		<?php endforeach; ?>
	</g>
	<?php
	foreach ( array_slice( $pylons, 1, 3 ) as $index => $pylon ) :
		list( $x, $ground, $height ) = $pylon;
		$at   = static fn( float $dx, float $dy ): string => $n( $x + $dx * $height ) . ' ' . $n( $ground - $height + $dy * $height );
		$body = 'M' . $at( -0.115, 1 ) . 'L' . $at( -0.03, 0.36 ) . 'L' . $at( -0.022, 0.06 ) . 'L' . $at( 0, 0 ) . 'L' . $at( 0.022, 0.06 ) . 'L' . $at( 0.03, 0.36 ) . 'L' . $at( 0.115, 1 );
		$web  = '';
		// Решётка: крест-накрест по поясам, книзу шире.
		$rows = array( 0.06, 0.13, 0.2, 0.28, 0.36, 0.46, 0.58, 0.74, 1 );
		$half = static fn( float $t ): float => $t <= 0.36 ? 0.022 + ( $t - 0.06 ) / 0.3 * 0.008 : 0.03 + ( $t - 0.36 ) / 0.64 * 0.085;
		for ( $row = 1, $rows_count = count( $rows ); $row < $rows_count; $row++ ) {
			$a    = $rows[ $row - 1 ];
			$b    = $rows[ $row ];
			$web .= 'M' . $at( -$half( $a ), $a ) . 'L' . $at( $half( $b ), $b ) . 'M' . $at( $half( $a ), $a ) . 'L' . $at( -$half( $b ), $b );
			$web .= $row < $rows_count - 1 ? 'M' . $at( -$half( $b ), $b ) . 'L' . $at( $half( $b ), $b ) : '';
		}
		$cross = '';
		foreach ( $arms as $arm ) {
			$cross .= 'M' . $at( -$arm[1], $arm[0] ) . 'L' . $at( 0, $arm[0] - 0.035 ) . 'L' . $at( $arm[1], $arm[0] ) . 'Z';
			$cross .= 'M' . $at( -$arm[1], $arm[0] ) . 'V' . $n( $ground - $height + ( $arm[0] + 0.045 ) * $height ) . 'M' . $at( $arm[1], $arm[0] ) . 'V' . $n( $ground - $height + ( $arm[0] + 0.045 ) * $height );
		}
		?>
		<g class="power-line__pylon" style="--depth: <?php echo esc_attr( (string) ( $index + 1 ) ); ?>">
			<path d="<?php echo esc_attr( $body . $cross ); ?>"/>
			<path class="power-line__web" d="<?php echo esc_attr( $web ); ?>"/>
			<circle class="power-line__top" cx="<?php echo esc_attr( $n( $x ) ); ?>" cy="<?php echo esc_attr( $n( $ground - $height ) ); ?>" r="2.5"<?php echo $index ? ' data-strike' : ''; ?>/>
		</g>
	<?php endforeach; ?>
	<g class="power-line__current">
		<?php foreach ( array( 1, 3, 4 ) as $index ) : ?>
			<path pathLength="100" d="<?php echo esc_attr( $wires[ $index ] ); ?>"/>
		<?php endforeach; ?>
	</g>
</svg>
