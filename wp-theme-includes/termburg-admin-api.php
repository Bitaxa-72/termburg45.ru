<?php
/**
 * Термбург — ACF Options Pages + REST API
 * Include this file from functions.php: require_once get_template_directory() . '/termburg-admin-api.php';
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* ====================================================================
   1. ACF OPTIONS PAGES
   ==================================================================== */
add_action( 'acf/init', 'termburg_register_options_pages' );
function termburg_register_options_pages() {
    if ( ! function_exists( 'acf_add_options_page' ) ) return;

    $schedule_cap = defined( 'TERMBURG_SCHEDULE_MANAGER_CAP' ) ? TERMBURG_SCHEDULE_MANAGER_CAP : 'termburg_manage_schedule';
    $is_schedule_manager_only = current_user_can( $schedule_cap ) && ! current_user_can( 'manage_options' );

    if ( $is_schedule_manager_only ) {
        return;
    }

    acf_add_options_page( array(
        'page_title' => 'Термбург Настройки',
        'menu_title' => 'Термбург',
        'menu_slug'  => 'termburg-settings',
        'capability' => 'manage_options',
        'icon_url'   => 'dashicons-building',
        'position'   => 2,
    ) );

    $subs = array(
        array( 'Прайс-лист',            'termburg-pricing'  ),
        array( 'Лимиты транзакций',     'termburg-transaction-limits' ),
        array( 'Меню кафе',             'termburg-cafe'     ),
        array( 'FAQ',                    'termburg-faq'      ),
        array( 'Сотрудники',            'termburg-team'     ),
    );
    foreach ( $subs as $s ) {
        $sub_page = array(
            'page_title'  => $s[0],
            'menu_title'  => $s[0],
            'menu_slug'   => $s[1],
            'parent_slug' => 'termburg-settings',
        );

        acf_add_options_sub_page( $sub_page );
    }
}

add_action( 'acf/render_field/key=field_tb_transaction_limits', 'termburg_render_transaction_limits_counters' );
function termburg_render_transaction_limits_counters( $field ) {
    if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $rows = isset( $field['value'] ) && is_array( $field['value'] ) ? $field['value'] : array();
    if ( empty( $rows ) && function_exists( 'get_field' ) ) {
        $rows = get_field( 'tb_transaction_limits', 'option' );
    }
    if ( ! is_array( $rows ) || empty( $rows ) ) {
        return;
    }

    echo '<div class="acf-message" style="margin-top:14px;"><p><strong>Счетчики транзакций по датам</strong></p>';
    echo '<table class="widefat striped" style="max-width:720px;margin:8px 0 4px;"><thead><tr><th>Дата</th><th>Принято</th><th>Лимит</th><th>Осталось</th></tr></thead><tbody>';

    foreach ( $rows as $row ) {
        $date = isset( $row['date'] ) ? sanitize_text_field( $row['date'] ) : '';
        $limit = isset( $row['limit'] ) ? max( 0, intval( $row['limit'] ) ) : 0;
        if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || $limit <= 0 ) {
            continue;
        }

        $count = max( 0, intval( get_option( 'termburg_transaction_count_' . $date, 0 ) ) );
        $left = max( 0, $limit - $count );

        echo '<tr>';
        echo '<td>' . esc_html( $date ) . '</td>';
        echo '<td>' . esc_html( $count ) . '</td>';
        echo '<td>' . esc_html( $limit ) . '</td>';
        echo '<td>' . esc_html( $left ) . '</td>';
        echo '</tr>';
    }

    echo '</tbody></table></div>';
}

/* ====================================================================
   2. ACF FIELD GROUPS (programmatic)
   ==================================================================== */
