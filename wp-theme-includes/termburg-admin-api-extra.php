<?php
/**
 * Термбург — дополнительные ACF Options Pages + REST API
 * Сертификаты, Услуги, Парные/зоны, Hero, Галерея,
 * Термлины, Правила, Акции
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function termburg_default_map_embed_url() {
    return 'https://yandex.ru/map-widget/v1/?um=constructor%3Aa5ff26733b9167607ea3603e7b5de084c83d18be6dfd491dacfa02efa516fffa&source=constructor';
}

function termburg_map_embed_src( $value = '' ) {
    $value = trim( (string) $value );
    if ( $value === '' ) {
        return termburg_default_map_embed_url();
    }

    if ( preg_match( '/src=["\']([^"\']+)["\']/', $value, $match ) ) {
        $value = html_entity_decode( $match[1], ENT_QUOTES, 'UTF-8' );
    }

    return $value;
}

/* ====================================================================
   1. ACF OPTIONS SUB-PAGES
   ==================================================================== */
add_action( 'acf/init', 'termburg_extra_options_pages' );
function termburg_extra_options_pages() {
    if ( ! function_exists( 'acf_add_options_sub_page' ) ) return;

    $pages = array(
        array( 'Шапка',          'termburg-header' ),
        array( 'Подвал',         'termburg-footer' ),
        array( 'Сертификаты',    'termburg-certificates' ),
        array( 'Услуги',         'termburg-services' ),
        array( 'Парные и зоны',  'termburg-zones-data' ),
        array( 'Hero секция',    'termburg-hero' ),
        array( 'Почему Термбург', 'termburg-advantages' ),
        array( 'Галерея',        'termburg-gallery' ),
        array( 'Термлины',       'termburg-termliny' ),
        array( 'Правила',        'termburg-rules' ),
        array( 'Акции',          'termburg-promotions-data' ),
        array( 'Контакты',       'termburg-contacts' ),
        array( 'О компании',     'termburg-about' ),
    );
    foreach ( $pages as $p ) {
        acf_add_options_sub_page( array(
            'page_title'  => $p[0],
            'menu_title'  => $p[0],
            'menu_slug'   => $p[1],
            'parent_slug' => 'termburg-settings',
        ) );
    }
}

/* ====================================================================
   2. ACF FIELD GROUPS
   ==================================================================== */
