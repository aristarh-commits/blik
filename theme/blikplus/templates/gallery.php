<?php
/**
 * Template Name: Фотохроника
 *
 * Общий альбом страницы (поле «Фотографии») и фото из карточек проектов:
 * у каждого проекта с фото — своя лента со ссылкой на проект.
 */

defined( 'ABSPATH' ) || exit;

get_header();

// Альбомы проектов нужны до шапки: в ней первое фото освещают молнии.
$blikplus_projects_albums = array();
$blikplus_projects = get_posts(
	array(
		'post_type'      => 'blik_project',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'no_found_rows'  => true,
	)
);
foreach ( $blikplus_projects as $blikplus_project ) {
	$blikplus_photos = blikplus_project_photos( $blikplus_project );
	if ( $blikplus_photos ) {
		$blikplus_projects_albums[] = array(
			'title'  => get_the_title( $blikplus_project ),
			'url'    => (string) get_permalink( $blikplus_project ),
			'photos' => $blikplus_photos,
		);
	}
}

$blikplus_albums = array();

while ( have_posts() ) :
	the_post();

	get_template_part(
		'template-parts/components/page-head',
		null,
		array(
			'crumbs' => blikplus_breadcrumbs(),
			'title'  => get_the_title(),
			'lead'   => has_excerpt() ? get_the_excerpt() : '',
			'photo'  => (int) ( $blikplus_projects_albums[0]['photos'][0] ?? 0 ),
		)
	);

	if ( get_the_content() ) :
		?>
		<div class="container prose page-text"><?php the_content(); ?></div>
		<?php
	endif;

	$blikplus_photos = (array) blikplus_meta( 'photos' );
	if ( $blikplus_photos ) {
		$blikplus_albums[] = array(
			'title'  => (string) blikplus_meta( 'photos_title' ),
			'url'    => '',
			'photos' => $blikplus_photos,
		);
	}
endwhile;

$blikplus_albums = array_merge( $blikplus_albums, $blikplus_projects_albums );
?>

<?php if ( $blikplus_albums ) : ?>
	<?php foreach ( $blikplus_albums as $blikplus_index => $blikplus_album ) : ?>
		<?php $blikplus_id = 'album-' . ( $blikplus_index + 1 ); ?>
		<section class="section section--line section--tight album" aria-labelledby="<?php echo esc_attr( $blikplus_id ); ?>">
			<div class="container">
				<?php
				get_template_part(
					'template-parts/components/section-head',
					null,
					array(
						'num'   => sprintf( '%02d', $blikplus_index + 1 ),
						'title' => $blikplus_album['title'] ? $blikplus_album['title'] : get_the_title(),
						'id'    => $blikplus_id,
						'tag'   => 'h2',
						'link'  => $blikplus_album['url'] ? array(
							'url'   => $blikplus_album['url'],
							'label' => __( 'О проекте', 'blikplus' ),
						) : array(),
					)
				);
				?>
				<ul class="gallery" role="list" data-reveal="stagger">
					<?php foreach ( $blikplus_album['photos'] as $blikplus_photo ) : ?>
						<li class="gallery__item"><?php get_template_part( 'template-parts/components/photo', null, array( 'id' => (int) $blikplus_photo ) ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		</section>
	<?php endforeach; ?>
<?php else : ?>
	<section class="section section--line" aria-label="<?php esc_attr_e( 'Фотографии', 'blikplus' ); ?>">
		<div class="container empty">
			<p class="h4"><?php esc_html_e( 'Фотографии готовятся к публикации', 'blikplus' ); ?></p>
			<p>
				<?php esc_html_e( 'Пока посмотрите наши объекты в разделе', 'blikplus' ); ?>
				<a href="<?php echo esc_url( (string) get_post_type_archive_link( 'blik_project' ) ); ?>"><?php esc_html_e( '«Проекты»', 'blikplus' ); ?></a>.
			</p>
		</div>
	</section>
<?php endif; ?>

<?php
get_template_part( 'template-parts/sections/cta' );

get_footer();