add_action( 'acf/init', 'termburg_register_field_groups' );
function termburg_register_field_groups() {
    if ( ! function_exists( 'acf_add_local_field_group' ) ) return;

    /* ---------- Settings ---------- */
    acf_add_local_field_group( array(
        'key'      => 'group_tb_settings',
        'title'    => 'Настройки сайта',
        'fields'   => array(
            array( 'key' => 'field_tb_phone',    'label' => 'Телефон',           'name' => 'tb_phone',    'type' => 'text',  'default_value' => '+7 (909) 167-47-46' ),
            array( 'key' => 'field_tb_email',    'label' => 'E-mail',            'name' => 'tb_email',    'type' => 'email', 'default_value' => 'info@termburg45.ru' ),
            array( 'key' => 'field_tb_address',  'label' => 'Адрес',             'name' => 'tb_address',  'type' => 'text',  'default_value' => 'Красноярский край, г. Зеленогорск, ул. Парковая, 23' ),
            array( 'key' => 'field_tb_metro',    'label' => 'Метро',             'name' => 'tb_metro',    'type' => 'text',  'default_value' => '' ),
            array( 'key' => 'field_tb_hours',    'label' => 'Время работы',      'name' => 'tb_hours',    'type' => 'text',  'default_value' => 'Скоро открытие' ),
            array( 'key' => 'field_tb_vk',       'label' => 'VK',                'name' => 'tb_vk',       'type' => 'url',   'default_value' => 'https://vk.com/club234323698' ),
            array( 'key' => 'field_tb_max',      'label' => 'Max',               'name' => 'tb_max',      'type' => 'url',   'default_value' => 'https://max.ru/u/f9LHodD0cOI6sfpVks80RBneR0F0vcTuG1GR1uS9Qky2HrPEneRTITCt7Lg' ),
            array( 'key' => 'field_tb_ig',       'label' => 'Instagram',         'name' => 'tb_ig',       'type' => 'url',   'default_value' => 'https://instagram.com/termburg' ),
            array( 'key' => 'field_tb_yt',       'label' => 'YouTube',           'name' => 'tb_yt',       'type' => 'url' ),
            array( 'key' => 'field_tb_wa',       'label' => 'WhatsApp',          'name' => 'tb_wa',       'type' => 'url' ),
            array( 'key' => 'field_tb_site_domain', 'label' => 'Домен сайта', 'name' => 'tb_site_domain', 'type' => 'url', 'default_value' => 'https://termburg45.ru' ),
            array( 'key' => 'field_tb_site_label', 'label' => 'Домен для вывода в тексте', 'name' => 'tb_site_label', 'type' => 'text', 'default_value' => 'termburg45.ru' ),
            array( 'key' => 'field_tb_legal_company_name', 'label' => 'Юрлицо', 'name' => 'tb_legal_company_name', 'type' => 'text', 'default_value' => 'ООО «ТЕРМБУРГ»' ),
            array( 'key' => 'field_tb_legal_inn', 'label' => 'ИНН', 'name' => 'tb_legal_inn', 'type' => 'text', 'default_value' => '9723159498' ),
            array( 'key' => 'field_tb_legal_ogrn', 'label' => 'ОГРН', 'name' => 'tb_legal_ogrn', 'type' => 'text', 'default_value' => '1237700686002' ),
            array( 'key' => 'field_tb_legal_address', 'label' => 'Юридический адрес', 'name' => 'tb_legal_address', 'type' => 'text', 'default_value' => 'Красноярский край, г. Зеленогорск, ул. Парковая, 23' ),
            array( 'key' => 'field_tb_legal_email', 'label' => 'Email для юридических документов', 'name' => 'tb_legal_email', 'type' => 'email', 'default_value' => 'info@termburg45.ru' ),
            array( 'key' => 'field_tb_certificate_address', 'label' => 'Адрес на сертификатах', 'name' => 'tb_certificate_address', 'type' => 'text', 'default_value' => 'Красноярский край, г. Зеленогорск, ул. Парковая, 23' ),
            array( 'key' => 'field_tb_admin_skip_payment', 'label' => 'Тестовая оплата для админа', 'name' => 'tb_admin_skip_payment', 'type' => 'true_false', 'ui' => 1, 'default_value' => 0, 'instructions' => 'Если включено, заказы администраторов создаются сразу в processing без перехода в ЮKassa. Используйте только для тестов сертификатов.' ),
            array( 'key' => 'field_tb_seo_title', 'label' => 'SEO title по умолчанию', 'name' => 'tb_seo_title', 'type' => 'text', 'default_value' => 'Термбург Зеленогорск | термальный комплекс | Термы Зеленогорск' ),
            array( 'key' => 'field_tb_seo_description', 'label' => 'SEO description по умолчанию', 'name' => 'tb_seo_description', 'type' => 'textarea', 'default_value' => 'Термбург в Зеленогорске — семейный термальный комплекс для отдыха, восстановления и банных традиций. Термы, парные, бассейны, SPA и программы для гостей.' ),
        ),
        'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'termburg-settings' ) ) ),
    ) );

    /* ---------- Transaction limits ---------- */
    acf_add_local_field_group( array(
        'key'    => 'group_tb_transaction_limits',
        'title'  => 'Ограничение транзакций по датам',
        'fields' => array(
            array(
                'key'          => 'field_tb_transaction_limits',
                'label'        => 'Даты с ограничением покупок',
                'name'         => 'tb_transaction_limits',
                'type'         => 'repeater',
                'layout'       => 'table',
                'button_label' => 'Добавить дату',
                'instructions' => 'Для каждой даты укажите, сколько покупок сайт может принять. Когда счетчик по дате достигает лимита, покупатель увидит отказ из-за высокой нагрузки.',
                'sub_fields'   => array(
                    array(
                        'key'            => 'field_tb_transaction_limit_date',
                        'label'          => 'Дата',
                        'name'           => 'date',
                        'type'           => 'date_picker',
                        'display_format' => 'd.m.Y',
                        'return_format'  => 'Y-m-d',
                        'first_day'      => 1,
                        'required'       => 1,
                    ),
                    array(
                        'key'           => 'field_tb_transaction_limit_count',
                        'label'         => 'Лимит транзакций',
                        'name'          => 'limit',
                        'type'          => 'number',
                        'min'           => 1,
                        'step'          => 1,
                        'required'      => 1,
                    ),
                ),
            ),
        ),
        'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'termburg-transaction-limits' ) ) ),
    ) );

    /* ---------- Pricing ---------- */
    $pricing_slot_sub = array(
        array( 'key' => 'field_ps_name',    'label' => 'Название',      'name' => 'name',        'type' => 'text' ),
        array( 'key' => 'field_ps_dur',     'label' => 'Длительность',  'name' => 'duration',    'type' => 'text' ),
        array( 'key' => 'field_ps_adult',   'label' => 'Взрослый',      'name' => 'adult_price', 'type' => 'number' ),
        array( 'key' => 'field_ps_child',   'label' => 'Детский',       'name' => 'child_price', 'type' => 'number' ),
        array( 'key' => 'field_ps_friday_weekend_all_day', 'label' => 'Пятница весь день как выходной', 'name' => 'friday_weekend_all_day', 'type' => 'true_false', 'ui' => 1, 'default_value' => 0 ),
    );

    acf_add_local_field_group( array(
        'key'    => 'group_tb_pricing',
        'title'  => 'Прайс-лист',
        'fields' => array(
            array( 'key' => 'field_tb_wd_pricing', 'label' => 'Будни', 'name' => 'tb_weekday_pricing', 'type' => 'repeater', 'layout' => 'table',
                'sub_fields' => $pricing_slot_sub ),
            array( 'key' => 'field_tb_we_pricing', 'label' => 'Выходные', 'name' => 'tb_weekend_pricing', 'type' => 'repeater', 'layout' => 'table',
                'sub_fields' => array(
                    array( 'key' => 'field_ps2_name',  'label' => 'Название',      'name' => 'name',        'type' => 'text' ),
                    array( 'key' => 'field_ps2_dur',   'label' => 'Длительность',  'name' => 'duration',    'type' => 'text' ),
                    array( 'key' => 'field_ps2_adult', 'label' => 'Взрослый',      'name' => 'adult_price', 'type' => 'number' ),
                    array( 'key' => 'field_ps2_child', 'label' => 'Детский',       'name' => 'child_price', 'type' => 'number' ),
                    array( 'key' => 'field_ps2_friday_weekend_all_day', 'label' => 'Пятница весь день как выходной', 'name' => 'friday_weekend_all_day', 'type' => 'true_false', 'ui' => 1, 'default_value' => 0 ),
                ) ),
            array( 'key' => 'field_tb_pen_pricing', 'label' => 'Пенсионеры', 'name' => 'tb_pensioner_pricing', 'type' => 'repeater', 'layout' => 'table',
                'sub_fields' => array(
                    array( 'key' => 'field_pp_name',  'label' => 'Название',     'name' => 'name',     'type' => 'text' ),
                    array( 'key' => 'field_pp_dur',   'label' => 'Длительность', 'name' => 'duration', 'type' => 'text' ),
                    array( 'key' => 'field_pp_price', 'label' => 'Цена',         'name' => 'price',    'type' => 'number' ),
                ) ),
            array( 'key' => 'field_tb_child6',        'label' => 'Дети до 6 лет (безлимит)', 'name' => 'tb_child_under6', 'type' => 'number', 'default_value' => 270 ),
            array( 'key' => 'field_tb_overtime_wd',    'label' => 'Доплата будни (₽/мин)',    'name' => 'tb_overtime_wd',  'type' => 'number', 'default_value' => 10 ),
            array( 'key' => 'field_tb_overtime_we',    'label' => 'Доплата выходные (₽/мин)', 'name' => 'tb_overtime_we',  'type' => 'number', 'default_value' => 15 ),
            array( 'key' => 'field_tb_overtime_pen',   'label' => 'Доплата льготный (₽/мин)', 'name' => 'tb_overtime_pen', 'type' => 'number', 'default_value' => 9 ),
        ),
        'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'termburg-pricing' ) ) ),
    ) );

    /* ---------- Cafe ---------- */
    acf_add_local_field_group( array(
        'key'    => 'group_tb_cafe',
        'title'  => 'Меню кафе',
        'fields' => array(
            array( 'key' => 'field_tb_cafe_menu_title', 'label' => 'Заголовок блока меню', 'name' => 'tb_cafe_menu_title', 'type' => 'text', 'default_value' => 'Меню' ),
            array( 'key' => 'field_tb_cafe_categories_title', 'label' => 'Заголовок списка блюд', 'name' => 'tb_cafe_categories_title', 'type' => 'text', 'default_value' => 'Меню кафетерия' ),
            array( 'key' => 'field_tb_cafe_categories_subtitle', 'label' => 'Подзаголовок списка блюд', 'name' => 'tb_cafe_categories_subtitle', 'type' => 'text', 'default_value' => 'Блюда и напитки для восстановления сил' ),
            array( 'key' => 'field_tb_cafe_menu_label', 'label' => 'Подпись основного меню', 'name' => 'tb_cafe_menu_label', 'type' => 'text', 'default_value' => 'Основное меню' ),
            array( 'key' => 'field_tb_cafe_menu', 'label' => 'Фото основного меню', 'name' => 'tb_cafe_menu_image', 'type' => 'image', 'return_format' => 'url' ),
            array( 'key' => 'field_tb_cafe_kids_label', 'label' => 'Подпись детского меню', 'name' => 'tb_cafe_kids_label', 'type' => 'text', 'default_value' => 'Детское меню' ),
            array( 'key' => 'field_tb_cafe_kids', 'label' => 'Фото детского меню', 'name' => 'tb_cafe_kids_image', 'type' => 'image', 'return_format' => 'url' ),
            array( 'key' => 'field_tb_cafe_categories', 'label' => 'Категории меню', 'name' => 'tb_cafe_categories', 'type' => 'repeater', 'layout' => 'block',
                'sub_fields' => array(
                    array( 'key' => 'field_tb_cafe_cat_name', 'label' => 'Название категории', 'name' => 'name', 'type' => 'text' ),
                    array( 'key' => 'field_tb_cafe_cat_items', 'label' => 'Блюда', 'name' => 'items', 'type' => 'repeater', 'layout' => 'table',
                        'sub_fields' => array(
                            array( 'key' => 'field_tb_cafe_item_name', 'label' => 'Название', 'name' => 'name', 'type' => 'text' ),
                            array( 'key' => 'field_tb_cafe_item_desc', 'label' => 'Описание', 'name' => 'description', 'type' => 'text' ),
                            array( 'key' => 'field_tb_cafe_item_price', 'label' => 'Цена', 'name' => 'price', 'type' => 'number' ),
                            array( 'key' => 'field_tb_cafe_item_badge', 'label' => 'Бейдж', 'name' => 'badge', 'type' => 'text' ),
                        ) ),
                ) ),
        ),
        'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'termburg-cafe' ) ) ),
    ) );

    /* ---------- FAQ ---------- */
    acf_add_local_field_group( array(
        'key'    => 'group_tb_faq',
        'title'  => 'Часто задаваемые вопросы',
        'fields' => array(
            array( 'key' => 'field_tb_faq_title', 'label' => 'Заголовок страницы', 'name' => 'tb_faq_title', 'type' => 'text', 'default_value' => 'Вопросы и ответы' ),
            array( 'key' => 'field_tb_faq_description', 'label' => 'Подзаголовок страницы', 'name' => 'tb_faq_description', 'type' => 'textarea', 'default_value' => 'Всё, что нужно знать перед посещением Термбурга' ),
            array( 'key' => 'field_tb_faq_quick_cards', 'label' => 'Быстрые карточки', 'name' => 'tb_faq_quick_cards', 'type' => 'repeater', 'layout' => 'block',
                'sub_fields' => array(
                    array( 'key' => 'field_tb_faq_quick_icon', 'label' => 'Иконка', 'name' => 'icon', 'type' => 'select',
                        'choices' => array( 'clock' => 'Время', 'ticket' => 'Билеты', 'users' => 'Дети', 'map' => 'Адрес' ), 'default_value' => 'clock' ),
                    array( 'key' => 'field_tb_faq_quick_title', 'label' => 'Заголовок', 'name' => 'title', 'type' => 'text' ),
                    array( 'key' => 'field_tb_faq_quick_text', 'label' => 'Текст', 'name' => 'text', 'type' => 'text' ),
                ) ),
            array( 'key' => 'field_tb_faq_items', 'label' => 'Вопросы', 'name' => 'tb_faq_items', 'type' => 'repeater', 'layout' => 'block',
                'sub_fields' => array(
                    array( 'key' => 'field_faq_q',   'label' => 'Вопрос',    'name' => 'question', 'type' => 'text' ),
                    array( 'key' => 'field_faq_a',   'label' => 'Ответ',     'name' => 'answer',   'type' => 'textarea' ),
                    array( 'key' => 'field_faq_cat', 'label' => 'Категория', 'name' => 'category', 'type' => 'text' ),
                ) ),
        ),
        'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'termburg-faq' ) ) ),
    ) );

    /* ---------- Schedule ---------- */
    acf_add_local_field_group( array(
        'key'    => 'group_tb_schedule',
        'title'  => 'Расписание',
        'fields' => array(
            array( 'key' => 'field_tb_sched', 'label' => 'Мероприятия', 'name' => 'tb_schedule_events', 'type' => 'repeater', 'layout' => 'block',
                'sub_fields' => array(
                    array( 'key' => 'field_se_name', 'label' => 'Название',      'name' => 'name',     'type' => 'text' ),
                    array( 'key' => 'field_se_day',  'label' => 'Дни (через запятую)', 'name' => 'day', 'type' => 'text', 'instructions' => 'Понедельник, Вторник, ...' ),
                    array( 'key' => 'field_se_time', 'label' => 'Время',         'name' => 'time',     'type' => 'text' ),
                    array( 'key' => 'field_se_dur',  'label' => 'Длительность',  'name' => 'duration', 'type' => 'text' ),
                    array( 'key' => 'field_se_type', 'label' => 'Тип',           'name' => 'type',     'type' => 'select',
                        'choices' => array( 'free' => 'Бесплатно', 'paid' => 'Платно', 'special' => 'Специальное' ) ),
                    array( 'key' => 'field_se_price','label' => 'Цена',          'name' => 'price',    'type' => 'number' ),
                    array( 'key' => 'field_se_desc', 'label' => 'Описание',      'name' => 'description', 'type' => 'textarea' ),
                    array( 'key' => 'field_se_loc',  'label' => 'Локация',       'name' => 'location', 'type' => 'text' ),
                    array( 'key' => 'field_se_instructor', 'label' => 'Ведущий / инструктор', 'name' => 'instructor', 'type' => 'text' ),
                    array( 'key' => 'field_se_hl',   'label' => 'Выделить?',     'name' => 'highlight','type' => 'true_false' ),
                ) ),
        ),
        'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'termburg-schedule-legacy-hidden' ) ) ),
    ) );

    /* ---------- Team ---------- */
    acf_add_local_field_group( array(
        'key'    => 'group_tb_team',
        'title'  => 'Сотрудники',
        'fields' => array(
            array( 'key' => 'field_tb_team', 'label' => 'Сотрудники', 'name' => 'tb_team_members', 'type' => 'repeater', 'layout' => 'block',
                'sub_fields' => array(
                    array( 'key' => 'field_tm_name',  'label' => 'Имя',        'name' => 'name',        'type' => 'text' ),
                    array( 'key' => 'field_tm_role',  'label' => 'Должность',  'name' => 'role',        'type' => 'text' ),
                    array( 'key' => 'field_tm_desc',  'label' => 'Описание',   'name' => 'description', 'type' => 'textarea' ),
                    array( 'key' => 'field_tm_photo', 'label' => 'Фото',       'name' => 'photo',       'type' => 'image', 'return_format' => 'url' ),
                ) ),
        ),
        'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'termburg-team' ) ) ),
    ) );

}