add_action( 'acf/init', 'termburg_extra_field_groups' );
function termburg_extra_field_groups() {
    if ( ! function_exists( 'acf_add_local_field_group' ) ) return;

    /* ---------- Certificates ---------- */
    acf_add_local_field_group( array(
        'key'    => 'group_tb_certificates',
        'title'  => 'Сертификаты',
        'fields' => array(
            array( 'key' => 'field_tb_cert_cats', 'label' => 'Категории сертификатов', 'name' => 'tb_certificate_categories', 'type' => 'repeater', 'layout' => 'block',
                'sub_fields' => array(
                    array( 'key' => 'field_cert_name',  'label' => 'Название',  'name' => 'name',        'type' => 'text' ),
                ) ),
        ),
        'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'termburg-certificates' ) ) ),
    ) );

    /* ---------- Header ---------- */
    acf_add_local_field_group( array(
        'key'    => 'group_tb_header',
        'title'  => 'Шапка',
        'fields' => array(
            array( 'key' => 'field_tb_header_logo', 'label' => 'Логотип', 'name' => 'tb_header_logo', 'type' => 'image', 'return_format' => 'url' ),
            array( 'key' => 'field_tb_header_brand', 'label' => 'Текст логотипа', 'name' => 'tb_header_brand_text', 'type' => 'text', 'default_value' => 'ТЕРМБУРГ' ),
            array( 'key' => 'field_tb_header_city', 'label' => 'Город', 'name' => 'tb_header_city', 'type' => 'text', 'default_value' => 'Зеленогорск' ),
            array( 'key' => 'field_tb_header_city_address', 'label' => 'Адрес под городом в мобильном меню', 'name' => 'tb_header_city_address', 'type' => 'text', 'default_value' => 'Красноярский край, г. Зеленогорск, ул. Парковая, 23' ),
            array( 'key' => 'field_tb_header_city_next', 'label' => 'Второй город', 'name' => 'tb_header_city_next', 'type' => 'text', 'default_value' => 'Москва' ),
            array( 'key' => 'field_tb_header_city_next_badge', 'label' => 'Подпись второго города', 'name' => 'tb_header_city_next_badge', 'type' => 'text', 'default_value' => 'Открыт' ),
            array(
                'key' => 'field_tb_header_city_items',
                'label' => 'Переключатель городов',
                'name' => 'tb_header_city_items',
                'type' => 'repeater',
                'layout' => 'block',
                'button_label' => 'Добавить город',
                'instructions' => 'Для каждого города можно вывести обычный текст, плашку "Скоро" или ссылку. Поле сохранено отдельным массивом cities в /wp-json/termburg/v1/header.',
                'sub_fields' => array(
                    array( 'key' => 'field_tb_header_city_item_name', 'label' => 'Название города', 'name' => 'name', 'type' => 'text' ),
                    array( 'key' => 'field_tb_header_city_item_url', 'label' => 'URL города', 'name' => 'url', 'type' => 'url' ),
                    array( 'key' => 'field_tb_header_city_item_label', 'label' => 'Текст подписи рядом с городом', 'name' => 'label', 'type' => 'text' ),
                    array( 'key' => 'field_tb_header_city_item_show_label', 'label' => 'Показывать подпись', 'name' => 'show_label', 'type' => 'true_false', 'ui' => 1, 'default_value' => 1 ),
                    array( 'key' => 'field_tb_header_city_item_is_link', 'label' => 'Сделать город ссылкой', 'name' => 'is_link', 'type' => 'true_false', 'ui' => 1, 'default_value' => 0 ),
                    array(
                        'key' => 'field_tb_header_city_item_status',
                        'label' => 'Вид подписи',
                        'name' => 'status',
                        'type' => 'select',
                        'choices' => array(
                            'none' => 'Без подписи',
                            'badge' => 'Плашка',
                            'text' => 'Текст',
                            'link' => 'Ссылка (старый режим)',
                        ),
                        'default_value' => 'badge',
                        'ui' => 1,
                    ),
                    array( 'key' => 'field_tb_header_city_item_active', 'label' => 'Текущий город', 'name' => 'is_active', 'type' => 'true_false', 'ui' => 1 ),
                    array( 'key' => 'field_tb_header_city_item_blank', 'label' => 'Открывать в новой вкладке', 'name' => 'open_new_tab', 'type' => 'true_false', 'ui' => 1 ),
                ),
            ),
            array( 'key' => 'field_tb_header_nav_about', 'label' => 'Пункт меню: О комплексе', 'name' => 'tb_header_nav_about', 'type' => 'text', 'default_value' => 'О комплексе' ),
            array( 'key' => 'field_tb_header_nav_about_page', 'label' => 'Подпункт: О Термбурге', 'name' => 'tb_header_nav_about_page', 'type' => 'text', 'default_value' => 'О Термбурге' ),
            array( 'key' => 'field_tb_header_nav_termliny', 'label' => 'Подпункт: Термлины', 'name' => 'tb_header_nav_termliny', 'type' => 'text', 'default_value' => 'Термлины' ),
            array( 'key' => 'field_tb_header_nav_steam_rooms', 'label' => 'Подпункт: Парные', 'name' => 'tb_header_nav_steam_rooms', 'type' => 'text', 'default_value' => 'Парные' ),
            array( 'key' => 'field_tb_header_nav_pools', 'label' => 'Подпункт: Бассейны', 'name' => 'tb_header_nav_pools', 'type' => 'text', 'default_value' => 'Бассейны' ),
            array( 'key' => 'field_tb_header_nav_jacuzzi', 'label' => 'Подпункт: Джакузи', 'name' => 'tb_header_nav_jacuzzi', 'type' => 'text', 'default_value' => 'Джакузи' ),
            array( 'key' => 'field_tb_header_nav_faq', 'label' => 'Подпункт: Частые вопросы', 'name' => 'tb_header_nav_faq', 'type' => 'text', 'default_value' => 'Частые вопросы' ),
            array( 'key' => 'field_tb_header_nav_services', 'label' => 'Пункт меню: Услуги', 'name' => 'tb_header_nav_services', 'type' => 'text', 'default_value' => 'Услуги' ),
            array( 'key' => 'field_tb_header_nav_pricing', 'label' => 'Подпункт: Прайс-лист', 'name' => 'tb_header_nav_pricing', 'type' => 'text', 'default_value' => 'Прайс-лист' ),
            array( 'key' => 'field_tb_header_nav_services_page', 'label' => 'Подпункт: Парения и SPA', 'name' => 'tb_header_nav_services_page', 'type' => 'text', 'default_value' => 'Парения и SPA' ),
            array( 'key' => 'field_tb_header_nav_swimming_school', 'label' => 'Подпункт: Школа плавания', 'name' => 'tb_header_nav_swimming_school', 'type' => 'text', 'default_value' => 'Школа плавания' ),
            array( 'key' => 'field_tb_header_nav_steam_school', 'label' => 'Подпункт: Школа парения', 'name' => 'tb_header_nav_steam_school', 'type' => 'text', 'default_value' => 'Школа парения' ),
            array( 'key' => 'field_tb_header_nav_cafe', 'label' => 'Подпункт: Кафетерий', 'name' => 'tb_header_nav_cafe', 'type' => 'text', 'default_value' => 'Кафетерий' ),
            array( 'key' => 'field_tb_header_nav_schedule', 'label' => 'Пункт меню: Расписание', 'name' => 'tb_header_nav_schedule', 'type' => 'text', 'default_value' => 'Расписание' ),
            array( 'key' => 'field_tb_header_nav_promotions', 'label' => 'Пункт меню: Акции', 'name' => 'tb_header_nav_promotions', 'type' => 'text', 'default_value' => 'Акции' ),
            array( 'key' => 'field_tb_header_nav_news', 'label' => 'Пункт меню: Новости', 'name' => 'tb_header_nav_news', 'type' => 'text', 'default_value' => 'Новости' ),
            array( 'key' => 'field_tb_header_nav_contacts', 'label' => 'Пункт меню: Контакты', 'name' => 'tb_header_nav_contacts', 'type' => 'text', 'default_value' => 'Контакты' ),
            array( 'key' => 'field_tb_header_mobile_group_main', 'label' => 'Мобильная группа: Основное', 'name' => 'tb_header_mobile_group_main', 'type' => 'text', 'default_value' => 'Основное' ),
            array( 'key' => 'field_tb_header_mobile_group_services', 'label' => 'Мобильная группа: Услуги и цены', 'name' => 'tb_header_mobile_group_services', 'type' => 'text', 'default_value' => 'Услуги и цены' ),
            array( 'key' => 'field_tb_header_mobile_group_more', 'label' => 'Мобильная группа: Ещё', 'name' => 'tb_header_mobile_group_more', 'type' => 'text', 'default_value' => 'Ещё' ),
            array( 'key' => 'field_tb_header_mobile_home', 'label' => 'Мобильный пункт: Главная', 'name' => 'tb_header_mobile_home', 'type' => 'text', 'default_value' => 'Главная' ),
            array( 'key' => 'field_tb_header_mobile_careers', 'label' => 'Мобильный пункт: Вакансии', 'name' => 'tb_header_mobile_careers', 'type' => 'text', 'default_value' => 'Вакансии' ),
            array( 'key' => 'field_tb_header_search_label', 'label' => 'Текст поиска в мобильном меню', 'name' => 'tb_header_search_label', 'type' => 'text', 'default_value' => 'Поиск по сайту' ),
            array( 'key' => 'field_tb_header_search_aria', 'label' => 'ARIA: поиск', 'name' => 'tb_header_search_aria', 'type' => 'text', 'default_value' => 'Поиск' ),
            array( 'key' => 'field_tb_header_account_label', 'label' => 'Личный кабинет', 'name' => 'tb_header_account_label', 'type' => 'text', 'default_value' => 'Личный кабинет' ),
            array( 'key' => 'field_tb_header_buy_label', 'label' => 'Кнопка купить', 'name' => 'tb_header_buy_label', 'type' => 'text', 'default_value' => 'Купить' ),
            array( 'key' => 'field_tb_header_open_menu_aria', 'label' => 'ARIA: открыть меню', 'name' => 'tb_header_open_menu_aria', 'type' => 'text', 'default_value' => 'Открыть меню' ),
            array( 'key' => 'field_tb_header_close_menu_aria', 'label' => 'ARIA: закрыть меню', 'name' => 'tb_header_close_menu_aria', 'type' => 'text', 'default_value' => 'Закрыть меню' ),
            array( 'key' => 'field_tb_header_max_url', 'label' => 'Ссылка Max', 'name' => 'tb_header_max_url', 'type' => 'url', 'default_value' => 'https://max.ru/u/f9LHodD0cOI6sfpVks80RBneR0F0vcTuG1GR1uS9Qky2HrPEneRTITCt7Lg' ),
            array( 'key' => 'field_tb_header_vk_url', 'label' => 'Ссылка ВКонтакте', 'name' => 'tb_header_vk_url', 'type' => 'url', 'default_value' => termburg_vk_url() ),
            array( 'key' => 'field_tb_header_phone', 'label' => 'Телефон в шапке', 'name' => 'tb_header_phone', 'type' => 'text', 'default_value' => '+7 (909) 167-47-46' ),
        ),
        'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'termburg-header' ) ) ),
    ) );

    /* ---------- Footer ---------- */
    acf_add_local_field_group( array(
        'key'    => 'group_tb_footer',
        'title'  => 'Подвал',
        'fields' => array(
            array( 'key' => 'field_tb_footer_logo', 'label' => 'Логотип', 'name' => 'tb_footer_logo', 'type' => 'image', 'return_format' => 'url' ),
            array( 'key' => 'field_tb_footer_brand', 'label' => 'Текст логотипа', 'name' => 'tb_footer_brand_text', 'type' => 'text', 'default_value' => 'ТЕРМБУРГ' ),
            array( 'key' => 'field_tb_footer_description', 'label' => 'Описание', 'name' => 'tb_footer_description', 'type' => 'textarea', 'default_value' => 'Термальный комплекс в Зеленогорске' ),
            array( 'key' => 'field_tb_footer_contacts_title', 'label' => 'Заголовок контактов', 'name' => 'tb_footer_contacts_title', 'type' => 'text', 'default_value' => 'Контакты' ),
            array( 'key' => 'field_tb_footer_phone', 'label' => 'Телефон', 'name' => 'tb_footer_phone', 'type' => 'text', 'default_value' => '+7 (909) 167-47-46' ),
            array( 'key' => 'field_tb_footer_email', 'label' => 'E-mail', 'name' => 'tb_footer_email', 'type' => 'email', 'default_value' => 'info@termburg45.ru' ),
            array( 'key' => 'field_tb_footer_address', 'label' => 'Адрес', 'name' => 'tb_footer_address', 'type' => 'text', 'default_value' => 'Красноярский край, г. Зеленогорск, ул. Парковая, 23' ),
            array( 'key' => 'field_tb_footer_metro', 'label' => 'Метро', 'name' => 'tb_footer_metro', 'type' => 'text', 'default_value' => '' ),
            array( 'key' => 'field_tb_footer_hours', 'label' => 'Время работы', 'name' => 'tb_footer_hours', 'type' => 'text', 'default_value' => 'Скоро открытие' ),
            array( 'key' => 'field_tb_footer_links_title', 'label' => 'Заголовок внешних ссылок', 'name' => 'tb_footer_links_title', 'type' => 'text', 'default_value' => 'Мы онлайн' ),
            array( 'key' => 'field_tb_footer_vk_label', 'label' => 'Внешняя ссылка: ВКонтакте', 'name' => 'tb_footer_vk_label', 'type' => 'text', 'default_value' => 'ВКонтакте' ),
            array( 'key' => 'field_tb_footer_vk_url', 'label' => 'URL: ВКонтакте', 'name' => 'tb_footer_vk_url', 'type' => 'url', 'default_value' => termburg_vk_url() ),
            array( 'key' => 'field_tb_footer_max_label', 'label' => 'Внешняя ссылка: Max', 'name' => 'tb_footer_max_label', 'type' => 'text', 'default_value' => 'Max' ),
            array( 'key' => 'field_tb_footer_max_url', 'label' => 'URL: Max', 'name' => 'tb_footer_max_url', 'type' => 'url', 'default_value' => termburg_max_messenger_url() ),
            array( 'key' => 'field_tb_footer_nav_title', 'label' => 'Заголовок навигации', 'name' => 'tb_footer_nav_title', 'type' => 'text', 'default_value' => 'Навигация' ),
            array( 'key' => 'field_tb_footer_nav_about', 'label' => 'Навигация: О Термбурге', 'name' => 'tb_footer_nav_about', 'type' => 'text', 'default_value' => 'О Термбурге' ),
            array( 'key' => 'field_tb_footer_nav_termliny', 'label' => 'Навигация: Термлины', 'name' => 'tb_footer_nav_termliny', 'type' => 'text', 'default_value' => 'Термлины' ),
            array( 'key' => 'field_tb_footer_nav_services', 'label' => 'Навигация: Услуги', 'name' => 'tb_footer_nav_services', 'type' => 'text', 'default_value' => 'Услуги' ),
            array( 'key' => 'field_tb_footer_nav_swimming_school', 'label' => 'Навигация: Школа плавания', 'name' => 'tb_footer_nav_swimming_school', 'type' => 'text', 'default_value' => 'Школа плавания' ),
            array( 'key' => 'field_tb_footer_nav_steam_school', 'label' => 'Навигация: Школа парения', 'name' => 'tb_footer_nav_steam_school', 'type' => 'text', 'default_value' => 'Школа парения' ),
            array( 'key' => 'field_tb_footer_nav_schedule', 'label' => 'Навигация: Расписание', 'name' => 'tb_footer_nav_schedule', 'type' => 'text', 'default_value' => 'Расписание' ),
            array( 'key' => 'field_tb_footer_nav_pricing', 'label' => 'Навигация: Прайс-лист', 'name' => 'tb_footer_nav_pricing', 'type' => 'text', 'default_value' => 'Прайс-лист' ),
            array( 'key' => 'field_tb_footer_nav_promotions', 'label' => 'Навигация: Акции', 'name' => 'tb_footer_nav_promotions', 'type' => 'text', 'default_value' => 'Акции' ),
            array( 'key' => 'field_tb_footer_nav_news', 'label' => 'Навигация: Новости', 'name' => 'tb_footer_nav_news', 'type' => 'text', 'default_value' => 'Новости' ),
            array( 'key' => 'field_tb_footer_nav_cafe', 'label' => 'Навигация: Кафетерий', 'name' => 'tb_footer_nav_cafe', 'type' => 'text', 'default_value' => 'Кафетерий' ),
            array( 'key' => 'field_tb_footer_nav_contacts', 'label' => 'Навигация: Контакты', 'name' => 'tb_footer_nav_contacts', 'type' => 'text', 'default_value' => 'Контакты' ),
            array( 'key' => 'field_tb_footer_map_title', 'label' => 'Заголовок карты', 'name' => 'tb_footer_map_title', 'type' => 'text', 'default_value' => 'На карте' ),
            array( 'key' => 'field_tb_footer_map_embed_url', 'label' => 'Iframe карты', 'name' => 'tb_footer_map_embed_url', 'type' => 'textarea', 'instructions' => 'Можно вставить полный iframe или только значение src.', 'rows' => 2, 'default_value' => termburg_default_map_embed_url() ),
            array( 'key' => 'field_tb_footer_bottom_partners', 'label' => 'Нижняя ссылка: Сотрудничество', 'name' => 'tb_footer_bottom_partners', 'type' => 'text', 'default_value' => 'Сотрудничество' ),
            array( 'key' => 'field_tb_footer_bottom_careers', 'label' => 'Нижняя ссылка: Вакансии', 'name' => 'tb_footer_bottom_careers', 'type' => 'text', 'default_value' => 'Вакансии' ),
            array( 'key' => 'field_tb_footer_bottom_offer', 'label' => 'Нижняя ссылка: Публичная оферта', 'name' => 'tb_footer_bottom_offer', 'type' => 'text', 'default_value' => 'Публичная оферта' ),
            array( 'key' => 'field_tb_footer_bottom_privacy', 'label' => 'Нижняя ссылка: Политика конфиденциальности', 'name' => 'tb_footer_bottom_privacy', 'type' => 'text', 'default_value' => 'Политика конфиденциальности' ),
            array( 'key' => 'field_tb_footer_bottom_rules', 'label' => 'Нижняя ссылка: Правила комплекса', 'name' => 'tb_footer_bottom_rules', 'type' => 'text', 'default_value' => 'Правила комплекса' ),
            array( 'key' => 'field_tb_footer_copyright', 'label' => 'Копирайт', 'name' => 'tb_footer_copyright', 'type' => 'text', 'default_value' => '© 2023–{year} Термбург. Все права защищены.' ),
        ),
        'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'termburg-footer' ) ) ),
    ) );

    /* ---------- Services ---------- */
    $svc_sub = array(
        array( 'key' => 'field_svc_name',  'label' => 'Название',     'name' => 'name',        'type' => 'text' ),
        array( 'key' => 'field_svc_slug',  'label' => 'Slug для изображения/карточки', 'name' => 'slug', 'type' => 'text' ),
        array( 'key' => 'field_svc_desc',  'label' => 'Описание',     'name' => 'description', 'type' => 'textarea' ),
        array( 'key' => 'field_svc_full',  'label' => 'Полное описание в окне', 'name' => 'full_description', 'type' => 'textarea' ),
        array( 'key' => 'field_svc_price', 'label' => 'Цена',         'name' => 'price',       'type' => 'number' ),
        array( 'key' => 'field_svc_price_note', 'label' => 'Текст вместо цены', 'name' => 'price_note', 'type' => 'text' ),
        array( 'key' => 'field_svc_dur',   'label' => 'Длительность', 'name' => 'duration',    'type' => 'text' ),
        array( 'key' => 'field_svc_img',   'label' => 'Фото',         'name' => 'image',       'type' => 'image', 'return_format' => 'url' ),
        array( 'key' => 'field_svc_includes', 'label' => 'Что входит', 'name' => 'includes', 'type' => 'textarea', 'instructions' => 'По одному пункту на строку' ),
    );
    $svc_sub2 = array(
        array( 'key' => 'field_svc2_name',  'label' => 'Название',     'name' => 'name',        'type' => 'text' ),
        array( 'key' => 'field_svc2_slug',  'label' => 'Slug для изображения/карточки', 'name' => 'slug', 'type' => 'text' ),
        array( 'key' => 'field_svc2_desc',  'label' => 'Описание',     'name' => 'description', 'type' => 'textarea' ),
        array( 'key' => 'field_svc2_full',  'label' => 'Полное описание в окне', 'name' => 'full_description', 'type' => 'textarea' ),
        array( 'key' => 'field_svc2_price', 'label' => 'Цена',         'name' => 'price',       'type' => 'number' ),
        array( 'key' => 'field_svc2_price_note', 'label' => 'Текст вместо цены', 'name' => 'price_note', 'type' => 'text' ),
        array( 'key' => 'field_svc2_dur',   'label' => 'Длительность', 'name' => 'duration',    'type' => 'text' ),
        array( 'key' => 'field_svc2_img',   'label' => 'Фото',         'name' => 'image',       'type' => 'image', 'return_format' => 'url' ),
        array( 'key' => 'field_svc2_includes', 'label' => 'Что входит', 'name' => 'includes', 'type' => 'textarea', 'instructions' => 'По одному пункту на строку' ),
    );
    $svc_sub3 = array(
        array( 'key' => 'field_svc3_name',  'label' => 'Название',     'name' => 'name',        'type' => 'text' ),
        array( 'key' => 'field_svc3_slug',  'label' => 'Slug для изображения/карточки', 'name' => 'slug', 'type' => 'text' ),
        array( 'key' => 'field_svc3_desc',  'label' => 'Описание',     'name' => 'description', 'type' => 'textarea' ),
        array( 'key' => 'field_svc3_full',  'label' => 'Полное описание в окне', 'name' => 'full_description', 'type' => 'textarea' ),
        array( 'key' => 'field_svc3_price', 'label' => 'Цена',         'name' => 'price',       'type' => 'number' ),
        array( 'key' => 'field_svc3_price_note', 'label' => 'Текст вместо цены', 'name' => 'price_note', 'type' => 'text' ),
        array( 'key' => 'field_svc3_dur',   'label' => 'Длительность', 'name' => 'duration',    'type' => 'text' ),
        array( 'key' => 'field_svc3_img',   'label' => 'Фото',         'name' => 'image',       'type' => 'image', 'return_format' => 'url' ),
        array( 'key' => 'field_svc3_includes', 'label' => 'Что входит', 'name' => 'includes', 'type' => 'textarea', 'instructions' => 'По одному пункту на строку' ),
    );

    acf_add_local_field_group( array(
        'key'    => 'group_tb_services',
        'title'  => 'Услуги',
        'fields' => array(
            array( 'key' => 'field_tb_steam_svc',   'label' => 'Парение',  'name' => 'tb_steam_services',   'type' => 'repeater', 'layout' => 'block', 'sub_fields' => $svc_sub ),
            array( 'key' => 'field_tb_spa_svc',     'label' => 'SPA',      'name' => 'tb_spa_services',     'type' => 'repeater', 'layout' => 'block', 'sub_fields' => $svc_sub2 ),
            array( 'key' => 'field_tb_massage_svc', 'label' => 'Массаж',   'name' => 'tb_massage_services', 'type' => 'repeater', 'layout' => 'block', 'sub_fields' => $svc_sub3 ),
        ),
        'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'termburg-services' ) ) ),
    ) );

    /* ---------- Zones Data ---------- */
    acf_add_local_field_group( array(
        'key'    => 'group_tb_zones_data',
        'title'  => 'Парные и зоны',
        'fields' => array(
            array( 'key' => 'field_tb_zones_section_title', 'label' => 'Заголовок секции', 'name' => 'tb_zones_section_title', 'type' => 'text', 'default_value' => 'Наши зоны' ),
            array( 'key' => 'field_tb_zones_section_subtitle', 'label' => 'Подзаголовок секции', 'name' => 'tb_zones_section_subtitle', 'type' => 'text', 'default_value' => 'Парные, бассейны, купели и джакузи для вашего отдыха' ),
            array( 'key' => 'field_tb_zones_buy_button_text', 'label' => 'Кнопка покупки', 'name' => 'tb_zones_buy_button_text', 'type' => 'text', 'default_value' => 'Купить билет' ),
            array( 'key' => 'field_tb_zones_what_to_bring_text', 'label' => 'Кнопка списка вещей', 'name' => 'tb_zones_what_to_bring_text', 'type' => 'text', 'default_value' => 'Не забудьте взять с собой →' ),
            array( 'key' => 'field_tb_zones_rep', 'label' => 'Зоны', 'name' => 'tb_zones', 'type' => 'repeater', 'layout' => 'block',
                'sub_fields' => array(
                    array( 'key' => 'field_zd_name',     'label' => 'Название',    'name' => 'name',        'type' => 'text' ),
                    array( 'key' => 'field_zd_subtitle', 'label' => 'Подзаголовок','name' => 'subtitle',    'type' => 'text' ),
                    array( 'key' => 'field_zd_desc',     'label' => 'Описание',    'name' => 'description', 'type' => 'textarea' ),
                    array( 'key' => 'field_zd_img',      'label' => 'Картинка',    'name' => 'image',       'type' => 'image', 'return_format' => 'url' ),
                    array( 'key' => 'field_zd_items',    'label' => 'Объекты',     'name' => 'items',       'type' => 'repeater', 'layout' => 'block',
                        'sub_fields' => array(
                            array( 'key' => 'field_zi_name',  'label' => 'Название',    'name' => 'name',        'type' => 'text' ),
                            array( 'key' => 'field_zi_temp',  'label' => 'Температура', 'name' => 'temp',        'type' => 'text' ),
                            array( 'key' => 'field_zi_desc',  'label' => 'Описание',    'name' => 'description', 'type' => 'textarea' ),
                            array( 'key' => 'field_zi_img',   'label' => 'Фото',        'name' => 'image',       'type' => 'image', 'return_format' => 'url' ),
                            array( 'key' => 'field_zi_feat',  'label' => 'Особенности', 'name' => 'features',    'type' => 'textarea', 'instructions' => 'По одной на строку' ),
                        ) ),
                ) ),
        ),
        'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'termburg-zones-data' ) ) ),
    ) );

    /* ---------- Hero ---------- */
    acf_add_local_field_group( array(
        'key'    => 'group_tb_hero',
        'title'  => 'Hero секция',
        'fields' => array(
            array( 'key' => 'field_tb_hero_title_line_1',        'label' => 'Заголовок, строка 1',          'name' => 'tb_hero_title_line_1',        'type' => 'text',     'default_value' => 'Тепло пожаловать' ),
            array( 'key' => 'field_tb_hero_title_line_2',        'label' => 'Заголовок, строка 2',          'name' => 'tb_hero_title_line_2',        'type' => 'text',     'default_value' => 'в Термбург' ),
            array( 'key' => 'field_tb_hero_eyebrow',             'label' => 'Надпись над описанием',        'name' => 'tb_hero_eyebrow',             'type' => 'text',     'default_value' => 'Термальный комплекс' ),
            array( 'key' => 'field_tb_hero_description',         'label' => 'Описание',                     'name' => 'tb_hero_description',         'type' => 'textarea', 'default_value' => 'Пространство энергии, гармонии и заботы о вашем здоровье' ),
            array( 'key' => 'field_tb_hero_primary_button_text', 'label' => 'Кнопка 1',                     'name' => 'tb_hero_primary_button_text', 'type' => 'text',     'default_value' => 'Хочу пойти' ),
            array( 'key' => 'field_tb_hero_secondary_button_text', 'label' => 'Кнопка 2',                   'name' => 'tb_hero_secondary_button_text', 'type' => 'text',   'default_value' => 'Узнать больше' ),
            array( 'key' => 'field_tb_hero_bottom_text',         'label' => 'Нижняя строка в hero',         'name' => 'tb_hero_bottom_text',         'type' => 'textarea', 'default_value' => 'Скоро открытие · ул. Парковая, 23 · Термбург' ),
            array( 'key' => 'field_tb_hero_ticker_label',        'label' => 'Плашка информационной строки', 'name' => 'tb_hero_ticker_label',        'type' => 'text',     'default_value' => 'Инфо' ),
            array( 'key' => 'field_tb_hero_ticker_text',         'label' => 'Текст информационной строки',  'name' => 'tb_hero_ticker_text',         'type' => 'textarea', 'default_value' => 'Термбург Зеленогорск готовится к открытию    ●    Следите за новостями и расписанием    ●    Телефон: +7 (909) 167-47-46' ),
            array( 'key' => 'field_tb_hero_slides',              'label' => 'Карточки слайдера',            'name' => 'tb_hero_slides',              'type' => 'repeater', 'layout' => 'block', 'button_label' => 'Добавить карточку',
                'instructions' => 'Все поля необязательные. Если оставить поле пустым, фронт возьмет базовое значение из проекта.',
                'sub_fields' => array(
                    array( 'key' => 'field_tb_hero_slide_label',  'label' => 'Верхняя подпись', 'name' => 'label',  'type' => 'text' ),
                    array( 'key' => 'field_tb_hero_slide_title',  'label' => 'Заголовок',       'name' => 'title',  'type' => 'text' ),
                    array( 'key' => 'field_tb_hero_slide_text',   'label' => 'Описание',        'name' => 'text',   'type' => 'textarea' ),
                    array( 'key' => 'field_tb_hero_slide_author', 'label' => 'Автор',           'name' => 'author', 'type' => 'text' ),
                    array( 'key' => 'field_tb_hero_slide_image',  'label' => 'Картинка',        'name' => 'image',  'type' => 'image', 'return_format' => 'url' ),
                ) ),
        ),
        'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'termburg-hero' ) ) ),
    ) );

    /* ---------- Advantages ---------- */
    acf_add_local_field_group( array(
        'key'    => 'group_tb_advantages',
        'title'  => 'Почему Термбург',
        'fields' => array(
            array( 'key' => 'field_tb_advantages_title', 'label' => 'Заголовок секции', 'name' => 'tb_advantages_title', 'type' => 'text', 'default_value' => 'Почему Термбург' ),
            array( 'key' => 'field_tb_advantages_subtitle', 'label' => 'Подзаголовок секции', 'name' => 'tb_advantages_subtitle', 'type' => 'text', 'default_value' => 'Всё для вашего здоровья и отдыха в одном месте' ),

            array( 'key' => 'field_tb_advantages_steam_tab', 'label' => 'Карточка 1: Парные', 'type' => 'tab' ),
            array( 'key' => 'field_tb_advantages_steam_title', 'label' => 'Заголовок', 'name' => 'tb_advantages_steam_title', 'type' => 'text', 'default_value' => 'Более 10 видов парных' ),
            array( 'key' => 'field_tb_advantages_steam_description', 'label' => 'Описание', 'name' => 'tb_advantages_steam_description', 'type' => 'textarea', 'default_value' => 'Русская, сибирская, травяная, хаммам, шаманская, деревенская, бани-бочки, песчаная, соляная и другие' ),

            array( 'key' => 'field_tb_advantages_schedule_tab', 'label' => 'Карточка 2: Расписание', 'type' => 'tab' ),
            array( 'key' => 'field_tb_advantages_schedule_title', 'label' => 'Заголовок', 'name' => 'tb_advantages_schedule_title', 'type' => 'text', 'default_value' => 'Гибкое расписание' ),
            array( 'key' => 'field_tb_advantages_schedule_description', 'label' => 'Описание', 'name' => 'tb_advantages_schedule_description', 'type' => 'textarea', 'default_value' => 'Бесплатные и платные коллективные парения, аквааэробика, йога и суставная гимнастика' ),

            array( 'key' => 'field_tb_advantages_services_tab', 'label' => 'Карточка 3: Парения и SPA', 'type' => 'tab' ),
            array( 'key' => 'field_tb_advantages_services_title', 'label' => 'Заголовок', 'name' => 'tb_advantages_services_title', 'type' => 'text', 'default_value' => 'Парения и SPA' ),
            array( 'key' => 'field_tb_advantages_services_description', 'label' => 'Описание', 'name' => 'tb_advantages_services_description', 'type' => 'textarea', 'default_value' => 'Авторские парения от мастеров, SPA-процедуры, массажи и пилинги' ),

            array( 'key' => 'field_tb_advantages_health_tab', 'label' => 'Карточка 4: Здоровье', 'type' => 'tab' ),
            array( 'key' => 'field_tb_advantages_health_title', 'label' => 'Заголовок', 'name' => 'tb_advantages_health_title', 'type' => 'text', 'default_value' => 'Забота о здоровье' ),
            array( 'key' => 'field_tb_advantages_health_description', 'label' => 'Описание', 'name' => 'tb_advantages_health_description', 'type' => 'textarea', 'default_value' => 'Загляните к нам в Глинвилл и получите полезные процедуры для всего тела с разнообразными глинами. Бесплатно для всех гостей нашего комплекса!' ),

            array( 'key' => 'field_tb_advantages_family_tab', 'label' => 'Карточка 5: Семья', 'type' => 'tab' ),
            array( 'key' => 'field_tb_advantages_family_title', 'label' => 'Заголовок', 'name' => 'tb_advantages_family_title', 'type' => 'text', 'default_value' => 'Семейный отдых' ),
            array( 'key' => 'field_tb_advantages_family_description', 'label' => 'Описание', 'name' => 'tb_advantages_family_description', 'type' => 'textarea', 'default_value' => 'Детский бассейн, школа плавания, анимация и мягкие парения для всей семьи' ),
        ),
        'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'termburg-advantages' ) ) ),
    ) );

    /* ---------- Gallery ---------- */
    acf_add_local_field_group( array(
        'key'    => 'group_tb_gallery',
        'title'  => 'Галерея',
        'fields' => array(
            array( 'key' => 'field_tb_gallery_imgs', 'label' => 'Изображения', 'name' => 'tb_gallery', 'type' => 'repeater', 'layout' => 'block',
                'sub_fields' => array(
                    array( 'key' => 'field_gi_img',  'label' => 'Фото',      'name' => 'image',    'type' => 'image', 'return_format' => 'url' ),
                    array( 'key' => 'field_gi_video', 'label' => 'Видео файл', 'name' => 'video', 'type' => 'file', 'return_format' => 'url', 'mime_types' => 'mp4,webm,ogg,mov' ),
                    array( 'key' => 'field_gi_video_poster', 'label' => 'Превью видео', 'name' => 'video_poster', 'type' => 'image', 'return_format' => 'url' ),
                    array( 'key' => 'field_gi_cap',  'label' => 'Подпись',   'name' => 'caption',  'type' => 'text' ),
                    array( 'key' => 'field_gi_cat',  'label' => 'Категория', 'name' => 'category', 'type' => 'select',
                        'choices' => array( 'steam' => 'Парные', 'pools' => 'Бассейны', 'spa' => 'SPA', 'general' => 'Общее' ) ),
                ) ),
        ),
        'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'termburg-gallery' ) ) ),
    ) );

    /* ---------- Termliny ---------- */
    acf_add_local_field_group( array(
        'key'    => 'group_tb_termliny',
        'title'  => 'Термлины',
        'fields' => array(
            array( 'key' => 'field_tb_termliny_widget_title', 'label' => 'Главная: заголовок виджета', 'name' => 'tb_termliny_widget_title', 'type' => 'text', 'default_value' => 'Познакомьтесь с Термлинами' ),
            array( 'key' => 'field_tb_termliny_widget_text', 'label' => 'Главная: текст виджета', 'name' => 'tb_termliny_widget_text', 'type' => 'textarea', 'default_value' => 'У каждой бани Термбурга есть свой дух-хранитель — узнайте их истории.' ),
            array( 'key' => 'field_tb_termliny_widget_button', 'label' => 'Главная: текст ссылки', 'name' => 'tb_termliny_widget_button', 'type' => 'text', 'default_value' => 'Узнать больше' ),
            array( 'key' => 'field_tb_termliny_widget_image', 'label' => 'Главная: фото виджета', 'name' => 'tb_termliny_widget_image', 'type' => 'image', 'return_format' => 'url' ),
            array( 'key' => 'field_tb_termliny_rep', 'label' => 'Термлины', 'name' => 'tb_termliny', 'type' => 'repeater', 'layout' => 'block',
                'sub_fields' => array(
                    array( 'key' => 'field_tl_name',         'label' => 'Имя',             'name' => 'name',         'type' => 'text' ),
                    array( 'key' => 'field_tl_title',        'label' => 'Титул',           'name' => 'title',        'type' => 'text' ),
                    array( 'key' => 'field_tl_element',      'label' => 'Стихия',          'name' => 'element',      'type' => 'text' ),
                    array( 'key' => 'field_tl_name_meaning', 'label' => 'Значение имени',  'name' => 'name_meaning', 'type' => 'text' ),
                    array( 'key' => 'field_tl_signs',        'label' => 'Приметы',         'name' => 'signs',        'type' => 'textarea' ),
                    array( 'key' => 'field_tl_mission',      'label' => 'Миссия',          'name' => 'mission',      'type' => 'textarea' ),
                    array( 'key' => 'field_tl_baths',        'label' => 'Бани',            'name' => 'baths',        'type' => 'text' ),
                    array( 'key' => 'field_tl_history',      'label' => 'История',         'name' => 'history',      'type' => 'textarea' ),
                    array( 'key' => 'field_tl_character',    'label' => 'Характер',        'name' => 'character',    'type' => 'textarea' ),
                    array( 'key' => 'field_tl_habits',       'label' => 'Привычки',        'name' => 'habits',       'type' => 'textarea' ),
                    array( 'key' => 'field_tl_expressions',  'label' => 'Выражения',       'name' => 'expressions',  'type' => 'textarea', 'instructions' => 'По одному на строку' ),
                    array( 'key' => 'field_tl_omens',        'label' => 'Поверья',         'name' => 'omens',        'type' => 'textarea' ),
                    array( 'key' => 'field_tl_image',        'label' => 'Картинка',         'name' => 'image',        'type' => 'image', 'return_format' => 'url' ),
                    array( 'key' => 'field_tl_image_legacy', 'label' => 'Путь (старый)',   'name' => 'image_path',   'type' => 'text' ),
                ) ),
        ),
        'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'termburg-termliny' ) ) ),
    ) );

    /* ---------- Rules ---------- */
    acf_add_local_field_group( array(
        'key'    => 'group_tb_rules',
        'title'  => 'Правила посещения',
        'fields' => array(
            array( 'key' => 'field_tb_rules_rep', 'label' => 'Категории правил', 'name' => 'tb_rules_categories', 'type' => 'repeater', 'layout' => 'block',
                'sub_fields' => array(
                    array( 'key' => 'field_rl_title', 'label' => 'Заголовок', 'name' => 'title', 'type' => 'text' ),
                    array( 'key' => 'field_rl_rules', 'label' => 'Правила',   'name' => 'rules', 'type' => 'repeater', 'layout' => 'table',
                        'sub_fields' => array(
                            array( 'key' => 'field_rr_text', 'label' => 'Текст правила', 'name' => 'text', 'type' => 'text' ),
                        ) ),
                ) ),
        ),
        'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'termburg-rules' ) ) ),
    ) );

    /* ---------- Promotions ---------- */
    acf_add_local_field_group( array(
        'key'    => 'group_tb_promotions',
        'title'  => 'Акции',
        'fields' => array(
            array( 'key' => 'field_tb_promo_rep', 'label' => 'Акции', 'name' => 'tb_promotions', 'type' => 'repeater', 'layout' => 'block',
                'sub_fields' => array(
                    array( 'key' => 'field_pr_title',    'label' => 'Название',    'name' => 'title',       'type' => 'text' ),
                    array( 'key' => 'field_pr_desc',     'label' => 'Описание',    'name' => 'description', 'type' => 'textarea' ),
                    array( 'key' => 'field_pr_cond',     'label' => 'Условия',     'name' => 'conditions',  'type' => 'text' ),
                    array( 'key' => 'field_pr_discount', 'label' => 'Скидка %',    'name' => 'discount',    'type' => 'number' ),
                    array( 'key' => 'field_pr_badge',    'label' => 'Бейдж',       'name' => 'badge',       'type' => 'text' ),
                    array( 'key' => 'field_pr_image',    'label' => 'Картинка',    'name' => 'image',       'type' => 'image', 'return_format' => 'url' ),
                    array( 'key' => 'field_pr_banner',   'label' => 'Баннер URL',  'name' => 'banner_url',  'type' => 'text' ),
                ) ),
        ),
        'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'termburg-promotions-data' ) ) ),
    ) );

    /* ---------- Schools ---------- */
    $make_school_program_fields = function ( $prefix ) {
        return array(
            array( 'key' => "field_tb_{$prefix}_school_program_id", 'label' => 'ID', 'name' => 'id', 'type' => 'text' ),
            array( 'key' => "field_tb_{$prefix}_school_program_name", 'label' => 'Название', 'name' => 'name', 'type' => 'text' ),
            array( 'key' => "field_tb_{$prefix}_school_program_duration", 'label' => 'Длительность', 'name' => 'duration', 'type' => 'text' ),
            array( 'key' => "field_tb_{$prefix}_school_program_price", 'label' => 'Цена', 'name' => 'price', 'type' => 'number' ),
            array( 'key' => "field_tb_{$prefix}_school_program_badge", 'label' => 'Бейдж', 'name' => 'badge', 'type' => 'text' ),
            array( 'key' => "field_tb_{$prefix}_school_program_description", 'label' => 'Короткое описание', 'name' => 'description', 'type' => 'textarea' ),
            array( 'key' => "field_tb_{$prefix}_school_program_full", 'label' => 'Полное описание в окне', 'name' => 'full_description', 'type' => 'textarea' ),
            array( 'key' => "field_tb_{$prefix}_school_program_image", 'label' => 'Фото', 'name' => 'image', 'type' => 'image', 'return_format' => 'url' ),
            array( 'key' => "field_tb_{$prefix}_school_program_includes", 'label' => 'Что входит', 'name' => 'includes', 'type' => 'textarea', 'instructions' => 'По одному пункту на строку' ),
        );
    };

    acf_add_local_field_group( array(
        'key'    => 'group_tb_schools_content',
        'title'  => 'Школы: контент страниц',
        'fields' => array(
            array( 'key' => 'field_tb_schools_swim_tab', 'label' => 'Школа плавания', 'type' => 'tab' ),
            array( 'key' => 'field_tb_swimming_school_hero_title', 'label' => 'Заголовок страницы', 'name' => 'tb_swimming_school_hero_title', 'type' => 'text', 'default_value' => 'Школа плавания' ),
            array( 'key' => 'field_tb_swimming_school_hero_subtitle', 'label' => 'Подзаголовок страницы', 'name' => 'tb_swimming_school_hero_subtitle', 'type' => 'textarea', 'default_value' => 'Обучение плаванию для детей и взрослых в тёплом термальном бассейне' ),
            array( 'key' => 'field_tb_swimming_school_intro_title', 'label' => 'Заголовок вводного блока', 'name' => 'tb_swimming_school_intro_title', 'type' => 'text', 'default_value' => 'Плавание в Термбурге' ),
            array( 'key' => 'field_tb_swimming_school_intro_text', 'label' => 'Текст вводного блока', 'name' => 'tb_swimming_school_intro_text', 'type' => 'textarea' ),
            array( 'key' => 'field_tb_swimming_school_intro_image', 'label' => 'Фото вводного блока', 'name' => 'tb_swimming_school_intro_image', 'type' => 'image', 'return_format' => 'url' ),
            array( 'key' => 'field_tb_swimming_school_advantages', 'label' => 'Преимущества', 'name' => 'tb_swimming_school_advantages', 'type' => 'textarea', 'instructions' => 'По одному пункту на строку' ),
            array( 'key' => 'field_tb_swimming_school_programs', 'label' => 'Программы', 'name' => 'tb_swimming_school_programs', 'type' => 'repeater', 'layout' => 'block', 'sub_fields' => $make_school_program_fields( 'swimming' ) ),

            array( 'key' => 'field_tb_schools_steam_tab', 'label' => 'Школа парения', 'type' => 'tab' ),
            array( 'key' => 'field_tb_steam_school_hero_title', 'label' => 'Заголовок страницы', 'name' => 'tb_steam_school_hero_title', 'type' => 'text', 'default_value' => 'Школа парения' ),
            array( 'key' => 'field_tb_steam_school_hero_subtitle', 'label' => 'Подзаголовок страницы', 'name' => 'tb_steam_school_hero_subtitle', 'type' => 'textarea', 'default_value' => 'Научитесь искусству парения у профессиональных банщиков' ),
            array( 'key' => 'field_tb_steam_school_intro_title', 'label' => 'Заголовок вводного блока', 'name' => 'tb_steam_school_intro_title', 'type' => 'text', 'default_value' => 'Искусство парения' ),
            array( 'key' => 'field_tb_steam_school_intro_text', 'label' => 'Текст вводного блока', 'name' => 'tb_steam_school_intro_text', 'type' => 'textarea' ),
            array( 'key' => 'field_tb_steam_school_intro_image', 'label' => 'Фото вводного блока', 'name' => 'tb_steam_school_intro_image', 'type' => 'image', 'return_format' => 'url' ),
            array( 'key' => 'field_tb_steam_school_advantages', 'label' => 'Чему научитесь', 'name' => 'tb_steam_school_advantages', 'type' => 'textarea', 'instructions' => 'По одному пункту на строку' ),
            array( 'key' => 'field_tb_steam_school_programs', 'label' => 'Программы', 'name' => 'tb_steam_school_programs', 'type' => 'repeater', 'layout' => 'block', 'sub_fields' => $make_school_program_fields( 'steam' ) ),
            array( 'key' => 'field_tb_steam_school_cta_title', 'label' => 'CTA: заголовок', 'name' => 'tb_steam_school_cta_title', 'type' => 'text', 'default_value' => 'Запишитесь на курс' ),
            array( 'key' => 'field_tb_steam_school_cta_text', 'label' => 'CTA: текст', 'name' => 'tb_steam_school_cta_text', 'type' => 'textarea', 'default_value' => 'Откройте для себя настоящее искусство парения вместе с мастерами Термбурга.' ),
            array( 'key' => 'field_tb_steam_school_cta_button', 'label' => 'CTA: кнопка', 'name' => 'tb_steam_school_cta_button', 'type' => 'text', 'default_value' => 'Записаться' ),
        ),
        'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'termburg-services' ) ) ),
    ) );

    /* ---------- Contacts ---------- */
    acf_add_local_field_group( array(
        'key'    => 'group_tb_contacts_content',
        'title'  => 'Контакты',
        'fields' => array(
            array( 'key' => 'field_tb_contacts_hero_title', 'label' => 'Заголовок страницы', 'name' => 'tb_contacts_hero_title', 'type' => 'text', 'default_value' => 'Контакты' ),
            array( 'key' => 'field_tb_contacts_map_embed_url', 'label' => 'Iframe карты', 'name' => 'tb_contacts_map_embed_url', 'type' => 'textarea', 'instructions' => 'Можно вставить полный iframe или только значение src.', 'rows' => 2, 'default_value' => termburg_default_map_embed_url() ),
            array( 'key' => 'field_tb_contacts_info_tab', 'label' => 'Блок рядом с картой', 'type' => 'tab' ),
            array( 'key' => 'field_tb_contacts_phone', 'label' => 'Телефон', 'name' => 'tb_contacts_phone', 'type' => 'text', 'default_value' => '+7 (909) 167-47-46' ),
            array( 'key' => 'field_tb_contacts_email', 'label' => 'E-mail', 'name' => 'tb_contacts_email', 'type' => 'email', 'default_value' => 'info@termburg45.ru' ),
            array( 'key' => 'field_tb_contacts_address', 'label' => 'Адрес', 'name' => 'tb_contacts_address', 'type' => 'text', 'default_value' => 'Красноярский край, г. Зеленогорск, ул. Парковая, 23' ),
            array( 'key' => 'field_tb_contacts_metro', 'label' => 'Метро', 'name' => 'tb_contacts_metro', 'type' => 'text', 'default_value' => '' ),
            array( 'key' => 'field_tb_contacts_hours', 'label' => 'Часы работы', 'name' => 'tb_contacts_hours', 'type' => 'text', 'default_value' => 'Скоро открытие' ),
            array( 'key' => 'field_tb_contacts_social_title', 'label' => 'Заголовок соцсетей', 'name' => 'tb_contacts_social_title', 'type' => 'text', 'default_value' => 'Мы в социальных сетях' ),
            array( 'key' => 'field_tb_contacts_vk_label', 'label' => 'ВКонтакте: подпись', 'name' => 'tb_contacts_vk_label', 'type' => 'text', 'default_value' => 'VK' ),
            array( 'key' => 'field_tb_contacts_vk_url', 'label' => 'ВКонтакте: URL', 'name' => 'tb_contacts_vk_url', 'type' => 'url', 'default_value' => termburg_vk_url() ),
            array( 'key' => 'field_tb_contacts_max_label', 'label' => 'Max: подпись', 'name' => 'tb_contacts_max_label', 'type' => 'text', 'default_value' => 'Max' ),
            array( 'key' => 'field_tb_contacts_max_url', 'label' => 'Max: URL', 'name' => 'tb_contacts_max_url', 'type' => 'url', 'default_value' => termburg_max_messenger_url() ),
            array( 'key' => 'field_tb_contacts_routes_tab', 'label' => 'Как добраться и партнёрство', 'type' => 'tab' ),
            array( 'key' => 'field_tb_contacts_partners_title', 'label' => 'Заголовок сотрудничества', 'name' => 'tb_contacts_partners_title', 'type' => 'text', 'default_value' => 'Сотрудничество' ),
            array( 'key' => 'field_tb_contacts_partners_subtitle', 'label' => 'Подзаголовок сотрудничества', 'name' => 'tb_contacts_partners_subtitle', 'type' => 'textarea', 'default_value' => 'Открыты для партнёрства и совместных проектов' ),
            array( 'key' => 'field_tb_contacts_routes', 'label' => 'Как добраться', 'name' => 'tb_contacts_routes', 'type' => 'repeater', 'layout' => 'block',
                'sub_fields' => array(
                    array( 'key' => 'field_tb_contacts_route_id', 'label' => 'ID', 'name' => 'id', 'type' => 'text' ),
                    array( 'key' => 'field_tb_contacts_route_title', 'label' => 'Название', 'name' => 'title', 'type' => 'text' ),
                    array( 'key' => 'field_tb_contacts_route_icon', 'label' => 'Иконка', 'name' => 'icon', 'type' => 'select', 'choices' => array( 'metro' => 'Метро', 'car' => 'Авто', 'bus' => 'Автобус' ), 'default_value' => 'metro' ),
                    array( 'key' => 'field_tb_contacts_route_steps', 'label' => 'Шаги', 'name' => 'steps', 'type' => 'repeater', 'layout' => 'table',
                        'sub_fields' => array(
                            array( 'key' => 'field_tb_contacts_step_text', 'label' => 'Текст', 'name' => 'text', 'type' => 'text' ),
                            array( 'key' => 'field_tb_contacts_step_image', 'label' => 'Фото', 'name' => 'image', 'type' => 'image', 'return_format' => 'url' ),
                        ) ),
                ) ),
            array( 'key' => 'field_tb_contacts_partner_directions', 'label' => 'Направления сотрудничества', 'name' => 'tb_contacts_partner_directions', 'type' => 'repeater', 'layout' => 'block',
                'sub_fields' => array(
                    array( 'key' => 'field_tb_contacts_partner_icon', 'label' => 'Иконка', 'name' => 'icon', 'type' => 'select', 'choices' => array( 'building' => 'Корпоративы', 'megaphone' => 'Партнёрство', 'camera' => 'Съёмки', 'package' => 'Поставщики' ), 'default_value' => 'building' ),
                    array( 'key' => 'field_tb_contacts_partner_title', 'label' => 'Название', 'name' => 'title', 'type' => 'text' ),
                    array( 'key' => 'field_tb_contacts_partner_description', 'label' => 'Описание', 'name' => 'description', 'type' => 'text' ),
                ) ),
        ),
        'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'termburg-contacts' ) ) ),
    ) );

    /* ---------- About ---------- */
    acf_add_local_field_group( array(
        'key'    => 'group_tb_about_content',
        'title'  => 'О компании',
        'fields' => array(
            array( 'key' => 'field_tb_about_visit_rules', 'label' => 'Правила посещения на странице', 'name' => 'tb_about_visit_rules', 'type' => 'repeater', 'layout' => 'block',
                'sub_fields' => array(
                    array( 'key' => 'field_tb_about_rule_title', 'label' => 'Заголовок', 'name' => 'title', 'type' => 'text' ),
                    array( 'key' => 'field_tb_about_rule_description', 'label' => 'Описание', 'name' => 'description', 'type' => 'textarea' ),
                ) ),
            array( 'key' => 'field_tb_about_gallery', 'label' => 'Фото галереи страницы', 'name' => 'tb_about_gallery', 'type' => 'repeater', 'layout' => 'block',
                'sub_fields' => array(
                    array( 'key' => 'field_tb_about_gallery_image', 'label' => 'Фото', 'name' => 'image', 'type' => 'image', 'return_format' => 'url' ),
                    array( 'key' => 'field_tb_about_gallery_video', 'label' => 'Видео файл', 'name' => 'video', 'type' => 'file', 'return_format' => 'url', 'mime_types' => 'mp4,webm,ogg,mov' ),
                    array( 'key' => 'field_tb_about_gallery_video_poster', 'label' => 'Превью видео', 'name' => 'video_poster', 'type' => 'image', 'return_format' => 'url' ),
                    array( 'key' => 'field_tb_about_gallery_alt', 'label' => 'Alt', 'name' => 'alt', 'type' => 'text' ),
                    array( 'key' => 'field_tb_about_gallery_caption', 'label' => 'Подпись', 'name' => 'caption', 'type' => 'text' ),
                ) ),
        ),
        'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'termburg-about' ) ) ),
    ) );
}

