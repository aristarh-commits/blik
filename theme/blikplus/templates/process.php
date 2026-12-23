<?php
/**
 * Template Name: Как мы работаем
 *
 * По шаблону «Разработка и производство» эталона: лид → цифры → что
 * обеспечивает результат → этапы 01–08 → виды работ → CTA.
 * Этапы и ресурсы — поля этой страницы, цифры — «Компания → Данные компании».
 */

defined( 'ABSPATH' ) || exit;

get_header();

$blikplus_num = 0;

while ( have_posts() ) :
	the_post();

	$blikplus_steps    = (array) blikplus_meta( 'steps' );
	$blikplus_features = (array) blikplus_meta( 'features' );

	get_template_part(
		'template-parts/components/page-head',
		null,
		array(
			'crumbs' => blikplus_breadcrumbs(),
			'title'  => get_the_title(),
			'lead'   => has_excerpt() ? get_the_excerpt() : '',
			'button' => true,
		)
	);

	if ( $blikplus_steps ) :
		?>
		<section class="section section--line" aria-labelledby="process-steps-title">
			<div class="container">
				<?php
				get_template_part(
					'template-parts/components/section-head',
					null,
					array(
						'num'   => sprintf( '%02d', ++$blikplus_num ),
						'title' => __( 'Этапы работ', 'blikplus' ),
						'id'    => 'process-steps-title',
					)
				);
				?>
				<?php if ( get_the_content() ) : ?>
					<div class="prose process-intro"><?php the_content(); ?></div>
				<?php endif; ?>
				<?php get_template_part( 'template-parts/components/steps', null, array( 'items' => $blikplus_steps ) ); ?>
			</div>
		</section>
	<?php elseif ( get_the_content() ) : ?>
		<section class="section section--line">
			<div class="container prose"><?php the_content(); ?></div>
		</section>
	<?php endif; ?>

	<?php if ( $blikplus_features ) : ?>
		<section class="section section--dark" aria-labelledby="process-features-title">
			<div class="container">
				<?php
				get_template_part(
					'template-parts/components/section-head',
					null,
					array(
						'num'   => sprintf( '%02d', ++$blikplus_num ),
						'title' => __( 'Что обеспечивает результат', 'blikplus' ),
						'id'    => 'process-features-title',
						'link'  => array(
							'url'   => blikplus_page_link( 'company/equipment' ),
							'label' => __( 'Техника и оснащение', 'blikplus' ),
						),
					)
				);
				get_template_part( 'template-parts/components/features', null, array( 'items' => $blikplus_features ) );
				?>
			</div>
		</section>
		<?php
	endif;
endwhile;

$blikplus_stats = array_filter( (array) blikplus_company( 'stats' ), static fn( $row ): bool => '' !== ( $row['value'] ?? '' ) );
if ( $blikplus_stats ) :
	?>
	<section class="section" aria-labelledby="process-stats-title">
		<div class="container">
			<?php
			get_template_part(
				'template-parts/components/section-head',
				null,
				array(
					'num'   => sprintf( '%02d', ++$blikplus_num ),
					'title' => __( 'Компания в цифрах', 'blikplus' ),
					'id'    => 'process-stats-title',
					'link'  => array(
						'url'   => blikplus_page_link( 'company' ),
						'label' => __( 'О компании', 'blikplus' ),
					),
				)
			);
			get_template_part( 'template-parts/components/stats', null, array( 'items' => $blikplus_stats ) );
			?>
		</div>
	</section>
<?php endif; ?>

<?php
get_template_part( 'template-parts/components/service-nav' );

get_template_part( 'template-parts/sections/cta' );

get_footer();
