<?php
/**
 * Главная. Ритм «графит — бумага»: витринные блоки тёмные, текстовые светлые.
 *
 *  1. Первый экран (графит)          5. Как мы работаем: фото и этапы
 *  2. Полный цикл: виды работ        6. Проекты (графит)
 *     на однолинейной схеме (графит) 7. Новости
 *  3. О компании и цифры             8. CTA «Обсудим ваш объект» (графит)
 *  4. Отрасли (аккордеон)            9. Подвал (footer.php)
 *
 * Тексты — «Компания → Главная страница» в админке, карточки — из своих разделов.
 */

defined( 'ABSPATH' ) || exit;

get_header();

foreach ( array( 'hero', 'services', 'about', 'industries', 'process', 'projects', 'news' ) as $block ) {
	get_template_part( 'template-parts/home/' . $block );
}

get_template_part( 'template-parts/sections/cta' );

get_footer();
