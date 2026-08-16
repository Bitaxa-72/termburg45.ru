<?php
/**
 * Simple week-by-week schedule editor for non-technical administrators.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function termburg_schedule_editor_capability() {
    return defined( 'TERMBURG_SCHEDULE_MANAGER_CAP' ) ? TERMBURG_SCHEDULE_MANAGER_CAP : 'termburg_manage_schedule';
}

function termburg_schedule_editor_can_manage() {
    return current_user_can( 'manage_options' ) || current_user_can( termburg_schedule_editor_capability() );
}

add_action( 'admin_menu', 'termburg_register_schedule_editor_page', 99990 );
add_action( 'admin_menu', 'termburg_schedule_editor_ensure_admin_submenu_item', 99999 );
add_action( 'adminmenu', 'termburg_schedule_editor_ensure_admin_submenu_item', 1 );
add_action( 'admin_footer', 'termburg_schedule_editor_ensure_admin_menu_dom_item' );
add_filter( 'parent_file', 'termburg_schedule_editor_parent_file' );
add_filter( 'submenu_file', 'termburg_schedule_editor_submenu_file' );
function termburg_register_schedule_editor_page() {
    if ( ! termburg_schedule_editor_can_manage() ) {
        return;
    }

    $capability = current_user_can( 'manage_options' ) ? 'manage_options' : termburg_schedule_editor_capability();

    $args = array(
        'Расписание',
        'Расписание',
        $capability,
        'termburg-schedule',
        'termburg_render_schedule_editor_page',
    );

    if ( current_user_can( 'manage_options' ) ) {
        add_submenu_page( 'termburg-settings', ...$args );
        return;
    }

    add_menu_page( ...array_merge( $args, array( 'dashicons-calendar-alt', 2 ) ) );
}

function termburg_schedule_editor_ensure_admin_submenu_item() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    global $submenu;
    if ( ! isset( $submenu['termburg-settings'] ) || ! is_array( $submenu['termburg-settings'] ) ) {
        return;
    }

    $schedule_item = null;
    foreach ( $submenu['termburg-settings'] as $index => $item ) {
        if ( isset( $item[2] ) && $item[2] === 'termburg-schedule' ) {
            $schedule_item = $item;
            unset( $submenu['termburg-settings'][ $index ] );
        }
    }

    if ( ! $schedule_item ) {
        $schedule_item = array(
            'Расписание',
            'manage_options',
            'termburg-schedule',
            'Расписание',
        );
    }

    $submenu['termburg-settings'] = array_values( $submenu['termburg-settings'] );
    $insert_at = count( $submenu['termburg-settings'] );
    foreach ( $submenu['termburg-settings'] as $index => $item ) {
        if ( isset( $item[2] ) && $item[2] === 'termburg-faq' ) {
            $insert_at = $index + 1;
            break;
        }
    }

    array_splice( $submenu['termburg-settings'], $insert_at, 0, array( $schedule_item ) );
}

function termburg_schedule_editor_is_current_page() {
    return is_admin()
        && isset( $_GET['page'] )
        && sanitize_key( wp_unslash( $_GET['page'] ) ) === 'termburg-schedule';
}

function termburg_schedule_editor_parent_file( $parent_file ) {
    return termburg_schedule_editor_is_current_page() ? 'termburg-settings' : $parent_file;
}

function termburg_schedule_editor_submenu_file( $submenu_file ) {
    return termburg_schedule_editor_is_current_page() ? 'termburg-schedule' : $submenu_file;
}

function termburg_schedule_editor_ensure_admin_menu_dom_item() {
    if ( ! current_user_can( 'manage_options' ) && ! current_user_can( termburg_schedule_editor_capability() ) ) {
        return;
    }
    ?>
    <script>
    (function() {
        function findTermburgMenu() {
            var items = document.querySelectorAll('#adminmenu li.menu-top');
            for (var i = 0; i < items.length; i++) {
                var item = items[i];
                var topLink = item.querySelector('a.menu-top');
                var name = item.querySelector('.wp-menu-name');
                var href = topLink ? topLink.getAttribute('href') || '' : '';
                var text = name ? name.textContent.replace(/\s+/g, ' ').trim() : '';
                if (href.indexOf('page=termburg-settings') !== -1 || text === 'Термбург') {
                    return item;
                }
            }
            return null;
        }

        function addScheduleItem() {
            var parent = findTermburgMenu();
            if (!parent) return;

            var submenu = parent.querySelector('.wp-submenu');
            if (!submenu || submenu.querySelector('a[href*="page=termburg-schedule"]')) {
                return;
            }

            var item = document.createElement('li');
            item.className = 'tb-admin-schedule-menu-item';

            var link = document.createElement('a');
            link.href = 'admin.php?page=termburg-schedule';
            link.textContent = 'Расписание';
            item.appendChild(link);

            var links = submenu.querySelectorAll('a');
            var inserted = false;
            for (var i = 0; i < links.length; i++) {
                var candidate = links[i];
                var href = candidate.getAttribute('href') || '';
                var text = candidate.textContent.replace(/\s+/g, ' ').trim();
                if (href.indexOf('page=termburg-faq') !== -1 || text === 'FAQ') {
                    candidate.parentNode.insertAdjacentElement('afterend', item);
                    inserted = true;
                    break;
                }
            }
            if (!inserted) {
                submenu.appendChild(item);
            }

            if (window.location.search.indexOf('page=termburg-schedule') !== -1) {
                item.classList.add('current');
                link.classList.add('current');
                link.setAttribute('aria-current', 'page');
                parent.classList.add('wp-has-current-submenu', 'wp-menu-open');
                parent.classList.remove('wp-not-current-submenu');
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', addScheduleItem);
        } else {
            addScheduleItem();
        }
        window.setTimeout(addScheduleItem, 100);
        window.setTimeout(addScheduleItem, 500);
    })();
    </script>
    <?php
}

function termburg_schedule_timezone() {
    return function_exists( 'wp_timezone' ) ? wp_timezone() : new DateTimeZone( 'Europe/Moscow' );
}

function termburg_schedule_date( $value ) {
    if ( ! is_string( $value ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
        return null;
    }

    $date = DateTimeImmutable::createFromFormat( '!Y-m-d', $value, termburg_schedule_timezone() );
    return $date && $date->format( 'Y-m-d' ) === $value ? $date : null;
}

function termburg_schedule_week_start( $value = '' ) {
    $date = termburg_schedule_date( $value );
    if ( ! $date ) {
        $date = termburg_schedule_date( current_time( 'Y-m-d' ) );
    }

    return $date->modify( '-' . ( intval( $date->format( 'N' ) ) - 1 ) . ' days' )->format( 'Y-m-d' );
}

function termburg_schedule_week_days( $week_start ) {
    $start = termburg_schedule_date( termburg_schedule_week_start( $week_start ) );
    $days = array();
    for ( $offset = 0; $offset < 7; $offset++ ) {
        $days[] = $start->modify( "+{$offset} days" )->format( 'Y-m-d' );
    }
    return $days;
}

function termburg_schedule_weekday_name( $date ) {
    $names = array( 1 => 'Понедельник', 'Вторник', 'Среда', 'Четверг', 'Пятница', 'Суббота', 'Воскресенье' );
    $parsed = termburg_schedule_date( $date );
    return $parsed ? $names[ intval( $parsed->format( 'N' ) ) ] : '';
}

function termburg_schedule_editor_weeks() {
    $weeks = get_option( 'termburg_schedule_weeks', array() );
    return is_array( $weeks ) ? $weeks : array();
}

function termburg_schedule_editor_event( $event, $week_start ) {
    if ( ! is_array( $event ) ) {
        return null;
    }

    $allowed_dates = termburg_schedule_week_days( $week_start );
    $date = isset( $event['date'] ) ? sanitize_text_field( $event['date'] ) : '';
    $time = isset( $event['time'] ) ? sanitize_text_field( $event['time'] ) : '';
    $name = isset( $event['name'] ) ? sanitize_text_field( $event['name'] ) : '';
    if ( ! in_array( $date, $allowed_dates, true ) || ! preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time ) || $name === '' ) {
        return null;
    }

    $type = isset( $event['type'] ) ? sanitize_key( $event['type'] ) : 'free';
    if ( ! in_array( $type, array( 'free', 'paid', 'special' ), true ) ) {
        $type = 'free';
    }

    $price = isset( $event['price'] ) && $event['price'] !== '' ? max( 0, intval( $event['price'] ) ) : null;

    return array(
        'id'          => ! empty( $event['id'] ) ? sanitize_key( $event['id'] ) : wp_generate_uuid4(),
        'date'        => $date,
        'time'        => $time,
        'name'        => $name,
        'duration'    => isset( $event['duration'] ) ? sanitize_text_field( $event['duration'] ) : '',
        'type'        => $type,
        'price'       => $price,
        'description' => isset( $event['description'] ) ? sanitize_textarea_field( $event['description'] ) : '',
        'location'    => isset( $event['location'] ) ? sanitize_text_field( $event['location'] ) : '',
        'instructor'  => isset( $event['instructor'] ) ? sanitize_text_field( $event['instructor'] ) : '',
        'highlight'   => ! empty( $event['highlight'] ),
    );
}

function termburg_schedule_editor_events( $events, $week_start ) {
    $clean = array();
    foreach ( is_array( $events ) ? $events : array() as $event ) {
        $item = termburg_schedule_editor_event( $event, $week_start );
        if ( $item ) {
            $clean[] = $item;
        }
    }

    usort( $clean, function ( $a, $b ) {
        return strcmp( $a['date'] . ' ' . $a['time'] . ' ' . $a['name'], $b['date'] . ' ' . $b['time'] . ' ' . $b['name'] );
    } );
    return $clean;
}

function termburg_schedule_editor_closed_days( $closed_days, $week_start ) {
    $allowed_dates = termburg_schedule_week_days( $week_start );
    $clean = array();

    foreach ( is_array( $closed_days ) ? $closed_days : array() as $date => $day ) {
        $date = sanitize_text_field( $date );
        if ( ! in_array( $date, $allowed_dates, true ) || empty( $day['closed'] ) ) {
            continue;
        }

        $message = isset( $day['message'] ) ? sanitize_text_field( $day['message'] ) : '';
        $clean[ $date ] = array(
            'closed'  => true,
            'message' => $message,
        );
    }

    return $clean;
}

function termburg_schedule_public_events() {
    $weeks = termburg_schedule_editor_weeks();
    $has_published_week = false;
    $events = array();
    $id = 1;

    foreach ( $weeks as $week ) {
        if ( ! is_array( $week ) || ( $week['status'] ?? '' ) !== 'published' ) {
            continue;
        }

        $has_published_week = true;
        foreach ( $week['closedDays'] ?? array() as $date => $day_settings ) {
            if ( empty( $day_settings['closed'] ) || ! termburg_schedule_date( $date ) ) {
                continue;
            }

            $day = termburg_schedule_weekday_name( $date );
            $message = ! empty( $day_settings['message'] ) ? $day_settings['message'] : 'Санитарный день';
            $events[] = array(
                'id'          => $id++,
                'date'        => $date,
                'name'        => $message,
                'title'       => $message,
                'time'        => '',
                'duration'    => '',
                'day'         => array( $day ),
                'weekdays'    => array( $day ),
                'type'        => 'closed',
                'description' => $message,
                'location'    => '',
                'instructor'  => '',
                'price'       => null,
                'isFree'      => true,
                'highlight'   => false,
                'closed'      => true,
                'sanitaryDay' => true,
            );
        }

        foreach ( $week['events'] ?? array() as $event ) {
            if ( ! is_array( $event ) || empty( $event['date'] ) || empty( $event['time'] ) || empty( $event['name'] ) ) {
                continue;
            }
            $day = termburg_schedule_weekday_name( $event['date'] );
            $price = isset( $event['price'] ) && $event['price'] !== null ? intval( $event['price'] ) : null;
            $type = $price && $price > 0 ? 'paid' : ( $event['type'] ?? 'free' );
            $events[] = array(
                'id'          => $id++,
                'date'        => $event['date'],
                'name'        => $event['name'],
                'title'       => $event['name'],
                'time'        => $event['time'],
                'duration'    => $event['duration'] ?? '',
                'day'         => array( $day ),
                'weekdays'    => array( $day ),
                'type'        => $type,
                'description' => $event['description'] ?? '',
                'location'    => $event['location'] ?? '',
                'instructor'  => $event['instructor'] ?? '',
                'price'       => $price,
                'isFree'      => ! ( $price && $price > 0 ),
                'highlight'   => ! empty( $event['highlight'] ),
            );
        }
    }

    if ( ! $has_published_week ) {
        return null;
    }

    usort( $events, function ( $a, $b ) {
        return strcmp( $a['date'] . ' ' . $a['time'], $b['date'] . ' ' . $b['time'] );
    } );
    return $events;
}

function termburg_schedule_template_from_event( $event ) {
    if ( ! is_array( $event ) || empty( $event['name'] ) ) {
        return null;
    }

    $type = isset( $event['type'] ) && in_array( $event['type'], array( 'free', 'paid', 'special' ), true ) ? $event['type'] : 'free';
    return array(
        'id'          => md5( wp_json_encode( $event ) ),
        'name'        => sanitize_text_field( $event['name'] ),
        'time'        => isset( $event['time'] ) ? sanitize_text_field( $event['time'] ) : '',
        'duration'    => isset( $event['duration'] ) ? sanitize_text_field( $event['duration'] ) : '',
        'type'        => $type,
        'price'       => isset( $event['price'] ) && $event['price'] !== '' ? max( 0, intval( $event['price'] ) ) : null,
        'description' => isset( $event['description'] ) ? sanitize_textarea_field( $event['description'] ) : '',
        'location'    => isset( $event['location'] ) ? sanitize_text_field( $event['location'] ) : '',
        'instructor'  => isset( $event['instructor'] ) ? sanitize_text_field( $event['instructor'] ) : '',
        'highlight'   => ! empty( $event['highlight'] ),
    );
}

function termburg_schedule_editor_templates() {
    $templates = array();
    $remember = function ( $event ) use ( &$templates ) {
        $template = termburg_schedule_template_from_event( $event );
        if ( ! $template ) {
            return;
        }
        $key = strtolower( $template['name'] . '|' . $template['time'] . '|' . $template['duration'] . '|' . $template['type'] . '|' . $template['price'] );
        $templates[ $key ] = $template;
    };

    if ( function_exists( 'get_field' ) ) {
        foreach ( (array) get_field( 'tb_schedule_events', 'option' ) as $event ) {
            $remember( $event );
        }
    }
    foreach ( termburg_schedule_editor_weeks() as $week ) {
        foreach ( $week['events'] ?? array() as $event ) {
            $remember( $event );
        }
    }

    uasort( $templates, function ( $a, $b ) {
        return strcmp( $a['time'] . ' ' . $a['name'], $b['time'] . ' ' . $b['name'] );
    } );
    return array_values( $templates );
}

function termburg_schedule_editor_legacy_week_events( $week_start ) {
    if ( ! function_exists( 'get_field' ) ) {
        return array();
    }

    $events = array();
    foreach ( (array) get_field( 'tb_schedule_events', 'option' ) as $event ) {
        if ( ! is_array( $event ) ) {
            continue;
        }
        $days = is_array( $event['day'] ?? '' )
            ? array_map( 'trim', $event['day'] )
            : array_map( 'trim', explode( ',', $event['day'] ?? '' ) );
        foreach ( termburg_schedule_week_days( $week_start ) as $date ) {
            if ( ! in_array( termburg_schedule_weekday_name( $date ), $days, true ) ) {
                continue;
            }
            $copy = $event;
            $copy['id'] = wp_generate_uuid4();
            $copy['date'] = $date;
            $events[] = $copy;
        }
    }

    return termburg_schedule_editor_events( $events, $week_start );
}

function termburg_schedule_editor_save_week( $week_start, $events, $status, $closed_days = array() ) {
    $weeks = termburg_schedule_editor_weeks();
    $weeks[ $week_start ] = array(
        'status'     => $status,
        'events'     => termburg_schedule_editor_events( $events, $week_start ),
        'closedDays' => termburg_schedule_editor_closed_days( $closed_days, $week_start ),
        'updatedAt'  => current_time( 'mysql' ),
    );
    update_option( 'termburg_schedule_weeks', $weeks, false );
}

function termburg_schedule_editor_copy_previous_week( $week_start ) {
    $weeks = termburg_schedule_editor_weeks();
    $start = termburg_schedule_date( $week_start );
    $previous_start = $start->modify( '-7 days' )->format( 'Y-m-d' );
    $previous = $weeks[ $previous_start ] ?? array();

    if ( empty( $previous['events'] ) ) {
        return false;
    }

    $events = array();
    $closed_days = array();
    foreach ( $previous['events'] as $event ) {
        $event_date = isset( $event['date'] ) ? termburg_schedule_date( $event['date'] ) : null;
        if ( ! $event_date ) {
            continue;
        }
        $copy = $event;
        $copy['id'] = wp_generate_uuid4();
        $copy['date'] = $event_date->modify( '+7 days' )->format( 'Y-m-d' );
        $events[] = $copy;
    }
    foreach ( $previous['closedDays'] ?? array() as $date => $day_settings ) {
        $closed_date = termburg_schedule_date( $date );
        if ( ! $closed_date || empty( $day_settings['closed'] ) ) {
            continue;
        }
        $copy_date = $closed_date->modify( '+7 days' )->format( 'Y-m-d' );
        $closed_days[ $copy_date ] = $day_settings;
    }
    termburg_schedule_editor_save_week( $week_start, $events, 'draft', $closed_days );
    return true;
}

function termburg_schedule_editor_format_date( $date, $format ) {
    $parsed = termburg_schedule_date( $date );
    return $parsed ? wp_date( $format, $parsed->getTimestamp(), termburg_schedule_timezone() ) : '';
}

function termburg_render_schedule_editor_page() {
    if ( ! termburg_schedule_editor_can_manage() ) {
        wp_die( 'Недостаточно прав для редактирования расписания.' );
    }

    $week_start = termburg_schedule_week_start( isset( $_REQUEST['week'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['week'] ) ) : '' );
    $notice = '';
    $notice_type = 'success';

    if ( $_SERVER['REQUEST_METHOD'] === 'POST' ) {
        check_admin_referer( 'termburg_schedule_editor', 'termburg_schedule_nonce' );
        $action = isset( $_POST['schedule_action'] ) ? sanitize_key( wp_unslash( $_POST['schedule_action'] ) ) : '';
        if ( $action === 'copy_previous' ) {
            if ( termburg_schedule_editor_copy_previous_week( $week_start ) ) {
                $notice = 'Прошлая неделя скопирована. Проверьте изменения и нажмите «Опубликовать расписание».';
            } else {
                $notice = 'В прошлой неделе пока нет сохраненных мероприятий.';
                $notice_type = 'warning';
            }
        }
        if ( $action === 'publish' ) {
            $raw = isset( $_POST['schedule_events'] ) ? wp_unslash( $_POST['schedule_events'] ) : '[]';
            $events = json_decode( $raw, true );
            $closed_raw = isset( $_POST['schedule_closed_days'] ) ? wp_unslash( $_POST['schedule_closed_days'] ) : '{}';
            $closed_days = json_decode( $closed_raw, true );
            termburg_schedule_editor_save_week( $week_start, is_array( $events ) ? $events : array(), 'published', is_array( $closed_days ) ? $closed_days : array() );
            $notice = 'Расписание опубликовано. Изменения уже видны на сайте.';
        }
    }

    $weeks = termburg_schedule_editor_weeks();
    $week = $weeks[ $week_start ] ?? array(
        'status' => 'draft',
        'events' => empty( $weeks ) ? termburg_schedule_editor_legacy_week_events( $week_start ) : array(),
    );
    $days = termburg_schedule_week_days( $week_start );
    $previous_week = termburg_schedule_date( $week_start )->modify( '-7 days' )->format( 'Y-m-d' );
    $next_week = termburg_schedule_date( $week_start )->modify( '+7 days' )->format( 'Y-m-d' );
    $config = array(
        'events'     => array_values( $week['events'] ?? array() ),
        'closedDays' => (object) ( $week['closedDays'] ?? array() ),
        'templates'  => termburg_schedule_editor_templates(),
    );
    ?>
    <div class="wrap tb-schedule-wrap">
        <h1>Расписание</h1>
        <p class="tb-lead">Заполните неделю, проверьте изменения и нажмите большую зеленую кнопку.</p>

        <?php if ( $notice ) : ?>
            <div class="notice notice-<?php echo esc_attr( $notice_type ); ?> is-dismissible"><p><?php echo esc_html( $notice ); ?></p></div>
        <?php endif; ?>

        <div class="tb-week-head">
            <a class="button tb-nav-link" href="<?php echo esc_url( add_query_arg( array( 'page' => 'termburg-schedule', 'week' => $previous_week ), admin_url( 'admin.php' ) ) ); ?>">← Предыдущая неделя</a>
            <div>
                <strong><?php echo esc_html( termburg_schedule_editor_format_date( $days[0], 'j F' ) . ' - ' . termburg_schedule_editor_format_date( $days[6], 'j F Y' ) ); ?></strong>
                <span class="tb-status <?php echo ( $week['status'] ?? '' ) === 'published' ? 'is-published' : ''; ?>">
                    <?php echo ( $week['status'] ?? '' ) === 'published' ? 'Опубликовано' : 'Не опубликовано'; ?>
                </span>
            </div>
            <a class="button tb-nav-link" href="<?php echo esc_url( add_query_arg( array( 'page' => 'termburg-schedule', 'week' => $next_week ), admin_url( 'admin.php' ) ) ); ?>">Следующая неделя →</a>
        </div>

        <form method="post" id="tb-schedule-form">
            <?php wp_nonce_field( 'termburg_schedule_editor', 'termburg_schedule_nonce' ); ?>
            <input type="hidden" name="week" value="<?php echo esc_attr( $week_start ); ?>">
            <input type="hidden" name="schedule_action" value="publish">
            <input type="hidden" name="schedule_events" id="tb-schedule-events" value="">
            <input type="hidden" name="schedule_closed_days" id="tb-schedule-closed-days" value="">

            <div class="tb-top-actions">
                <button type="submit" class="button button-secondary tb-copy-button" form="tb-copy-form">Скопировать прошлую неделю</button>
                <span id="tb-unsaved" class="tb-unsaved" hidden>Есть неопубликованные изменения</span>
                <button type="submit" class="button button-primary tb-publish">Опубликовать расписание</button>
            </div>

            <div class="tb-days">
                <?php foreach ( $days as $date ) : ?>
                    <section class="tb-day" data-date="<?php echo esc_attr( $date ); ?>">
                        <header>
                            <div>
                                <h2><?php echo esc_html( termburg_schedule_weekday_name( $date ) ); ?></h2>
                                <p><?php echo esc_html( termburg_schedule_editor_format_date( $date, 'j F' ) ); ?></p>
                            </div>
                            <button type="button" class="button tb-clear-day" data-date="<?php echo esc_attr( $date ); ?>">Очистить день</button>
                        </header>
                        <div class="tb-day-closed">
                            <label class="tb-check"><input type="checkbox" class="tb-closed-day" data-date="<?php echo esc_attr( $date ); ?>"> Санитарный день</label>
                            <input type="text" class="tb-closed-message" data-date="<?php echo esc_attr( $date ); ?>" placeholder="Текст плашки на сайте">
                        </div>
                        <div class="tb-event-list"></div>
                        <button type="button" class="button button-secondary tb-add-event" data-date="<?php echo esc_attr( $date ); ?>">+ Добавить мероприятие</button>
                    </section>
                <?php endforeach; ?>
            </div>
        </form>

        <form method="post" id="tb-copy-form">
            <?php wp_nonce_field( 'termburg_schedule_editor', 'termburg_schedule_nonce' ); ?>
            <input type="hidden" name="week" value="<?php echo esc_attr( $week_start ); ?>">
            <input type="hidden" name="schedule_action" value="copy_previous">
        </form>
    </div>

    <div class="tb-modal" id="tb-modal" hidden>
        <div class="tb-modal-card" role="dialog" aria-modal="true" aria-labelledby="tb-modal-title">
            <button type="button" class="tb-modal-close" id="tb-modal-close" aria-label="Закрыть">×</button>
            <h2 id="tb-modal-title">Добавить мероприятие</h2>
            <label class="tb-field">
                <span>Что будет?</span>
                <select id="tb-template"></select>
            </label>
            <label class="tb-field">
                <span>Во сколько?</span>
                <input type="time" id="tb-time" required>
            </label>
            <details class="tb-details" id="tb-details">
                <summary>Дополнительные настройки</summary>
                <label class="tb-field"><span>Название</span><input type="text" id="tb-name"></label>
                <label class="tb-field"><span>Длительность</span><input type="text" id="tb-duration" placeholder="Например: 15 мин"></label>
                <label class="tb-field"><span>Тип</span><select id="tb-type"><option value="free">Бесплатно</option><option value="paid">Платно</option><option value="special">Специальное</option></select></label>
                <label class="tb-field"><span>Цена, ₽</span><input type="number" id="tb-price" min="0"></label>
                <label class="tb-field"><span>Описание</span><textarea id="tb-description" rows="3"></textarea></label>
                <label class="tb-field"><span>Локация</span><input type="text" id="tb-location"></label>
                <label class="tb-field"><span>Ведущий / инструктор</span><input type="text" id="tb-instructor"></label>
                <label class="tb-check"><input type="checkbox" id="tb-highlight"> Выделить мероприятие</label>
            </details>
            <div class="tb-modal-actions">
                <button type="button" class="button" id="tb-modal-cancel">Отмена</button>
                <button type="button" class="button button-primary" id="tb-modal-save">Добавить</button>
            </div>
        </div>
    </div>

    <style>
        .tb-schedule-wrap{max-width:980px}.tb-lead{font-size:15px;color:#50575e}.tb-week-head,.tb-top-actions{display:flex;align-items:center;justify-content:space-between;gap:16px}.tb-week-head{margin:20px 0;padding:18px;background:#fff;border:1px solid #dcdcde;border-radius:12px;text-align:center}.tb-week-head strong{display:block;font-size:20px}.tb-status{display:inline-block;margin-top:7px;padding:3px 9px;border-radius:20px;background:#f0f0f1;color:#646970;font-size:12px}.tb-status.is-published{background:#e5f6e8;color:#14752a}.tb-top-actions{position:sticky;top:32px;z-index:5;margin:0 0 14px;padding:12px;background:#f0f0f1;border-radius:10px}.tb-publish{min-height:42px!important;padding:0 22px!important;background:#16833b!important;border-color:#16833b!important;font-weight:700}.tb-copy-button{font-weight:600}.tb-unsaved{color:#9a6700;font-weight:600}.tb-days{display:grid;gap:12px}.tb-day{padding:16px;background:#fff;border:1px solid #dcdcde;border-radius:12px}.tb-day.is-closed{border-color:#f59e0b;background:#fff8e6}.tb-day header{display:flex;align-items:center;justify-content:space-between;margin-bottom:12px}.tb-day h2{margin:0;font-size:19px}.tb-day p{margin:3px 0 0;color:#646970}.tb-day-closed{display:grid;grid-template-columns:auto 1fr;align-items:center;gap:10px;margin:-4px 0 12px;padding:10px 12px;background:#fff7ed;border:1px solid #fed7aa;border-radius:8px}.tb-day-closed .tb-check{margin:0;font-weight:600;color:#9a3412}.tb-day-closed input[type=text]{width:100%;max-width:none}.tb-event-list{display:grid;gap:8px;margin-bottom:10px}.tb-event{display:flex;align-items:center;gap:12px;padding:10px 12px;background:#f6f7f7;border-left:4px solid #72aee6;border-radius:7px}.tb-event.is-free{border-color:#3c9b52}.tb-event.is-special{border-color:#dba617}.tb-event-time{min-width:52px;font-size:16px;font-weight:700}.tb-event-name{flex:1;font-weight:600}.tb-event-badge{color:#646970;font-size:12px}.tb-event button{border:0;background:transparent;color:#2271b1;cursor:pointer}.tb-event .tb-delete{color:#b32d2e}.tb-empty{padding:8px 0;color:#8c8f94}.tb-modal{position:fixed;inset:0;z-index:100000;display:flex;align-items:center;justify-content:center;padding:20px;background:rgba(0,0,0,.42)}.tb-modal[hidden]{display:none}.tb-modal-card{position:relative;width:min(520px,100%);max-height:90vh;overflow:auto;padding:24px;background:#fff;border-radius:14px;box-shadow:0 20px 60px rgba(0,0,0,.25)}.tb-modal-card h2{margin-top:0}.tb-modal-close{position:absolute;top:10px;right:14px;border:0;background:transparent;color:#646970;font-size:28px;cursor:pointer}.tb-field{display:grid;gap:5px;margin:13px 0}.tb-field span{font-weight:600}.tb-field input,.tb-field select,.tb-field textarea{width:100%;max-width:none}.tb-details{margin-top:15px;padding-top:12px;border-top:1px solid #dcdcde}.tb-details summary{color:#2271b1;cursor:pointer;font-weight:600}.tb-check{display:block;margin:14px 0}.tb-modal-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:18px}@media(max-width:700px){.tb-week-head{display:grid}.tb-top-actions{position:static;display:grid}.tb-publish{order:-1}.tb-event{flex-wrap:wrap}.tb-event-name{min-width:calc(100% - 70px)}.tb-day-closed{grid-template-columns:1fr}}
    </style>
    <script>
    (() => {
        const config = <?php echo wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
        let events = Array.isArray(config.events) ? config.events : [];
        let closedDays = config.closedDays && typeof config.closedDays === 'object' && !Array.isArray(config.closedDays) ? {...config.closedDays} : {};
        let editingId = '';
        let editingDate = '';
        let dirty = false;
        const $ = (id) => document.getElementById(id);
        const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
        const fieldIds = ['time','name','duration','type','price','description','location','instructor'];

        function sync() {
            $('tb-schedule-events').value = JSON.stringify(events);
            $('tb-schedule-closed-days').value = JSON.stringify(closedDays);
            $('tb-unsaved').hidden = !dirty;
        }
        function markDirty() {
            dirty = true;
            sync();
        }
        function badge(event) {
            if (event.type === 'paid') return event.price ? `${event.price} ₽` : 'Платно';
            if (event.type === 'special') return 'Специальное';
            return 'Бесплатно';
        }
        function render() {
            document.querySelectorAll('.tb-day').forEach((day) => {
                const list = day.querySelector('.tb-event-list');
                const items = events.filter((event) => event.date === day.dataset.date).sort((a, b) => String(a.time).localeCompare(String(b.time)));
                const closed = closedDays[day.dataset.date] || {};
                day.classList.toggle('is-closed', Boolean(closed.closed));
                day.querySelector('.tb-closed-day').checked = Boolean(closed.closed);
                day.querySelector('.tb-closed-message').value = closed.message || '';
                list.innerHTML = items.length ? items.map((event) => `
                    <div class="tb-event is-${esc(event.type)}">
                        <span class="tb-event-time">${esc(event.time)}</span>
                        <span class="tb-event-name">${esc(event.name)}</span>
                        <span class="tb-event-badge">${esc(badge(event))}</span>
                        <button type="button" class="tb-edit" data-id="${esc(event.id)}">Изменить</button>
                        <button type="button" class="tb-delete" data-id="${esc(event.id)}">Удалить</button>
                    </div>`).join('') : '<div class="tb-empty">Мероприятий пока нет</div>';
                day.querySelector('.tb-clear-day').hidden = !items.length;
            });
            sync();
        }
        function fill(event) {
            fieldIds.forEach((id) => { $(`tb-${id}`).value = event[id] ?? ''; });
            $('tb-highlight').checked = Boolean(event.highlight);
        }
        function openModal(date, id = '') {
            editingDate = date;
            editingId = id;
            const event = events.find((item) => item.id === id) || {time:'',name:'',duration:'',type:'free',price:'',description:'',location:'',instructor:'',highlight:false};
            fill(event);
            $('tb-template').value = '';
            $('tb-details').open = Boolean(id);
            $('tb-modal-title').textContent = id ? 'Изменить мероприятие' : 'Добавить мероприятие';
            $('tb-modal-save').textContent = id ? 'Сохранить' : 'Добавить';
            $('tb-modal').hidden = false;
            $('tb-template').focus();
        }
        function closeModal() {
            $('tb-modal').hidden = true;
        }

        $('tb-template').innerHTML = '<option value="">Выберите готовое мероприятие</option>' +
            config.templates.map((item, index) => `<option value="${index}">${esc(item.time ? `${item.time} — ` : '')}${esc(item.name)}</option>`).join('') +
            '<option value="custom">Другое мероприятие</option>';
        $('tb-template').addEventListener('change', (event) => {
            if (event.target.value === '') return;
            if (event.target.value === 'custom') {
                $('tb-details').open = true;
                $('tb-name').focus();
                return;
            }
            const template = config.templates[Number(event.target.value)];
            if (template) fill(template);
        });
        document.addEventListener('click', (event) => {
            const add = event.target.closest('.tb-add-event');
            if (add) openModal(add.dataset.date);
            const edit = event.target.closest('.tb-edit');
            if (edit) openModal(events.find((item) => item.id === edit.dataset.id)?.date || '', edit.dataset.id);
            const remove = event.target.closest('.tb-delete');
            if (remove && confirm('Удалить мероприятие?')) {
                events = events.filter((item) => item.id !== remove.dataset.id);
                markDirty(); render();
            }
            const clear = event.target.closest('.tb-clear-day');
            if (clear && confirm('Удалить все мероприятия этого дня?')) {
                events = events.filter((item) => item.date !== clear.dataset.date);
                markDirty(); render();
            }
        });
        document.addEventListener('change', (event) => {
            const closed = event.target.closest('.tb-closed-day');
            if (!closed) return;
            const date = closed.dataset.date;
            if (closed.checked) {
                closedDays[date] = closedDays[date] || {};
                closedDays[date].closed = true;
                closedDays[date].message = closedDays[date].message || '';
            } else {
                delete closedDays[date];
            }
            markDirty(); render();
        });
        document.addEventListener('input', (event) => {
            const message = event.target.closest('.tb-closed-message');
            if (!message) return;
            const date = message.dataset.date;
            if (!closedDays[date]) closedDays[date] = {closed: false, message: ''};
            closedDays[date].message = message.value.trim();
            if (closedDays[date].closed || closedDays[date].message) {
                markDirty();
            }
        });
        $('tb-modal-save').addEventListener('click', () => {
            const item = {id: editingId || `event-${Date.now()}-${Math.random().toString(16).slice(2)}`,date:editingDate,highlight:$('tb-highlight').checked};
            fieldIds.forEach((id) => { item[id] = $(`tb-${id}`).value.trim(); });
            if (!item.name || !item.time) {
                alert('Выберите мероприятие и укажите время.');
                return;
            }
            if (editingId) events = events.map((event) => event.id === editingId ? item : event);
            else events.push(item);
            closeModal(); markDirty(); render();
        });
        $('tb-modal-close').addEventListener('click', closeModal);
        $('tb-modal-cancel').addEventListener('click', closeModal);
        $('tb-modal').addEventListener('click', (event) => { if (event.target === $('tb-modal')) closeModal(); });
        $('tb-schedule-form').addEventListener('submit', () => { sync(); dirty = false; });
        $('tb-copy-form').addEventListener('submit', (event) => { if (dirty && !confirm('Несохраненные изменения будут заменены прошлой неделей. Продолжить?')) event.preventDefault(); else dirty = false; });
        document.querySelectorAll('.tb-nav-link').forEach((link) => link.addEventListener('click', (event) => { if (dirty && !confirm('Уйти с недели без публикации изменений?')) event.preventDefault(); }));
        window.addEventListener('beforeunload', (event) => { if (dirty) { event.preventDefault(); event.returnValue = ''; } });
        render();
    })();
    </script>
    <?php
}
