<?php
/**
 * Фото из медиатеки со ссылкой на полный размер и подписью
 * («Подпись к изображению» в медиатеке). Галереи проектов и фотохроники.
 *
 * @var array $args {
 *     @type int  $id    ID вложения.
 *     @type bool $eager Грузить сразу (первое фото на экране).
 *     @type bool $large Большое фото — шире sizes.
 * }
 */

defined( 'ABSPATH' ) || exit;

$id = (int) ( $args['id'] ?? 0 );
if ( ! $id || ! wp_attachment_is_image( $id ) ) {
	return;
}

$caption = wp_get_attachment_caption( $id );
$full    = wp_get_attachment_image_url( $id, 'full' );
$alt     = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
?>
<figure class="photo">
	<a class="photo__link" href="<?php echo esc_url( (string) $full ); ?>">
		<?php
		echo wp_get_attachment_image(
			$id,
			'large',
			false,
			array(
				'alt'           => $alt,
				'loading'       => empty( $args['eager'] ) ? 'lazy' : 'eager',
				'fetchpriority' => empty( $args['eager'] ) ? 'auto' : 'high',
				'sizes'         => empty( $args['large'] ) ? '(min-width: 1024px) 33vw, 100vw' : '(min-width: 1024px) 66vw, 100vw',
			)
		);
		?>
		<span class="screen-reader-text"><?php echo $alt ? esc_html__( '— открыть в полном размере', 'blikplus' ) : esc_html__( 'Открыть фото в полном размере', 'blikplus' ); ?></span>
	</a>
	<?php if ( $caption ) : ?>
		<figcaption class="photo__caption"><?php echo esc_html( $caption ); ?></figcaption>
	<?php endif; ?>
</figure>