/* ====================================================================
   3. REST API ENDPOINTS — termburg/v1
   ==================================================================== */
add_action( 'rest_api_init', 'termburg_register_rest_routes' );
function termburg_register_rest_routes() {
    $ns = 'termburg/v1';
    $pub = array( 'permission_callback' => '__return_true' );

    register_rest_route( $ns, '/settings',   array( 'methods' => 'GET', 'callback' => 'termburg_api_settings_v2',   ) + $pub );
    register_rest_route( $ns, '/pricing',    array( 'methods' => 'GET', 'callback' => 'termburg_api_pricing',    ) + $pub );
    register_rest_route( $ns, '/cafe',       array( 'methods' => 'GET', 'callback' => 'termburg_api_cafe',       ) + $pub );
    register_rest_route( $ns, '/faq',        array( 'methods' => 'GET', 'callback' => 'termburg_api_faq_v2',        ) + $pub );
    register_rest_route( $ns, '/schedule',   array( 'methods' => 'GET', 'callback' => 'termburg_api_schedule',   ) + $pub );
    register_rest_route( $ns, '/team',       array( 'methods' => 'GET', 'callback' => 'termburg_api_team',       ) + $pub );
    register_rest_route( $ns, '/zones',      array( 'methods' => 'GET', 'callback' => 'termburg_api_zones',      ) + $pub );
    register_rest_route( $ns, '/promotions', array( 'methods' => 'GET', 'callback' => 'termburg_api_promotions', ) + $pub );
    register_rest_route( $ns, '/images',     array( 'methods' => 'GET', 'callback' => 'termburg_api_images',     ) + $pub );
}

/* ── Settings ── */
function termburg_api_settings() {
    return rest_ensure_response( array(
        'siteName'        => get_bloginfo( 'name' ),
        'siteDescription' => get_bloginfo( 'description' ),
        'phone'           => get_option( 'options_tb_phone' ) ?: '+7 (909) 167-47-46',
        'email'           => get_option( 'options_tb_email' ) ?: 'info@termburg45.ru',
        'address'         => get_option( 'options_tb_address' ) ?: 'Красноярский край, г. Зеленогорск, ул. Парковая, 23',
        'metro'           => get_option( 'options_tb_metro' ) ?: '',
        'workingHours'    => get_option( 'options_tb_hours' ) ?: 'Скоро открытие',
        'socialLinks'     => array(
            'vk'        => get_option( 'options_tb_vk' ) ?: 'https://vk.com/club234323698',
            'max'       => get_option( 'options_tb_max' ) ?: 'https://max.ru/u/f9LHodD0cOI6sfpVks80RBneR0F0vcTuG1GR1uS9Qky2HrPEneRTITCt7Lg',
            'instagram' => get_option( 'options_tb_ig' ) ?: 'https://instagram.com/termburg',
            'youtube'   => get_option( 'options_tb_yt' ) ?: '',
            'whatsapp'  => get_option( 'options_tb_wa' ) ?: '',
        ),
    ) );
}

/* ── Pricing ── */
function termburg_api_pricing() {
    $friday_weekend_all_day = function ( $row ) {
        if ( ! is_array( $row ) ) {
            return false;
        }

        return array_key_exists( 'friday_weekend_all_day', $row ) && (bool) $row['friday_weekend_all_day'];
    };

    $read_slots = function ( $field_name, $discount_only = false ) use ( $friday_weekend_all_day ) {
        $rows = get_field( $field_name, 'option' );
        if ( ! is_array( $rows ) ) {
            return array();
        }
        $out = array();
        foreach ( $rows as $i => $row ) {
            $item = array(
                'id'       => $i + 1,
                'name'     => $row['name'] ?? '',
                'duration' => $row['duration'] ?? '',
            );
            if ( $discount_only ) {
                $item['price'] = isset( $row['price'] ) ? intval( $row['price'] ) : 0;
            } else {
                $item['adultPrice'] = isset( $row['adult_price'] ) ? intval( $row['adult_price'] ) : 0;
                $item['childPrice'] = isset( $row['child_price'] ) ? intval( $row['child_price'] ) : 0;
                $item['discount']   = null;
                $item['fridayWeekendAllDay'] = $friday_weekend_all_day( $row );
            }
            $out[] = $item;
        }
        return $out;
    };

    $weekday = $read_slots( 'tb_weekday_pricing' );
    $weekend = $read_slots( 'tb_weekend_pricing' );
    $pensioner = $read_slots( 'tb_pensioner_pricing', true );

    return rest_ensure_response( array(
        'weekday'       => $weekday,
        'weekend'       => $weekend,
        'pensioner'     => $pensioner,
        'childUnder6'   => intval( get_field( 'tb_child_under6', 'option' ) ?: 270 ),
        'overtime'      => array(
            array( 'type' => 'weekday', 'ratePerMin' => intval( get_field( 'tb_overtime_wd', 'option' ) ?: 10 ) ),
            array( 'type' => 'weekend', 'ratePerMin' => intval( get_field( 'tb_overtime_we', 'option' ) ?: 15 ) ),
            array( 'type' => 'pensioner', 'ratePerMin' => intval( get_field( 'tb_overtime_pen', 'option' ) ?: 9 ) ),
        ),
        'subscriptions' => array(),
        'certificates'  => array(),
    ) );
}