add_filter( 'acf/load_value/name=tb_hero_slides', 'termburg_seed_hero_slides', 10, 3 );
function termburg_seed_hero_slides( $value, $post_id, $field ) {
    if ( $post_id !== 'option' && $post_id !== 'options' ) {
        return $value;
    }

    if ( termburg_has_filled_hero_slides( $value ) ) {
        return $value;
    }

    return termburg_default_hero_slides( true );
}

add_filter( 'acf/load_value/name=tb_swimming_school_programs', 'termburg_seed_new_extra_repeater_value', 10, 3 );
add_filter( 'acf/load_value/name=tb_steam_school_programs', 'termburg_seed_new_extra_repeater_value', 10, 3 );
add_filter( 'acf/load_value/name=tb_contacts_routes', 'termburg_seed_new_extra_repeater_value', 10, 3 );
add_filter( 'acf/load_value/name=tb_contacts_partner_directions', 'termburg_seed_new_extra_repeater_value', 10, 3 );
add_filter( 'acf/load_value/name=tb_about_visit_rules', 'termburg_seed_new_extra_repeater_value', 10, 3 );
add_filter( 'acf/load_value/name=tb_about_gallery', 'termburg_seed_new_extra_repeater_value', 10, 3 );
add_filter( 'acf/load_value/name=tb_header_city_items', 'termburg_seed_new_extra_repeater_value', 10, 3 );
add_filter( 'acf/load_value/name=tb_certificate_categories', 'termburg_seed_new_extra_repeater_value', 10, 3 );
add_filter( 'acf/load_value/name=tb_zones', 'termburg_seed_new_extra_repeater_value', 10, 3 );

add_action( 'acf/init', 'termburg_seed_new_extra_repeaters_to_db', 65 );
add_action( 'acf/init', 'termburg_backfill_zones_images_to_db', 70 );

function termburg_seed_new_extra_repeater_value( $value, $post_id, $field ) {
    if ( $post_id !== 'option' && $post_id !== 'options' ) {
        return $value;
    }

    if ( termburg_new_extra_repeater_value_has_content( $value ) ) {
        update_option( termburg_new_extra_seed_marker_option( isset( $field['name'] ) ? $field['name'] : '' ), 1, false );
        return $value;
    }

    $field_name = isset( $field['name'] ) ? $field['name'] : '';
    if ( get_option( termburg_new_extra_seed_marker_option( $field_name ) ) || termburg_new_extra_repeater_has_saved_rows( $field_name ) ) {
        update_option( termburg_new_extra_seed_marker_option( $field_name ), 1, false );
        return $value;
    }

    $defaults = termburg_new_extra_repeater_defaults( $field_name );
    if ( ! empty( $defaults ) ) {
        update_option( termburg_new_extra_seed_marker_option( $field_name ), 1, false );
    }

    return empty( $defaults ) ? $value : $defaults;
}

function termburg_seed_new_extra_repeaters_to_db() {
    if ( ! is_admin() || ! function_exists( 'update_field' ) ) {
        return;
    }

    foreach ( termburg_new_extra_repeater_field_keys() as $field_name => $field_key ) {
        if ( get_option( termburg_new_extra_seed_marker_option( $field_name ) ) ) {
            continue;
        }

        if ( termburg_new_extra_repeater_has_saved_rows( $field_name ) ) {
            update_option( termburg_new_extra_seed_marker_option( $field_name ), 1, false );
            continue;
        }

        $defaults = termburg_new_extra_repeater_defaults( $field_name );
        if ( empty( $defaults ) ) {
            continue;
        }

        update_field( $field_key, $defaults, 'option' );
        update_option( termburg_new_extra_seed_marker_option( $field_name ), 1, false );
    }
}

function termburg_new_extra_seed_marker_option( $field_name ) {
    return 'termburg_new_extra_seeded_' . sanitize_key( $field_name );
}

function termburg_new_extra_repeater_field_keys() {
    return array(
        'tb_swimming_school_programs'    => 'field_tb_swimming_school_programs',
        'tb_steam_school_programs'       => 'field_tb_steam_school_programs',
        'tb_contacts_routes'             => 'field_tb_contacts_routes',
        'tb_contacts_partner_directions' => 'field_tb_contacts_partner_directions',
        'tb_about_visit_rules'           => 'field_tb_about_visit_rules',
        'tb_about_gallery'               => 'field_tb_about_gallery',
        'tb_header_city_items'            => 'field_tb_header_city_items',
        'tb_certificate_categories'       => 'field_tb_cert_cats',
        'tb_zones'                        => 'field_tb_zones_rep',
    );
}

function termburg_new_extra_repeater_has_saved_rows( $field_name ) {
    $count = get_option( "options_{$field_name}", null );
    if ( $count === null || $count === false || $count === '' ) {
        return false;
    }

    return true;
}

function termburg_new_extra_repeater_value_has_content( $value ) {
    if ( ! is_array( $value ) || empty( $value ) ) {
        return false;
    }

    foreach ( $value as $row ) {
        if ( is_array( $row ) ) {
            if ( termburg_new_extra_repeater_value_has_content( $row ) ) {
                return true;
            }
            continue;
        }

        if ( trim( (string) $row ) !== '' ) {
            return true;
        }
    }

    return false;
}

function termburg_new_extra_repeater_defaults( $field_name ) {
    switch ( $field_name ) {
        case 'tb_swimming_school_programs':
            return termburg_new_extra_swimming_school_programs();
        case 'tb_steam_school_programs':
            return termburg_new_extra_steam_school_programs();
        case 'tb_contacts_routes':
            return termburg_new_extra_contacts_routes();
        case 'tb_contacts_partner_directions':
            return termburg_new_extra_partner_directions();
        case 'tb_about_visit_rules':
            return termburg_new_extra_about_visit_rules();
        case 'tb_about_gallery':
            return termburg_new_extra_about_gallery();
        case 'tb_header_city_items':
            return termburg_new_extra_header_city_items();
        case 'tb_certificate_categories':
            return termburg_new_extra_certificate_categories();
        case 'tb_zones':
            return termburg_new_extra_zones();
    }

    return array();
}

function termburg_certificate_category_source() {
    return array(
        array( 'День рождения', '/images/certificates/termliny/birthday/group.jpg' ),
        array( 'Новый год', '/images/certificates/termliny/newyear/group.png' ),
        array( '8 марта', '/images/certificates/termliny/womensday/group.jpg' ),
        array( '23 февраля', '/images/certificates/termliny/mensday/group.jpg' ),
        array( 'День семьи', '/images/certificates/termliny/familyday/group.png' ),
        array( 'День матери', '/images/certificates/termliny/motherday/group.png' ),
        array( 'День Победы', '/images/certificates/termliny/victoryday/group.jpg' ),
        array( 'День защиты детей', '/images/certificates/termliny/childday/group.png' ),
        array( 'SPA', '/images/certificates/termliny/spa/group.jpg' ),
    );
}

function termburg_new_extra_certificate_categories() {
    $rows = array();

    foreach ( termburg_certificate_category_source() as $item ) {
        $rows[] = array(
            'field_cert_name' => $item[0],
        );
    }

    return $rows;
}

function termburg_new_extra_zone_item( $name, $temp, $description, $image, $features = array() ) {
    return array(
        'field_zi_name' => $name,
        'field_zi_temp' => $temp,
        'field_zi_desc' => $description,
        'field_zi_img'  => termburg_new_extra_image_value( $image ),
        'field_zi_feat' => implode( "\n", $features ),
    );
}

function termburg_new_extra_zone_row( $name, $subtitle, $description, $image, $items ) {
    return array(
        'field_zd_name'     => $name,
        'field_zd_subtitle' => $subtitle,
        'field_zd_desc'     => $description,
        'field_zd_img'      => termburg_new_extra_image_value( $image ),
        'field_zd_items'    => $items,
    );
}

function termburg_new_extra_image_value( $path ) {
    $normalized = ltrim( (string) $path, '/' );
    $filename   = basename( $normalized );

    if ( $normalized === '' ) {
        return '';
    }

    if ( is_numeric( $normalized ) && intval( $normalized ) > 0 ) {
        return intval( $normalized );
    }

    if ( preg_match( '#^(https?:)?//#i', $normalized ) ) {
        return $normalized;
    }

    $attachment_id = termburg_new_extra_find_attachment_id( $filename, $normalized );
    if ( $attachment_id ) {
        return $attachment_id;
    }

    $source_file = termburg_new_extra_find_image_source_file( $normalized );
    if ( $source_file ) {
        $attachment_id = termburg_new_extra_upload_image( $source_file, $normalized );
        if ( $attachment_id ) {
            return $attachment_id;
        }
    }

    return preg_replace( '#^images/#', '', $normalized );
}

function termburg_new_extra_find_attachment_id( $filename, $source_path ) {
    if ( ! $filename || ! function_exists( 'get_posts' ) ) {
        return 0;
    }

    $source_variants = array_unique( array(
        preg_replace( '#^images/#', '', $source_path ),
        'images/' . preg_replace( '#^images/#', '', $source_path ),
    ) );

    foreach ( $source_variants as $variant ) {
        $attachments = get_posts( array(
            'post_type'      => 'attachment',
            'post_status'    => 'inherit',
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_key'       => '_termburg_source_path',
            'meta_value'     => $variant,
        ) );

        if ( ! empty( $attachments ) ) {
            return intval( $attachments[0] );
        }
    }

    $attachments = get_posts( array(
        'post_type'      => 'attachment',
        'post_status'    => 'inherit',
        'posts_per_page' => 1,
        'fields'         => 'ids',
        'meta_query'     => array(
            array(
                'key'     => '_wp_attached_file',
                'value'   => $filename,
                'compare' => 'LIKE',
            ),
        ),
    ) );

    return empty( $attachments ) ? 0 : intval( $attachments[0] );
}

function termburg_new_extra_find_image_source_file( $path ) {
    $relative = preg_replace( '#^images/#', '', ltrim( (string) $path, '/' ) );
    if ( $relative === '' ) {
        return '';
    }

    $candidates = array_unique( array( $relative, 'images/' . $relative ) );
    $base_dirs  = array();

    if ( defined( 'ABSPATH' ) ) {
        $base_dirs[] = ABSPATH;
    }

    if ( function_exists( 'get_stylesheet_directory' ) ) {
        $base_dirs[] = get_stylesheet_directory();
    }

    if ( function_exists( 'get_template_directory' ) ) {
        $base_dirs[] = get_template_directory();
    }

    $base_dirs[] = dirname( __DIR__ );

    foreach ( array_unique( array_filter( $base_dirs ) ) as $base_dir ) {
        foreach ( $candidates as $candidate ) {
            $file = trailingslashit( $base_dir ) . $candidate;
            if ( file_exists( $file ) && is_readable( $file ) ) {
                return $file;
            }
        }
    }

    return '';
}

