<?php
/**
 * Template Name: О компании
 *
 * По шаблону эталона: лид → текст → «Компания в цифрах» → история →
 * география работы → документы → CTA. Цифры и история — «Компания →
 * Данные компании», регионы — справочник «Проекты → Регионы».
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();

	get_template_part(
		'template-parts/components/page-head',
		null,
		array(
			'crumbs' => blikplus_breadcrumbs(),
			'title'  => get_the_title(),
			'lead'   => has_excerpt() ? get_the_excerpt() : '',
			'holo'   => blikplus_holo( 'company', 'page-head__view', array( 'years' => blikplus_holo_years() ) ),
		)
	);

	if ( get_the_content() ) :
		?>
		<section class="section section--line" aria-label="<?php esc_attr_e( 'О компании', 'blikplus' ); ?>">
			<div class="container">
				<div class="prose prose--columns"><?php the_content(); ?></div>
			</div>
		</section>
		<?php
	endif;
endwhile;

// Номера разделов 01, 02… по порядку показанных блоков: пустой блок не оставляет дыры в нумерации.
$blikplus_num   = 0;
$blikplus_stats = array_filter( (array) blikplus_company( 'stats' ), static fn( $row ): bool => '' !== ( $row['value'] ?? '' ) );
if ( $blikplus_stats ) :
	?>
	<section class="section section--surface" aria-labelledby="about-stats-title">
		<div class="container">
			<?php
			get_template_part(
				'template-parts/components/section-head',
				null,
				array(
					'num'   => sprintf( '%02d', ++$blikplus_num ),
					'title' => __( 'Компания в цифрах', 'blikplus' ),
					'id'    => 'about-stats-title',
				)
			);
			get_template_part( 'template-parts/components/stats', null, array( 'items' => $blikplus_stats ) );
			?>
		</div>
	</section>
<?php endif; ?>

<?php
$blikplus_history = array_filter( (array) blikplus_company( 'history' ), static fn( $row ): bool => '' !== ( $row['title'] ?? '' ) );
if ( $blikplus_history ) :
	?>
	<section class="section" id="history" aria-labelledby="about-history-title">
		<div class="container">
			<?php
			get_template_part(
				'template-parts/components/section-head',
				null,
				array(
					'num'   => sprintf( '%02d', ++$blikplus_num ),
					'title' => __( 'История', 'blikplus' ),
					'id'    => 'about-history-title',
				)
			);
			get_template_part( 'template-parts/components/timeline', null, array( 'items' => $blikplus_history ) );
			?>
		</div>
	</section>
<?php endif; ?>

<?php
$blikplus_regions = blikplus_geography();
if ( $blikplus_regions ) :
	?>
	<section class="section section--dark geo" id="geography" aria-labelledby="about-geo-title">
		<div class="container">
			<?php
			get_template_part(
				'template-parts/components/section-head',
				null,
				array(
					'num'   => sprintf( '%02d', ++$blikplus_num ),
					'title' => __( 'География работы', 'blikplus' ),
					'id'    => 'about-geo-title',
					'lead'  => __( 'Юг России: регионы, где мы построили объекты. Название региона в списке ведёт к его проектам.', 'blikplus' ),
				)
			);
			?>
			<div class="geo__body">
				<ol class="geo__list" role="list">
					<?php foreach ( $blikplus_regions as $blikplus_region ) : ?>
						<li>
							<a class="geo__link" href="<?php echo esc_url( $blikplus_region['url'] ); ?>" data-geo="<?php echo esc_attr( blikplus_geo_key( $blikplus_region['name'] ) ); ?>">
								<span class="geo__name"><?php echo esc_html( $blikplus_region['name'] ); ?></span>
								<span class="geo__count">
									<?php
									echo esc_html(
										$blikplus_region['count'] . ' ' . blikplus_plural( $blikplus_region['count'], 'проект', 'проекта', 'проектов' )
									);
									?>
								</span>
								<?php echo blikplus_icon( 'arrow-up-right' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ol>
				<?php get_template_part( 'template-parts/components/geo-map', null, array( 'regions' => $blikplus_regions ) ); ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php
$blikplus_docs = blikplus_documents( array( 'badge' => true ) );
if ( $blikplus_docs ) :
	?>
	<section class="section" aria-labelledby="about-docs-title">
		<div class="container">
			<?php
			get_template_part(
				'template-parts/components/section-head',
				null,
				array(
					'num'   => sprintf( '%02d', ++$blikplus_num ),
					'title' => __( 'Допуски', 'blikplus' ),
					'id'    => 'about-docs-title',
					'link'  => array(
						'url'   => blikplus_page_link( 'company/documents' ),
						'label' => __( 'Все документы', 'blikplus' ),
					),
				)
			);
			?>
			<ul class="grid grid--3" role="list" data-reveal="stagger">
				<?php foreach ( $blikplus_docs as $blikplus_doc ) : ?>
					<li><?php get_template_part( 'template-parts/cards/document', null, blikplus_document_card( $blikplus_doc ) ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
<?php endif; ?>

<?php
get_template_part( 'template-parts/sections/cta' );

get_footer();