/* ── Cafe ── */
function termburg_api_cafe() {
    $cats = get_field( 'tb_cafe_categories', 'option' );
    $out = array();

    if ( is_array( $cats ) && ! empty( $cats ) ) {
        foreach ( $cats as $ci => $cat ) {
            $items = array();
            if ( isset( $cat['items'] ) && is_array( $cat['items'] ) ) {
                foreach ( $cat['items'] as $item ) {
                    $row = array(
                        'name'  => $item['name'] ?? '',
                        'price' => intval( $item['price'] ?? 0 ),
                    );
                    if ( ! empty( $item['description'] ) ) $row['description'] = $item['description'];
                    if ( ! empty( $item['badge'] ) )       $row['badge'] = $item['badge'];
                    if ( ! empty( $item['image'] ) )       $row['image'] = $item['image'];
                    $items[] = $row;
                }
            }
            $out[] = array(
                'id'    => sanitize_title( $cat['name'] ?? '' ) ?: 'cat-' . $ci,
                'name'  => $cat['name'] ?? '',
                'items' => $items,
            );
        }
    }

    return rest_ensure_response( array(
        'menuTitle'    => get_field( 'tb_cafe_menu_title', 'option' ) ?: 'Меню',
        'menuSubtitle' => '',
        'menuSlides'   => array(
            array(
                'id'    => 'main',
                'title' => get_field( 'tb_cafe_menu_label', 'option' ) ?: 'Основное меню',
                'image' => function_exists( 'termburg_resolve_image' ) ? termburg_resolve_image( get_field( 'tb_cafe_menu_image', 'option' ) ?: '' ) : ( get_field( 'tb_cafe_menu_image', 'option' ) ?: '' ),
            ),
            array(
                'id'    => 'kids',
                'title' => get_field( 'tb_cafe_kids_label', 'option' ) ?: 'Детское меню',
                'image' => function_exists( 'termburg_resolve_image' ) ? termburg_resolve_image( get_field( 'tb_cafe_kids_image', 'option' ) ?: '' ) : ( get_field( 'tb_cafe_kids_image', 'option' ) ?: '' ),
            ),
        ),
        'categoriesTitle'    => get_field( 'tb_cafe_categories_title', 'option' ) ?: 'Меню кафетерия',
        'categoriesSubtitle' => get_field( 'tb_cafe_categories_subtitle', 'option' ) ?: 'Блюда и напитки для восстановления сил',
        'categories'         => $out,
    ) );
}

/* ── FAQ ── */
function termburg_api_faq() {
    $rows = get_field( 'tb_faq_items', 'option' );
    if ( ! is_array( $rows ) || empty( $rows ) ) {
        return rest_ensure_response( array( 'categories' => new stdClass(), 'allItems' => array() ) );
    }
    $all = array();
    $by_cat = array();
    foreach ( $rows as $i => $row ) {
        $item = array(
            'question' => $row['question'] ?? '',
            'answer'   => $row['answer'] ?? '',
            'category' => get_option( "options_tb_faq_items_{$i}_tb_faq_cat" ) ?: 'Общее',
        );
        $all[] = $item;
        $cat_name = $item['category'];
        if ( ! isset( $by_cat[ $cat_name ] ) ) {
            $by_cat[ $cat_name ] = array( 'name' => $cat_name, 'icon' => 'HelpCircle', 'items' => array() );
        }
        $by_cat[ $cat_name ]['items'][] = $item;
    }
    return rest_ensure_response( array(
        'title'       => 'Часто задаваемые вопросы',
        'description' => 'Ответы на популярные вопросы гостей Термбурга',
        'categories'  => $by_cat,
        'allItems'    => $all,
    ) );
}

/* ── Schedule ── */
function termburg_api_schedule() {
    if ( function_exists( 'termburg_schedule_public_events' ) ) {
        $dated_events = termburg_schedule_public_events();
        if ( $dated_events !== null ) {
            return rest_ensure_response( $dated_events );
        }
    }

    $rows = get_field( 'tb_schedule_events', 'option' );
    if ( ! is_array( $rows ) || empty( $rows ) ) {
        return rest_ensure_response( array() );
    }
    $out = array();
    foreach ( $rows as $i => $row ) {
        $day_raw = $row['day'] ?? '';
        $days = is_array( $day_raw )
            ? array_values( array_filter( array_map( 'trim', $day_raw ) ) )
            : array_values( array_filter( array_map( 'trim', explode( ',', $day_raw ) ) ) );
        $ev_price = $row['price'] ?? '';
        $price = $ev_price !== '' ? intval( $ev_price ) : null;
        $type = $price && $price > 0 ? 'paid' : ( $row['type'] ?? 'free' );
        $ev = array(
            'id'          => $i + 1,
            'name'        => $row['name'] ?? '',
            'title'       => $row['name'] ?? '',
            'time'        => $row['time'] ?? '',
            'duration'    => $row['duration'] ?? '',
            'day'         => $days,
            'weekdays'    => $days,
            'type'        => $type,
            'description' => $row['description'] ?? '',
            'location'    => $row['location'] ?? '',
            'instructor'  => $row['instructor'] ?? '',
            'price'       => $price,
            'isFree'      => ! ( $price && $price > 0 ),
            'highlight'   => ! empty( $row['highlight'] ),
        );
        $out[] = $ev;
    }
    return rest_ensure_response( $out );
}

/* ── Team ── */
function termburg_api_team() {
    $rows = get_field( 'tb_team_members', 'option' );
    if ( ! is_array( $rows ) || empty( $rows ) ) {
        return rest_ensure_response( array() );
    }
    $out = array();
    foreach ( $rows as $i => $row ) {
        $out[] = array(
            'id'          => $i + 1,
            'name'        => $row['name'] ?? '',
            'role'        => $row['role'] ?? '',
            'description' => $row['description'] ?? '',
            'avatar'      => $row['photo'] ?? false,
        );
    }
    return rest_ensure_response( $out );
}

/* ── Zones (from CPT) ── */
function termburg_api_zones() {
    $posts = get_posts( array(
        'post_type'      => 'zone',
        'posts_per_page' => 50,
        'orderby'        => 'menu_order',
        'order'          => 'ASC',
        'post_status'    => 'publish',
    ) );
    $out = array();
    foreach ( $posts as $p ) {
        $thumb = get_the_post_thumbnail_url( $p->ID, 'large' );
        $out[] = array(
            'id'          => $p->ID,
            'title'       => $p->post_title,
            'slug'        => $p->post_name,
            'description' => get_field( 'zone_description', $p->ID ) ?: wp_trim_words( $p->post_content, 30 ),
            'temperature' => get_field( 'zone_temperature', $p->ID ) ?: '',
            'humidity'    => get_field( 'zone_humidity', $p->ID ) ?: '',
            'category'    => get_field( 'zone_category', $p->ID ) ?: 'other',
            'image'       => $thumb ?: '',
        );
    }
    return rest_ensure_response( $out );
}

/* ── Promotions (from CPT) ── */
function termburg_api_promotions() {
    $posts = get_posts( array(
        'post_type'      => 'promotion',
        'posts_per_page' => 20,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'post_status'    => 'publish',
    ) );
    $out = array();
    foreach ( $posts as $p ) {
        $thumb = get_the_post_thumbnail_url( $p->ID, 'large' );
        $out[] = array(
            'id'          => $p->ID,
            'title'       => $p->post_title,
            'slug'        => $p->post_name,
            'excerpt'     => get_the_excerpt( $p ),
            'content'     => apply_filters( 'the_content', $p->post_content ),
            'image'       => $thumb ?: '',
            'validUntil'  => get_field( 'promo_valid_until', $p->ID ) ?: '',
            'discount'    => get_field( 'promo_discount', $p->ID ) ?: '',
            'badge'       => get_field( 'promo_badge', $p->ID ) ?: '',
        );
    }
    return rest_ensure_response( $out );
}

/* ── Images (mapping for frontend) ── */
function termburg_api_images() {
    $map = array();
    $attachments = get_posts( array(
        'post_type'      => 'attachment',
        'post_mime_type' => 'image',
        'posts_per_page' => 200,
        'post_status'    => 'inherit',
        'meta_key'       => '_wp_attachment_image_alt',
    ) );
    foreach ( $attachments as $att ) {
        $alt = get_post_meta( $att->ID, '_wp_attachment_image_alt', true );
        if ( $alt ) {
            $map[ $alt ] = wp_get_attachment_image_url( $att->ID, 'full' );
        }
    }
    return rest_ensure_response( $map );
}

/* ── CORS headers for decoupled frontend ── */
add_action( 'rest_api_init', function () {
    remove_filter( 'rest_pre_serve_request', 'rest_send_cors_headers' );
    add_filter( 'rest_pre_serve_request', function ( $value ) {
        $origin = get_http_origin();
        if ( $origin ) {
            header( 'Access-Control-Allow-Origin: ' . esc_url_raw( $origin ) );
        } else {
            header( 'Access-Control-Allow-Origin: *' );
        }
        header( 'Access-Control-Allow-Methods: GET, OPTIONS' );
        header( 'Access-Control-Allow-Headers: Content-Type, Authorization' );
        return $value;
    } );
}, 15 );