function termburg_new_extra_upload_image( $source_file, $source_path ) {
    if ( ! file_exists( $source_file ) || ! is_readable( $source_file ) || ! function_exists( 'wp_upload_bits' ) ) {
        return 0;
    }

    if ( defined( 'ABSPATH' ) ) {
        if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
            require_once ABSPATH . 'wp-admin/includes/image.php';
        }
        if ( ! function_exists( 'wp_check_filetype' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
    }

    $filename = basename( $source_file );
    $upload   = wp_upload_bits( $filename, null, file_get_contents( $source_file ) );
    if ( ! empty( $upload['error'] ) || empty( $upload['file'] ) ) {
        return 0;
    }

    $filetype = wp_check_filetype( $filename, null );
    if ( empty( $filetype['type'] ) ) {
        return 0;
    }

    $attachment_id = wp_insert_attachment( array(
        'post_mime_type' => $filetype['type'],
        'post_title'     => sanitize_text_field( pathinfo( $filename, PATHINFO_FILENAME ) ),
        'post_content'   => '',
        'post_status'    => 'inherit',
    ), $upload['file'] );

    if ( is_wp_error( $attachment_id ) || ! $attachment_id ) {
        return 0;
    }

    $metadata = wp_generate_attachment_metadata( $attachment_id, $upload['file'] );
    if ( ! is_wp_error( $metadata ) ) {
        wp_update_attachment_metadata( $attachment_id, $metadata );
    }

    update_post_meta( $attachment_id, '_termburg_source_path', preg_replace( '#^images/#', '', ltrim( (string) $source_path, '/' ) ) );

    return intval( $attachment_id );
}

function termburg_backfill_zones_images_to_db() {
    if ( ! is_admin() || get_option( 'termburg_zones_images_uploaded' ) ) {
        return;
    }

    $count = intval( get_option( 'options_tb_zones' ) );
    if ( $count <= 0 ) {
        return;
    }

    $defaults = termburg_new_extra_zones();

    for ( $i = 0; $i < $count; $i++ ) {
        $zone_image_key = "options_tb_zones_{$i}_image";
        $zone_raw_image = get_option( $zone_image_key );
        $zone_image     = termburg_new_extra_image_value( $zone_raw_image );
        if ( ! $zone_image && empty( $zone_raw_image ) && isset( $defaults[ $i ]['field_zd_img'] ) ) {
            $zone_image = $defaults[ $i ]['field_zd_img'];
        }
        if ( is_numeric( $zone_image ) && intval( $zone_image ) > 0 ) {
            update_option( $zone_image_key, intval( $zone_image ), false );
        }

        $item_count = intval( get_option( "options_tb_zones_{$i}_items" ) );
        for ( $j = 0; $j < $item_count; $j++ ) {
            $item_image_key = "options_tb_zones_{$i}_items_{$j}_image";
            $item_raw_image = get_option( $item_image_key );
            $item_image     = termburg_new_extra_image_value( $item_raw_image );
            if ( ! $item_image && empty( $item_raw_image ) && isset( $defaults[ $i ]['field_zd_items'][ $j ]['field_zi_img'] ) ) {
                $item_image = $defaults[ $i ]['field_zd_items'][ $j ]['field_zi_img'];
            }
            if ( is_numeric( $item_image ) && intval( $item_image ) > 0 ) {
                update_option( $item_image_key, intval( $item_image ), false );
            }
        }
    }

    update_option( 'termburg_zones_images_uploaded', 1, false );
}

function termburg_new_extra_zones() {
    return array(
        termburg_new_extra_zone_row(
            'Парные',
            '12 видов парных',
            'Бани и сауны по традициям разных стран и культур. От жаркой русской бани до мягкого хаммама — найдите свою идеальную парную.',
            'saunas/attributes/zones-steam-attr.png',
            array(
                termburg_new_extra_zone_item( 'Русская', 'до 80°C · влажн. 70%', 'Умеренный жар и влажный пар для глубокого прогрева, очищения организма и классического банного отдыха.', 'saunas/attributes/russian-attr.jpg', array( 'Парения от мастеров', 'Мягкий влажный пар', 'Глубокий прогрев' ) ),
                termburg_new_extra_zone_item( 'Сибирская', 'до 80°C · влажн. 30%', 'Сухая парная с интенсивным жаром, который помогает расслабить мышцы, активизировать обмен веществ и восстановить силы.', 'saunas/attributes/siberian-attr.jpg', array( 'Сибирский дух', 'Сухой жар', 'Для хорошего прогрева' ) ),
                termburg_new_extra_zone_item( 'Песчаная', 'до 50°C · влажн. 10%', 'Мягкая теплая парная с песчаным прогревом, комфортная для спокойного отдыха и семейного формата.', 'saunas/attributes/sand-attr.jpg', array( 'Мягкое тепло', 'Белый песок', 'Для детей и взрослых' ) ),
                termburg_new_extra_zone_item( 'Шаманская', 'до 80°C · влажн. 30%', 'Атмосферная парная с приглушенным светом, этническими мотивами и сухим жаром для медитативного отдыха.', 'saunas/attributes/shaman-attr.jpg', array( 'Ритуальная атмосфера', 'Сухой жар', 'Медитация' ) ),
                termburg_new_extra_zone_item( 'Гималайская', 'до 80°C · влажн. 10%', 'Соляная парная с сухим теплом и стенами из гималайской соли для легкого дыхания и восстановления.', 'saunas/attributes/salt-attr.jpg', array( 'Гималайская соль', 'Здоровое дыхание', 'Мягкая ингаляция' ) ),
                termburg_new_extra_zone_item( 'Хаммам', 'до 55°C · влажн. 98%', 'Мягкий влажный пар раскрывает поры, увлажняет кожу и помогает спокойно завершить спа-ритуал.', 'saunas/attributes/hammam-attr.jpg', array( 'Мягкий прогрев', 'Увлажнение кожи', 'Ароматерапия' ) ),
                termburg_new_extra_zone_item( 'Деревенская', 'до 80°C · влажн. 20%', 'Сухой пар, камни и спокойная атмосфера для тех, кто любит традиционный банный формат без лишней суеты.', 'saunas/attributes/village-attr.jpg', array( 'Сухой климат', 'Традиционная печь', 'Легкий прогрев' ) ),
                termburg_new_extra_zone_item( 'БИП №1 «ЕдинЪ»', 'до 80°C · влажн. 70%', 'Индивидуальная баня для одного гостя, где можно пройти персональный ритуал парения и восстановления.', 'saunas/attributes/private-attr.jpg', array( 'Индивидуальный подход', 'Релакс', 'Восстановление' ) ),
                termburg_new_extra_zone_item( 'БИП №2 «Вкупе»', 'до 80°C · влажн. 70%', 'Камерная индивидуальная баня для двоих гостей или небольшого приватного отдыха.', 'saunas/attributes/private-attr.jpg', array( 'Для двоих', 'Приватный формат', 'Аренда' ) ),
                termburg_new_extra_zone_item( 'Баня-бочка «Казимирова»', 'до 80°C · влажн. 40%', 'Деревянная баня-бочка на террасе с уютным жаром и возможностью контрастного отдыха после парения.', 'saunas/attributes/barrel-attr.jpg', array( 'На террасе', 'Контраст', 'Уединение' ) ),
                termburg_new_extra_zone_item( 'Травяная', 'до 70°C · влажн. 35%', 'Ароматная парная с мягким теплом и целебными травами для спокойного восстановления.', 'saunas/attributes/herbal-attr.jpg', array( 'Ароматная', 'Мягкая', 'Омолаживающая' ) ),
                termburg_new_extra_zone_item( 'Баня-бочка «Лазнек»', 'до 60°C · влажн. 40%', 'Небольшая деревянная баня-бочка для уединенного отдыха и мягкого природного прогрева.', 'saunas/attributes/barrel-attr.jpg', array( 'Уютная', 'Природная', 'Расслабляющая' ) ),
            )
        ),
        termburg_new_extra_zone_row(
            'Бассейны',
            '2 бассейна',
            'Просторные бассейны для плавания и отдыха. Теплая вода, комфортная температура и расслабляющая атмосфера.',
            'saunas/attributes/zones-pools-attr.png',
            array(
                termburg_new_extra_zone_item( 'Большой бассейн', '28–29°C', 'Просторная зона отдыха с чистой теплой водой, гидромассажем, водопадами и местом для семейного плавания.', 'saunas/attributes/main-pool-attr.png', array( 'Гидромассажи', 'Водопады', 'Панорамные окна' ) ),
                termburg_new_extra_zone_item( 'Детский бассейн', '30–33°C', 'Теплый детский бассейн с безопасной глубиной, гидромассажными зонами и водопадом-грибом.', 'saunas/attributes/kids-pool-attr.png', array( 'Безопасность', 'Гидромассаж', 'Для детей' ) ),
            )
        ),
        termburg_new_extra_zone_row(
            'Купели и джакузи',
            '4 зоны',
            'Купели и джакузи для расслабления после парных процедур. Теплая вода, гидромассаж и контраст восстанавливают силы.',
            'saunas/attributes/zones-jacuzzi-attr.png',
            array(
                termburg_new_extra_zone_item( 'Джакузи возле бассейна', '37–39°C', 'Теплая зона с активным гидромассажем для расслабления мышц и восстановления после парных.', 'saunas/attributes/small-pool-attr.png', array( 'Тепло', 'Пузырьки', 'Восстановление' ) ),
                termburg_new_extra_zone_item( 'Купель ледяная «Студенец»', '10–12°C', 'Освежающая ледяная купель для бодрости, тонуса и контрастного завершения банного ритуала.', 'saunas/attributes/cold-plunge-attr.png', array( 'Холодная', 'Контраст', 'Оздоровление' ) ),
                termburg_new_extra_zone_item( 'Джакузи «Ирий» на улице', '38–40°C', 'Теплая уличная купель под открытым небом для отдыха в любое время года.', 'saunas/attributes/hot-tub-attr.png', array( 'На свежем воздухе', 'Под звездами', 'Романтика' ) ),
                termburg_new_extra_zone_item( 'Купель холодная на улице', '6–10°C', 'Бодрящая уличная купель для закаливания и яркого контраста после горячих парных.', 'saunas/attributes/outdoor-pool-attr.png', array( 'Бодрость', 'Свежий воздух', 'Закаливание' ) ),
            )
        ),
    );
}

function termburg_certificate_image_by_name( $name ) {
    foreach ( termburg_certificate_category_source() as $item ) {
        if ( $item[0] === $name ) {
            return $item[1];
        }
    }

    return '';
}

function termburg_new_extra_header_city_items() {
    return array(
        array(
            'field_tb_header_city_item_name'       => 'Зеленогорск',
            'field_tb_header_city_item_url'        => '',
            'field_tb_header_city_item_label'      => '',
            'field_tb_header_city_item_show_label' => 0,
            'field_tb_header_city_item_is_link'    => 0,
            'field_tb_header_city_item_status'     => 'none',
            'field_tb_header_city_item_active'     => 1,
            'field_tb_header_city_item_blank'      => 0,
        ),
        array(
            'field_tb_header_city_item_name'       => 'Москва',
            'field_tb_header_city_item_url'        => 'https://termburg.ru',
            'field_tb_header_city_item_label'      => 'Открыт',
            'field_tb_header_city_item_show_label' => 1,
            'field_tb_header_city_item_is_link'    => 1,
            'field_tb_header_city_item_status'     => 'badge',
            'field_tb_header_city_item_active'     => 0,
            'field_tb_header_city_item_blank'      => 1,
        ),
    );
}

function termburg_new_extra_swimming_school_programs() {
    return array(
        array(
            'field_tb_swimming_school_program_id'          => 'swim-kids-4',
            'field_tb_swimming_school_program_name'        => 'Школа плавания (4 занятия)',
            'field_tb_swimming_school_program_duration'    => '45 мин × 4 занятия',
            'field_tb_swimming_school_program_price'       => 4000,
            'field_tb_swimming_school_program_badge'       => 'Абонемент',
            'field_tb_swimming_school_program_description' => 'Дети 6–12 лет, мини-группы 4–6 человек',
            'field_tb_swimming_school_program_full'        => 'Просторный бассейн глубиной 140 см с температурой 28–30°С создан специально для детей. Под руководством сертифицированных инструкторов даже самый робкий ребёнок полюбит воду.',
            'field_tb_swimming_school_program_image'       => '',
            'field_tb_swimming_school_program_includes'    => "4 занятия по 45 минут\nРасписание: пятница 16:00, воскресенье 10:00\nМини-группы 4–6 человек\nБезопасное поведение в воде\nТехника всех стилей плавания",
        ),
        array(
            'field_tb_swimming_school_program_id'          => 'swim-kids-8',
            'field_tb_swimming_school_program_name'        => 'Школа плавания (8 занятий)',
            'field_tb_swimming_school_program_duration'    => '45 мин × 8 занятий',
            'field_tb_swimming_school_program_price'       => 8000,
            'field_tb_swimming_school_program_badge'       => 'Выгодно',
            'field_tb_swimming_school_program_description' => 'Дети 6–12 лет, мини-группы 4–6 человек',
            'field_tb_swimming_school_program_full'        => 'Абонемент на месяц занятий в тёплом бассейне с работой над техникой, выносливостью и уверенностью в воде.',
            'field_tb_swimming_school_program_image'       => '',
            'field_tb_swimming_school_program_includes'    => "8 занятий по 45 минут в месяц\nРасписание: пятница 16:00, воскресенье 10:00\nМини-группы 4–6 человек\nВыносливость и координация\nРабота в команде через водное поло",
        ),
        array(
            'field_tb_swimming_school_program_id'          => 'swim-single',
            'field_tb_swimming_school_program_name'        => 'Разовое занятие',
            'field_tb_swimming_school_program_duration'    => '45 мин',
            'field_tb_swimming_school_program_price'       => 1800,
            'field_tb_swimming_school_program_badge'       => '',
            'field_tb_swimming_school_program_description' => 'Пробное занятие или нерегулярные тренировки',
            'field_tb_swimming_school_program_full'        => 'Разовое посещение школы плавания. Подходит для пробного занятия, адаптации к воде или нерегулярных тренировок.',
            'field_tb_swimming_school_program_image'       => '',
            'field_tb_swimming_school_program_includes'    => "Занятие 45 минут\nРабота в мини-группе\nИндивидуальный подход тренера",
        ),
        array(
            'field_tb_swimming_school_program_id'          => 'swim-aqua',
            'field_tb_swimming_school_program_name'        => 'Аквааэробика',
            'field_tb_swimming_school_program_duration'    => '45 мин',
            'field_tb_swimming_school_program_price'       => 0,
            'field_tb_swimming_school_program_badge'       => 'Бесплатно',
            'field_tb_swimming_school_program_description' => 'Понедельник, среда, пятница 10:00',
            'field_tb_swimming_school_program_full'        => 'Групповое занятие в воде, которое сочетает аэробные упражнения с элементами танца и силовой гимнастики. Включено в стоимость посещения.',
            'field_tb_swimming_school_program_image'       => '',
            'field_tb_swimming_school_program_includes'    => "Групповое занятие 45 минут\nПонедельник, среда, пятница 10:00\nУлучшает выносливость\nУкрепляет мышцы\nВключено в стоимость посещения",
        ),
    );
}

function termburg_new_extra_steam_school_programs() {
    return array(
        array(
            'field_tb_steam_school_program_id'          => 'steam-school-home-bather',
            'field_tb_steam_school_program_name'        => 'Курс «Домашний банщик»',
            'field_tb_steam_school_program_duration'    => '4 дня',
            'field_tb_steam_school_program_price'       => 25000,
            'field_tb_steam_school_program_badge'       => 'Полный курс',
            'field_tb_steam_school_program_description' => 'Трёхдневный интенсив + экзамен с получением сертификата',
            'field_tb_steam_school_program_full'        => 'Курс для тех, кто хочет овладеть искусством парения. За три дня участники изучают основы русской бани и практику, а на четвёртый день сдают экзамен и получают сертификат.',
            'field_tb_steam_school_program_image'       => '',
            'field_tb_steam_school_program_includes'    => "День 1: теоретические основы — виды парений, веники, микроклимат, печи, этикет\nДень 2: теория + практика бесконтактного парения с веером\nДень 3: теория + практика контактного парения, техники безопасности\nДень 4: сдача экзамена и получение сертификата\nСекреты и лайфхаки от чемпиона\nАрома- и галлотерапия в бане",
        ),
    );
}

function termburg_new_extra_contacts_routes() {
    return array(
        array(
            'field_tb_contacts_route_id'    => 'metro',
            'field_tb_contacts_route_title' => 'От метро',
            'field_tb_contacts_route_icon'  => 'metro',
            'field_tb_contacts_route_steps' => array(
                array( 'field_tb_contacts_step_text' => 'Постройте маршрут до Термбурга в Зеленогорске в удобном навигаторе', 'field_tb_contacts_step_image' => '' ),
                array( 'field_tb_contacts_step_text' => 'Следите за обновлением адреса и схемы проезда перед открытием', 'field_tb_contacts_step_image' => '' ),
            ),
        ),
        array(
            'field_tb_contacts_route_id'    => 'car',
            'field_tb_contacts_route_title' => 'На автомобиле',
            'field_tb_contacts_route_icon'  => 'car',
            'field_tb_contacts_route_steps' => array(
                array( 'field_tb_contacts_step_text' => 'Введите в навигатор адрес: Красноярский край, г. Зеленогорск, ул. Парковая, 23', 'field_tb_contacts_step_image' => '' ),
                array( 'field_tb_contacts_step_text' => 'Бесплатная парковка перед зданием торгового центра или в ближайших дворах', 'field_tb_contacts_step_image' => '' ),
            ),
        ),
    );
}

function termburg_new_extra_partner_directions() {
    return array(
        array( 'field_tb_contacts_partner_icon' => 'building', 'field_tb_contacts_partner_title' => 'Корпоративные мероприятия', 'field_tb_contacts_partner_description' => 'Тимбилдинги, корпоративы, праздники' ),
        array( 'field_tb_contacts_partner_icon' => 'megaphone', 'field_tb_contacts_partner_title' => 'Партнёрские программы', 'field_tb_contacts_partner_description' => 'Кросс-маркетинг, совместные акции' ),
        array( 'field_tb_contacts_partner_icon' => 'camera', 'field_tb_contacts_partner_title' => 'Аренда пространств', 'field_tb_contacts_partner_description' => 'Фотосъёмки, мастер-классы, презентации' ),
        array( 'field_tb_contacts_partner_icon' => 'package', 'field_tb_contacts_partner_title' => 'Поставщикам', 'field_tb_contacts_partner_description' => 'Банные аксессуары, косметика, продукты' ),
    );
}

function termburg_new_extra_about_visit_rules() {
    $rules = array(
        'Вход с 9:00, последний вход в 22:00',
        'Дети до 6 лет включительно — детский тариф',
        'Необходимо иметь купальный костюм и сменную обувь',
        'В термальных зонах обязательно использование полотенца',
        'Максимальное время нахождения в горячих зонах — 15 минут',
        'Запрещено посещение в состоянии алкогольного опьянения',
        'Запрещено приносить свою еду и напитки',
    );

    $rows = array();
    foreach ( $rules as $rule ) {
        $rows[] = array(
            'field_tb_about_rule_title'       => $rule,
            'field_tb_about_rule_description' => '',
        );
    }

    return $rows;
}

function termburg_new_extra_about_gallery() {
    $photos = array(
        array( 'Бассейн', 'Бассейн' ),
        array( 'Зона отдыха', 'Зона отдыха' ),
        array( 'Травяная парная', 'Травяная парная' ),
        array( 'Термальная зона', 'Термальная зона' ),
        array( 'Бани-бочки', 'Бани-бочки' ),
        array( 'Парная с камнями', 'Парная с камнями' ),
        array( 'Интерьер', 'Интерьер' ),
        array( 'Парная', 'Парная' ),
        array( 'Каменка', 'Каменка' ),
        array( 'Зона релаксации', 'Зона релаксации' ),
        array( 'Отдых', 'Отдых' ),
        array( 'Термальный комплекс', 'Термальный комплекс' ),
    );

    $rows = array();
    foreach ( $photos as $photo ) {
        $rows[] = array(
            'field_tb_about_gallery_image'   => '',
            'field_tb_about_gallery_video'   => '',
            'field_tb_about_gallery_video_poster' => '',
            'field_tb_about_gallery_alt'     => $photo[0],
            'field_tb_about_gallery_caption' => $photo[1],
        );
    }

    return $rows;
}

/* ====================================================================
   3. REST API ENDPOINTS
   ==================================================================== */
add_action( 'rest_api_init', 'termburg_extra_rest_routes' );
function termburg_extra_rest_routes() {
    $ns  = 'termburg/v1';
    $pub = array( 'permission_callback' => '__return_true' );

    register_rest_route( $ns, '/header',        array( 'methods' => 'GET', 'callback' => 'termburg_api_header' )        + $pub );
    register_rest_route( $ns, '/footer',        array( 'methods' => 'GET', 'callback' => 'termburg_api_footer' )        + $pub );
    register_rest_route( $ns, '/hero',          array( 'methods' => 'GET', 'callback' => 'termburg_api_hero' )          + $pub );
    register_rest_route( $ns, '/advantages',    array( 'methods' => 'GET', 'callback' => 'termburg_api_advantages' )    + $pub );
    register_rest_route( $ns, '/certificates',  array( 'methods' => 'GET', 'callback' => 'termburg_api_certificates' )  + $pub );
    register_rest_route( $ns, '/services-list', array( 'methods' => 'GET', 'callback' => 'termburg_api_services_list' ) + $pub );
    register_rest_route( $ns, '/services',      array( 'methods' => 'GET', 'callback' => 'termburg_api_services_list' ) + $pub );
    register_rest_route( $ns, '/zones-data',    array( 'methods' => 'GET', 'callback' => 'termburg_api_zones_data' )    + $pub );
    register_rest_route( $ns, '/gallery',          array( 'methods' => 'GET', 'callback' => 'termburg_api_gallery' )          + $pub );
    register_rest_route( $ns, '/termliny',         array( 'methods' => 'GET', 'callback' => 'termburg_api_termliny' )         + $pub );
    register_rest_route( $ns, '/termliny-content', array( 'methods' => 'GET', 'callback' => 'termburg_api_termliny_content' ) + $pub );
    register_rest_route( $ns, '/rules',            array( 'methods' => 'GET', 'callback' => 'termburg_api_rules' )            + $pub );
    register_rest_route( $ns, '/promotions-data',  array( 'methods' => 'GET', 'callback' => 'termburg_api_promotions_data' )  + $pub );
    register_rest_route( $ns, '/schools-content',  array( 'methods' => 'GET', 'callback' => 'termburg_api_schools_content' )  + $pub );
    register_rest_route( $ns, '/contacts-content', array( 'methods' => 'GET', 'callback' => 'termburg_api_contacts_content' ) + $pub );
    register_rest_route( $ns, '/about-content',    array( 'methods' => 'GET', 'callback' => 'termburg_api_about_content' )    + $pub );
}

/* ── Header ── */
function termburg_max_messenger_url() {
    return 'https://max.ru/u/f9LHodD0cOI6sfpVks80RBneR0F0vcTuG1GR1uS9Qky2HrPEneRTITCt7Lg';
}

function termburg_vk_url() {
    return 'https://vk.com/club234323698';
}

function termburg_normalize_max_messenger_url( $value ) {
    $value = trim( (string) $value );
    return ( $value === '' || $value === 'https://max.ru/termburg' ) ? termburg_max_messenger_url() : $value;
}

function termburg_header_option( $key, $fallback = '' ) {
    $value = function_exists( 'get_field' ) ? get_field( $key, 'option' ) : null;
    if ( $value === null || $value === false || $value === '' ) {
        $value = get_option( "options_{$key}" );
    }
    if ( $key === 'tb_header_max_url' || $key === 'tb_footer_max_url' || $key === 'tb_contacts_max_url' ) {
        return termburg_normalize_max_messenger_url( ( $value === null || $value === false || $value === '' ) ? $fallback : $value );
    }
    return ( $value === null || $value === false || $value === '' ) ? $fallback : $value;
}

add_action( 'acf/init', 'termburg_seed_current_social_links', 55 );
function termburg_seed_current_social_links() {
    $legacy_vk_url = 'https://vk.com/' . 'termburg';
    $vk_fields = array( 'tb_vk', 'tb_header_vk_url', 'tb_footer_vk_url', 'tb_contacts_vk_url' );
    foreach ( $vk_fields as $field_name ) {
        $option_name = "options_{$field_name}";
        $current = trim( (string) get_option( $option_name, '' ) );
        if ( $current === '' || $current === $legacy_vk_url ) {
            update_option( $option_name, termburg_vk_url(), false );
        }
    }

    $max_fields = array( 'tb_max', 'tb_header_max_url', 'tb_footer_max_url', 'tb_contacts_max_url' );
    foreach ( $max_fields as $field_name ) {
        $option_name = "options_{$field_name}";
        $current = trim( (string) get_option( $option_name, '' ) );
        if ( $current === '' || $current === 'https://max.ru/termburg' ) {
            update_option( $option_name, termburg_max_messenger_url(), false );
        }
    }

    delete_option( 'options_tb_tg' );
}

function termburg_default_header_cities() {
    $primary_name = termburg_header_option( 'tb_header_city', 'Зеленогорск' );
    $secondary_name = termburg_header_option( 'tb_header_city_next', 'Москва' );
    $secondary_badge = termburg_header_option( 'tb_header_city_next_badge', 'Открыт' );

    return array(
        array(
            'name' => $primary_name,
            'url' => '',
            'label' => '',
            'status' => 'none',
            'showLabel' => false,
            'isLink' => false,
            'active' => true,
            'openInNewTab' => false,
        ),
        array(
            'name' => $secondary_name,
            'url' => 'https://termburg.ru',
            'label' => $secondary_badge,
            'status' => 'badge',
            'showLabel' => true,
            'isLink' => true,
            'active' => false,
            'openInNewTab' => true,
        ),
    );
}

function termburg_get_header_cities() {
    $rows = function_exists( 'get_field' ) ? get_field( 'tb_header_city_items', 'option' ) : null;
    if ( ! is_array( $rows ) || empty( $rows ) ) {
        $rows = function_exists( 'termburg_read_repeater' )
            ? termburg_read_repeater( 'tb_header_city_items', array( 'name', 'url', 'label', 'status', 'show_label', 'is_link', 'is_active', 'open_new_tab' ), array() )
            : array();
    }
    if ( ! is_array( $rows ) || empty( $rows ) ) {
        return termburg_default_header_cities();
    }

    $cities = array();
    $has_active = false;
    $allowed_statuses = array( 'none', 'badge', 'text', 'link' );

    foreach ( $rows as $row ) {
        $name = isset( $row['name'] ) ? trim( (string) $row['name'] ) : '';
        if ( $name === '' ) {
            continue;
        }

        $status = isset( $row['status'] ) ? (string) $row['status'] : 'badge';
        if ( ! in_array( $status, $allowed_statuses, true ) ) {
            $status = 'badge';
        }
        $has_is_link_setting = array_key_exists( 'is_link', $row ) && $row['is_link'] !== '' && $row['is_link'] !== null;
        $has_show_label_setting = array_key_exists( 'show_label', $row ) && $row['show_label'] !== '' && $row['show_label'] !== null;
        $is_link = $has_is_link_setting ? ! empty( $row['is_link'] ) : ( $status === 'link' );
        $show_label = $has_show_label_setting ? ! empty( $row['show_label'] ) : ( $status !== 'none' );
        if ( $status === 'link' ) {
            $status = 'badge';
        }
        if ( ! $show_label ) {
            $status = 'none';
        }

        $active = ! empty( $row['is_active'] );
        if ( $active ) {
            $has_active = true;
        }

        $cities[] = array(
            'name' => $name,
            'url' => isset( $row['url'] ) ? esc_url_raw( (string) $row['url'] ) : '',
            'label' => isset( $row['label'] ) ? trim( (string) $row['label'] ) : '',
            'status' => $status,
            'showLabel' => $show_label,
            'isLink' => $is_link,
            'active' => $active,
            'openInNewTab' => ! empty( $row['open_new_tab'] ),
        );
    }

    if ( empty( $cities ) ) {
        return termburg_default_header_cities();
    }

    if ( ! $has_active ) {
        $cities[0]['active'] = true;
    }

    return $cities;
}

function termburg_api_header() {
    $cities = termburg_get_header_cities();
    $primary_city = $cities[0];
    $secondary_city = isset( $cities[1] ) ? $cities[1] : array( 'name' => '', 'label' => '' );

    foreach ( $cities as $city ) {
        if ( ! empty( $city['active'] ) ) {
            $primary_city = $city;
            break;
        }
    }
    foreach ( $cities as $city ) {
        if ( empty( $city['active'] ) ) {
            $secondary_city = $city;
            break;
        }
    }

    return rest_ensure_response( array(
        'logoUrl' => termburg_resolve_image( termburg_header_option( 'tb_header_logo', '' ) ),
        'brandText' => termburg_header_option( 'tb_header_brand_text', 'ТЕРМБУРГ' ),
        'city' => array(
            'primary' => $primary_city['name'],
            'address' => termburg_header_option( 'tb_header_city_address', 'Красноярский край, г. Зеленогорск, ул. Парковая, 23' ),
            'secondary' => $secondary_city['name'],
            'secondaryBadge' => $secondary_city['label'],
        ),
        'cities' => $cities,
        'nav' => array(
            'about' => termburg_header_option( 'tb_header_nav_about', 'О комплексе' ),
            'aboutPage' => termburg_header_option( 'tb_header_nav_about_page', 'О Термбурге' ),
            'termliny' => termburg_header_option( 'tb_header_nav_termliny', 'Термлины' ),
            'steamRooms' => termburg_header_option( 'tb_header_nav_steam_rooms', 'Парные' ),
            'pools' => termburg_header_option( 'tb_header_nav_pools', 'Бассейны' ),
            'jacuzzi' => termburg_header_option( 'tb_header_nav_jacuzzi', 'Джакузи' ),
            'faq' => termburg_header_option( 'tb_header_nav_faq', 'Частые вопросы' ),
            'services' => termburg_header_option( 'tb_header_nav_services', 'Услуги' ),
            'pricing' => termburg_header_option( 'tb_header_nav_pricing', 'Прайс-лист' ),
            'servicesPage' => termburg_header_option( 'tb_header_nav_services_page', 'Парения и SPA' ),
            'swimmingSchool' => termburg_header_option( 'tb_header_nav_swimming_school', 'Школа плавания' ),
            'steamSchool' => termburg_header_option( 'tb_header_nav_steam_school', 'Школа парения' ),
            'cafe' => termburg_header_option( 'tb_header_nav_cafe', 'Кафетерий' ),
            'schedule' => termburg_header_option( 'tb_header_nav_schedule', 'Расписание' ),
            'promotions' => termburg_header_option( 'tb_header_nav_promotions', 'Акции' ),
            'news' => termburg_header_option( 'tb_header_nav_news', 'Новости' ),
            'contacts' => termburg_header_option( 'tb_header_nav_contacts', 'Контакты' ),
            'home' => termburg_header_option( 'tb_header_mobile_home', 'Главная' ),
            'careers' => termburg_header_option( 'tb_header_mobile_careers', 'Вакансии' ),
        ),
        'mobileGroups' => array(
            'main' => termburg_header_option( 'tb_header_mobile_group_main', 'Основное' ),
            'services' => termburg_header_option( 'tb_header_mobile_group_services', 'Услуги и цены' ),
            'more' => termburg_header_option( 'tb_header_mobile_group_more', 'Ещё' ),
        ),
        'actions' => array(
            'searchLabel' => termburg_header_option( 'tb_header_search_label', 'Поиск по сайту' ),
            'searchAria' => termburg_header_option( 'tb_header_search_aria', 'Поиск' ),
            'accountLabel' => termburg_header_option( 'tb_header_account_label', 'Личный кабинет' ),
            'buyLabel' => termburg_header_option( 'tb_header_buy_label', 'Купить' ),
            'openMenuAria' => termburg_header_option( 'tb_header_open_menu_aria', 'Открыть меню' ),
            'closeMenuAria' => termburg_header_option( 'tb_header_close_menu_aria', 'Закрыть меню' ),
        ),
        'links' => array(
            'max' => termburg_header_option( 'tb_header_max_url', termburg_max_messenger_url() ),
            'vk' => termburg_header_option( 'tb_header_vk_url', termburg_vk_url() ),
        ),
        'phone' => termburg_header_option( 'tb_header_phone', '+7 (909) 167-47-46' ),
    ) );
}

/* ── Footer ── */
function termburg_footer_option( $key, $fallback = '' ) {
    return termburg_header_option( $key, $fallback );
}

function termburg_footer_external_links() {
    $links = array(
        array(
            'label' => termburg_footer_option( 'tb_footer_vk_label', 'ВКонтакте' ),
            'url'   => termburg_footer_option( 'tb_footer_vk_url', termburg_vk_url() ),
        ),
        array(
            'label' => termburg_footer_option( 'tb_footer_max_label', 'Max' ),
            'url'   => termburg_footer_option( 'tb_footer_max_url', termburg_max_messenger_url() ),
        ),
    );

    return array_values( array_filter( $links, function ( $link ) {
        return trim( (string) $link['label'] ) !== '';
    } ) );
}

function termburg_api_footer() {
    $logo = termburg_footer_option( 'tb_footer_logo', '' );
    if ( empty( $logo ) ) {
        $logo = termburg_footer_option( 'tb_header_logo', '' );
    }

    return rest_ensure_response( array(
        'logoUrl' => termburg_resolve_image( $logo ),
        'brandText' => termburg_footer_option( 'tb_footer_brand_text', 'ТЕРМБУРГ' ),
        'description' => termburg_footer_option( 'tb_footer_description', 'Термальный комплекс в Зеленогорске' ),
        'contactsTitle' => termburg_footer_option( 'tb_footer_contacts_title', 'Контакты' ),
        'phone' => termburg_footer_option( 'tb_footer_phone', '+7 (909) 167-47-46' ),
        'email' => termburg_footer_option( 'tb_footer_email', 'info@termburg45.ru' ),
        'address' => termburg_footer_option( 'tb_footer_address', 'Красноярский край, г. Зеленогорск, ул. Парковая, 23' ),
        'metro' => termburg_footer_option( 'tb_footer_metro', '' ),
        'workingHours' => termburg_footer_option( 'tb_footer_hours', 'Скоро открытие' ),
        'linksTitle' => termburg_footer_option( 'tb_footer_links_title', 'Мы онлайн' ),
        'externalLinks' => termburg_footer_external_links(),
        'navTitle' => termburg_footer_option( 'tb_footer_nav_title', 'Навигация' ),
        'nav' => array(
            'about' => termburg_footer_option( 'tb_footer_nav_about', 'О Термбурге' ),
            'termliny' => termburg_footer_option( 'tb_footer_nav_termliny', 'Термлины' ),
            'services' => termburg_footer_option( 'tb_footer_nav_services', 'Услуги' ),
            'swimmingSchool' => termburg_footer_option( 'tb_footer_nav_swimming_school', 'Школа плавания' ),
            'steamSchool' => termburg_footer_option( 'tb_footer_nav_steam_school', 'Школа парения' ),
            'schedule' => termburg_footer_option( 'tb_footer_nav_schedule', 'Расписание' ),
            'pricing' => termburg_footer_option( 'tb_footer_nav_pricing', 'Прайс-лист' ),
            'promotions' => termburg_footer_option( 'tb_footer_nav_promotions', 'Акции' ),
            'news' => termburg_footer_option( 'tb_footer_nav_news', 'Новости' ),
            'cafe' => termburg_footer_option( 'tb_footer_nav_cafe', 'Кафетерий' ),
            'contacts' => termburg_footer_option( 'tb_footer_nav_contacts', 'Контакты' ),
        ),
        'mapTitle' => termburg_footer_option( 'tb_footer_map_title', 'На карте' ),
        'mapEmbedUrl' => termburg_map_embed_src( termburg_footer_option( 'tb_footer_map_embed_url', termburg_default_map_embed_url() ) ),
        'bottomLinks' => array(
            'partners' => termburg_footer_option( 'tb_footer_bottom_partners', 'Сотрудничество' ),
            'careers' => termburg_footer_option( 'tb_footer_bottom_careers', 'Вакансии' ),
            'offer' => termburg_footer_option( 'tb_footer_bottom_offer', 'Публичная оферта' ),
            'privacy' => termburg_footer_option( 'tb_footer_bottom_privacy', 'Политика конфиденциальности' ),
            'rules' => termburg_footer_option( 'tb_footer_bottom_rules', 'Правила комплекса' ),
        ),
        'copyright' => str_replace( '{year}', date( 'Y' ), termburg_footer_option( 'tb_footer_copyright', '© 2023–{year} Термбург. Все права защищены.' ) ),
    ) );
}

/* ── Hero ── */
function termburg_hero_option( $key, $fallback = '' ) {
    return termburg_header_option( $key, $fallback );
}

function termburg_api_hero() {
    $slides = termburg_read_repeater( 'tb_hero_slides', array( 'label', 'title', 'text', 'author', 'image' ) );
    if ( empty( $slides ) ) {
        $slides = termburg_default_hero_slides();
    }

    return rest_ensure_response( array(
        'titleLine1' => termburg_hero_option( 'tb_hero_title_line_1', 'Тепло пожаловать' ),
        'titleLine2' => termburg_hero_option( 'tb_hero_title_line_2', 'в Термбург' ),
        'eyebrow' => termburg_hero_option( 'tb_hero_eyebrow', 'Термальный комплекс' ),
        'description' => termburg_hero_option( 'tb_hero_description', 'Пространство энергии, гармонии и заботы о вашем здоровье' ),
        'primaryButtonText' => termburg_hero_option( 'tb_hero_primary_button_text', 'Хочу пойти' ),
        'secondaryButtonText' => termburg_hero_option( 'tb_hero_secondary_button_text', 'Узнать больше' ),
        'bottomText' => termburg_hero_option( 'tb_hero_bottom_text', 'Скоро открытие · ул. Парковая, 23 · Термбург' ),
        'ticker' => array(
            'label' => termburg_hero_option( 'tb_hero_ticker_label', 'Инфо' ),
            'text' => termburg_hero_option( 'tb_hero_ticker_text', 'Термбург Зеленогорск готовится к открытию    ●    Следите за новостями и расписанием    ●    Телефон: +7 (909) 167-47-46' ),
        ),
        'slides' => $slides,
    ) );
}

function termburg_has_filled_hero_slides( $value ) {
    if ( ! is_array( $value ) || empty( $value ) ) {
        return false;
    }

    foreach ( $value as $row ) {
        if ( ! is_array( $row ) ) {
            continue;
        }

        $values = array(
            isset( $row['label'] ) ? $row['label'] : '',
            isset( $row['title'] ) ? $row['title'] : '',
            isset( $row['text'] ) ? $row['text'] : '',
            isset( $row['author'] ) ? $row['author'] : '',
            isset( $row['field_tb_hero_slide_label'] ) ? $row['field_tb_hero_slide_label'] : '',
            isset( $row['field_tb_hero_slide_title'] ) ? $row['field_tb_hero_slide_title'] : '',
            isset( $row['field_tb_hero_slide_text'] ) ? $row['field_tb_hero_slide_text'] : '',
            isset( $row['field_tb_hero_slide_author'] ) ? $row['field_tb_hero_slide_author'] : '',
        );

        foreach ( $values as $item ) {
            if ( trim( (string) $item ) !== '' ) {
                return true;
            }
        }
    }

    return false;
}

function termburg_default_hero_slides( $acf_keys = false ) {
    $slides = array(
        array(
            'id'     => 1,
            'label'  => 'Пожелание от Яромира',
            'title'  => 'Доброго дня и лёгкого пара!',
            'text'   => 'Пусть тепло Термбурга согреет вашу душу и подарит гармонию',
            'author' => 'Банник Яромир',
            'image'  => '',
        ),
        array(
            'id'     => 2,
            'label'  => 'Пожелание от Валькирии',
            'title'  => 'Крепкого здоровья!',
            'text'   => 'Заботьтесь о себе — вы этого достойны. Травы исцелят тело и душу',
            'author' => 'Банная Бабушка Валькирия',
            'image'  => '',
        ),
        array(
            'id'     => 3,
            'label'  => 'Пожелание от Переслава',
            'title'  => 'Сил и энергии!',
            'text'   => 'Пусть каждый день будет наполнен светом и радостью жизни',
            'author' => 'Домовой Переслав',
            'image'  => '',
        ),
        array(
            'id'     => 4,
            'label'  => 'Пожелание от Казимира',
            'title'  => 'Попутного ветра!',
            'text'   => 'Пусть ветер удачи всегда дует в ваши паруса',
            'author' => 'Дворовой Казимир',
            'image'  => '',
        ),
        array(
            'id'     => 5,
            'label'  => 'Пожелание от Ведагора',
            'title'  => 'Гармонии и спокойствия!',
            'text'   => 'Найдите свой баланс в наших парных и обретите внутренний покой',
            'author' => 'Кот Ведагор',
            'image'  => '',
        ),
        array(
            'id'     => 6,
            'label'  => 'Пожелание от Милована',
            'title'  => 'Любви и страсти!',
            'text'   => 'Пусть огонь любви горит в вашем сердце вечно',
            'author' => 'Кот Люб Милован',
            'image'  => '',
        ),
        array(
            'id'     => 7,
            'label'  => 'Пожелание от Лели',
            'title'  => 'Плодородия!',
            'text'   => 'Пусть все ваши начинания приносят плоды',
            'author' => 'Берегиня Леля',
            'image'  => '',
        ),
    );

    if ( ! $acf_keys ) {
        return $slides;
    }

    $rows = array();
    foreach ( $slides as $slide ) {
        $rows[] = array(
            'field_tb_hero_slide_label'  => $slide['label'],
            'field_tb_hero_slide_title'  => $slide['title'],
            'field_tb_hero_slide_text'   => $slide['text'],
            'field_tb_hero_slide_author' => $slide['author'],
            'field_tb_hero_slide_image'  => '',
        );
    }

    return $rows;
}

/* ── Advantages ── */
function termburg_advantages_option( $key, $fallback = '' ) {
    return termburg_header_option( $key, $fallback );
}

function termburg_api_advantages() {
    return rest_ensure_response( array(
        'title' => termburg_advantages_option( 'tb_advantages_title', 'Почему Термбург' ),
        'subtitle' => termburg_advantages_option( 'tb_advantages_subtitle', 'Всё для вашего здоровья и отдыха в одном месте' ),
        'cards' => array(
            array(
                'key' => 'steam',
                'title' => termburg_advantages_option( 'tb_advantages_steam_title', 'Более 10 видов парных' ),
                'description' => termburg_advantages_option( 'tb_advantages_steam_description', 'Русская, сибирская, травяная, хаммам, шаманская, деревенская, бани-бочки, песчаная, соляная и другие' ),
            ),
            array(
                'key' => 'schedule',
                'title' => termburg_advantages_option( 'tb_advantages_schedule_title', 'Гибкое расписание' ),
                'description' => termburg_advantages_option( 'tb_advantages_schedule_description', 'Бесплатные и платные коллективные парения, аквааэробика, йога и суставная гимнастика' ),
            ),
            array(
                'key' => 'services',
                'title' => termburg_advantages_option( 'tb_advantages_services_title', 'Парения и SPA' ),
                'description' => termburg_advantages_option( 'tb_advantages_services_description', 'Авторские парения от мастеров, SPA-процедуры, массажи и пилинги' ),
            ),
            array(
                'key' => 'health',
                'title' => termburg_advantages_option( 'tb_advantages_health_title', 'Забота о здоровье' ),
                'description' => termburg_advantages_option( 'tb_advantages_health_description', 'Загляните к нам в Глинвилл и получите полезные процедуры для всего тела с разнообразными глинами. Бесплатно для всех гостей нашего комплекса!' ),
            ),
            array(
                'key' => 'family',
                'title' => termburg_advantages_option( 'tb_advantages_family_title', 'Семейный отдых' ),
                'description' => termburg_advantages_option( 'tb_advantages_family_description', 'Детский бассейн, школа плавания, анимация и мягкие парения для всей семьи' ),
            ),
        ),
    ) );
}

/* ── Helper: resolve ACF image value to URL ──
 *  ACF image fields store attachment ID (numeric).
 *  Legacy data may contain a path string. Handle both. */
function termburg_resolve_image( $value ) {
    if ( empty( $value ) ) return '';
    if ( is_numeric( $value ) ) {
        $url = wp_get_attachment_url( intval( $value ) );
        return $url ? $url : '';
    }
    // Already a URL or path string — return as-is
    return $value;
}

/* ── Helper: read simple repeater via get_option ──
 *  $image_keys — array of sub-field names that are images (will be resolved) */
function termburg_read_repeater( $field, $sub_keys, $image_keys = array( 'image' ) ) {
    $count = intval( get_option( "options_{$field}" ) );
    $out   = array();
    for ( $i = 0; $i < $count; $i++ ) {
        $row = array( 'id' => $i + 1 );
        foreach ( $sub_keys as $k ) {
            $val = get_option( "options_{$field}_{$i}_{$k}" ) ?: '';
            if ( in_array( $k, $image_keys ) ) {
                $val = termburg_resolve_image( $val );
            }
            $row[ $k ] = $val;
        }
        $out[] = $row;
    }
    return $out;
}

function termburg_format_gallery_media_items( $items ) {
    $out = array();

    foreach ( $items as $item ) {
        $video = isset( $item['video'] ) ? trim( (string) $item['video'] ) : '';
        $image = isset( $item['image'] ) ? trim( (string) $item['image'] ) : '';
        $video_poster = isset( $item['video_poster'] ) ? trim( (string) $item['video_poster'] ) : '';

        if ( $video === '' && $image === '' ) {
            continue;
        }

        $item['mediaType'] = $video !== '' ? 'video' : 'image';
        $item['videoPoster'] = $video_poster;
        $item['poster'] = $video !== '' ? ( $video_poster !== '' ? $video_poster : $image ) : $image;
        $item['src'] = $video !== '' ? $video : $image;

        $out[] = $item;
    }

    return $out;
}

function termburg_lines_to_array( $text ) {
    if ( is_array( $text ) ) {
        return array_values( array_filter( array_map( 'trim', $text ) ) );
    }

    $text = (string) $text;
    if ( trim( $text ) === '' ) {
        return array();
    }

    return array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $text ) ) ) );
}

