<?php
/**
 * Витрина компонентов по адресу /styleguide/.
 *
 * Страница не хранится в базе: её отдаёт тема. На локальном и тестовом сайтах
 * она открыта всем, на боевом (WP_ENVIRONMENT_TYPE = production) — только
 * администраторам. Поисковикам закрыта всегда.
 */

defined( 'ABSPATH' ) || exit;

// Версия правил ЧПУ всей темы (витрина + разделы /services/, /projects/, /news/).
// Поменяли адреса — увеличьте число, и правила пересоберутся при следующем заходе.
const BLIKPLUS_REWRITE_VERSION = '2';

/**
 * Можно ли текущему посетителю видеть витрину.
 */
function blikplus_styleguide_enabled(): bool {
	return 'production' !== wp_get_environment_type() || current_user_can( 'edit_theme_options' );
}

/**
 * Открыта ли сейчас витрина.
 */
function blikplus_is_styleguide(): bool {
	return (bool) get_query_var( 'blikplus_styleguide' );
}

add_action(
	'init',
	static function (): void {
		add_rewrite_rule( '^styleguide/?$', 'index.php?blikplus_styleguide=1', 'top' );

		// Правила ЧПУ пересобираются один раз после изменения версии, а не на каждом запросе.
		if ( get_option( 'blikplus_rewrite_version' ) !== BLIKPLUS_REWRITE_VERSION ) {
			flush_rewrite_rules( false );
			update_option( 'blikplus_rewrite_version', BLIKPLUS_REWRITE_VERSION );
		}
	}
);

add_filter(
	'query_vars',
	static function ( array $vars ): array {
		$vars[] = 'blikplus_styleguide';
		return $vars;
	}
);

// Своя страница — не 404, даже если записей в запросе нет.
add_filter(
	'pre_handle_404',
	static function ( bool $preempt ): bool {
		if ( blikplus_is_styleguide() && blikplus_styleguide_enabled() ) {
			status_header( 200 );
			return true;
		}
		return $preempt;
	}
);

add_filter(
	'template_include',
	static function ( string $template ): string {
		if ( ! blikplus_is_styleguide() ) {
			return $template;
		}

		if ( ! blikplus_styleguide_enabled() ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			return get_404_template() ?: $template;
		}

		return locate_template( 'templates/styleguide.php' ) ?: $template;
	}
);

add_filter(
	'pre_get_document_title',
	static function ( string $title ): string {
		return blikplus_is_styleguide() && blikplus_styleguide_enabled()
			? 'Витрина компонентов — ' . get_bloginfo( 'name' )
			: $title;
	}
);

add_filter(
	'wp_robots',
	static function ( array $robots ): array {
		if ( blikplus_is_styleguide() ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}
		return $robots;
	}
);

add_filter(
	'body_class',
	static function ( array $classes ): array {
		if ( blikplus_is_styleguide() ) {
			$classes   = array_diff( $classes, array( 'home', 'blog' ) );
			$classes[] = 'is-styleguide';
		}
		return $classes;
	}
);
