<?php
/**
 * Страница вида работ (/services/substations/) по шаблону категории эталона:
 * шапка с line-art → описание и таблица параметров → этапы → проекты
 * с этим видом работ → допуски → другие виды работ → CTA.
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();

	$blikplus_service  = get_post();
	$blikplus_voltage  = (string) blikplus_meta( 'voltage' );
	$blikplus_spec     = array_map(
		static fn( array $row ): array => array( $row['label'] ?? '', $row['value'] ?? '' ),
		(array) blikplus_meta( 'spec' )
	);
	$blikplus_steps    = (array) blikplus_meta( 'steps' );
	$blikplus_docs     = blikplus_documents( array( 'ids' => (array) blikplus_meta( 'documents' ) ) );
	$blikplus_projects = blikplus_service_projects( $blikplus_service->ID, 4 );

	get_template_part(
		'template-parts/components/page-head',
		null,
		array(
			'crumbs' => blikplus_breadcrumbs(),
			'title'  => get_the_title(),
			'lead'   => has_excerpt() ? get_the_excerpt() : '',
			'art'    => (string) blikplus_meta( 'art' ),
			'tags'   => $blikplus_voltage ? array( $blikplus_voltage ) : array(),
			'button' => true,
			'view'   => blikplus_landscape_view_for( $blikplus_service->post_name ),
			'holo'   => blikplus_holo( blikplus_holo_for( $blikplus_service ), 'page-head__view' ),
		)
	);
	?>

	<?php if ( get_the_content() || $blikplus_spec ) : ?>
		<section class="section section--line" aria-label="<?php esc_attr_e( 'Описание и параметры', 'blikplus' ); ?>">
			<div class="container split">
				<?php if ( get_the_content() ) : ?>
					<div class="prose split__main">
						<?php the_content(); ?>
					</div>
				<?php endif; ?>
				<?php if ( $blikplus_spec ) : ?>
					<div class="split__aside">
						<h2 class="h4 split__title"><?php esc_html_e( 'Параметры работ', 'blikplus' ); ?></h2>
						<?php get_template_part( 'template-parts/components/spec-table', null, array( 'rows' => $blikplus_spec ) ); ?>
					</div>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $blikplus_steps ) : ?>
		<section class="section section--surface" aria-labelledby="service-steps-title">
			<div class="container">
				<?php
				get_template_part(
					'template-parts/components/section-head',
					null,
					array(
						'title' => __( 'Этапы работ', 'blikplus' ),
						'id'    => 'service-steps-title',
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
			'projects' => $blikplus_projects,
			'title'    => __( 'Проекты', 'blikplus' ),
			'id'       => 'service-projects-title',
			'link'     => array(
				'url'   => add_query_arg( 'service', $blikplus_service->post_name, (string) get_post_type_archive_link( 'blik_project' ) ) . '#filter',
				'label' => __( 'Все проекты с этим видом работ', 'blikplus' ),
			),
		)
	);
	?>

	<?php if ( $blikplus_docs ) : ?>
		<section class="section section--line" aria-labelledby="service-docs-title">
			<div class="container">
				<?php
				get_template_part(
					'template-parts/components/section-head',
					null,
					array(
						'title' => __( 'Допуски', 'blikplus' ),
						'id'    => 'service-docs-title',
						'link'  => array(
							'url'   => blikplus_page_link( 'company/documents' ),
							'label' => __( 'Все документы', 'blikplus' ),
						),
					)
				);
				?>
				<ul class="grid grid--cards" role="list" data-reveal="stagger">
					<?php foreach ( $blikplus_docs as $blikplus_doc ) : ?>
						<li><?php get_template_part( 'template-parts/cards/document', null, blikplus_document_card( $blikplus_doc ) ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
	<?php endif; ?>

	<?php
	get_template_part(
		'template-parts/components/service-nav',
		null,
		array( 'current' => $blikplus_service->ID )
	);

endwhile;

get_template_part( 'template-parts/sections/cta' );

get_footer();