function termburg_read_school_programs( $field ) {
    $rows = termburg_read_repeater( $field, array( 'id', 'name', 'duration', 'price', 'badge', 'description', 'full_description', 'image', 'includes' ) );
    $programs = array();

    foreach ( $rows as $i => $row ) {
        $name = isset( $row['name'] ) ? trim( (string) $row['name'] ) : '';
        if ( $name === '' ) {
            continue;
        }

        $programs[] = array(
            'id'              => ! empty( $row['id'] ) ? sanitize_title( $row['id'] ) : sanitize_title( $name ),
            'name'            => $name,
            'duration'        => isset( $row['duration'] ) ? (string) $row['duration'] : '',
            'price'           => isset( $row['price'] ) ? intval( $row['price'] ) : 0,
            'badge'           => isset( $row['badge'] ) ? (string) $row['badge'] : '',
            'description'     => isset( $row['description'] ) ? (string) $row['description'] : '',
            'fullDescription' => isset( $row['full_description'] ) ? (string) $row['full_description'] : '',
            'image'           => isset( $row['image'] ) ? $row['image'] : '',
            'includes'        => termburg_lines_to_array( isset( $row['includes'] ) ? $row['includes'] : '' ),
        );
    }

    return $programs;
}

function termburg_school_content( $prefix, $fallback_title, $fallback_subtitle ) {
    return array(
        'heroTitle'    => termburg_header_option( "tb_{$prefix}_school_hero_title", $fallback_title ),
        'heroSubtitle' => termburg_header_option( "tb_{$prefix}_school_hero_subtitle", $fallback_subtitle ),
        'introTitle'   => termburg_header_option( "tb_{$prefix}_school_intro_title", '' ),
        'introText'    => termburg_header_option( "tb_{$prefix}_school_intro_text", '' ),
        'introImage'   => termburg_resolve_image( termburg_header_option( "tb_{$prefix}_school_intro_image", '' ) ),
        'advantages'   => termburg_lines_to_array( termburg_header_option( "tb_{$prefix}_school_advantages", '' ) ),
        'programs'     => termburg_read_school_programs( "tb_{$prefix}_school_programs" ),
    );
}

