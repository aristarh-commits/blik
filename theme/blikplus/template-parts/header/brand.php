<?php
/**
 * Логотип-ссылка на главную: знак из двух лент и надпись «БЛИК+» (inc/logo.php).
 * Если в «Внешний вид → Настроить → Свойства сайта» загружен свой логотип,
 * показываем его. При наведении по знаку пробегает блик, а в шапке ещё и ток
 * бежит по лентам и поворачивается плюс — как у «ПКБ БЛИК+».
 *
 * @var array $args {
 *     @type string $class Дополнительный класс ссылки.
 *     @type bool   $desc  Показывать подпись.
 *     @type bool   $run   Ток по лентам при наведении (шапка).
 * }
 */

defined( 'ABSPATH' ) || exit;

$class = $args['class'] ?? '';
$desc  = $args['desc'] ?? true;
$run   = $args['run'] ?? false;

if ( has_custom_logo() ) {
	the_custom_logo();
	return;
}
?>
<a class="brand <?php echo esc_attr( $class ); ?>" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
	<?php echo blikplus_logo( 'row', array( 'class' => 'brand__logo', 'label' => 'БЛИК+', 'run' => $run ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- разметка собрана в blikplus_logo(). ?>
	<?php if ( $desc ) : ?>
		<span class="brand__desc"><?php echo esc_html( get_bloginfo( 'description' ) ); ?></span>
	<?php endif; ?>
</a>
