<?php
/**
 * Обычная страница («Техника и оснащение», политика конфиденциальности…):
 * шапка с лидом, текст из редактора, CTA. У страниц с layout 'sections'
 * (inc/pages.php) разделы текста — карточками 01, 02… Страницам с особым видом
 * («О компании», «Контакты» и др.) шаблон выбирается справа в «Атрибутах страницы».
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
			'holo'   => blikplus_holo( blikplus_holo_for( get_post() ), 'page-head__view' ),
		)
	);
	?>
	<section class="section section--line" aria-label="<?php echo esc_attr( get_the_title() ); ?>">
		<div class="container">
			<?php
			$blikplus_parts = 'sections' === blikplus_page_layout()
				? blikplus_content_sections( (string) apply_filters( 'the_content', get_the_content() ) )
				: null;
			?>
			<?php if ( $blikplus_parts && count( $blikplus_parts['sections'] ) > 1 ) : ?>
				<?php if ( $blikplus_parts['intro'] ) : ?>
					<div class="prose page-sections__intro"><?php echo $blikplus_parts['intro']; // phpcs:ignore WordPress.Security.EscapeOutput -- HTML записи после the_content. ?></div>
				<?php endif; ?>
				<ol class="features page-sections" role="list" data-reveal="stagger">
					<?php foreach ( $blikplus_parts['sections'] as $blikplus_index => $blikplus_section ) : ?>
						<li class="feature page-sections__item">
							<span class="feature__num" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $blikplus_index + 1 ) ); ?></span>
							<?php echo $blikplus_section; // phpcs:ignore WordPress.Security.EscapeOutput -- HTML записи после the_content. ?>
						</li>
					<?php endforeach; ?>
				</ol>
			<?php else : ?>
				<div class="prose"><?php the_content(); ?></div>
			<?php endif; ?>
		</div>
	</section>
	<?php
endwhile;

get_template_part( 'template-parts/sections/cta' );

get_footer();