function termburg_api_schools_content() {
    $steam = termburg_school_content( 'steam', 'Школа парения', 'Научитесь искусству парения у профессиональных банщиков' );
    $steam['ctaTitle'] = termburg_header_option( 'tb_steam_school_cta_title', 'Запишитесь на курс' );
    $steam['ctaText'] = termburg_header_option( 'tb_steam_school_cta_text', 'Откройте для себя настоящее искусство парения вместе с мастерами Термбурга.' );
    $steam['ctaButton'] = termburg_header_option( 'tb_steam_school_cta_button', 'Записаться' );

    return rest_ensure_response( array(
        'swimming' => termburg_school_content( 'swimming', 'Школа плавания', 'Обучение плаванию для детей и взрослых в тёплом термальном бассейне' ),
        'steam'    => $steam,
    ) );
}

function termburg_contacts_site_text( $text ) {
    return str_replace(
        array(
            'Выйдите на станции метро Печатники (Выход 5)',
            'Поднимайтесь на улицу, идите прямо к автобусной остановке и ожидайте автобус номер 292',
            'Проедьте до остановки «Гурьянова д.55» (примерное время в автобусе 15 минут)',
            'Выходите на остановке, поверните направо и идите к ТЦ «Серф Плаза»',
            'Заходите в главный вход, дверь справа — вам туда!',
            'Введите в навигатор адрес: Гурьянова д.30',
        ),
        array(
            'Постройте маршрут до Термбурга в Зеленогорске в удобном навигаторе',
            'Уточните актуальный маршрут общественного транспорта перед визитом',
            'Следите за обновлением адреса и схемы проезда перед открытием',
            'Ориентируйтесь на актуальную схему проезда на сайте и в навигаторе',
            'Следуйте указателям комплекса после прибытия',
            'Введите в навигатор адрес: Красноярский край, г. Зеленогорск, ул. Парковая, 23',
        ),
        (string) $text
    );
}

function termburg_api_contacts_content() {
    $routes = array();
    $route_count = intval( get_option( 'options_tb_contacts_routes' ) );

    for ( $i = 0; $i < $route_count; $i++ ) {
        $pre = "options_tb_contacts_routes_{$i}";
        $title = get_option( "{$pre}_title" ) ?: '';
        if ( trim( (string) $title ) === '' ) {
            continue;
        }

        $steps = array();
        $step_count = intval( get_option( "{$pre}_steps" ) );
        for ( $j = 0; $j < $step_count; $j++ ) {
            $sp = "{$pre}_steps_{$j}";
            $text = get_option( "{$sp}_text" ) ?: '';
            if ( trim( (string) $text ) === '' ) {
                continue;
            }

            $steps[] = array(
                'number' => $j + 1,
                'text'   => termburg_contacts_site_text( $text ),
                'image'  => termburg_resolve_image( get_option( "{$sp}_image" ) ?: '' ),
            );
        }

        $routes[] = array(
            'id'    => get_option( "{$pre}_id" ) ?: sanitize_title( $title ),
            'title' => $title,
            'icon'  => get_option( "{$pre}_icon" ) ?: 'metro',
            'steps' => $steps,
        );
    }

    $partners = array();
    $partner_rows = termburg_read_repeater( 'tb_contacts_partner_directions', array( 'icon', 'title', 'description' ), array() );
    foreach ( $partner_rows as $row ) {
        $title = isset( $row['title'] ) ? trim( (string) $row['title'] ) : '';
        if ( $title === '' ) {
            continue;
        }

        $partners[] = array(
            'icon'        => isset( $row['icon'] ) ? (string) $row['icon'] : 'building',
            'title'       => $title,
            'description' => isset( $row['description'] ) ? (string) $row['description'] : '',
        );
    }

    return rest_ensure_response( array(
        'heroTitle'        => termburg_header_option( 'tb_contacts_hero_title', 'Контакты' ),
        'mapEmbedUrl'      => termburg_map_embed_src( termburg_header_option( 'tb_contacts_map_embed_url', termburg_default_map_embed_url() ) ),
        'contactInfo'      => array(
            'phone'        => termburg_header_option( 'tb_contacts_phone', get_option( 'options_tb_phone' ) ?: '+7 (909) 167-47-46' ),
            'email'        => termburg_header_option( 'tb_contacts_email', get_option( 'options_tb_email' ) ?: 'info@termburg45.ru' ),
            'address'      => termburg_header_option( 'tb_contacts_address', get_option( 'options_tb_address' ) ?: 'Красноярский край, г. Зеленогорск, ул. Парковая, 23' ),
            'metro'        => termburg_header_option( 'tb_contacts_metro', get_option( 'options_tb_metro' ) ?: '' ),
            'workingHours' => termburg_header_option( 'tb_contacts_hours', get_option( 'options_tb_hours' ) ?: 'Скоро открытие' ),
        ),
        'socialTitle'      => termburg_header_option( 'tb_contacts_social_title', 'Мы в социальных сетях' ),
        'socialLinks'      => array_values( array_filter( array(
            array(
                'label' => termburg_header_option( 'tb_contacts_vk_label', 'VK' ),
                'url'   => termburg_header_option( 'tb_contacts_vk_url', termburg_vk_url() ),
                'type'  => 'vk',
            ),
            array(
                'label' => termburg_header_option( 'tb_contacts_max_label', 'Max' ),
                'url'   => termburg_header_option( 'tb_contacts_max_url', termburg_max_messenger_url() ),
                'type'  => 'max',
            ),
        ), function ( $link ) {
            return trim( (string) $link['label'] ) !== '' && trim( (string) $link['url'] ) !== '';
        } ) ),
        'partnersTitle'    => termburg_header_option( 'tb_contacts_partners_title', 'Сотрудничество' ),
        'partnersSubtitle' => termburg_header_option( 'tb_contacts_partners_subtitle', 'Открыты для партнёрства и совместных проектов' ),
        'howToGet'         => $routes,
        'partnerDirections'=> $partners,
    ) );
}

function termburg_api_about_content() {
    return rest_ensure_response( array(
        'visitRules' => termburg_read_repeater( 'tb_about_visit_rules', array( 'title', 'description' ), array() ),
        'galleryPhotos' => termburg_format_gallery_media_items( termburg_read_repeater( 'tb_about_gallery', array( 'image', 'video', 'video_poster', 'alt', 'caption' ), array( 'image', 'video', 'video_poster' ) ) ),
    ) );
}

/* ── Certificates ── */
function termburg_api_certificates() {
    $cats = termburg_read_repeater( 'tb_certificate_categories', array( 'name' ), array() );
    if ( empty( $cats ) ) {
        $defaults = termburg_certificate_category_source();
        $cats = array();
        foreach ( $defaults as $idx => $item ) {
            $cats[] = array( 'id' => $idx + 1, 'name' => $item[0], 'image' => $item[1] );
        }
    } else {
        foreach ( $cats as &$cat ) {
            $cat['image'] = termburg_certificate_image_by_name( isset( $cat['name'] ) ? (string) $cat['name'] : '' );
        }
        unset( $cat );
    }
    return rest_ensure_response( $cats );
}

/* ── Services List ── */
function termburg_format_service_items( $field ) {
    $keys = array( 'slug', 'name', 'description', 'full_description', 'price', 'price_note', 'duration', 'image', 'includes' );
    $rows = termburg_read_repeater( $field, $keys );
    $items = array();

    foreach ( $rows as $i => $row ) {
        $name = isset( $row['name'] ) ? trim( (string) $row['name'] ) : '';
        if ( $name === '' ) {
            continue;
        }

        $includes_raw = isset( $row['includes'] ) ? (string) $row['includes'] : '';
        $includes = $includes_raw !== ''
            ? array_values( array_filter( array_map( 'trim', explode( "\n", $includes_raw ) ) ) )
            : array();

        $items[] = array(
            'id'              => $i + 1,
            'slug'            => ! empty( $row['slug'] ) ? sanitize_title( $row['slug'] ) : sanitize_title( $name ),
            'name'            => $name,
            'description'     => isset( $row['description'] ) ? (string) $row['description'] : '',
            'fullDescription' => isset( $row['full_description'] ) ? (string) $row['full_description'] : '',
            'price'           => isset( $row['price'] ) ? intval( $row['price'] ) : 0,
            'priceNote'       => isset( $row['price_note'] ) ? (string) $row['price_note'] : '',
            'duration'        => isset( $row['duration'] ) ? (string) $row['duration'] : '',
            'includes'        => $includes,
            'image'           => isset( $row['image'] ) ? $row['image'] : '',
        );
    }

    return $items;
}

function termburg_api_services_list() {
    return rest_ensure_response( array(
        'steam'   => array( 'name' => 'Парение', 'items' => termburg_format_service_items( 'tb_steam_services' ) ),
        'spa'     => array( 'name' => 'SPA', 'items' => termburg_format_service_items( 'tb_spa_services' ) ),
        'massage' => array( 'name' => 'Массаж', 'items' => termburg_format_service_items( 'tb_massage_services' ) ),
    ) );
}

/* ── Zones Data ── */
function termburg_api_zones_data() {
    $count = intval( get_option( 'options_tb_zones' ) );
    $out   = array();
    for ( $i = 0; $i < $count; $i++ ) {
        $pre = "options_tb_zones_{$i}";
        $item_count = intval( get_option( "{$pre}_items" ) );
        $items = array();
        for ( $j = 0; $j < $item_count; $j++ ) {
            $ip = "{$pre}_items_{$j}";
            $feat_raw = get_option( "{$ip}_features" ) ?: '';
            $features = $feat_raw ? array_filter( array_map( 'trim', explode( "\n", $feat_raw ) ) ) : array();
            $items[] = array(
                'id'          => $j + 1,
                'name'        => get_option( "{$ip}_name" ) ?: '',
                'temp'        => get_option( "{$ip}_temp" ) ?: '',
                'description' => get_option( "{$ip}_description" ) ?: '',
                'image'       => termburg_resolve_image( get_option( "{$ip}_image" ) ?: '' ),
                'features'    => array_values( $features ),
            );
        }
        $out[] = array(
            'id'          => $i + 1,
            'name'        => get_option( "{$pre}_name" ) ?: '',
            'subtitle'    => get_option( "{$pre}_subtitle" ) ?: '',
            'description' => get_option( "{$pre}_description" ) ?: '',
            'image'       => termburg_resolve_image( get_option( "{$pre}_image" ) ?: '' ),
            'items'       => $items,
        );
    }
    return rest_ensure_response( array(
        'title'             => termburg_header_option( 'tb_zones_section_title', 'Наши зоны' ),
        'subtitle'          => termburg_header_option( 'tb_zones_section_subtitle', 'Парные, бассейны, купели и джакузи для вашего отдыха' ),
        'buyButtonText'     => termburg_header_option( 'tb_zones_buy_button_text', 'Купить билет' ),
        'whatToBringText'   => termburg_header_option( 'tb_zones_what_to_bring_text', 'Не забудьте взять с собой →' ),
        'zones'             => $out,
    ) );
}

/* ── Gallery ── */
function termburg_api_gallery() {
    $imgs = termburg_format_gallery_media_items( termburg_read_repeater( 'tb_gallery', array( 'image', 'video', 'video_poster', 'caption', 'category' ), array( 'image', 'video', 'video_poster' ) ) );
    return rest_ensure_response( $imgs );
}

/* ── Termliny ── */
function termburg_api_termliny() {
    $keys = array( 'name', 'title', 'element', 'name_meaning', 'signs', 'mission', 'baths', 'history', 'character', 'habits', 'expressions', 'omens', 'image', 'image_path' );
    $rows = termburg_read_repeater( 'tb_termliny', $keys );
    foreach ( $rows as &$row ) {
        $expr_raw = $row['expressions'] ?: '';
        $row['expressions'] = $expr_raw ? array_values( array_filter( array_map( 'trim', explode( "\n", $expr_raw ) ) ) ) : array();
    }
    return rest_ensure_response( $rows );
}

function termburg_api_termliny_content() {
    return rest_ensure_response( array(
        'widgetTitle'  => termburg_header_option( 'tb_termliny_widget_title', 'Познакомьтесь с Термлинами' ),
        'widgetText'   => termburg_header_option( 'tb_termliny_widget_text', 'У каждой бани Термбурга есть свой дух-хранитель — узнайте их истории.' ),
        'widgetButton' => termburg_header_option( 'tb_termliny_widget_button', 'Узнать больше' ),
        'widgetImage'  => termburg_resolve_image( termburg_header_option( 'tb_termliny_widget_image', '' ) ),
    ) );
}

/* ── Rules ── */
function termburg_api_rules() {
    $count = intval( get_option( 'options_tb_rules_categories' ) );
    $out   = array();
    for ( $i = 0; $i < $count; $i++ ) {
        $pre = "options_tb_rules_categories_{$i}";
        $title = get_option( "{$pre}_title" ) ?: '';
        $rule_count = intval( get_option( "{$pre}_rules" ) );
        $rules = array();
        for ( $j = 0; $j < $rule_count; $j++ ) {
            $text = get_option( "{$pre}_rules_{$j}_text" ) ?: '';
            if ( $text ) $rules[] = $text;
        }
        $out[] = array(
            'id'    => $i + 1,
            'title' => $title,
            'rules' => $rules,
        );
    }
    return rest_ensure_response( $out );
}

/* ── Promotions Data ── */
function termburg_api_promotions_data() {
    $keys = array( 'title', 'description', 'conditions', 'discount', 'badge', 'image', 'banner_url' );
    $rows = termburg_read_repeater( 'tb_promotions', $keys );
    $out = array();
    foreach ( $rows as &$row ) {
        $title = isset( $row['title'] ) ? trim( (string) $row['title'] ) : '';
        $description = isset( $row['description'] ) ? trim( (string) $row['description'] ) : '';
        if ( $title === '' && $description === '' ) {
            continue;
        }

        $row['discount'] = $row['discount'] ? intval( $row['discount'] ) : null;
        $banner = ! empty( $row['image'] ) ? $row['image'] : ( ! empty( $row['banner_url'] ) ? $row['banner_url'] : false );
        $row['banner'] = $banner;
        $row['validUntil'] = null;
        $row['startDate'] = null;
        $out[] = $row;
    }
    return rest_ensure_response( $out );
}

/* ── Extend /settings with Hero fields ── */
add_filter( 'rest_pre_dispatch', 'termburg_extend_settings_hero', 10, 3 );
function termburg_extend_settings_hero( $result, $server, $request ) {
    if ( $request->get_route() !== '/termburg/v1/settings' ) return $result;

    add_filter( 'rest_post_dispatch', function ( $response ) {
        if ( ! ( $response instanceof WP_REST_Response ) ) return $response;
        $data = $response->get_data();
        if ( is_array( $data ) && isset( $data['phone'] ) ) {
            $data['hero'] = array(
                'title'      => termburg_hero_option( 'tb_hero_title_line_1', 'Тепло пожаловать' ),
                'subtitle'   => termburg_hero_option( 'tb_hero_description', 'Пространство энергии, гармонии и заботы о вашем здоровье' ),
                'buttonText' => termburg_hero_option( 'tb_hero_primary_button_text', 'Хочу пойти' ),
            );
            $response->set_data( $data );
        }
        return $response;
    } );

    return $result;
}

/* ── Pricing special weekend dates ── */
add_action( 'acf/init', 'termburg_register_pricing_special_dates_group' );
function termburg_register_pricing_special_dates_group() {
    if ( ! function_exists( 'acf_add_local_field_group' ) ) {
        return;
    }

    acf_add_local_field_group( array(
        'key'    => 'group_tb_pricing_special_dates',
        'title'  => 'Праздничные даты для тарифа выходных',
        'fields' => array(
            array(
                'key' => 'field_tb_special_weekend_dates',
                'label' => 'Специальные даты',
                'name' => 'tb_special_weekend_dates',
                'type' => 'repeater',
                'layout' => 'table',
                'button_label' => 'Добавить дату',
                'instructions' => 'В эти даты на сайте для расчета должен использоваться тариф выходных.',
                'sub_fields' => array(
                    array(
                        'key' => 'field_tb_special_weekend_date',
                        'label' => 'Дата',
                        'name' => 'date',
                        'type' => 'date_picker',
                        'display_format' => 'd.m.Y',
                        'return_format' => 'Y-m-d',
                        'first_day' => 1,
                    ),
                    array(
                        'key' => 'field_tb_special_weekend_label',
                        'label' => 'Подпись',
                        'name' => 'label',
                        'type' => 'text',
                    ),
                ),
            ),
        ),
        'location' => array(
            array(
                array(
                    'param' => 'options_page',
                    'operator' => '==',
                    'value' => 'termburg-pricing',
                ),
            ),
        ),
    ) );
}

add_filter( 'rest_pre_dispatch', 'termburg_extend_pricing_special_dates', 10, 3 );
function termburg_extend_pricing_special_dates( $result, $server, $request ) {
    if ( $request->get_route() !== '/termburg/v1/pricing' ) {
        return $result;
    }

    add_filter( 'rest_post_dispatch', function ( $response ) {
        if ( ! ( $response instanceof WP_REST_Response ) ) {
            return $response;
        }

        $data = $response->get_data();
        if ( ! is_array( $data ) || ! isset( $data['weekday'] ) ) {
            return $response;
        }

        $rows = get_field( 'tb_special_weekend_dates', 'option' );
        $dates = array();
        $details = array();

        if ( is_array( $rows ) ) {
            foreach ( $rows as $row ) {
                $date = isset( $row['date'] ) ? trim( (string) $row['date'] ) : '';
                $label = isset( $row['label'] ) ? trim( (string) $row['label'] ) : '';

                if ( $date === '' ) {
                    continue;
                }

                $dates[] = $date;
                $details[] = array(
                    'date'  => $date,
                    'label' => $label,
                );
            }
        }

        $data['specialWeekendDates'] = array_values( array_unique( $dates ) );
        $data['specialWeekendDateDetails'] = $details;
        $response->set_data( $data );

        return $response;
    } );

    return $result;
}

