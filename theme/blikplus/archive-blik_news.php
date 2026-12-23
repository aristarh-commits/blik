<?php
/**
 * Раздел «Новости» (/news/): карточки по 12 на странице, новые первыми.
 */

defined( 'ABSPATH' ) || exit;

get_header();

get_template_part(
	'template-parts/components/page-head',
	null,
	array(
		'crumbs' => blikplus_breadcrumbs(),
		'title'  => post_type_archive_title( '', false ),
		'lead'   => blikplus_archive_lead( 'blik_news' ),
	)
);
?>

<section class="section section--line" aria-label="<?php esc_attr_e( 'Список новостей', 'blikplus' ); ?>">
	<div class="container">
		<?php if ( have_posts() ) : ?>
			<ul class="grid grid--cards" role="list" data-reveal="stagger">
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<li>
						<?php
						get_template_part(
							'template-parts/cards/news',
							null,
							array(
								'url'     => get_permalink(),
								'title'   => get_the_title(),
								'date'    => get_the_date( 'Y-m-d' ),
								'heading' => 'h2',
							)
						);
						?>
					</li>
				<?php endwhile; ?>
			</ul>
			<?php blikplus_pagination(); ?>
		<?php else : ?>
			<p class="empty"><?php esc_html_e( 'Новостей пока нет.', 'blikplus' ); ?></p>
		<?php endif; ?>
	</div>
</section>

<?php
get_template_part( 'template-parts/sections/cta' );

get_footer();
