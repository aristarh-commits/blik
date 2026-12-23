<?php
/**
 * Схема «География работы»: сетка широт и долгот, Волга и точки регионов
 * (в областных центрах; чем больше проектов, тем крупнее точка).
 *
 * Своя линейная схема в стиле рисунков сайта, а не встроенная карта:
 * без чужих скриптов и cookie. Схема — иллюстрация (aria-hidden):
 * те же данные стоят рядом обычным списком.
 *
 * @var array $args { @type array $regions Из blikplus_geography(). }
 */

defined( 'ABSPATH' ) || exit;

$points = array_values( array_filter( $args['regions'] ?? array(), static fn( array $r ): bool => ! empty( $r['point'] ) ) );
if ( ! $points ) {
	return;
}

// Границы схемы по точкам, с полями; не меньше 7° по долготе и 6° по широте.
$lats    = array_map( static fn( array $r ): float => $r['point'][0], $points );
$lons    = array_map( static fn( array $r ): float => $r['point'][1], $points );
$lat_mid = ( min( $lats ) + max( $lats ) ) / 2;
$lon_mid = ( min( $lons ) + max( $lons ) ) / 2;
$lat_ext = max( ( max( $lats ) - min( $lats ) ) / 2 + 1.1, 3 );
$lon_ext = max( ( max( $lons ) - min( $lons ) ) / 2 + 1.6, 3.5 );
$lat_max = $lat_mid + $lat_ext;
$lat_min = $lat_mid - $lat_ext;
$lon_min = $lon_mid - $lon_ext;
$lon_max = $lon_mid + $lon_ext;

$scale  = 100;                                  // Единиц схемы на градус широты.
$kx     = cos( deg2rad( $lat_mid ) ) * $scale;   // Градус долготы короче к северу.
$width  = ( $lon_max - $lon_min ) * $kx;
$height = ( $lat_max - $lat_min ) * $scale;
$xy     = static fn( float $lat, float $lon ): array => array(
	round( ( $lon - $lon_min ) * $kx, 1 ),
	round( ( $lat_max - $lat ) * $scale, 1 ),
);

// Волга от Самары до дельты — по городам на берегу.
$volga = array(
	array( 53.20, 50.10 ), array( 53.16, 48.47 ), array( 52.49, 48.10 ), array( 52.05, 47.38 ),
	array( 51.53, 46.03 ), array( 50.08, 45.40 ), array( 49.06, 44.83 ), array( 48.71, 44.51 ),
	array( 48.47, 44.77 ), array( 48.06, 46.11 ), array( 47.25, 47.07 ), array( 46.35, 48.03 ),
	array( 45.80, 48.55 ),
);
$river = array();
foreach ( $volga as list( $lat, $lon ) ) {
	$river[] = implode( ',', $xy( $lat, $lon ) );
}

$short = static fn( string $name ): string => str_replace(
	array( 'Республика ', ' край', ' область' ),
	array( '', ' кр.', ' обл.' ),
	$name
);