/* ── Pricing editable content, subscriptions, gift boxes and merch ── */
add_action( 'acf/init', 'termburg_register_pricing_content_group' );
function termburg_register_pricing_content_group() {
    if ( ! function_exists( 'acf_add_local_field_group' ) ) {
        return;
    }

    acf_add_local_field_group( array(
        'key'    => 'group_tb_pricing_content',
        'title'  => 'Контент прайс-листа, абонементы, боксы и мерч',
        'fields' => array(
            array( 'key' => 'field_tb_pricing_content_tab_main', 'label' => 'Основные подписи', 'type' => 'tab' ),
            array( 'key' => 'field_tb_pricing_section_title', 'label' => 'Заголовок блока стоимости', 'name' => 'tb_pricing_section_title', 'type' => 'text', 'default_value' => 'Стоимость и абонементы' ),
            array( 'key' => 'field_tb_pricing_section_subtitle', 'label' => 'Подзаголовок блока стоимости', 'name' => 'tb_pricing_section_subtitle', 'type' => 'textarea', 'default_value' => 'Гибкая система тарифов — от 1 часа до безлимита на день' ),
            array( 'key' => 'field_tb_pricing_page_tariffs_title', 'label' => 'Заголовок тарифов на странице прайса', 'name' => 'tb_pricing_page_tariffs_title', 'type' => 'text', 'default_value' => 'Стоимость посещения' ),
            array( 'key' => 'field_tb_pricing_page_tariffs_subtitle', 'label' => 'Подзаголовок тарифов на странице прайса', 'name' => 'tb_pricing_page_tariffs_subtitle', 'type' => 'textarea', 'default_value' => 'Выберите удобный тариф — от 1 часа до безлимита на весь день' ),
            array( 'key' => 'field_tb_pricing_weekday_label', 'label' => 'Название колонки будней', 'name' => 'tb_pricing_weekday_label', 'type' => 'text', 'default_value' => 'Будни' ),
            array( 'key' => 'field_tb_pricing_weekend_label', 'label' => 'Название колонки выходных', 'name' => 'tb_pricing_weekend_label', 'type' => 'text', 'default_value' => 'Выходные / Праздники' ),
            array( 'key' => 'field_tb_pricing_special_today_label', 'label' => 'Название колонки, если сегодня особенный день', 'name' => 'tb_pricing_special_today_label', 'type' => 'text', 'default_value' => 'Сегодня действует тариф выходного дня' ),
            array( 'key' => 'field_tb_pricing_special_today_note', 'label' => 'Примечание, если сегодня особенный день', 'name' => 'tb_pricing_special_today_note', 'type' => 'textarea', 'default_value' => 'Сегодня для дневных тарифов действует цена выходного или праздничного дня.' ),
            array( 'key' => 'field_tb_pricing_friday_note', 'label' => 'Примечание про пятницу', 'name' => 'tb_pricing_friday_note', 'type' => 'textarea', 'default_value' => 'Пятница: до 18:00 — тариф будней, после 18:00 — тариф выходных' ),
            array( 'key' => 'field_tb_pricing_child_title', 'label' => 'Заголовок детского тарифа', 'name' => 'tb_pricing_child_title', 'type' => 'text', 'default_value' => 'Детский тариф' ),
            array( 'key' => 'field_tb_pricing_child_note', 'label' => 'Текст детского тарифа', 'name' => 'tb_pricing_child_note', 'type' => 'textarea', 'instructions' => 'Можно использовать {price}, вместо него подставится цена "Дети до 6 лет".', 'default_value' => 'Дети до 6 лет включительно — {price} ₽ безлимит' ),
            array( 'key' => 'field_tb_pricing_pensioner_title', 'label' => 'Заголовок льгот', 'name' => 'tb_pricing_pensioner_title', 'type' => 'text', 'default_value' => 'Льготы для пенсионеров' ),
            array( 'key' => 'field_tb_pricing_pensioner_note', 'label' => 'Примечание для льгот', 'name' => 'tb_pricing_pensioner_note', 'type' => 'textarea', 'default_value' => 'Пн–Чт, до 18:00 (билет до 16:00)' ),

            array( 'key' => 'field_tb_pricing_content_tab_modals', 'label' => 'Модалки', 'type' => 'tab' ),
            array( 'key' => 'field_tb_pricing_booking_modal_title', 'label' => 'Бронирование: заголовок', 'name' => 'tb_pricing_booking_modal_title', 'type' => 'text', 'default_value' => 'Получу порцию счастья' ),
            array( 'key' => 'field_tb_pricing_booking_type_label', 'label' => 'Бронирование: вопрос выбора', 'name' => 'tb_pricing_booking_type_label', 'type' => 'text', 'default_value' => 'Что хотите приобрести?' ),
            array( 'key' => 'field_tb_pricing_booking_visit_label', 'label' => 'Бронирование: посещение', 'name' => 'tb_pricing_booking_visit_label', 'type' => 'text', 'default_value' => 'Посещение' ),
            array( 'key' => 'field_tb_pricing_booking_steaming_label', 'label' => 'Бронирование: парение', 'name' => 'tb_pricing_booking_steaming_label', 'type' => 'text', 'default_value' => 'Парение' ),
            array( 'key' => 'field_tb_pricing_booking_massage_label', 'label' => 'Бронирование: массаж', 'name' => 'tb_pricing_booking_massage_label', 'type' => 'text', 'default_value' => 'Массаж' ),
            array( 'key' => 'field_tb_pricing_booking_spa_label', 'label' => 'Бронирование: спа', 'name' => 'tb_pricing_booking_spa_label', 'type' => 'text', 'default_value' => 'Спа' ),
            array( 'key' => 'field_tb_pricing_booking_certificate_label', 'label' => 'Бронирование: сертификат', 'name' => 'tb_pricing_booking_certificate_label', 'type' => 'text', 'default_value' => 'Сертификат' ),
            array( 'key' => 'field_tb_pricing_booking_subscription_label', 'label' => 'Бронирование: абонемент', 'name' => 'tb_pricing_booking_subscription_label', 'type' => 'text', 'default_value' => 'Абонемент' ),
            array( 'key' => 'field_tb_pricing_booking_date_label', 'label' => 'Бронирование: дата', 'name' => 'tb_pricing_booking_date_label', 'type' => 'text', 'default_value' => 'Дата посещения' ),
            array( 'key' => 'field_tb_pricing_booking_tariff_label', 'label' => 'Бронирование: тариф', 'name' => 'tb_pricing_booking_tariff_label', 'type' => 'text', 'default_value' => 'Тариф' ),
            array( 'key' => 'field_tb_pricing_booking_guests_label', 'label' => 'Бронирование: гости', 'name' => 'tb_pricing_booking_guests_label', 'type' => 'text', 'default_value' => 'Гости' ),
            array( 'key' => 'field_tb_pricing_booking_adults_label', 'label' => 'Бронирование: взрослые', 'name' => 'tb_pricing_booking_adults_label', 'type' => 'text', 'default_value' => 'Взрослые' ),
            array( 'key' => 'field_tb_pricing_booking_children_label', 'label' => 'Бронирование: дети', 'name' => 'tb_pricing_booking_children_label', 'type' => 'text', 'default_value' => 'Дети до 6 лет' ),
            array( 'key' => 'field_tb_pricing_booking_name_label', 'label' => 'Бронирование: имя', 'name' => 'tb_pricing_booking_name_label', 'type' => 'text', 'default_value' => 'Имя' ),
            array( 'key' => 'field_tb_pricing_booking_name_placeholder', 'label' => 'Бронирование: placeholder имени', 'name' => 'tb_pricing_booking_name_placeholder', 'type' => 'text', 'default_value' => 'Ваше имя' ),
            array( 'key' => 'field_tb_pricing_booking_phone_label', 'label' => 'Бронирование: телефон', 'name' => 'tb_pricing_booking_phone_label', 'type' => 'text', 'default_value' => 'Телефон' ),
            array( 'key' => 'field_tb_pricing_booking_email_label', 'label' => 'Бронирование: email', 'name' => 'tb_pricing_booking_email_label', 'type' => 'text', 'default_value' => 'Email (для чека)' ),
            array( 'key' => 'field_tb_pricing_booking_email_placeholder', 'label' => 'Бронирование: placeholder email', 'name' => 'tb_pricing_booking_email_placeholder', 'type' => 'text', 'default_value' => 'your@email.ru' ),
            array( 'key' => 'field_tb_pricing_booking_submit_label', 'label' => 'Бронирование: кнопка оплаты', 'name' => 'tb_pricing_booking_submit_label', 'type' => 'text', 'default_value' => 'Оплатить мою порцию счастья' ),
            array( 'key' => 'field_tb_pricing_booking_what_to_bring_label', 'label' => 'Бронирование: ссылка вещей', 'name' => 'tb_pricing_booking_what_to_bring_label', 'type' => 'text', 'default_value' => 'Не забудьте взять с собой →' ),
            array( 'key' => 'field_tb_pricing_purchase_modal_title', 'label' => 'Покупка: заголовок', 'name' => 'tb_pricing_purchase_modal_title', 'type' => 'text', 'default_value' => 'Оформить заказ' ),
            array( 'key' => 'field_tb_pricing_purchase_date_label', 'label' => 'Покупка: дата', 'name' => 'tb_pricing_purchase_date_label', 'type' => 'text', 'default_value' => 'Дата посещения' ),
            array( 'key' => 'field_tb_pricing_purchase_time_label', 'label' => 'Покупка: время', 'name' => 'tb_pricing_purchase_time_label', 'type' => 'text', 'default_value' => 'Время' ),
            array( 'key' => 'field_tb_pricing_purchase_adults_label', 'label' => 'Покупка: взрослые', 'name' => 'tb_pricing_purchase_adults_label', 'type' => 'text', 'default_value' => 'Взрослые' ),
            array( 'key' => 'field_tb_pricing_purchase_children_label', 'label' => 'Покупка: дети', 'name' => 'tb_pricing_purchase_children_label', 'type' => 'text', 'default_value' => 'Дети 6–12 лет' ),
            array( 'key' => 'field_tb_pricing_purchase_child_note', 'label' => 'Покупка: примечание о детях', 'name' => 'tb_pricing_purchase_child_note', 'type' => 'textarea', 'instructions' => 'Можно использовать {price}, вместо него подставится цена "Дети до 6 лет".', 'default_value' => 'Дети до 6 лет включительно — {price} ₽ безлимит' ),
            array( 'key' => 'field_tb_pricing_purchase_name_label', 'label' => 'Покупка: имя', 'name' => 'tb_pricing_purchase_name_label', 'type' => 'text', 'default_value' => 'Ваше имя' ),
            array( 'key' => 'field_tb_pricing_purchase_name_placeholder', 'label' => 'Покупка: placeholder имени', 'name' => 'tb_pricing_purchase_name_placeholder', 'type' => 'text', 'default_value' => 'Ваше имя' ),
            array( 'key' => 'field_tb_pricing_purchase_phone_label', 'label' => 'Покупка: телефон', 'name' => 'tb_pricing_purchase_phone_label', 'type' => 'text', 'default_value' => 'Телефон' ),
            array( 'key' => 'field_tb_pricing_purchase_email_label', 'label' => 'Покупка: email', 'name' => 'tb_pricing_purchase_email_label', 'type' => 'text', 'default_value' => 'Email' ),
            array( 'key' => 'field_tb_pricing_purchase_email_placeholder', 'label' => 'Покупка: placeholder email', 'name' => 'tb_pricing_purchase_email_placeholder', 'type' => 'text', 'default_value' => 'your@email.com' ),
            array( 'key' => 'field_tb_pricing_purchase_auth_notice', 'label' => 'Покупка: текст личного кабинета', 'name' => 'tb_pricing_purchase_auth_notice', 'type' => 'textarea', 'default_value' => 'После оплаты вы сможете создать личный кабинет для отслеживания заказов.' ),
            array( 'key' => 'field_tb_pricing_purchase_submit_prefix', 'label' => 'Покупка: префикс кнопки оплаты', 'name' => 'tb_pricing_purchase_submit_prefix', 'type' => 'text', 'default_value' => 'Оплатить —' ),
            array( 'key' => 'field_tb_pricing_purchase_processing_label', 'label' => 'Покупка: текст обработки', 'name' => 'tb_pricing_purchase_processing_label', 'type' => 'text', 'default_value' => 'Оформляем...' ),

            array( 'key' => 'field_tb_pricing_content_tab_included', 'label' => 'Включено', 'type' => 'tab' ),
            array( 'key' => 'field_tb_pricing_included_title', 'label' => 'Заголовок блока "Включено"', 'name' => 'tb_pricing_included_title', 'type' => 'text', 'default_value' => 'Включено в стоимость посещения' ),
            array( 'key' => 'field_tb_pricing_included_items', 'label' => 'Пункты блока "Включено"', 'name' => 'tb_pricing_included_items', 'type' => 'repeater', 'layout' => 'table',
                'sub_fields' => array(
                    array( 'key' => 'field_tb_pricing_included_item_text', 'label' => 'Текст', 'name' => 'text', 'type' => 'text' ),
                ) ),

            array( 'key' => 'field_tb_pricing_content_tab_subscriptions', 'label' => 'Абонементы', 'type' => 'tab' ),
            array( 'key' => 'field_tb_pricing_subscriptions_title', 'label' => 'Заголовок абонементов', 'name' => 'tb_pricing_subscriptions_title', 'type' => 'text', 'default_value' => 'Абонементы' ),
            array( 'key' => 'field_tb_pricing_subscriptions_subtitle', 'label' => 'Подзаголовок абонементов', 'name' => 'tb_pricing_subscriptions_subtitle', 'type' => 'textarea', 'default_value' => 'Выгодные предложения для постоянных гостей' ),
            array( 'key' => 'field_tb_pricing_subscriptions', 'label' => 'Абонементы', 'name' => 'tb_pricing_subscriptions', 'type' => 'repeater', 'layout' => 'block',
                'sub_fields' => array(
                    array( 'key' => 'field_tb_pricing_sub_name', 'label' => 'Название', 'name' => 'name', 'type' => 'text' ),
                    array( 'key' => 'field_tb_pricing_sub_period', 'label' => 'Период', 'name' => 'period', 'type' => 'text' ),
                    array( 'key' => 'field_tb_pricing_sub_price', 'label' => 'Цена', 'name' => 'price', 'type' => 'number' ),
                    array( 'key' => 'field_tb_pricing_sub_discount', 'label' => 'Скидка, %', 'name' => 'discount', 'type' => 'number' ),
                    array( 'key' => 'field_tb_pricing_sub_description', 'label' => 'Описание', 'name' => 'description', 'type' => 'textarea' ),
                    array( 'key' => 'field_tb_pricing_sub_badge', 'label' => 'Бейдж', 'name' => 'badge', 'type' => 'text' ),
                    array( 'key' => 'field_tb_pricing_sub_badge_variant', 'label' => 'Тип бейджа', 'name' => 'badge_variant', 'type' => 'select',
                        'choices' => array( 'default' => 'Обычный', 'gold' => 'Золотой', 'success' => 'Зеленый' ), 'default_value' => 'default' ),
                ) ),

            array( 'key' => 'field_tb_pricing_content_tab_gift_boxes', 'label' => 'Подарочные боксы', 'type' => 'tab' ),
            array( 'key' => 'field_tb_pricing_gift_boxes_title', 'label' => 'Заголовок подарочных боксов', 'name' => 'tb_pricing_gift_boxes_title', 'type' => 'text', 'default_value' => 'Подарочные боксы' ),
            array( 'key' => 'field_tb_pricing_gift_boxes_subtitle', 'label' => 'Подзаголовок подарочных боксов', 'name' => 'tb_pricing_gift_boxes_subtitle', 'type' => 'textarea', 'default_value' => 'Готовый подарок в премиальной упаковке' ),
            array( 'key' => 'field_tb_pricing_gift_boxes', 'label' => 'Подарочные боксы', 'name' => 'tb_pricing_gift_boxes', 'type' => 'repeater', 'layout' => 'block',
                'sub_fields' => array(
                    array( 'key' => 'field_tb_pricing_box_name', 'label' => 'Название', 'name' => 'name', 'type' => 'text' ),
                    array( 'key' => 'field_tb_pricing_box_subtitle', 'label' => 'Подзаголовок', 'name' => 'subtitle', 'type' => 'text' ),
                    array( 'key' => 'field_tb_pricing_box_contents', 'label' => 'Состав коротко', 'name' => 'contents', 'type' => 'text' ),
                    array( 'key' => 'field_tb_pricing_box_price', 'label' => 'Цена', 'name' => 'price', 'type' => 'number' ),
                    array( 'key' => 'field_tb_pricing_box_image', 'label' => 'Фото', 'name' => 'image', 'type' => 'image', 'return_format' => 'url' ),
                    array( 'key' => 'field_tb_pricing_box_badge', 'label' => 'Бейдж', 'name' => 'badge', 'type' => 'text' ),
                    array( 'key' => 'field_tb_pricing_box_items', 'label' => 'Что внутри', 'name' => 'items', 'type' => 'repeater', 'layout' => 'table',
                        'sub_fields' => array(
                            array( 'key' => 'field_tb_pricing_box_item_name', 'label' => 'Название', 'name' => 'name', 'type' => 'text' ),
                            array( 'key' => 'field_tb_pricing_box_item_description', 'label' => 'Описание', 'name' => 'description', 'type' => 'text' ),
                        ) ),
                ) ),

            array( 'key' => 'field_tb_pricing_content_tab_merch', 'label' => 'Мерч', 'type' => 'tab' ),
            array( 'key' => 'field_tb_pricing_merch_title', 'label' => 'Заголовок мерча', 'name' => 'tb_pricing_merch_title', 'type' => 'text', 'default_value' => 'Мерч Термбурга' ),
            array( 'key' => 'field_tb_pricing_merch_subtitle', 'label' => 'Подзаголовок мерча', 'name' => 'tb_pricing_merch_subtitle', 'type' => 'textarea', 'default_value' => 'Заберите частичку Термбурга с собой' ),
            array( 'key' => 'field_tb_pricing_merch_items', 'label' => 'Мерч', 'name' => 'tb_pricing_merch_items', 'type' => 'repeater', 'layout' => 'table',
                'sub_fields' => array(
                    array( 'key' => 'field_tb_pricing_merch_name', 'label' => 'Название', 'name' => 'name', 'type' => 'text' ),
                    array( 'key' => 'field_tb_pricing_merch_price', 'label' => 'Цена', 'name' => 'price', 'type' => 'number' ),
                    array( 'key' => 'field_tb_pricing_merch_description', 'label' => 'Описание', 'name' => 'description', 'type' => 'text' ),
                ) ),
        ),
        'location' => array(
            array(
                array(
                    'param' => 'options_page',
                    'operator' => '==',
                    'value' => 'termburg-pricing',
                ),
            ),
        ),
    ) );
}

add_filter( 'acf/load_value/name=tb_pricing_included_items', 'termburg_seed_pricing_included_items', 10, 3 );
add_filter( 'acf/load_value/name=tb_pricing_subscriptions', 'termburg_seed_pricing_subscriptions', 10, 3 );
add_filter( 'acf/load_value/name=tb_pricing_gift_boxes', 'termburg_seed_pricing_gift_boxes', 10, 3 );
add_filter( 'acf/load_value/name=tb_pricing_merch_items', 'termburg_seed_pricing_merch_items', 10, 3 );

function termburg_pricing_seed_marker_option( $field_name ) {
    return 'termburg_pricing_seeded_' . sanitize_key( $field_name );
}

function termburg_should_seed_pricing_repeater( $field_name, $value, $post_id ) {
    if ( $post_id !== 'option' && $post_id !== 'options' ) {
        return false;
    }

    if ( termburg_pricing_repeater_has_content( $field_name, $value ) ) {
        update_option( termburg_pricing_seed_marker_option( $field_name ), 1, false );
        return false;
    }

    if ( get_option( termburg_pricing_seed_marker_option( $field_name ) ) ) {
        return false;
    }

    $count = get_option( 'options_' . $field_name, null );
    if ( $count !== null && $count !== false ) {
        update_option( termburg_pricing_seed_marker_option( $field_name ), 1, false );
        return false;
    }

    update_option( termburg_pricing_seed_marker_option( $field_name ), 1, false );
    return true;
}

function termburg_pricing_repeater_has_content( $field_name, $value ) {
    if ( ! is_array( $value ) || empty( $value ) ) {
        return false;
    }

    $sub_field_candidates = array(
        'tb_pricing_included_items' => array( 'text', 'field_tb_pricing_included_item_text' ),
        'tb_pricing_subscriptions'  => array( 'name', 'field_tb_pricing_sub_name' ),
        'tb_pricing_gift_boxes'     => array( 'name', 'field_tb_pricing_box_name' ),
        'tb_pricing_merch_items'    => array( 'name', 'field_tb_pricing_merch_name' ),
    );

    $keys = isset( $sub_field_candidates[ $field_name ] ) ? $sub_field_candidates[ $field_name ] : array();
    if ( empty( $keys ) ) {
        return ! empty( $value );
    }

    foreach ( $value as $row ) {
        if ( ! is_array( $row ) ) {
            continue;
        }

        foreach ( $keys as $key ) {
            if ( isset( $row[ $key ] ) && trim( (string) $row[ $key ] ) !== '' ) {
                return true;
            }
        }
    }

    return false;
}

function termburg_seed_pricing_included_items( $value, $post_id, $field ) {
    if ( ! termburg_should_seed_pricing_repeater( 'tb_pricing_included_items', $value, $post_id ) ) {
        return $value;
    }

    $items = array(
        'Посещение всех парных',
        'Бассейны (Взрослый и детский)',
        'Купели (ледяные и тёплые с гидромассажем)',
        'Аквааэробика (смотрите расписание)',
        'Йога и суставная гимнастика (смотрите расписание)',
        'Коллективные парения (смотрите расписание)',
        'Детская анимация (смотрите расписание)',
        'Праздничные мероприятия (смотрите расписание)',
        'Посещение Глинвил (косметические глины)',
    );

    $rows = array();
    foreach ( $items as $item ) {
        $rows[] = array(
            'field_tb_pricing_included_item_text' => $item,
        );
    }

    return $rows;
}

function termburg_seed_pricing_subscriptions( $value, $post_id, $field ) {
    if ( ! termburg_should_seed_pricing_repeater( 'tb_pricing_subscriptions', $value, $post_id ) ) {
        return $value;
    }

    return array(
        array(
            'field_tb_pricing_sub_name'          => 'Основной безлимит',
            'field_tb_pricing_sub_period'        => '1 месяц',
            'field_tb_pricing_sub_price'         => 13500,
            'field_tb_pricing_sub_discount'      => 0,
            'field_tb_pricing_sub_description'   => 'Безлимитное посещение каждый день',
            'field_tb_pricing_sub_badge'         => '',
            'field_tb_pricing_sub_badge_variant' => 'default',
        ),
        array(
            'field_tb_pricing_sub_name'          => 'Дневной безлимит',
            'field_tb_pricing_sub_period'        => '1 месяц (9:00–16:00)',
            'field_tb_pricing_sub_price'         => 11700,
            'field_tb_pricing_sub_discount'      => 13,
            'field_tb_pricing_sub_description'   => 'Посещение в дневное время с 9:00 до 16:00',
            'field_tb_pricing_sub_badge'         => 'Выгодно',
            'field_tb_pricing_sub_badge_variant' => 'success',
        ),
        array(
            'field_tb_pricing_sub_name'          => 'Хороший родитель',
            'field_tb_pricing_sub_period'        => '1 месяц (1 взр. + 1 реб.)',
            'field_tb_pricing_sub_price'         => 17600,
            'field_tb_pricing_sub_discount'      => 0,
            'field_tb_pricing_sub_description'   => '1 взрослый + 1 ребёнок до 13 лет',
            'field_tb_pricing_sub_badge'         => 'Для семьи',
            'field_tb_pricing_sub_badge_variant' => 'gold',
        ),
        array(
            'field_tb_pricing_sub_name'          => 'Семейный',
            'field_tb_pricing_sub_period'        => '1 месяц (2 взр. + 1 реб.)',
            'field_tb_pricing_sub_price'         => 30375,
            'field_tb_pricing_sub_discount'      => 10,
            'field_tb_pricing_sub_description'   => '2 взрослых + 1 ребёнок',
            'field_tb_pricing_sub_badge'         => 'Для семьи',
            'field_tb_pricing_sub_badge_variant' => 'gold',
        ),
        array(
            'field_tb_pricing_sub_name'          => 'На троих',
            'field_tb_pricing_sub_period'        => '1 месяц (3 взрослых)',
            'field_tb_pricing_sub_price'         => 33750,
            'field_tb_pricing_sub_discount'      => 17,
            'field_tb_pricing_sub_description'   => '3 взрослых с безлимитным посещением',
            'field_tb_pricing_sub_badge'         => 'Выгодно',
            'field_tb_pricing_sub_badge_variant' => 'success',
        ),
    );
}

