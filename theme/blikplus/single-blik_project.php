<?php
/**
 * Карточка объекта (/projects/ps-110-funtovskaya/): шапка с метками →
 * фото (или line-art, пока фото нет) → параметры и описание → виды работ
 * → похожие проекты → CTA.
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();

	$blikplus_project = get_post();
	$blikplus_card    = blikplus_project_card( $blikplus_project );
	$blikplus_photos  = blikplus_project_photos( $blikplus_project );
	$blikplus_spec    = blikplus_project_spec( $blikplus_project );
	$blikplus_map     = blikplus_map_url( (string) blikplus_meta( 'coords' ) );
	$blikplus_works   = array_filter(
		array_map( 'get_post', (array) blikplus_meta( 'services' ) ),
		static fn( $service ): bool => $service instanceof WP_Post && 'publish' === $service->post_status
	);

	get_template_part(
		'template-parts/components/page-head',
		null,
		array(
			'crumbs' => blikplus_breadcrumbs(),
			'title'  => get_the_title(),
			'lead'   => has_excerpt() ? get_the_excerpt() : '',
			'tags'   => $blikplus_card['tags'],
		)
	);
	?>

	<div class="container project-media">
		<?php if ( $blikplus_photos ) : ?>
			<ul class="gallery<?php echo 1 === count( $blikplus_photos ) ? ' gallery--single' : ''; ?>" role="list" aria-label="<?php esc_attr_e( 'Фотографии объекта', 'blikplus' ); ?>">
				<?php foreach ( $blikplus_photos as $blikplus_index => $blikplus_photo ) : ?>
					<li class="gallery__item">
						<?php get_template_part( 'template-parts/components/photo', null, array( 'id' => $blikplus_photo, 'eager' => 0 === $blikplus_index, 'large' => 0 === $blikplus_index ) ); ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<?php
			// Без фото — крупный план знака по отрасли, если он есть, иначе чертёж объекта.
			$blikplus_terms = get_the_terms( $blikplus_project, 'blik_industry' );
			$blikplus_view  = is_array( $blikplus_terms ) && $blikplus_terms ? blikplus_landscape_view( blikplus_landscape_view_for( $blikplus_terms[0]->slug ) ) : '';
			$blikplus_holo  = $blikplus_view ? '' : blikplus_holo( blikplus_holo_for_industry( is_array( $blikplus_terms ) && $blikplus_terms ? $blikplus_terms[0]->slug : '' ) );
			?>
			<div class="project-media__placeholder placeholder" aria-hidden="true">
				<?php echo $blikplus_view . $blikplus_holo; // phpcs:ignore WordPress.Security.EscapeOutput -- готовая разметка. ?>
				<?php if ( $blikplus_card['voltage'] ) : ?>
					<span class="placeholder__mark"><?php echo esc_html( $blikplus_card['voltage'] ); ?></span>
				<?php endif; ?>
			</div>
			<?php echo $blikplus_holo ? blikplus_holo_pause() : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- готовая разметка. ?>
		<?php endif; ?>
	</div>

	<section class="section" aria-label="<?php esc_attr_e( 'О проекте', 'blikplus' ); ?>">
		<div class="container split split--reverse">
			<?php if ( $blikplus_spec || $blikplus_map ) : ?>
				<div class="split__aside">
					<h2 class="h4 split__title"><?php esc_html_e( 'Параметры объекта', 'blikplus' ); ?></h2>
					<?php get_template_part( 'template-parts/components/spec-table', null, array( 'rows' => $blikplus_spec ) ); ?>
					<?php if ( $blikplus_map ) : ?>
						<a class="link-arrow split__link" href="<?php echo esc_url( $blikplus_map ); ?>" target="_blank" rel="noopener">
							<?php echo blikplus_icon( 'map-pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<?php esc_html_e( 'Объект на карте', 'blikplus' ); ?>
							<span class="screen-reader-text"><?php esc_html_e( '(Яндекс Карты, откроются в новой вкладке)', 'blikplus' ); ?></span>
						</a>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="split__main">
				<?php if ( get_the_content() ) : ?>
					<div class="prose"><?php the_content(); ?></div>
				<?php endif; ?>

				<?php if ( $blikplus_works ) : ?>
					<h2 class="h4 split__title"><?php esc_html_e( 'Что мы делали', 'blikplus' ); ?></h2>
					<ul class="link-list" role="list">
						<?php foreach ( $blikplus_works as $blikplus_work ) : ?>
							<li>
								<a class="link-list__link" href="<?php echo esc_url( (string) get_permalink( $blikplus_work ) ); ?>">
									<?php
									$blikplus_art = (string) blikplus_meta( 'art', $blikplus_work );
									if ( $blikplus_art ) {
										echo blikplus_icon( $blikplus_art, 'link-list__art' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG.
									}
									?>
									<span><?php echo blikplus_text( get_the_title( $blikplus_work ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- экранировано в blikplus_text(). ?></span>
									<?php echo blikplus_icon( 'arrow-up-right' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>
		</div>
	</section>

	<?php
	get_template_part(
		'template-parts/sections/projects',
		null,
		array(
			'projects' => blikplus_related_projects( $blikplus_project, 4 ),
			'title'    => __( 'Другие проекты', 'blikplus' ),
			'id'       => 'related-projects-title',
			'surface'  => true,
		)
	);

endwhile;

get_template_part( 'template-parts/sections/cta' );

get_footer();
