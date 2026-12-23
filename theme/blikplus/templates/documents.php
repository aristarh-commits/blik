<?php
/**
 * Template Name: Документы и допуски
 *
 * Документы из раздела «Документы» по категориям (справочник «Категории
 * документов»): допуски, электролаборатория, награды, письма. Документ
 * с истёкшим сроком на сайт не попадает. Внизу — карта партнёра.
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
		)
	);

	if ( get_the_content() ) :
		?>
		<div class="container prose page-text"><?php the_content(); ?></div>
		<?php
	endif;
endwhile;

$blikplus_groups = blikplus_document_groups();
foreach ( $blikplus_groups as $blikplus_index => $blikplus_group ) :
	$blikplus_id = 'docs-' . ( $blikplus_index + 1 );
	?>
	<section class="section section--line docs-group" aria-labelledby="<?php echo esc_attr( $blikplus_id ); ?>">
		<div class="container">
			<?php
			get_template_part(
				'template-parts/components/section-head',
				null,
				array(
					'num'   => sprintf( '%02d', $blikplus_index + 1 ),
					'title' => $blikplus_group['title'],
					'id'    => $blikplus_id,
					'lead'  => $blikplus_group['description'],
				)
			);
			?>
			<ul class="grid grid--3" role="list" data-reveal="stagger">
				<?php foreach ( $blikplus_group['documents'] as $blikplus_doc ) : ?>
					<li><?php get_template_part( 'template-parts/cards/document', null, blikplus_document_card( $blikplus_doc ) ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	</section>
<?php endforeach; ?>

<?php if ( ! $blikplus_groups ) : ?>
	<div class="container section--tight">
		<p class="empty"><?php esc_html_e( 'Документы готовятся к публикации.', 'blikplus' ); ?></p>
	</div>
<?php endif; ?>

<?php get_template_part( 'template-parts/sections/partner-card' ); ?>

<?php
get_template_part( 'template-parts/sections/cta' );

get_footer();