function termburg_api_settings_v2() {
    $phone = get_field( 'tb_phone', 'option' );
    $email = get_field( 'tb_email', 'option' );
    $address = get_field( 'tb_address', 'option' );
    $metro = get_field( 'tb_metro', 'option' );
    $hours = get_field( 'tb_hours', 'option' );
    $vk = get_field( 'tb_vk', 'option' );
    $max = get_field( 'tb_max', 'option' );
    $ig = get_field( 'tb_ig', 'option' );
    $yt = get_field( 'tb_yt', 'option' );
    $wa = get_field( 'tb_wa', 'option' );
    $site_domain = get_field( 'tb_site_domain', 'option' );
    $site_label = get_field( 'tb_site_label', 'option' );
    $legal_company_name = get_field( 'tb_legal_company_name', 'option' );
    $legal_inn = get_field( 'tb_legal_inn', 'option' );
    $legal_ogrn = get_field( 'tb_legal_ogrn', 'option' );
    $legal_address = get_field( 'tb_legal_address', 'option' );
    $legal_email = get_field( 'tb_legal_email', 'option' );
    $certificate_address = get_field( 'tb_certificate_address', 'option' );
    $seo_title = get_field( 'tb_seo_title', 'option' );
    $seo_description = get_field( 'tb_seo_description', 'option' );

    return rest_ensure_response( array(
        'siteName'        => get_bloginfo( 'name' ),
        'siteDescription' => get_bloginfo( 'description' ),
        'phone'           => $phone ?: get_option( 'options_tb_phone' ) ?: '+7 (909) 167-47-46',
        'email'           => $email ?: get_option( 'options_tb_email' ) ?: 'info@termburg45.ru',
        'address'         => $address ?: get_option( 'options_tb_address' ) ?: 'Красноярский край, г. Зеленогорск, ул. Парковая, 23',
        'metro'           => $metro ?: get_option( 'options_tb_metro' ) ?: '',
        'workingHours'    => $hours ?: get_option( 'options_tb_hours' ) ?: 'Скоро открытие',
        'socialLinks'     => array(
            'vk'        => $vk ?: get_option( 'options_tb_vk' ) ?: 'https://vk.com/club234323698',
            'max'       => $max ?: get_option( 'options_tb_max' ) ?: 'https://max.ru/u/f9LHodD0cOI6sfpVks80RBneR0F0vcTuG1GR1uS9Qky2HrPEneRTITCt7Lg',
            'instagram' => $ig ?: get_option( 'options_tb_ig' ) ?: 'https://instagram.com/termburg',
            'youtube'   => $yt ?: get_option( 'options_tb_yt' ) ?: '',
            'whatsapp'  => $wa ?: get_option( 'options_tb_wa' ) ?: '',
        ),
        'seo'             => array(
            'domain'      => $site_domain ?: get_option( 'options_tb_site_domain' ) ?: 'https://termburg45.ru',
            'siteLabel'   => $site_label ?: get_option( 'options_tb_site_label' ) ?: 'termburg45.ru',
            'title'       => $seo_title ?: get_option( 'options_tb_seo_title' ) ?: 'Термбург Зеленогорск | термальный комплекс | Термы Зеленогорск',
            'description' => $seo_description ?: get_option( 'options_tb_seo_description' ) ?: 'Термбург в Зеленогорске — семейный термальный комплекс для отдыха, восстановления и банных традиций. Термы, парные, бассейны, SPA и программы для гостей.',
        ),
        'legal'           => array(
            'companyName' => $legal_company_name ?: get_option( 'options_tb_legal_company_name' ) ?: 'ООО «ТЕРМБУРГ»',
            'inn'         => $legal_inn ?: get_option( 'options_tb_legal_inn' ) ?: '9723159498',
            'ogrn'        => $legal_ogrn ?: get_option( 'options_tb_legal_ogrn' ) ?: '1237700686002',
            'address'     => $legal_address ?: get_option( 'options_tb_legal_address' ) ?: 'Красноярский край, г. Зеленогорск, ул. Парковая, 23',
            'email'       => $legal_email ?: get_option( 'options_tb_legal_email' ) ?: 'info@termburg45.ru',
        ),
        'certificate'     => array(
            'address' => $certificate_address ?: get_option( 'options_tb_certificate_address' ) ?: 'Красноярский край, г. Зеленогорск, ул. Парковая, 23',
        ),
    ) );
}

function termburg_api_faq_v2() {
    $rows = get_field( 'tb_faq_items', 'option' );
    $title = get_field( 'tb_faq_title', 'option' ) ?: 'Вопросы и ответы';
    $description = get_field( 'tb_faq_description', 'option' ) ?: 'Всё, что нужно знать перед посещением Термбурга';
    $quick_rows = get_field( 'tb_faq_quick_cards', 'option' );
    $quick_cards = array();

    if ( is_array( $quick_rows ) ) {
        foreach ( $quick_rows as $row ) {
            $card_title = isset( $row['title'] ) ? trim( (string) $row['title'] ) : '';
            if ( $card_title === '' ) {
                continue;
            }

            $quick_cards[] = array(
                'icon'  => isset( $row['icon'] ) ? (string) $row['icon'] : 'clock',
                'title' => $card_title,
                'text'  => isset( $row['text'] ) ? (string) $row['text'] : '',
            );
        }
    }

    if ( ! is_array( $rows ) || empty( $rows ) ) {
        return rest_ensure_response( array( 'title' => $title, 'description' => $description, 'quickCards' => $quick_cards, 'categories' => new stdClass(), 'allItems' => array() ) );
    }

    $all = array();
    $by_cat = array();

    foreach ( $rows as $i => $row ) {
        $category = $row['category'] ?? '';
        if ( $category === '' ) {
            $category = get_option( "options_tb_faq_items_{$i}_tb_faq_cat" ) ?: 'Общее';
        }

        $item = array(
            'question' => $row['question'] ?? '',
            'answer'   => $row['answer'] ?? '',
            'category' => $category,
        );

        $all[] = $item;
        if ( ! isset( $by_cat[ $category ] ) ) {
            $by_cat[ $category ] = array(
                'name'  => $category,
                'icon'  => 'HelpCircle',
                'items' => array(),
            );
        }
        $by_cat[ $category ]['items'][] = $item;
    }

    return rest_ensure_response( array(
        'title'       => $title,
        'description' => $description,
        'quickCards'  => $quick_cards,
        'categories'  => $by_cat,
        'allItems'    => $all,
    ) );
}

/* ====================================================================
   4. Default option rows for Zelenogorsk ACF repeaters
   ==================================================================== */
foreach ( array_keys( termburg_base_repeater_field_keys() ) as $field_name ) {
    add_filter( "acf/load_value/name={$field_name}", 'termburg_seed_base_repeater_load_value', 10, 3 );
}
add_action( 'acf/init', 'termburg_seed_base_repeaters_to_options', 70 );
add_action( 'acf/save_post', 'termburg_mark_base_repeaters_seeded_on_save', 5 );

function termburg_base_repeater_field_keys() {
    return array(
        'tb_weekday_pricing'   => 'field_tb_wd_pricing',
        'tb_weekend_pricing'   => 'field_tb_we_pricing',
        'tb_pensioner_pricing' => 'field_tb_pen_pricing',
        'tb_cafe_categories'   => 'field_tb_cafe_categories',
        'tb_faq_quick_cards'   => 'field_tb_faq_quick_cards',
        'tb_faq_items'         => 'field_tb_faq_items',
        'tb_schedule_events'   => 'field_tb_sched',
        'tb_team_members'      => 'field_tb_team',
    );
}

function termburg_seed_base_repeater_marker_option( $field_name ) {
    return "termburg_base_seeded_{$field_name}";
}

function termburg_seed_base_repeater_load_value( $value, $post_id, $field ) {
    if ( ! in_array( $post_id, array( 'option', 'options' ), true ) || empty( $field['name'] ) ) {
        return $value;
    }

    $marker_option = termburg_seed_base_repeater_marker_option( $field['name'] );
    if ( termburg_seed_base_repeater_has_content( $value ) ) {
        if ( get_option( $marker_option ) !== '1' ) {
            update_option( $marker_option, '1', false );
        }
        return $value;
    }

    if ( get_option( $marker_option ) === '1' || get_option( "options_{$field['name']}", null ) !== null ) {
        if ( get_option( $marker_option ) !== '1' ) {
            update_option( $marker_option, '1', false );
        }
        return $value;
    }

    $defaults = termburg_seed_base_repeater_defaults( $field['name'] );
    if ( $defaults ) {
        update_option( $marker_option, '1', false );
    }
    return $defaults ? $defaults : $value;
}

function termburg_seed_base_repeaters_to_options() {
    if ( ! is_admin() || ! function_exists( 'update_field' ) ) {
        return;
    }

    foreach ( termburg_base_repeater_field_keys() as $field_name => $field_key ) {
        $marker_option = termburg_seed_base_repeater_marker_option( $field_name );
        if ( get_option( $marker_option ) === '1' ) {
            continue;
        }

        if ( termburg_seed_base_repeater_saved( $field_name ) ) {
            update_option( $marker_option, '1', false );
            continue;
        }

        $defaults = termburg_seed_base_repeater_defaults( $field_name );
        if ( $defaults ) {
            update_field( $field_key, $defaults, 'option' );
            update_option( $marker_option, '1', false );
        }
    }
}

