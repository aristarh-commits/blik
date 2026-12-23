<?php
/**
 * Тема «БЛИК+»: точка входа. Логика разнесена по файлам в inc/.
 */

defined( 'ABSPATH' ) || exit;

define( 'BLIKPLUS_VERSION', '0.13.0' );
define( 'BLIKPLUS_DIR', get_template_directory() );
define( 'BLIKPLUS_URI', get_template_directory_uri() );

require_once BLIKPLUS_DIR . '/inc/setup.php';
require_once BLIKPLUS_DIR . '/inc/cleanup.php';
require_once BLIKPLUS_DIR . '/inc/assets.php';
require_once BLIKPLUS_DIR . '/inc/typography.php';
require_once BLIKPLUS_DIR . '/inc/icons.php';
require_once BLIKPLUS_DIR . '/inc/logo.php';
require_once BLIKPLUS_DIR . '/inc/landscape.php';
require_once BLIKPLUS_DIR . '/inc/holo.php';
require_once BLIKPLUS_DIR . '/inc/fields.php';
require_once BLIKPLUS_DIR . '/inc/options-pages.php';
require_once BLIKPLUS_DIR . '/inc/content-types.php';
require_once BLIKPLUS_DIR . '/inc/content-fields.php';
require_once BLIKPLUS_DIR . '/inc/content.php';
require_once BLIKPLUS_DIR . '/inc/company.php';
require_once BLIKPLUS_DIR . '/inc/company-settings.php';
require_once BLIKPLUS_DIR . '/inc/home-settings.php';
require_once BLIKPLUS_DIR . '/inc/pages.php';
require_once BLIKPLUS_DIR . '/inc/legal.php';
require_once BLIKPLUS_DIR . '/inc/requests.php';
require_once BLIKPLUS_DIR . '/inc/requests-admin.php';
require_once BLIKPLUS_DIR . '/inc/archive.php';
require_once BLIKPLUS_DIR . '/inc/seo.php';
require_once BLIKPLUS_DIR . '/inc/redirects.php';
require_once BLIKPLUS_DIR . '/inc/analytics.php';
require_once BLIKPLUS_DIR . '/inc/admin.php';
require_once BLIKPLUS_DIR . '/inc/navigation.php';
require_once BLIKPLUS_DIR . '/inc/styleguide.php';
