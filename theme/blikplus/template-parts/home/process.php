<?php
/**
 * Главная, блок 4: полный цикл. Видео со стройки, если оно загружено;
 * иначе лента фото; ниже — этапы 01–05. Всё — из «Главная страница».
 */

defined( 'ABSPATH' ) || exit;

$video  = (int) blikplus_home( 'process_video' );
$video  = $video && str_starts_with( (string) get_post_mime_type( $video ), 'video/' ) ? $video : 0;
$photos = array_values( array_filter( (array) blikplus_home( 'process_photos' ), 'wp_attachment_is_image' ) );
$steps  = array_values(
	array_filter(
		(array) blikplus_home( 'process_steps' ),
		static fn( $step ): bool => is_array( $step ) && ! empty( $step['title'] )
	)
);

if ( ! $video && ! $photos && ! $steps ) {
	return;
}
?>
<section class="section home-process" aria-labelledby="home-process-title">
	<div class="container">
		<?php
		get_template_part(
			'template-parts/components/section-head',
			null,
			array(
				'title' => (string) blikplus_home( 'process_title' ),
				'id'    => 'home-process-title',
				'link'  => array(
					'url'   => home_url( '/company/process/' ),
					'label' => __( 'Как мы работаем', 'blikplus' ),
				),
			)
		);
		?>

		<?php if ( $video ) : ?>
			<figure class="home-process__video">
				<video controls preload="none" playsinline<?php echo $photos ? ' poster="' . esc_url( (string) wp_get_attachment_image_url( $photos[0], 'large' ) ) . '"' : ''; ?>>
					<source src="<?php echo esc_url( (string) wp_get_attachment_url( $video ) ); ?>" type="<?php echo esc_attr( (string) get_post_mime_type( $video ) ); ?>">
				</video>
			</figure>
		<?php elseif ( $photos ) : ?>
			<div class="photo-strip" role="region" aria-label="<?php esc_attr_e( 'Фото со стройки', 'blikplus' ); ?>" tabindex="0">
				<ul class="photo-strip__list">
					<?php foreach ( $photos as $photo ) : ?>
						<?php $caption = wp_get_attachment_caption( $photo ); ?>
						<li>
							<figure class="photo-strip__item">
								<?php
								echo wp_get_attachment_image(
									$photo,
									'large',
									false,
									array(
										'alt'     => $caption ? '' : (string) get_post_meta( $photo, '_wp_attachment_image_alt', true ),
										'loading' => 'lazy',
										'sizes'   => '(min-width: 1024px) 40vw, 85vw',
									)
								);
								?>
								<?php if ( $caption ) : ?>
									<figcaption><?php echo esc_html( $caption ); ?></figcaption>
								<?php endif; ?>
							</figure>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>

		<?php get_template_part( 'template-parts/components/steps', null, array( 'items' => $steps ) ); ?>
	</div>
</section>
