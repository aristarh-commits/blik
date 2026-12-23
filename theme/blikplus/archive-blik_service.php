<?php
/**
 * Раздел «Виды работ» (/services/): пять направлений на тёмном фоне,
 * этапы полного цикла, проекты, CTA. Порядок — поле «Порядок» вида работ.
 */

defined( 'ABSPATH' ) || exit;

get_header();

get_template_part(
	'template-parts/components/page-head',
	null,
	array(
		'crumbs' => blikplus_breadcrumbs(),
		'title'  => post_type_archive_title( '', false ),
		'lead'   => blikplus_archive_lead( 'blik_service' ),
		'button' => true,
		'holo'   => blikplus_holo( 'works', 'page-head__view', array( 'models' => blikplus_holo_works( $GLOBALS['wp_query']->posts ) ) ),
	)
);
?>

<section class="section section--dark" aria-label="<?php esc_attr_e( 'Направления работ', 'blikplus' ); ?>">
	<div class="container">
		<?php if ( have_posts() ) : ?>
			<ul class="grid grid--5" role="list" data-reveal="stagger">
				<?php
				$blikplus_num = 0;
				while ( have_posts() ) :
					the_post();
					++$blikplus_num;
					?>
					<li>
						<?php
						get_template_part(
							'template-parts/cards/service',
							null,
							array(
								'num'   => sprintf( '%02d', $blikplus_num ),
								'title' => get_the_title(),
								'url'   => get_permalink(),
								'art'   => (string) blikplus_meta( 'art' ),
								'text'  => get_the_excerpt(),
								'tag'   => 'h2',
							)
						);
						?>
					</li>
				<?php endwhile; ?>
			</ul>
		<?php else : ?>
			<p><?php esc_html_e( 'Виды работ ещё не добавлены.', 'blikplus' ); ?></p>
		<?php endif; ?>
	</div>
</section>

<?php
$blikplus_steps = (array) blikplus_home( 'process_steps' );
if ( $blikplus_steps ) :
	?>
	<section class="section" aria-labelledby="services-process-title">
		<div class="container">
			<?php
			get_template_part(
				'template-parts/components/section-head',
				null,
				array(
					'title' => (string) blikplus_home( 'process_title' ),
					'id'    => 'services-process-title',
					'link'  => array(
						'url'   => blikplus_page_link( 'company/process' ),
						'label' => __( 'Как мы работаем', 'blikplus' ),
					),
				)
			);
			get_template_part( 'template-parts/components/steps', null, array( 'items' => $blikplus_steps ) );
			?>
		</div>
	</section>
<?php endif; ?>

<?php
get_template_part(
	'template-parts/sections/projects',
	null,
	array(
		'projects' => blikplus_home_projects( 4 ),
		'lead'     => blikplus_archive_lead( 'blik_project' ),
		'surface'  => true,
	)
);

get_template_part( 'template-parts/sections/cta' );

get_footer();