// Подписи точек: каждая встаёт справа, слева, под или над точкой — туда,
// где не задевает чужие точки и уже поставленные подписи и не выходит за схему.
// Ширина подписи — на глаз: ~11 единиц на букву при размере 20 (см. .geo-map__label).
$overlaps = static fn( array $a, array $b ): bool => $a[0] < $b[2] && $b[0] < $a[2] && $a[1] < $b[3] && $b[1] < $a[3];
$marks    = array();
foreach ( $points as $region ) {
	list( $x, $y ) = $xy( $region['point'][0], $region['point'][1] );
	$marks[]       = array(
		'x'      => $x,
		'y'      => $y,
		'radius' => round( 7 + 4 * sqrt( max( 1, $region['count'] ) ), 1 ),
		'label'  => $short( $region['name'] ),
		'key'    => blikplus_geo_key( $region['name'] ),
	);
}
$halos  = array_map( static fn( array $m ): array => array( $m['x'] - $m['radius'], $m['y'] - $m['radius'], $m['x'] + $m['radius'], $m['y'] + $m['radius'] ), $marks );
$placed = array();
foreach ( $marks as $i => $mark ) {
	$w     = mb_strlen( $mark['label'] ) * 11;
	$gap   = $mark['radius'] + 8;
	$right = array( 'start', $mark['x'] + $gap, $mark['y'] + 6 );
	$left  = array( 'end', $mark['x'] - $gap, $mark['y'] + 6 );
	$sides = $mark['x'] > $width * 0.58 ? array( $left, $right ) : array( $right, $left );
	$sides[] = array( 'middle', $mark['x'], $mark['y'] + $gap + 14 );
	$sides[] = array( 'middle', $mark['x'], $mark['y'] - $gap );

	$marks[ $i ]['text'] = $sides[0];
	foreach ( $sides as $side ) {
		list( $anchor, $tx, $ty ) = $side;
		$x0  = 'start' === $anchor ? $tx : ( 'end' === $anchor ? $tx - $w : $tx - $w / 2 );
		$box = array( $x0, $ty - 16, $x0 + $w, $ty + 4 );
		$hit = $box[0] < 0 || $box[2] > $width || $box[1] < 0 || $box[3] > $height;
		foreach ( $halos as $j => $halo ) {
			$hit = $hit || ( $j !== $i && $overlaps( $box, $halo ) );
		}
		foreach ( $placed as $other ) {
			$hit = $hit || $overlaps( $box, $other );
		}
		if ( ! $hit ) {
			$marks[ $i ]['text'] = $side;
			break;
		}
	}
	list( $anchor, $tx, $ty ) = $marks[ $i ]['text'];
	$x0       = 'start' === $anchor ? $tx : ( 'end' === $anchor ? $tx - $w : $tx - $w / 2 );
	$placed[] = array( $x0, $ty - 16, $x0 + $w, $ty + 4 );
}
?>
<svg class="geo-map" viewBox="0 0 <?php echo esc_attr( (string) round( $width ) ); ?> <?php echo esc_attr( (string) round( $height ) ); ?>" aria-hidden="true" focusable="false">
	<defs>
		<clipPath id="geo-map-clip">
			<rect width="<?php echo esc_attr( (string) round( $width ) ); ?>" height="<?php echo esc_attr( (string) round( $height ) ); ?>"/>
		</clipPath>
	</defs>
	<g class="geo-map__grid">
		<?php for ( $lat = (int) ceil( $lat_min ); $lat <= $lat_max; $lat++ ) : ?>
			<?php list( , $y ) = $xy( $lat, $lon_min ); ?>
			<line x1="0" y1="<?php echo esc_attr( (string) $y ); ?>" x2="<?php echo esc_attr( (string) round( $width ) ); ?>" y2="<?php echo esc_attr( (string) $y ); ?>"/>
			<?php if ( 0 === $lat % 2 ) : ?>
				<text x="6" y="<?php echo esc_attr( (string) ( $y - 6 ) ); ?>"><?php echo esc_html( $lat . '°' ); ?></text>
			<?php endif; ?>
		<?php endfor; ?>
		<?php for ( $lon = (int) ceil( $lon_min ); $lon <= $lon_max; $lon++ ) : ?>
			<?php list( $x ) = $xy( $lat_min, $lon ); ?>
			<line x1="<?php echo esc_attr( (string) $x ); ?>" y1="0" x2="<?php echo esc_attr( (string) $x ); ?>" y2="<?php echo esc_attr( (string) round( $height ) ); ?>"/>
			<?php if ( 0 === $lon % 2 ) : ?>
				<text x="<?php echo esc_attr( (string) ( $x + 6 ) ); ?>" y="<?php echo esc_attr( (string) ( round( $height ) - 8 ) ); ?>"><?php echo esc_html( $lon . '°' ); ?></text>
			<?php endif; ?>
		<?php endfor; ?>
	</g>

	<polyline class="geo-map__river" clip-path="url(#geo-map-clip)" points="<?php echo esc_attr( implode( ' ', $river ) ); ?>"/>
	<?php list( $rx, $ry ) = $xy( 49.6, 45.25 ); ?>
	<text class="geo-map__river-label" x="<?php echo esc_attr( (string) $rx ); ?>" y="<?php echo esc_attr( (string) $ry ); ?>">р. Волга</text>

	<?php foreach ( $marks as $mark ) : ?>
		<?php list( $anchor, $tx, $ty ) = $mark['text']; ?>
		<g class="geo-map__point" data-geo="<?php echo esc_attr( $mark['key'] ); ?>">
			<circle class="geo-map__halo" cx="<?php echo esc_attr( (string) $mark['x'] ); ?>" cy="<?php echo esc_attr( (string) $mark['y'] ); ?>" r="<?php echo esc_attr( (string) $mark['radius'] ); ?>"/>
			<circle class="geo-map__dot" cx="<?php echo esc_attr( (string) $mark['x'] ); ?>" cy="<?php echo esc_attr( (string) $mark['y'] ); ?>" r="4"/>
			<text class="geo-map__label" x="<?php echo esc_attr( (string) round( $tx, 1 ) ); ?>" y="<?php echo esc_attr( (string) round( $ty, 1 ) ); ?>" text-anchor="<?php echo esc_attr( $anchor ); ?>"><?php echo esc_html( $mark['label'] ); ?></text>
		</g>
	<?php endforeach; ?>
</svg>