function termburg_mark_base_repeaters_seeded_on_save( $post_id ) {
    if ( ! is_admin() || ! in_array( $post_id, array( 'option', 'options' ), true ) ) {
        return;
    }

    $posted_acf = isset( $_POST['acf'] ) && is_array( $_POST['acf'] ) ? wp_unslash( $_POST['acf'] ) : array();
    if ( empty( $posted_acf ) ) {
        return;
    }

    foreach ( termburg_base_repeater_field_keys() as $field_name => $field_key ) {
        if ( array_key_exists( $field_key, $posted_acf ) ) {
            update_option( termburg_seed_base_repeater_marker_option( $field_name ), '1', false );
        }
    }
}

function termburg_seed_base_repeater_saved( $field_name ) {
    $count = get_option( "options_{$field_name}", null );
    return $count !== null;
}

function termburg_seed_base_repeater_has_content( $value ) {
    if ( ! is_array( $value ) || empty( $value ) ) {
        return false;
    }

    foreach ( $value as $item ) {
        if ( is_array( $item ) ) {
            if ( termburg_seed_base_repeater_has_content( $item ) ) {
                return true;
            }
            continue;
        }

        if ( trim( (string) $item ) !== '' ) {
            return true;
        }
    }

    return false;
}

function termburg_seed_base_repeater_defaults( $field_name ) {
    switch ( $field_name ) {
        case 'tb_weekday_pricing':
            return array(
                array( 'field_ps_name' => '1 час', 'field_ps_dur' => '1 час', 'field_ps_adult' => 540, 'field_ps_child' => 270 ),
                array( 'field_ps_name' => '2 часа', 'field_ps_dur' => '2 часа', 'field_ps_adult' => 1000, 'field_ps_child' => 270 ),
                array( 'field_ps_name' => '3 часа', 'field_ps_dur' => '3 часа', 'field_ps_adult' => 1500, 'field_ps_child' => 270 ),
                array( 'field_ps_name' => '4 часа', 'field_ps_dur' => '4 часа', 'field_ps_adult' => 1990, 'field_ps_child' => 270 ),
                array( 'field_ps_name' => 'Безлимит на день', 'field_ps_dur' => '9:00-23:00', 'field_ps_adult' => 2500, 'field_ps_child' => 270, 'field_ps_friday_weekend_all_day' => 1 ),
            );
        case 'tb_weekend_pricing':
            return array(
                array( 'field_ps2_name' => '1 час', 'field_ps2_dur' => '1 час', 'field_ps2_adult' => 760, 'field_ps2_child' => 270 ),
                array( 'field_ps2_name' => '2 часа', 'field_ps2_dur' => '2 часа', 'field_ps2_adult' => 1450, 'field_ps2_child' => 270 ),
                array( 'field_ps2_name' => '3 часа', 'field_ps2_dur' => '3 часа', 'field_ps2_adult' => 2150, 'field_ps2_child' => 270 ),
                array( 'field_ps2_name' => '4 часа', 'field_ps2_dur' => '4 часа', 'field_ps2_adult' => 2850, 'field_ps2_child' => 270 ),
                array( 'field_ps2_name' => 'Безлимит на день', 'field_ps2_dur' => '9:00-23:00', 'field_ps2_adult' => 3250, 'field_ps2_child' => 270, 'field_ps2_friday_weekend_all_day' => 1 ),
            );
        case 'tb_pensioner_pricing':
            return array(
                array( 'field_pp_name' => '2 часа', 'field_pp_dur' => '2 часа', 'field_pp_price' => 720 ),
                array( 'field_pp_name' => '4 часа', 'field_pp_dur' => '4 часа', 'field_pp_price' => 1080 ),
            );
        case 'tb_cafe_categories':
            return termburg_seed_cafe_categories();
        case 'tb_faq_quick_cards':
            return array(
                array( 'field_tb_faq_quick_icon' => 'clock', 'field_tb_faq_quick_title' => 'Время работы', 'field_tb_faq_quick_text' => 'Ежедневно 9:00 - 23:00' ),
                array( 'field_tb_faq_quick_icon' => 'ticket', 'field_tb_faq_quick_title' => 'Билеты', 'field_tb_faq_quick_text' => 'от 540 ₽ / 1 час' ),
                array( 'field_tb_faq_quick_icon' => 'users', 'field_tb_faq_quick_title' => 'Дети', 'field_tb_faq_quick_text' => 'до 1 года бесплатно' ),
                array( 'field_tb_faq_quick_icon' => 'map', 'field_tb_faq_quick_title' => 'Адрес', 'field_tb_faq_quick_text' => 'ул. Парковая, 23' ),
            );
        case 'tb_faq_items':
            return termburg_seed_faq_items();
        case 'tb_schedule_events':
            return termburg_seed_schedule_events();
        case 'tb_team_members':
            return array(
                array( 'field_tm_name' => 'Дмитрий Козлов', 'field_tm_role' => 'Шеф-банщик', 'field_tm_desc' => 'Мастер авторских парений, 15 лет опыта', 'field_tm_photo' => '' ),
                array( 'field_tm_name' => 'Марина Волкова', 'field_tm_role' => 'SPA-директор', 'field_tm_desc' => 'Сертифицированный специалист по термальным процедурам', 'field_tm_photo' => '' ),
                array( 'field_tm_name' => 'Елена Соколова', 'field_tm_role' => 'Администратор', 'field_tm_desc' => 'Заботится о комфорте каждого гостя', 'field_tm_photo' => '' ),
            );
        default:
            return array();
    }
}

function termburg_seed_cafe_item( $name, $price, $badge = '', $description = '' ) {
    return array(
        'field_tb_cafe_item_name'  => $name,
        'field_tb_cafe_item_desc'  => $description,
        'field_tb_cafe_item_price' => $price,
        'field_tb_cafe_item_badge' => $badge,
    );
}

function termburg_seed_cafe_category( $name, $items ) {
    return array(
        'field_tb_cafe_cat_name'  => $name,
        'field_tb_cafe_cat_items' => $items,
    );
}

