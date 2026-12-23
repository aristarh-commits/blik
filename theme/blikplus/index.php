<?php
/**
 * Запасной шаблон: список записей или одна запись/страница.
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<div class="container section">
	<?php if ( ! is_singular() ) : ?>
		<h1 class="entry__title">
			<?php
			if ( is_search() ) {
				/* translators: %s: поисковый запрос */
				printf( esc_html__( 'Поиск: «%s»', 'blikplus' ), esc_html( get_search_query() ) );
			} else {
				echo esc_html( wp_strip_all_tags( get_the_archive_title() ) );
			}
			?>
		</h1>
	<?php endif; ?>
	<?php if ( have_posts() ) : ?>
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article <?php post_class( 'entry' ); ?>>
				<?php if ( is_singular() ) : ?>
					<h1 class="entry__title"><?php the_title(); ?></h1>
				<?php else : ?>
					<h2 class="entry__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
				<?php endif; ?>
				<div class="entry__content">
					<?php is_singular() ? the_content() : the_excerpt(); ?>
				</div>
			</article>
		<?php endwhile; ?>
		<?php the_posts_pagination(); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'Ничего не найдено.', 'blikplus' ); ?></p>
	<?php endif; ?>
</div>
<?php
get_footer();
