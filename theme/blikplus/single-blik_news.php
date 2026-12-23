<?php
/**
 * Новость: дата, заголовок, фото, текст, «Все новости», три другие новости.
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();

	$blikplus_news = get_post();

	get_template_part(
		'template-parts/components/page-head',
		null,
		array(
			'crumbs'  => blikplus_breadcrumbs(),
			'title'   => get_the_title(),
			'eyebrow' => get_the_date( 'j F Y' ),
			'date'    => get_the_date( 'Y-m-d' ),
		)
	);
	?>

	<article class="section section--line article" aria-label="<?php echo esc_attr( get_the_title() ); ?>">
		<div class="container article__inner">
			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="article__media">
					<?php
					the_post_thumbnail(
						'large',
						array(
							'loading'       => 'eager',
							'fetchpriority' => 'high',
							'sizes'         => '(min-width: 1024px) 60vw, 100vw',
						)
					);
					$blikplus_caption = get_the_post_thumbnail_caption();
					if ( $blikplus_caption ) :
						?>
						<figcaption class="photo__caption"><?php echo esc_html( $blikplus_caption ); ?></figcaption>
					<?php endif; ?>
				</figure>
			<?php endif; ?>

			<div class="prose article__body">
				<?php the_content(); ?>
			</div>

			<a class="link-arrow article__back" href="<?php echo esc_url( (string) get_post_type_archive_link( 'blik_news' ) ); ?>">
				<?php echo blikplus_icon( 'arrow-left' ); // phpcs:ignore WordPress.Security.EscapeOutput -- статичный SVG. ?>
				<?php esc_html_e( 'Все новости', 'blikplus' ); ?>
			</a>
		</div>
	</article>

	<?php
	get_template_part(
		'template-parts/sections/news',
		null,
		array(
			'news'  => get_posts(
				array(
					'post_type'      => 'blik_news',
					'post_status'    => 'publish',
					'posts_per_page' => 3,
					'no_found_rows'  => true,
					'post__not_in'   => array( $blikplus_news->ID ),
				)
			),
			'title' => __( 'Другие новости', 'blikplus' ),
			'id'    => 'more-news-title',
			'class' => 'section--surface',
		)
	);

endwhile;

get_template_part( 'template-parts/sections/cta' );

get_footer();