function termburg_seed_cafe_categories() {
    return array(
        termburg_seed_cafe_category( 'Завтраки', array(
            termburg_seed_cafe_item( 'Яичница', 280 ),
            termburg_seed_cafe_item( 'Омлет', 290 ),
        ) ),
        termburg_seed_cafe_category( 'Салаты', array(
            termburg_seed_cafe_item( 'Цезарь с цыплёнком', 690, 'Хит' ),
            termburg_seed_cafe_item( 'Цезарь с креветками', 760 ),
            termburg_seed_cafe_item( 'Коул слоу', 310 ),
            termburg_seed_cafe_item( 'Овощные палочки', 260 ),
            termburg_seed_cafe_item( 'Овощной салат', 510, 'Веган' ),
            termburg_seed_cafe_item( 'С хрустящими баклажанами', 640, 'Веган' ),
            termburg_seed_cafe_item( 'С томатами и авокадо', 640, 'Веган' ),
        ) ),
        termburg_seed_cafe_category( 'Поке', array(
            termburg_seed_cafe_item( 'Поке с цыплёнком', 570 ),
            termburg_seed_cafe_item( 'Поке с креветками', 680 ),
            termburg_seed_cafe_item( 'Поке овощной с авокадо', 650, 'Веган' ),
        ) ),
        termburg_seed_cafe_category( 'Супы', array(
            termburg_seed_cafe_item( 'Куриная лапша', 390 ),
            termburg_seed_cafe_item( 'Солянка мясная', 490 ),
            termburg_seed_cafe_item( 'Том ям с цыплёнком', 560 ),
            termburg_seed_cafe_item( 'Том ям с креветками', 760, 'Острое' ),
            termburg_seed_cafe_item( 'Борщ с говядиной', 480 ),
        ) ),
        termburg_seed_cafe_category( 'Горячие блюда', array(
            termburg_seed_cafe_item( 'Пельмени отварные/жареные домашние', 420 ),
            termburg_seed_cafe_item( 'Говяжья котлета с пюре', 710, 'Хит' ),
            termburg_seed_cafe_item( 'Вареники с картошкой домашние', 340 ),
            termburg_seed_cafe_item( 'Картофель жареный с белыми грибами', 480, 'Веган' ),
            termburg_seed_cafe_item( 'Колбаски рогалик с чесноком', 790 ),
            termburg_seed_cafe_item( 'Колбаска свиная с сыром', 790 ),
            termburg_seed_cafe_item( 'Колбаска свиная с чесноком', 790 ),
            termburg_seed_cafe_item( 'Колбаска куриная с луком', 760 ),
            termburg_seed_cafe_item( 'Колбаска куриная со сливками', 760 ),
            termburg_seed_cafe_item( 'Колбаска баранина с зирой', 890 ),
        ) ),
        termburg_seed_cafe_category( 'Паста', array(
            termburg_seed_cafe_item( 'Карбонара', 690, 'Хит' ),
            termburg_seed_cafe_item( 'Спагетти с цыплёнком в томатно-сливочном соусе', 660 ),
            termburg_seed_cafe_item( 'Паста «Помодоро»', 510, 'Веган' ),
            termburg_seed_cafe_item( 'Паппарделле с белыми грибами', 890 ),
            termburg_seed_cafe_item( 'Пенне арабьята с беконом', 690 ),
        ) ),
        termburg_seed_cafe_category( 'Пицца', array(
            termburg_seed_cafe_item( '4 сыра', 940 ),
            termburg_seed_cafe_item( 'Мясная барбекю', 970, 'Хит' ),
            termburg_seed_cafe_item( 'Ветчина-грибы', 880 ),
            termburg_seed_cafe_item( 'Цезарь', 910 ),
            termburg_seed_cafe_item( 'Маргарита', 790 ),
            termburg_seed_cafe_item( 'Пеперони', 860 ),
            termburg_seed_cafe_item( 'Цыплёнок грибы', 860 ),
            termburg_seed_cafe_item( 'Фокачча с пармезаном', 360 ),
            termburg_seed_cafe_item( 'Фокачча с розмарином', 280 ),
        ) ),
        termburg_seed_cafe_category( 'Добавки к пицце', array(
            termburg_seed_cafe_item( 'Филе куриное', 130 ),
            termburg_seed_cafe_item( 'Ветчина', 130 ),
            termburg_seed_cafe_item( 'Черри', 110 ),
            termburg_seed_cafe_item( 'Халапеньо', 120 ),
            termburg_seed_cafe_item( 'Моцарелла', 120 ),
            termburg_seed_cafe_item( 'Пармезан', 130 ),
            termburg_seed_cafe_item( 'Пеперони', 130 ),
            termburg_seed_cafe_item( 'Шампиньоны', 110 ),
            termburg_seed_cafe_item( 'Чиабатта', 130 ),
            termburg_seed_cafe_item( 'Бекон жареный', 130 ),
        ) ),
        termburg_seed_cafe_category( 'Бургеры', array(
            termburg_seed_cafe_item( 'GB8 гамбургер', 830 ),
            termburg_seed_cafe_item( 'Инста', 870 ),
            termburg_seed_cafe_item( 'Бургер с цыплёнком', 710 ),
        ) ),
        termburg_seed_cafe_category( 'Закуски', array(
            termburg_seed_cafe_item( 'Креветки темпура', 790 ),
            termburg_seed_cafe_item( 'Жареный сулугуни', 510 ),
            termburg_seed_cafe_item( 'Крылышки барбекю', 740, 'Хит' ),
            termburg_seed_cafe_item( 'Крылышки в устричном соусе', 740 ),
            termburg_seed_cafe_item( 'Креветки дор блю', 950 ),
            termburg_seed_cafe_item( 'Креветки том ям', 950 ),
            termburg_seed_cafe_item( 'Креветки северные варёные', 790 ),
            termburg_seed_cafe_item( 'Креветки северные жареные', 790 ),
            termburg_seed_cafe_item( 'Наггетсы куриные', 490 ),
            termburg_seed_cafe_item( 'Гренки GB8', 320 ),
            termburg_seed_cafe_item( 'Картофель фри', 340 ),
            termburg_seed_cafe_item( 'Сырные палочки', 460 ),
            termburg_seed_cafe_item( 'Фиш&Чипс', 680 ),
        ) ),
        termburg_seed_cafe_category( 'Соусы', array(
            termburg_seed_cafe_item( 'Сырный / Горчичный / Кетчуп / Свит чили', 130 ),
            termburg_seed_cafe_item( 'Устричный соус / Барбекю / Блю чиз / Шрирача', 130 ),
        ) ),
        termburg_seed_cafe_category( 'Кофе', array(
            termburg_seed_cafe_item( 'Эспрессо', 190 ),
            termburg_seed_cafe_item( 'Двойной эспрессо', 290 ),
            termburg_seed_cafe_item( 'Американо', 240 ),
            termburg_seed_cafe_item( 'Капучино', 290 ),
            termburg_seed_cafe_item( 'Латте', 310 ),
            termburg_seed_cafe_item( 'Глясе', 340 ),
            termburg_seed_cafe_item( 'Раф', 290 ),
            termburg_seed_cafe_item( 'Флэт уайт', 310 ),
        ) ),
        termburg_seed_cafe_category( 'Чай (стакан 0,4л)', array(
            termburg_seed_cafe_item( 'Ассам', 290 ),
            termburg_seed_cafe_item( 'Сенча', 290 ),
            termburg_seed_cafe_item( 'Чай для бани', 290 ),
            termburg_seed_cafe_item( 'Пуэр', 290 ),
            termburg_seed_cafe_item( 'Да Хун Пао', 290 ),
            termburg_seed_cafe_item( 'Эрл Грей', 290 ),
            termburg_seed_cafe_item( 'Жасминовый', 290 ),
            termburg_seed_cafe_item( 'Те Гуань Инь', 290 ),
            termburg_seed_cafe_item( 'Молочный улун', 290 ),
            termburg_seed_cafe_item( 'Наглый фрукт', 290 ),
            termburg_seed_cafe_item( 'Отдых', 290 ),
        ) ),
        termburg_seed_cafe_category( 'Чай авторский (чайник)', array(
            termburg_seed_cafe_item( 'Хвойный чай', 420 ),
            termburg_seed_cafe_item( 'Облепиховый', 420 ),
            termburg_seed_cafe_item( 'Имбирный с мёдом', 420 ),
            termburg_seed_cafe_item( 'Клюква-лимон', 420 ),
            termburg_seed_cafe_item( 'Апельсин-розмарин', 420 ),
            termburg_seed_cafe_item( 'Яблоко-тимьян-корица', 420 ),
        ) ),
        termburg_seed_cafe_category( 'Напитки 0,4л', array(
            termburg_seed_cafe_item( 'Добрый кола Ж/Б', 240 ),
            termburg_seed_cafe_item( 'Добрый лимон-лайм Ж/Б', 240 ),
            termburg_seed_cafe_item( 'Добрый апельсин Ж/Б', 240 ),
            termburg_seed_cafe_item( 'Яблоко, мультик, персик, вишня, груша', 180 ),
            termburg_seed_cafe_item( 'Nestle Pure Life (негазированная)', 180 ),
            termburg_seed_cafe_item( 'Nestle Pure Life (газированная)', 180 ),
            termburg_seed_cafe_item( 'Квас', 260 ),
            termburg_seed_cafe_item( 'Лимонад', 240 ),
            termburg_seed_cafe_item( 'Коктейль банщика', 240 ),
        ) ),
        termburg_seed_cafe_category( 'Домашние лимонады 1л', array(
            termburg_seed_cafe_item( 'Классический', 630 ),
            termburg_seed_cafe_item( 'Клубника-лимон', 630 ),
            termburg_seed_cafe_item( 'Облепиха-апельсин', 630 ),
            termburg_seed_cafe_item( 'Коктейль банщика', 630 ),
        ) ),
        termburg_seed_cafe_category( 'Коктейли', array(
            termburg_seed_cafe_item( 'Смузи клубника-банан', 440 ),
            termburg_seed_cafe_item( 'Ванильный коктейль', 440 ),
            termburg_seed_cafe_item( 'Клубничный коктейль', 440 ),
            termburg_seed_cafe_item( 'Шоколадный коктейль', 440 ),
            termburg_seed_cafe_item( 'Мохито клубника', 430 ),
            termburg_seed_cafe_item( 'Мохито классика', 420 ),
        ) ),
        termburg_seed_cafe_category( 'Сок свежевыжатый 0,3л', array(
            termburg_seed_cafe_item( 'Апельсин', 460 ),
            termburg_seed_cafe_item( 'Грейпфрут', 460 ),
            termburg_seed_cafe_item( 'Сельдерей', 460 ),
            termburg_seed_cafe_item( 'Яблоко', 460 ),
            termburg_seed_cafe_item( 'Морковь', 430 ),
        ) ),
        termburg_seed_cafe_category( 'Разливное пиво 0,4л', array(
            termburg_seed_cafe_item( 'GB8 Лагер', 340 ),
            termburg_seed_cafe_item( 'GB8 Вайссе', 340 ),
            termburg_seed_cafe_item( 'Шлиц Хель', 360 ),
            termburg_seed_cafe_item( 'Пиво АНДЕГРАУНД СТАУТ (тёмное)', 360 ),
            termburg_seed_cafe_item( 'Пиво MILK OF AMNESIA-V. TROPIC (фруктовое)', 390 ),
            termburg_seed_cafe_item( 'Сидр', 390 ),
            termburg_seed_cafe_item( 'Нат Баттер', 390 ),
        ) ),
    );
}