function termburg_seed_pricing_gift_boxes( $value, $post_id, $field ) {
    if ( ! termburg_should_seed_pricing_repeater( 'tb_pricing_gift_boxes', $value, $post_id ) ) {
        return $value;
    }

    return array(
        array(
            'field_tb_pricing_box_name'     => 'Бокс «Релакс»',
            'field_tb_pricing_box_subtitle' => 'Идеальный подарок для первого знакомства',
            'field_tb_pricing_box_contents' => 'Сертификат + халат + набор чая',
            'field_tb_pricing_box_price'    => 3000,
            'field_tb_pricing_box_image'    => '',
            'field_tb_pricing_box_badge'    => '',
            'field_tb_pricing_box_items'    => array(
                array(
                    'field_tb_pricing_box_item_name'        => 'Махровый халат',
                    'field_tb_pricing_box_item_description' => 'Премиальный хлопок с вышивкой',
                ),
                array(
                    'field_tb_pricing_box_item_name'        => 'Набор травяных чаёв',
                    'field_tb_pricing_box_item_description' => '5 авторских купажей от шеф-повара',
                ),
                array(
                    'field_tb_pricing_box_item_name'        => 'Банная шапка',
                    'field_tb_pricing_box_item_description' => 'Войлочная с логотипом Термбурга',
                ),
            ),
        ),
        array(
            'field_tb_pricing_box_name'     => 'Бокс «Премиум»',
            'field_tb_pricing_box_subtitle' => 'Роскошный подарок для особенного человека',
            'field_tb_pricing_box_contents' => 'Сертификат + халат + SPA-набор + шампанское',
            'field_tb_pricing_box_price'    => 12000,
            'field_tb_pricing_box_image'    => '',
            'field_tb_pricing_box_badge'    => 'Хит продаж',
            'field_tb_pricing_box_items'    => array(
                array(
                    'field_tb_pricing_box_item_name'        => 'Сертификат на 5 000 ₽',
                    'field_tb_pricing_box_item_description' => 'На любые услуги комплекса',
                ),
                array(
                    'field_tb_pricing_box_item_name'        => 'Премиальный халат',
                    'field_tb_pricing_box_item_description' => 'Египетский хлопок, именная вышивка',
                ),
                array(
                    'field_tb_pricing_box_item_name'        => 'SPA-набор',
                    'field_tb_pricing_box_item_description' => 'Скраб, масло, крем — натуральная косметика',
                ),
                array(
                    'field_tb_pricing_box_item_name'        => 'Шампанское',
                    'field_tb_pricing_box_item_description' => 'Бутылка игристого в подарочной упаковке',
                ),
                array(
                    'field_tb_pricing_box_item_name'        => 'Набор травяных чаёв',
                    'field_tb_pricing_box_item_description' => '7 эксклюзивных купажей',
                ),
                array(
                    'field_tb_pricing_box_item_name'        => 'Ароматические свечи',
                    'field_tb_pricing_box_item_description' => 'Ручная работа с эфирными маслами',
                ),
            ),
        ),
    );
}

function termburg_seed_pricing_merch_items( $value, $post_id, $field ) {
    if ( ! termburg_should_seed_pricing_repeater( 'tb_pricing_merch_items', $value, $post_id ) ) {
        return $value;
    }

    return array(
        array(
            'field_tb_pricing_merch_name'        => 'Халат Термбург',
            'field_tb_pricing_merch_price'       => 2500,
            'field_tb_pricing_merch_description' => 'Махровый халат с вышивкой логотипа',
        ),
        array(
            'field_tb_pricing_merch_name'        => 'Полотенце Термбург',
            'field_tb_pricing_merch_price'       => 1200,
            'field_tb_pricing_merch_description' => 'Банное полотенце из египетского хлопка',
        ),
        array(
            'field_tb_pricing_merch_name'        => 'Тапочки Термбург',
            'field_tb_pricing_merch_price'       => 800,
            'field_tb_pricing_merch_description' => 'Уютные войлочные тапочки',
        ),
        array(
            'field_tb_pricing_merch_name'        => 'Банная шапка',
            'field_tb_pricing_merch_price'       => 600,
            'field_tb_pricing_merch_description' => 'Войлочная шапка для парной с логотипом',
        ),
    );
}

function termburg_pricing_option( $key, $fallback = '' ) {
    return termburg_header_option( $key, $fallback );
}

function termburg_pricing_read_included_items() {
    $rows = termburg_read_repeater( 'tb_pricing_included_items', array( 'text' ), array() );
    $items = array();

    foreach ( $rows as $row ) {
        $text = isset( $row['text'] ) ? trim( (string) $row['text'] ) : '';
        if ( $text !== '' ) {
            $items[] = $text;
        }
    }

    return $items;

    if ( ! empty( $items ) ) {
        return $items;
    }

    return array(
        'Посещение всех парных',
        'Бассейны (Взрослый и детский)',
        'Купели (ледяные и тёплые с гидромассажем)',
        'Аквааэробика (смотрите расписание)',
        'Йога и суставная гимнастика (смотрите расписание)',
        'Коллективные парения (смотрите расписание)',
        'Детская анимация (смотрите расписание)',
        'Праздничные мероприятия (смотрите расписание)',
        'Посещение Глинвил (косметические глины)',
    );
}

function termburg_pricing_read_subscriptions() {
    $rows = termburg_read_repeater( 'tb_pricing_subscriptions', array( 'name', 'period', 'price', 'discount', 'description', 'badge', 'badge_variant' ), array() );
    $items = array();

    foreach ( $rows as $i => $row ) {
        $name = isset( $row['name'] ) ? trim( (string) $row['name'] ) : '';
        if ( $name === '' ) {
            continue;
        }

        $items[] = array(
            'id'           => 'sub-wp-' . ( $i + 1 ),
            'name'         => $name,
            'duration'     => isset( $row['period'] ) ? (string) $row['period'] : '',
            'period'       => isset( $row['period'] ) ? (string) $row['period'] : '',
            'adultPrice'   => isset( $row['price'] ) ? intval( $row['price'] ) : 0,
            'childPrice'   => 0,
            'discount'     => isset( $row['discount'] ) ? intval( $row['discount'] ) : 0,
            'description'  => isset( $row['description'] ) ? (string) $row['description'] : '',
            'badge'        => isset( $row['badge'] ) ? (string) $row['badge'] : '',
            'badgeVariant' => isset( $row['badge_variant'] ) ? (string) $row['badge_variant'] : '',
        );
    }

    return $items;

    if ( ! empty( $items ) ) {
        return $items;
    }

    return array(
        array( 'id' => 'sub-main-1', 'name' => 'Основной безлимит', 'duration' => '1 месяц', 'period' => '1 месяц', 'adultPrice' => 13500, 'childPrice' => 0, 'discount' => 0, 'description' => 'Безлимитное посещение каждый день', 'badge' => '', 'badgeVariant' => 'default' ),
        array( 'id' => 'sub-day-1', 'name' => 'Дневной безлимит', 'duration' => '1 месяц (9:00–16:00)', 'period' => '1 месяц (9:00–16:00)', 'adultPrice' => 11700, 'childPrice' => 0, 'discount' => 13, 'description' => 'Посещение в дневное время с 9:00 до 16:00', 'badge' => 'Выгодно', 'badgeVariant' => 'success' ),
        array( 'id' => 'sub-parent-1', 'name' => 'Хороший родитель', 'duration' => '1 месяц (1 взр. + 1 реб.)', 'period' => '1 месяц (1 взр. + 1 реб.)', 'adultPrice' => 17600, 'childPrice' => 0, 'discount' => 0, 'description' => '1 взрослый + 1 ребёнок до 13 лет', 'badge' => 'Для семьи', 'badgeVariant' => 'gold' ),
        array( 'id' => 'sub-family-1', 'name' => 'Семейный', 'duration' => '1 месяц (2 взр. + 1 реб.)', 'period' => '1 месяц (2 взр. + 1 реб.)', 'adultPrice' => 30375, 'childPrice' => 0, 'discount' => 10, 'description' => '2 взрослых + 1 ребёнок', 'badge' => 'Для семьи', 'badgeVariant' => 'gold' ),
        array( 'id' => 'sub-trio-1', 'name' => 'На троих', 'duration' => '1 месяц (3 взрослых)', 'period' => '1 месяц (3 взрослых)', 'adultPrice' => 33750, 'childPrice' => 0, 'discount' => 17, 'description' => '3 взрослых с безлимитным посещением', 'badge' => 'Выгодно', 'badgeVariant' => 'success' ),
    );
}

function termburg_pricing_read_gift_boxes() {
    $count = intval( get_option( 'options_tb_pricing_gift_boxes' ) );
    $boxes = array();

    for ( $i = 0; $i < $count; $i++ ) {
        $pre = "options_tb_pricing_gift_boxes_{$i}";
        $name = get_option( "{$pre}_name" ) ?: '';
        if ( trim( (string) $name ) === '' ) {
            continue;
        }

        $item_count = intval( get_option( "{$pre}_items" ) );
        $items = array();
        for ( $j = 0; $j < $item_count; $j++ ) {
            $ip = "{$pre}_items_{$j}";
            $item_name = get_option( "{$ip}_name" ) ?: '';
            $item_description = get_option( "{$ip}_description" ) ?: '';
            if ( trim( (string) $item_name ) === '' && trim( (string) $item_description ) === '' ) {
                continue;
            }
            $items[] = array(
                'name'        => $item_name,
                'description' => $item_description,
            );
        }

        $boxes[] = array(
            'id'       => 'box-wp-' . ( $i + 1 ),
            'name'     => $name,
            'subtitle' => get_option( "{$pre}_subtitle" ) ?: '',
            'contents' => get_option( "{$pre}_contents" ) ?: '',
            'price'    => intval( get_option( "{$pre}_price" ) ?: 0 ),
            'image'    => termburg_resolve_image( get_option( "{$pre}_image" ) ?: '' ),
            'badge'    => get_option( "{$pre}_badge" ) ?: '',
            'items'    => $items,
        );
    }

    if ( ! empty( $boxes ) ) {
        return $boxes;
    }

    return $boxes;

    return array(
        array(
            'id' => 'box-relax',
            'name' => 'Бокс «Релакс»',
            'subtitle' => 'Идеальный подарок для первого знакомства',
            'contents' => 'Сертификат + халат + набор чая',
            'price' => 3000,
            'image' => '/images/box-relax.jpg',
            'badge' => '',
            'items' => array(
                array( 'name' => 'Махровый халат', 'description' => 'Премиальный хлопок с вышивкой' ),
                array( 'name' => 'Набор травяных чаёв', 'description' => '5 авторских купажей от шеф-повара' ),
                array( 'name' => 'Банная шапка', 'description' => 'Войлочная с логотипом Термбурга' ),
            ),
        ),
        array(
            'id' => 'box-premium',
            'name' => 'Бокс «Премиум»',
            'subtitle' => 'Роскошный подарок для особенного человека',
            'contents' => 'Сертификат + халат + SPA-набор + шампанское',
            'price' => 12000,
            'image' => '/images/box-premium.jpg',
            'badge' => 'Хит продаж',
            'items' => array(
                array( 'name' => 'Сертификат на 5 000 ₽', 'description' => 'На любые услуги комплекса' ),
                array( 'name' => 'Премиальный халат', 'description' => 'Египетский хлопок, именная вышивка' ),
                array( 'name' => 'SPA-набор', 'description' => 'Скраб, масло, крем — натуральная косметика' ),
                array( 'name' => 'Шампанское', 'description' => 'Бутылка игристого в подарочной упаковке' ),
                array( 'name' => 'Набор травяных чаёв', 'description' => '7 эксклюзивных купажей' ),
                array( 'name' => 'Ароматические свечи', 'description' => 'Ручная работа с эфирными маслами' ),
            ),
        ),
    );
}

function termburg_pricing_read_merch_items() {
    $rows = termburg_read_repeater( 'tb_pricing_merch_items', array( 'name', 'price', 'description' ), array() );
    $items = array();

    foreach ( $rows as $i => $row ) {
        $name = isset( $row['name'] ) ? trim( (string) $row['name'] ) : '';
        if ( $name === '' ) {
            continue;
        }

        $items[] = array(
            'id'          => 'merch-wp-' . ( $i + 1 ),
            'name'        => $name,
            'price'       => isset( $row['price'] ) ? intval( $row['price'] ) : 0,
            'description' => isset( $row['description'] ) ? (string) $row['description'] : '',
        );
    }

    if ( ! empty( $items ) ) {
        return $items;
    }

    return $items;

    return array(
        array( 'id' => 'merch-robe', 'name' => 'Халат Термбург', 'price' => 2500, 'description' => 'Махровый халат с вышивкой логотипа' ),
        array( 'id' => 'merch-towel', 'name' => 'Полотенце Термбург', 'price' => 1200, 'description' => 'Банное полотенце из египетского хлопка' ),
        array( 'id' => 'merch-slippers', 'name' => 'Тапочки Термбург', 'price' => 800, 'description' => 'Уютные войлочные тапочки' ),
        array( 'id' => 'merch-cap', 'name' => 'Банная шапка', 'price' => 600, 'description' => 'Войлочная шапка для парной с логотипом' ),
    );
}

add_filter( 'rest_pre_dispatch', 'termburg_extend_pricing_content', 11, 3 );
function termburg_extend_pricing_content( $result, $server, $request ) {
    if ( $request->get_route() !== '/termburg/v1/pricing' ) {
        return $result;
    }

    add_filter( 'rest_post_dispatch', function ( $response ) {
        if ( ! ( $response instanceof WP_REST_Response ) ) {
            return $response;
        }

        $data = $response->get_data();
        if ( ! is_array( $data ) || ! isset( $data['weekday'] ) ) {
            return $response;
        }

        $data['subscriptions'] = termburg_pricing_read_subscriptions();

        $data['pricingContent'] = array(
            'sectionTitle'              => termburg_pricing_option( 'tb_pricing_section_title', 'Стоимость и абонементы' ),
            'sectionSubtitle'           => termburg_pricing_option( 'tb_pricing_section_subtitle', 'Гибкая система тарифов — от 1 часа до безлимита на день' ),
            'pageTariffsTitle'          => termburg_pricing_option( 'tb_pricing_page_tariffs_title', 'Стоимость посещения' ),
            'pageTariffsSubtitle'       => termburg_pricing_option( 'tb_pricing_page_tariffs_subtitle', 'Выберите удобный тариф — от 1 часа до безлимита на весь день' ),
            'weekdayLabel'              => termburg_pricing_option( 'tb_pricing_weekday_label', 'Будни' ),
            'weekendLabel'              => termburg_pricing_option( 'tb_pricing_weekend_label', 'Выходные / Праздники' ),
            'specialWeekendTodayLabel'  => termburg_pricing_option( 'tb_pricing_special_today_label', 'Сегодня действует тариф выходного дня' ),
            'specialWeekendTodayNote'   => termburg_pricing_option( 'tb_pricing_special_today_note', 'Сегодня для дневных тарифов действует цена выходного или праздничного дня.' ),
            'fridayNote'                => termburg_pricing_option( 'tb_pricing_friday_note', 'Пятница: до 18:00 — тариф будней, после 18:00 — тариф выходных' ),
            'childTitle'                => termburg_pricing_option( 'tb_pricing_child_title', 'Детский тариф' ),
            'childNote'                 => termburg_pricing_option( 'tb_pricing_child_note', 'Дети до 6 лет включительно — {price} ₽ безлимит' ),
            'pensionerTitle'            => termburg_pricing_option( 'tb_pricing_pensioner_title', 'Льготы для пенсионеров' ),
            'pensionerNote'             => termburg_pricing_option( 'tb_pricing_pensioner_note', 'Пн–Чт, до 18:00 (билет до 16:00)' ),
            'includedTitle'             => termburg_pricing_option( 'tb_pricing_included_title', 'Включено в стоимость посещения' ),
            'includedItems'             => termburg_pricing_read_included_items(),
            'subscriptionsTitle'        => termburg_pricing_option( 'tb_pricing_subscriptions_title', 'Абонементы' ),
            'subscriptionsSubtitle'     => termburg_pricing_option( 'tb_pricing_subscriptions_subtitle', 'Выгодные предложения для постоянных гостей' ),
            'giftBoxesTitle'            => termburg_pricing_option( 'tb_pricing_gift_boxes_title', 'Подарочные боксы' ),
            'giftBoxesSubtitle'         => termburg_pricing_option( 'tb_pricing_gift_boxes_subtitle', 'Готовый подарок в премиальной упаковке' ),
            'merchTitle'                => termburg_pricing_option( 'tb_pricing_merch_title', 'Мерч Термбурга' ),
            'merchSubtitle'             => termburg_pricing_option( 'tb_pricing_merch_subtitle', 'Заберите частичку Термбурга с собой' ),
            'bookingModal'              => array(
                'title'                 => termburg_pricing_option( 'tb_pricing_booking_modal_title', 'Получу порцию счастья' ),
                'typeLabel'             => termburg_pricing_option( 'tb_pricing_booking_type_label', 'Что хотите приобрести?' ),
                'visitLabel'            => termburg_pricing_option( 'tb_pricing_booking_visit_label', 'Посещение' ),
                'steamingLabel'         => termburg_pricing_option( 'tb_pricing_booking_steaming_label', 'Парение' ),
                'massageLabel'          => termburg_pricing_option( 'tb_pricing_booking_massage_label', 'Массаж' ),
                'spaLabel'              => termburg_pricing_option( 'tb_pricing_booking_spa_label', 'Спа' ),
                'certificateLabel'      => termburg_pricing_option( 'tb_pricing_booking_certificate_label', 'Сертификат' ),
                'subscriptionLabel'     => termburg_pricing_option( 'tb_pricing_booking_subscription_label', 'Абонемент' ),
                'dateLabel'             => termburg_pricing_option( 'tb_pricing_booking_date_label', 'Дата посещения' ),
                'tariffLabel'           => termburg_pricing_option( 'tb_pricing_booking_tariff_label', 'Тариф' ),
                'guestsLabel'           => termburg_pricing_option( 'tb_pricing_booking_guests_label', 'Гости' ),
                'adultsLabel'           => termburg_pricing_option( 'tb_pricing_booking_adults_label', 'Взрослые' ),
                'childrenLabel'         => termburg_pricing_option( 'tb_pricing_booking_children_label', 'Дети до 6 лет' ),
                'nameLabel'             => termburg_pricing_option( 'tb_pricing_booking_name_label', 'Имя' ),
                'namePlaceholder'       => termburg_pricing_option( 'tb_pricing_booking_name_placeholder', 'Ваше имя' ),
                'phoneLabel'            => termburg_pricing_option( 'tb_pricing_booking_phone_label', 'Телефон' ),
                'phonePlaceholder'      => '+7 (___) ___-__-__',
                'emailLabel'            => termburg_pricing_option( 'tb_pricing_booking_email_label', 'Email (для чека)' ),
                'emailPlaceholder'      => termburg_pricing_option( 'tb_pricing_booking_email_placeholder', 'your@email.ru' ),
                'submitLabel'           => termburg_pricing_option( 'tb_pricing_booking_submit_label', 'Оплатить мою порцию счастья' ),
                'whatToBringLabel'      => termburg_pricing_option( 'tb_pricing_booking_what_to_bring_label', 'Не забудьте взять с собой →' ),
            ),
            'purchaseModal'             => array(
                'title'                 => termburg_pricing_option( 'tb_pricing_purchase_modal_title', 'Оформить заказ' ),
                'dateLabel'             => termburg_pricing_option( 'tb_pricing_purchase_date_label', 'Дата посещения' ),
                'timeLabel'             => termburg_pricing_option( 'tb_pricing_purchase_time_label', 'Время' ),
                'adultsLabel'           => termburg_pricing_option( 'tb_pricing_purchase_adults_label', 'Взрослые' ),
                'childrenLabel'         => termburg_pricing_option( 'tb_pricing_purchase_children_label', 'Дети 6–12 лет' ),
                'childNote'             => termburg_pricing_option( 'tb_pricing_purchase_child_note', 'Дети до 6 лет включительно — {price} ₽ безлимит' ),
                'nameLabel'             => termburg_pricing_option( 'tb_pricing_purchase_name_label', 'Ваше имя' ),
                'namePlaceholder'       => termburg_pricing_option( 'tb_pricing_purchase_name_placeholder', 'Ваше имя' ),
                'phoneLabel'            => termburg_pricing_option( 'tb_pricing_purchase_phone_label', 'Телефон' ),
                'phonePlaceholder'      => '+7 (___) ___-__-__',
                'emailLabel'            => termburg_pricing_option( 'tb_pricing_purchase_email_label', 'Email' ),
                'emailPlaceholder'      => termburg_pricing_option( 'tb_pricing_purchase_email_placeholder', 'your@email.com' ),
                'authNotice'            => termburg_pricing_option( 'tb_pricing_purchase_auth_notice', 'После оплаты вы сможете создать личный кабинет для отслеживания заказов.' ),
                'submitPrefix'          => termburg_pricing_option( 'tb_pricing_purchase_submit_prefix', 'Оплатить —' ),
                'processingLabel'       => termburg_pricing_option( 'tb_pricing_purchase_processing_label', 'Оформляем...' ),
            ),
        );
        $data['giftBoxes'] = termburg_pricing_read_gift_boxes();
        $data['merchItems'] = termburg_pricing_read_merch_items();

        $response->set_data( $data );

        return $response;
    } );

    return $result;
}