function termburg_seed_faq_items() {
    return array(
        array( 'field_faq_q' => 'Что взять с собой?', 'field_faq_a' => 'Купальник или плавки, резиновые тапочки, полотенце. Для парных пригодится банная шапочка. Всё необходимое также можно купить на ресепшен.', 'field_faq_cat' => 'Первое посещение' ),
        array( 'field_faq_q' => 'Я первый раз в бане. С чего начать?', 'field_faq_a' => 'Начните с тёплого душа, затем посетите травяную парную или хаммам. Проведите там 5-7 минут, охладитесь в бассейне, отдохните 10-15 минут и повторите цикл.', 'field_faq_cat' => 'Первое посещение' ),
        array( 'field_faq_q' => 'Есть ли возрастные ограничения?', 'field_faq_a' => 'Дети до 6 лет включительно проходят по детскому безлимитному тарифу. Детям до 14 лет вход только в сопровождении взрослых.', 'field_faq_cat' => 'Первое посещение' ),
        array( 'field_faq_q' => 'Сколько стоит посещение?', 'field_faq_a' => 'Будни: взрослый билет от 540 ₽ за 1 час. Выходные: взрослый билет от 760 ₽ за 1 час. Детский тариф до 6 лет включительно - 270 ₽.', 'field_faq_cat' => 'Билеты и оплата' ),
        array( 'field_faq_q' => 'На сколько времени рассчитан билет?', 'field_faq_a' => 'Есть билеты на 1, 2, 3, 4 часа и безлимит на день. Можно продлить пребывание на ресепшен.', 'field_faq_cat' => 'Билеты и оплата' ),
        array( 'field_faq_q' => 'Какие способы оплаты принимаете?', 'field_faq_a' => 'Наличные, банковские карты, СБП и подарочные сертификаты Термбурга.', 'field_faq_cat' => 'Билеты и оплата' ),
        array( 'field_faq_q' => 'Что входит в стоимость билета?', 'field_faq_a' => 'Парные и сауны, бассейны, купели, зоны отдыха, шезлонги и групповые программы по расписанию. Дополнительно оплачиваются SPA-процедуры, индивидуальное парение, аренда полотенец и кафе.', 'field_faq_cat' => 'Услуги' ),
        array( 'field_faq_q' => 'Можно ли заказать индивидуальное парение?', 'field_faq_a' => 'Да, профессиональные банщики проводят индивидуальные программы с вениками. Запись доступна заранее на ресепшен или через сайт.', 'field_faq_cat' => 'Услуги' ),
        array( 'field_faq_q' => 'Есть ли у вас кафе?', 'field_faq_a' => 'Да, в комплексе работает кафе с горячими блюдами, закусками, напитками и десертами.', 'field_faq_cat' => 'Услуги' ),
        array( 'field_faq_q' => 'Можно ли с собой еду и напитки?', 'field_faq_a' => 'Проносить свою еду и напитки не разрешается. В комплексе есть кафе и питьевая вода.', 'field_faq_cat' => 'Правила' ),
        array( 'field_faq_q' => 'Есть ли противопоказания для посещения?', 'field_faq_a' => 'Парные не рекомендуются при острых воспалениях, высоком давлении, беременности без консультации врача, онкологии, эпилепсии и после недавних операций.', 'field_faq_cat' => 'Правила' ),
        array( 'field_faq_q' => 'Можно ли фотографировать?', 'field_faq_a' => 'Съёмка в общих зонах ограничена из уважения к приватности гостей. Фото можно делать в специально отведённых местах.', 'field_faq_cat' => 'Правила' ),
        array( 'field_faq_q' => 'Где вы находитесь?', 'field_faq_a' => 'Мы находимся по адресу: Красноярский край, г. Зеленогорск, ул. Парковая, 23.', 'field_faq_cat' => 'Как добраться' ),
        array( 'field_faq_q' => 'Есть ли парковка?', 'field_faq_a' => 'Информация о парковке появится вместе с точной схемой проезда перед открытием комплекса.', 'field_faq_cat' => 'Как добраться' ),
    );
}

function termburg_seed_schedule_events() {
    $all_days = 'Понедельник, Вторник, Среда, Четверг, Пятница, Суббота, Воскресенье';

    return array(
        array( 'field_se_name' => 'Аквааэробика', 'field_se_day' => 'Понедельник, Среда, Пятница', 'field_se_time' => '10:00', 'field_se_dur' => '45 мин', 'field_se_type' => 'free', 'field_se_price' => '', 'field_se_desc' => 'Групповые занятия аквааэробикой в бассейне', 'field_se_loc' => '', 'field_se_instructor' => '', 'field_se_hl' => 0 ),
        array( 'field_se_name' => 'Суставная гимнастика', 'field_se_day' => 'Пятница', 'field_se_time' => '10:00', 'field_se_dur' => '60 мин', 'field_se_type' => 'free', 'field_se_price' => '', 'field_se_desc' => 'Бережная гимнастика для подвижности суставов и укрепления связок', 'field_se_loc' => '', 'field_se_instructor' => '', 'field_se_hl' => 0 ),
        array( 'field_se_name' => 'Пихтовый настил в Сибирской парной', 'field_se_day' => 'Четверг', 'field_se_time' => '14:00', 'field_se_dur' => '120 мин', 'field_se_type' => 'special', 'field_se_price' => '', 'field_se_desc' => 'Ароматная процедура с пихтовым настилом в Сибирской парной.', 'field_se_loc' => '', 'field_se_instructor' => '', 'field_se_hl' => 1 ),
        array( 'field_se_name' => 'Бесплатное коллективное парение', 'field_se_day' => $all_days, 'field_se_time' => '11:00', 'field_se_dur' => '10 мин', 'field_se_type' => 'free', 'field_se_price' => '', 'field_se_desc' => 'Коллективное парение от мастеров Термбурга, включено в стоимость посещения', 'field_se_loc' => '', 'field_se_instructor' => '', 'field_se_hl' => 0 ),
        array( 'field_se_name' => 'Йога', 'field_se_day' => 'Вторник', 'field_se_time' => '12:00', 'field_se_dur' => '60 мин', 'field_se_type' => 'free', 'field_se_price' => '', 'field_se_desc' => 'Занятие йогой для гармонии тела и духа', 'field_se_loc' => '', 'field_se_instructor' => '', 'field_se_hl' => 0 ),
        array( 'field_se_name' => 'Йога', 'field_se_day' => 'Четверг', 'field_se_time' => '12:00', 'field_se_dur' => '60 мин', 'field_se_type' => 'free', 'field_se_price' => '', 'field_se_desc' => 'Занятие йогой для гармонии тела и духа', 'field_se_loc' => '', 'field_se_instructor' => '', 'field_se_hl' => 0 ),
        array( 'field_se_name' => 'Коллективное платное парение с травами и контрастом', 'field_se_day' => $all_days, 'field_se_time' => '12:30', 'field_se_dur' => '25-30 мин', 'field_se_type' => 'paid', 'field_se_price' => 450, 'field_se_desc' => 'Коллективное парение с натуральными травами и ледяным контрастом в два захода', 'field_se_loc' => '', 'field_se_instructor' => '', 'field_se_hl' => 0 ),
        array( 'field_se_name' => 'Бесплатное коллективное парение', 'field_se_day' => $all_days, 'field_se_time' => '14:00', 'field_se_dur' => '10 мин', 'field_se_type' => 'free', 'field_se_price' => '', 'field_se_desc' => 'Коллективное парение от мастеров Термбурга, включено в стоимость посещения', 'field_se_loc' => '', 'field_se_instructor' => '', 'field_se_hl' => 0 ),
        array( 'field_se_name' => 'Коллективное платное парение с травами и контрастом', 'field_se_day' => $all_days, 'field_se_time' => '15:30', 'field_se_dur' => '25-30 мин', 'field_se_type' => 'paid', 'field_se_price' => 450, 'field_se_desc' => 'Коллективное парение с натуральными травами и ледяным контрастом в два захода', 'field_se_loc' => '', 'field_se_instructor' => '', 'field_se_hl' => 0 ),
        array( 'field_se_name' => 'Бесплатное коллективное парение', 'field_se_day' => $all_days, 'field_se_time' => '17:00', 'field_se_dur' => '10 мин', 'field_se_type' => 'free', 'field_se_price' => '', 'field_se_desc' => 'Коллективное парение от мастеров Термбурга, включено в стоимость посещения', 'field_se_loc' => '', 'field_se_instructor' => '', 'field_se_hl' => 0 ),
        array( 'field_se_name' => 'Коллективное платное парение с травами и контрастом', 'field_se_day' => $all_days, 'field_se_time' => '18:30', 'field_se_dur' => '25-30 мин', 'field_se_type' => 'paid', 'field_se_price' => 450, 'field_se_desc' => 'Коллективное парение с натуральными травами и ледяным контрастом в два захода', 'field_se_loc' => '', 'field_se_instructor' => '', 'field_se_hl' => 0 ),
        array( 'field_se_name' => 'Бесплатное коллективное парение', 'field_se_day' => $all_days, 'field_se_time' => '20:00', 'field_se_dur' => '10 мин', 'field_se_type' => 'free', 'field_se_price' => '', 'field_se_desc' => 'Коллективное парение от мастеров Термбурга, включено в стоимость посещения', 'field_se_loc' => '', 'field_se_instructor' => '', 'field_se_hl' => 0 ),
        array( 'field_se_name' => 'Коллективное платное парение с травами и контрастом', 'field_se_day' => $all_days, 'field_se_time' => '21:00', 'field_se_dur' => '25-30 мин', 'field_se_type' => 'paid', 'field_se_price' => 450, 'field_se_desc' => 'Коллективное парение с натуральными травами и ледяным контрастом в два захода', 'field_se_loc' => '', 'field_se_instructor' => '', 'field_se_hl' => 0 ),
    );
}
