<?php
    /**
     * Termburg Checkout API
     * Creates WooCommerce order and redirects to YooKassa payment
     */

    add_action("rest_api_init", function() {

        // Create order and get payment URL
        register_rest_route("termburg/v1", "/checkout/create", array(
            "methods" => "POST",
            "callback" => "termburg_create_order",
            "permission_callback" => "__return_true",
        ));

        // Get order status
        register_rest_route("termburg/v1", "/checkout/status/(?P<id>\d+)", array(
            "methods" => "GET",
            "callback" => "termburg_order_status",
            "permission_callback" => "__return_true",
        ));

        // List user orders
        register_rest_route("termburg/v1", "/checkout/orders", array(
            "methods" => "GET",
            "callback" => "termburg_user_orders",
            "permission_callback" => "__return_true",
        ));

        // Attach a paid guest order to an authenticated customer.
        register_rest_route("termburg/v1", "/checkout/claim", array(
            "methods" => "POST",
            "callback" => "termburg_claim_order",
            "permission_callback" => "__return_true",
        ));
    });

    add_filter("woocommerce_get_return_url", "termburg_checkout_use_order_return_url", 10, 2);
    add_filter("woocommerce_get_cancel_order_url", "termburg_checkout_use_order_cancel_url", 10, 2);
    add_filter("woocommerce_get_cancel_order_url_raw", "termburg_checkout_use_order_cancel_url", 10, 2);
    add_action("template_redirect", "termburg_checkout_handle_yookassa_return_url");

    function termburg_checkout_use_order_return_url($return_url, $order) {
        if ($order instanceof WC_Order) {
            $custom_return_url = $order->get_meta("_termburg_return_url");
            if ($custom_return_url) {
                return esc_url_raw($custom_return_url);
            }
        }

        return $return_url;
    }

    function termburg_checkout_use_order_cancel_url($cancel_url, $order) {
        if ($order instanceof WC_Order) {
            return esc_url_raw(termburg_checkout_build_cancel_url($order));
        }

        return $cancel_url;
    }

    function termburg_checkout_handle_yookassa_return_url() {
        $request_path = isset($_SERVER["REQUEST_URI"])
            ? wp_parse_url(wp_unslash($_SERVER["REQUEST_URI"]), PHP_URL_PATH)
            : "";

        if (trim((string) $request_path, "/") !== "yookassa/returnUrl") {
            return;
        }

        $order_key = isset($_GET["yookassa-order-id"])
            ? sanitize_text_field(wp_unslash($_GET["yookassa-order-id"]))
            : "";

        if (!$order_key || !function_exists("wc_get_order_id_by_order_key")) {
            wp_safe_redirect(home_url("/"));
            exit;
        }

        $order_id = wc_get_order_id_by_order_key($order_key);
        $order = $order_id ? wc_get_order($order_id) : false;

        if (!$order instanceof WC_Order) {
            wp_safe_redirect(home_url("/"));
            exit;
        }

        if ($order->is_paid() || in_array($order->get_status(), array("processing", "completed"), true)) {
            wp_safe_redirect(termburg_checkout_build_return_url($order));
            exit;
        }

        wp_safe_redirect(home_url("/"));
        exit;
    }

    add_action('admin_menu', 'termburg_register_test_payment_admin_page');

    function termburg_register_test_payment_admin_page() {
        if (!current_user_can('manage_woocommerce') && !current_user_can('manage_options')) {
            return;
        }

        add_submenu_page(
            'woocommerce',
            'Тестовая оплата Termburg',
            'Тестовая оплата',
            'manage_woocommerce',
            'termburg-test-payment',
            'termburg_render_test_payment_admin_page'
        );
    }

    function termburg_render_test_payment_admin_page() {
        if (!current_user_can('manage_woocommerce') && !current_user_can('manage_options')) {
            wp_die(esc_html__('Sorry, you are not allowed to access this page.', 'default'));
        }

        if (isset($_POST['termburg_test_payment_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['termburg_test_payment_nonce'])), 'termburg_test_payment_settings')) {
            $enabled = isset($_POST['tb_admin_skip_payment']) ? '1' : '0';
            update_option('options_tb_admin_skip_payment', $enabled);
            echo '<div class="notice notice-success is-dismissible"><p>Настройка сохранена.</p></div>';
        }

        $enabled = termburg_admin_skip_payment_enabled();
        ?>
        <div class="wrap">
            <h1>Тестовая оплата Termburg</h1>
            <p>Этот режим нужен для проверки заказов, писем и генерации сертификатов без перехода в ЮKassa.</p>

            <form method="post">
                <?php wp_nonce_field('termburg_test_payment_settings', 'termburg_test_payment_nonce'); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">Тестовая оплата для админа</th>
                        <td>
                            <label>
                                <input type="checkbox" name="tb_admin_skip_payment" value="1" <?php checked($enabled); ?> />
                                Включить
                            </label>
                            <p class="description">
                                Если включено, заказы администраторов и менеджеров WooCommerce сразу переходят в processing без ЮKassa.
                                Для обычных покупателей оплата не меняется.
                            </p>
                        </td>
                    </tr>
                </table>
                <?php submit_button('Сохранить'); ?>
            </form>
        </div>
        <?php
    }

    function termburg_create_order($request) {
        $params = $request->get_json_params();

        $product_name = sanitize_text_field(isset($params["name"]) ? $params["name"] : "");
        $amount = floatval(isset($params["amount"]) ? $params["amount"] : 0);
        $quantity = max(1, intval(isset($params["quantity"]) ? $params["quantity"] : 1));
        $adults = max(0, intval(isset($params["adults"]) ? $params["adults"] : 0));
        $children = max(0, intval(isset($params["children"]) ? $params["children"] : 0));
        $email = sanitize_email(isset($params["email"]) ? $params["email"] : "");
    $phone = sanitize_text_field(isset($params["phone"]) ? $params["phone"] : "");
    $name = sanitize_text_field(isset($params["customerName"]) ? $params["customerName"] : "");
    $requires_visit_ticket = !empty($params["requires_visit_ticket"]);
    $visit_ticket_amount = floatval(isset($params["visit_ticket_amount"]) ? $params["visit_ticket_amount"] : 0);
    $visit_ticket_date = sanitize_text_field(isset($params["visit_ticket_date"]) ? $params["visit_ticket_date"] : "");
    $visit_ticket_tariff = sanitize_text_field(isset($params["visit_ticket_tariff"]) ? $params["visit_ticket_tariff"] : "");
        $purchase_date = termburg_checkout_normalize_limit_date(isset($params["visitDate"]) ? $params["visitDate"] : "");
        if (!$purchase_date) {
            $purchase_date = current_time("Y-m-d");
        }

    if (empty($product_name) || $amount <= 0) {
        return new WP_REST_Response(array("error" => "Product name and amount required"), 400);
    }

    if ($requires_visit_ticket && ($visit_ticket_amount <= 0 || $amount <= $visit_ticket_amount || empty($visit_ticket_date) || empty($visit_ticket_tariff))) {
        return new WP_REST_Response(array("error" => "Для дополнительной услуги обязателен оплачиваемый входной билет"), 400);
    }

        if (termburg_checkout_is_group_promo($product_name)) {
            if ($quantity !== 3 || ($adults + $children) !== 3 || $adults < 1) {
                return new WP_REST_Response(array(
                    "code" => "invalid_group_promo_quantity",
                    "error" => "Акционный тариф доступен ровно на 3 гостей, минимум один гость должен быть взрослым",
                ), 400);
            }

            $expected_amount = termburg_checkout_get_group_promo_expected_amount($product_name, $adults, $children);
            if ($expected_amount !== null && abs($amount - $expected_amount) > 0.01) {
                return new WP_REST_Response(array(
                    "code" => "invalid_group_promo_amount",
                    "error" => "Некорректная сумма акционного тарифа",
                    "expected" => $expected_amount,
                ), 400);
            }
        }

        $is_certificate_order = !empty($params["cert_design"]) || termburg_checkout_contains($product_name, "сертификат");
        if ($is_certificate_order && !termburg_is_valid_certificate_amount($amount)) {
            return new WP_REST_Response(array("error" => "Сумма сертификата должна быть от 1 000 ₽ и кратна 500 ₽"), 400);
        }

        if (empty($email)) {
            return new WP_REST_Response(array("error" => "Укажите email для получения чека"), 400);
        }

        if (!class_exists("WC_Order") || !function_exists("wc_create_order")) {
            return new WP_REST_Response(array("error" => "WooCommerce not available"), 500);
        }

        $transaction_limit = termburg_checkout_get_transaction_limit($purchase_date);
        if ($transaction_limit !== null && termburg_checkout_get_transaction_count($purchase_date) >= $transaction_limit) {
            return new WP_REST_Response(array(
                "code" => "transaction_limit_reached",
                "error" => "К сожалению, покупка на выбранную дату временно недоступна из-за высокой нагрузки. Попробуйте выбрать другую дату или обратитесь к администратору.",
                "date" => $purchase_date,
            ), 429);
        }

        $line_items = termburg_checkout_normalize_line_items(
            isset($params["line_items"]) ? $params["line_items"] : array(),
            $product_name,
            $amount,
            $quantity
        );
        $line_items_total = termburg_checkout_line_items_total($line_items);
        if (abs($line_items_total - $amount) > 0.01) {
            return new WP_REST_Response(array(
                "code" => "invalid_line_items_total",
                "error" => "Сумма позиций чека не совпадает с суммой заказа",
                "expected" => $amount,
                "actual" => $line_items_total,
            ), 400);
        }

        // Create order
        $order = wc_create_order();
        if (is_wp_error($order)) {
            return new WP_REST_Response(array("error" => $order->get_error_message()), 500);
        }
        $order_key = $order->get_order_key();
        $return_url = termburg_checkout_build_return_url($order);

        foreach ($line_items as $line_index => $line) {
            $product_id = termburg_find_or_create_product($line["name"], $line["price"]);
            $item = new WC_Order_Item_Product();
            $product = $product_id ? wc_get_product($product_id) : null;
            if ($product) {
                $item->set_product($product);
            }

            $line_total = round($line["price"] * $line["quantity"], 2);
            $item->set_name($line["name"]);
            $item->set_quantity($line["quantity"]);
            $item->set_subtotal($line_total);
            $item->set_total($line_total);
            if (!empty($line["duration"])) {
                $item->add_meta_data("Длительность", $line["duration"], true);
            }
            if ($requires_visit_ticket && $line_index === 0) {
                $item->add_meta_data("Входной билет обязателен", "Да", true);
                $item->add_meta_data("Стоимость входного билета", $visit_ticket_amount . " ₽", true);
                $item->add_meta_data("Дата входного билета", $visit_ticket_date, true);
                $item->add_meta_data("Тариф входного билета", $visit_ticket_tariff, true);
            }
            if ($line_index === 0) {
                termburg_checkout_add_certificate_meta_to_item($item, $params);
            }

            $order->add_item($item);
        }

        // Set billing info
        $order->set_billing_email($email);
        if ($phone) $order->set_billing_phone($phone);
        if ($name) {
            $parts = explode(" ", $name, 2);
            $order->set_billing_first_name($parts[0]);
            if (isset($parts[1])) $order->set_billing_last_name($parts[1]);
        }

        // Link to user if authenticated.
        // Main path: React auth token from localStorage.
        // Fallback: WP cookie auth from the open WP admin session.
        $user_id = termburg_get_user_from_token_checkout($request);
        if (!$user_id && get_current_user_id()) {
            $user_id = get_current_user_id();
        }
        if (!$user_id) {
            $user_id = termburg_get_wp_cookie_user_id_for_checkout();
        }

        if ($user_id) {
            $order->set_customer_id($user_id);
        }

        // Set payment method
        $gateway = termburg_get_yookassa_gateway();
        if ($gateway) {
            $order->set_payment_method($gateway->id);
            $order->set_payment_method_title($gateway->get_title());
        } else {
            $order->set_payment_method("yookassa_epl");
            $order->set_payment_method_title("YooKassa");
        }

        // Calculate totals
        $order->calculate_totals();

        // Generate UUID for Dolphin
        $uuid = wp_generate_uuid4();
        $order->update_meta_data("_custom_uuid", $uuid);
        $order->update_meta_data("_termburg_return_url", $return_url);
        $order->update_meta_data("_termburg_purchase_date", $purchase_date);

        // Save order
        $order->save();
        termburg_checkout_increment_transaction_count($purchase_date, $order->get_id());
        do_action("termburg_checkout_order_created", $order->get_id());

        // Admin test mode: create the order and trigger normal post-payment hooks
        // without redirecting to YooKassa. Guarded by a server flag and real WP caps.
        $admin_test_enabled = termburg_admin_skip_payment_enabled();
        $is_admin_test = $admin_test_enabled && termburg_checkout_user_can_admin_test($user_id);

        if ($is_admin_test) {
            $order->set_payment_method('admin_test');
            $order->set_payment_method_title('Тест администратора без оплаты');
            $order->update_meta_data('_termburg_admin_test_checkout', 1);
            $order->update_meta_data('_termburg_admin_test_user_id', $user_id);
            $order->save();

            // processing triggers termburg_maybe_send_cert_pdf()
            $order->update_status('processing', 'Тестовый заказ администратора: оплата пропущена.');

            return new WP_REST_Response(array(
                "orderId" => $order->get_id(),
                "orderKey" => $order_key,
                "uuid" => $uuid,
                "total" => $order->get_total(),
                "status" => $order->get_status(),
                "paymentUrl" => "",
                "adminTestMode" => true,
            ), 201);
        }

        // Get payment URL
        $payment_url = "";
        $gateway = termburg_get_yookassa_gateway();
        if ($gateway && method_exists($gateway, "process_payment")) {
            $result = $gateway->process_payment($order->get_id());
            if (isset($result["result"]) && $result["result"] === "success" && isset($result["redirect"])) {
                $payment_url = $result["redirect"];
            }
        }

        if (empty($payment_url)) {
            // Fallback: use WC checkout URL
            $payment_url = $order->get_checkout_payment_url();
        }

        return new WP_REST_Response(array(
            "orderId" => $order->get_id(),
            "orderKey" => $order_key,
            "uuid" => $uuid,
            "total" => $order->get_total(),
            "status" => $order->get_status(),
            "paymentUrl" => $payment_url,
        ), 201);
    }

    function termburg_order_status($request) {
        $order_id = intval($request->get_param("id"));
        $order = wc_get_order($order_id);

        if (!$order) {
            return new WP_REST_Response(array("error" => "Order not found"), 404);
        }

        if (!termburg_checkout_request_can_access_order($request, $order)) {
            return new WP_REST_Response(array("error" => "Unauthorized"), 401);
        }

        return new WP_REST_Response(array(
            "orderId" => $order->get_id(),
            "status" => $order->get_status(),
            "total" => $order->get_total(),
            "paymentMethod" => $order->get_payment_method_title(),
            "dateCreated" => $order->get_date_created() ? $order->get_date_created()->format("Y-m-d H:i:s") : null,
        ), 200);
    }

    function termburg_user_orders($request) {
        $user_id = termburg_get_user_from_token_checkout($request);
        if (!$user_id) {
            return new WP_REST_Response(array("error" => "Unauthorized"), 401);
        }

        $orders = wc_get_orders(array(
            "customer_id" => $user_id,
            "limit" => 20,
            "orderby" => "date",
            "order" => "DESC",
        ));

        $result = array();
        foreach ($orders as $order) {
            $items = array();
            foreach ($order->get_items() as $item) {
                $items[] = array(
                    "name" => $item->get_name(),
                    "quantity" => $item->get_quantity(),
                    "total" => $item->get_total(),
                );
            }

            $result[] = array(
                "orderId" => $order->get_id(),
                "status" => $order->get_status(),
                "total" => $order->get_total(),
                "items" => $items,
                "dateCreated" => $order->get_date_created() ? $order->get_date_created()->format("Y-m-d H:i:s") : null,
            );
        }

        return new WP_REST_Response($result, 200);
    }

    function termburg_claim_order($request) {
        $user_id = termburg_get_user_from_token_checkout($request);
        if (!$user_id) {
            return new WP_REST_Response(array("error" => "Unauthorized"), 401);
        }

        $params = $request->get_json_params();
        $order_id = intval(isset($params["orderId"]) ? $params["orderId"] : 0);
        $order_key = sanitize_text_field(isset($params["orderKey"]) ? $params["orderKey"] : "");
        $result = termburg_checkout_claim_order_for_user($order_id, $order_key, $user_id);

        if (is_wp_error($result)) {
            return new WP_REST_Response(array("error" => $result->get_error_message()), 400);
        }

        return new WP_REST_Response(array(
            "orderId" => $result->get_id(),
            "status" => $result->get_status(),
        ), 200);
    }

    function termburg_checkout_build_return_url($order) {
        return add_query_arg(array(
            "payment" => "success",
            "order_id" => $order->get_id(),
            "key" => $order->get_order_key(),
        ), home_url("/"));
    }

    function termburg_checkout_build_cancel_url($order) {
        return home_url("/");
    }

    function termburg_checkout_request_can_access_order($request, $order) {
        $order_key = sanitize_text_field($request->get_param("key"));
        if ($order_key && hash_equals($order->get_order_key(), $order_key)) {
            return true;
        }

        $user_id = termburg_get_user_from_token_checkout($request);
        if (!$user_id) return false;

        return intval($order->get_customer_id()) === intval($user_id)
            || user_can($user_id, "manage_woocommerce")
            || user_can($user_id, "manage_options");
    }

    function termburg_checkout_get_claimable_order($order_id, $order_key, $email) {
        $order = wc_get_order($order_id);
        if (!$order) {
            return new WP_Error("termburg_order_not_found", "Order not found");
        }

        if (!$order_key || !hash_equals($order->get_order_key(), $order_key)) {
            return new WP_Error("termburg_invalid_order_key", "Invalid order key");
        }

        if (!in_array($order->get_status(), array("processing", "completed"), true)) {
            return new WP_Error("termburg_order_not_paid", "Order payment is not confirmed");
        }

        $billing_email = sanitize_email($order->get_billing_email());
        if (!$billing_email || strtolower($billing_email) !== strtolower(sanitize_email($email))) {
            return new WP_Error("termburg_order_email_mismatch", "Order email does not match account email");
        }

        return $order;
    }

    function termburg_checkout_claim_order_for_user($order_id, $order_key, $user_id) {
        $user = get_userdata($user_id);
        if (!$user) {
            return new WP_Error("termburg_user_not_found", "User not found");
        }

        $order = termburg_checkout_get_claimable_order($order_id, $order_key, $user->user_email);
        if (is_wp_error($order)) return $order;

        $customer_id = intval($order->get_customer_id());
        if ($customer_id && $customer_id !== intval($user_id)) {
            return new WP_Error("termburg_order_already_claimed", "Order already belongs to another account");
        }

        if (!$customer_id) {
            $order->set_customer_id($user_id);
            $order->save();
        }

        return $order;
    }

    function termburg_emoji_to_hex($str) {
        if (empty($str)) return "";
        // Если уже hex через запятую — возвращаем как есть
        if (preg_match('/^[a-f0-9,\s-]+$/i', $str)) return $str;
        $codes = array();
        $len = mb_strlen($str, "UTF-8");
        for ($i = 0; $i < $len; $i++) {
            $ch = mb_substr($str, $i, 1, "UTF-8");
            $ord = mb_ord($ch, "UTF-8");
            // Пропускаем обычные ASCII/пробелы/VS16 (fe0f) — Twemoji даёт качественный результат без них
            if ($ord && $ord > 0x1000 && $ord !== 0xfe0f && $ord !== 0x200d) {
                $codes[] = dechex($ord);
            }
        }
        return implode(",", array_slice($codes, 0, 4));
    }

    function termburg_is_valid_certificate_amount($amount) {
        $amount_int = intval(round(floatval($amount)));

        return abs(floatval($amount) - $amount_int) < 0.001
            && $amount_int >= 1000
            && $amount_int <= 99999999
            && $amount_int % 500 === 0;
    }

    function termburg_checkout_normalize_line_items($raw_items, $fallback_name, $fallback_amount, $fallback_quantity = 1) {
        $items = array();

        if (is_array($raw_items)) {
            foreach ($raw_items as $raw_item) {
                if (!is_array($raw_item)) {
                    continue;
                }

                $name = sanitize_text_field(isset($raw_item["name"]) ? $raw_item["name"] : "");
                $price = isset($raw_item["price"]) ? round(floatval($raw_item["price"]), 2) : 0;
                $quantity = max(1, intval(isset($raw_item["quantity"]) ? $raw_item["quantity"] : 1));
                $duration = sanitize_text_field(isset($raw_item["duration"]) ? $raw_item["duration"] : "");
                $kind = sanitize_key(isset($raw_item["kind"]) ? $raw_item["kind"] : "");

                if ($name === "" || $price <= 0) {
                    continue;
                }

                $items[] = array(
                    "name" => $name,
                    "price" => $price,
                    "quantity" => $quantity,
                    "duration" => $duration,
                    "kind" => $kind,
                );
            }
        }

        if (empty($items)) {
            $items[] = array(
                "name" => sanitize_text_field($fallback_name),
                "price" => round(floatval($fallback_amount), 2),
                "quantity" => 1,
                "duration" => "",
                "kind" => "",
            );
        }

        return $items;
    }

    function termburg_checkout_line_items_total($items) {
        $total = 0;
        foreach (is_array($items) ? $items : array() as $item) {
            $total += round(floatval($item["price"]) * max(1, intval($item["quantity"])), 2);
        }

        return round($total, 2);
    }

    function termburg_checkout_add_certificate_meta_to_item($item, $params) {
        $cert_design = sanitize_text_field(isset($params["cert_design"]) ? $params["cert_design"] : "");
        if (!$cert_design) {
            return;
        }

        $item->add_meta_data("cert_design", $cert_design, true);
        $item->add_meta_data("cert_occasion", sanitize_text_field(isset($params["cert_occasion"]) ? $params["cert_occasion"] : ""), true);
        $item->add_meta_data("cert_recipient", sanitize_text_field(isset($params["cert_recipient"]) ? $params["cert_recipient"] : ""), true);
        $item->add_meta_data("cert_recipient_phone", sanitize_text_field(isset($params["cert_recipient_phone"]) ? $params["cert_recipient_phone"] : ""), true);
        $item->add_meta_data("cert_wish", sanitize_textarea_field(isset($params["cert_wish"]) ? $params["cert_wish"] : ""), true);
        $item->add_meta_data("cert_color", sanitize_text_field(isset($params["cert_color"]) ? $params["cert_color"] : "emerald"), true);

        $front_b64 = isset($params["cert_front_image"]) ? $params["cert_front_image"] : "";
        $back_b64  = isset($params["cert_back_image"])  ? $params["cert_back_image"]  : "";
        if ($front_b64 || $back_b64) {
            $upload_dir = wp_upload_dir();
            $src_dir = $upload_dir["basedir"] . "/termburg-certs/source";
            if (!is_dir($src_dir)) wp_mkdir_p($src_dir);
            $ts = time() . "-" . wp_rand(1000, 9999);

            $save_b64 = function($b64, $filename) use ($src_dir) {
                if (!$b64) return "";
                if (preg_match('#^data:image/(png|jpeg);base64,(.+)$#', $b64, $m)) {
                    $data = base64_decode($m[2]);
                    if ($data === false) return "";
                    $path = $src_dir . "/" . $filename;
                    file_put_contents($path, $data);
                    return $path;
                }
                return "";
            };

            $front_path = $save_b64($front_b64, "cert-{$ts}-front.png");
            $back_path  = $save_b64($back_b64,  "cert-{$ts}-back.png");
            if ($front_path) $item->add_meta_data("cert_front_image_path", $front_path, true);
            if ($back_path)  $item->add_meta_data("cert_back_image_path",  $back_path,  true);
        }

        $emoji_raw = isset($params["cert_emoji"]) ? $params["cert_emoji"] : "";
        $emoji_hex = termburg_emoji_to_hex($emoji_raw);
        $item->add_meta_data("cert_emoji", $emoji_hex, true);
    }

    function termburg_checkout_contains($haystack, $needle) {
        if (function_exists('mb_stripos')) {
            return mb_stripos($haystack, $needle, 0, 'UTF-8') !== false;
        }

        return stripos($haystack, $needle) !== false;
    }

    function termburg_checkout_is_group_promo($product_name) {
        return termburg_checkout_contains($product_name, "Акция")
            && (
                termburg_checkout_contains($product_name, "2 взрослых")
                || termburg_checkout_contains($product_name, "со мной")
            );
    }

    function termburg_checkout_get_group_promo_expected_amount($product_name, $adults, $children) {
        $slot = termburg_checkout_find_group_promo_pricing_slot($product_name);
        if (!$slot) {
            return null;
        }

        $adult_price = isset($slot["adult_price"]) ? floatval($slot["adult_price"]) : 0;
        $child_price = termburg_checkout_get_child_under6_price();
        if ($adult_price <= 0 || $child_price <= 0) {
            return null;
        }

        return $adult_price * max(0, intval($adults)) + $child_price * max(0, intval($children));
    }

    function termburg_checkout_get_child_under6_price() {
        $value = null;
        if (function_exists("get_field")) {
            $value = get_field("tb_child_under6", "option");
        }
        if ($value === null || $value === "") {
            $value = get_option("options_tb_child_under6", 0);
        }

        return max(0, floatval($value));
    }

    function termburg_checkout_find_group_promo_pricing_slot($product_name) {
        $groups = array();
        if (function_exists("get_field")) {
            $groups[] = get_field("tb_weekday_pricing", "option");
            $groups[] = get_field("tb_weekend_pricing", "option");
        }

        foreach ($groups as $rows) {
            if (!is_array($rows)) {
                continue;
            }

            foreach ($rows as $row) {
                if (!is_array($row) || empty($row["name"]) || !termburg_checkout_is_group_promo($row["name"])) {
                    continue;
                }

                if (termburg_checkout_contains($product_name, $row["name"])) {
                    return $row;
                }
            }
        }

        return null;
    }

    function termburg_checkout_normalize_limit_date($date) {
        $date = sanitize_text_field((string) $date);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return "";
        }

        list($year, $month, $day) = array_map('intval', explode('-', $date));
        return checkdate($month, $day, $year) ? $date : "";
    }

    function termburg_checkout_get_transaction_limit($date) {
        $date = termburg_checkout_normalize_limit_date($date);
        if (!$date) {
            return null;
        }

        $rows = array();
        if (function_exists('get_field')) {
            $rows = get_field('tb_transaction_limits', 'option');
        }
        if (!is_array($rows)) {
            $rows = get_option('options_tb_transaction_limits', array());
        }
        if (!is_array($rows)) {
            return null;
        }

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $row_date = termburg_checkout_normalize_limit_date(isset($row['date']) ? $row['date'] : '');
            $limit = isset($row['limit']) ? intval($row['limit']) : 0;
            if ($row_date === $date && $limit > 0) {
                return $limit;
            }
        }

        return null;
    }

    function termburg_checkout_transaction_count_key($date) {
        return 'termburg_transaction_count_' . termburg_checkout_normalize_limit_date($date);
    }

    function termburg_checkout_get_transaction_count($date) {
        $key = termburg_checkout_transaction_count_key($date);
        if ($key === 'termburg_transaction_count_') {
            return 0;
        }

        return max(0, intval(get_option($key, 0)));
    }

    function termburg_checkout_increment_transaction_count($date, $order_id) {
        $date = termburg_checkout_normalize_limit_date($date);
        if (!$date || !$order_id) {
            return;
        }

        $order = wc_get_order($order_id);
        if ($order instanceof WC_Order && $order->get_meta('_termburg_transaction_limit_counted')) {
            return;
        }

        $key = termburg_checkout_transaction_count_key($date);
        $count = termburg_checkout_get_transaction_count($date) + 1;
        update_option($key, $count, false);

        if ($order instanceof WC_Order) {
            $order->update_meta_data('_termburg_transaction_limit_counted', 1);
            $order->save();
        }
    }

    function termburg_find_or_create_product($name, $price) {
        // Search existing product
        $products = wc_get_products(array(
            "limit" => 1,
            "s" => $name,
            "status" => "publish",
        ));

        if (!empty($products)) {
            return $products[0]->get_id();
        }

        // Use generic "Запись" product (ID 3882 from old site)
        $generic = wc_get_product(3882);
        if ($generic) return 3882;

        $generic_products = wc_get_products(array(
            "limit" => 1,
            "s" => "Online order Termburg",
            "status" => "publish",
        ));
        if (!empty($generic_products)) {
            return $generic_products[0]->get_id();
        }

        if (!class_exists('WC_Product_Simple')) return null;

        $product = new WC_Product_Simple();
        $product->set_name('Online order Termburg');
        $product->set_status('publish');
        $product->set_catalog_visibility('hidden');
        $product->set_virtual(true);
        $product->set_regular_price(max(1, floatval($price)));
        $product->set_price(max(1, floatval($price)));

        $product_id = $product->save();

        return $product_id ? $product_id : null;
    }

    function termburg_get_yookassa_gateway() {
        if (!function_exists('WC') || !WC() || !WC()->payment_gateways()) {
            return null;
        }

        $payment_gateways = WC()->payment_gateways();
        $available_gateways = $payment_gateways->get_available_payment_gateways();
        $all_gateways = $payment_gateways->payment_gateways();
        $gateways = array_merge(
            is_array($all_gateways) ? $all_gateways : array(),
            is_array($available_gateways) ? $available_gateways : array()
        );

        foreach (array('yookassa_epl', 'yookassa') as $gateway_id) {
            if (isset($gateways[$gateway_id])) {
                return $gateways[$gateway_id];
            }
        }

        foreach ($gateways as $gateway) {
            if (!is_object($gateway) || empty($gateway->id)) continue;

            $id = strtolower((string) $gateway->id);
            $title = method_exists($gateway, 'get_title') ? strtolower((string) $gateway->get_title()) : '';
            if (strpos($id, 'yookassa') !== false || strpos($title, 'yookassa') !== false || strpos($title, 'kassa') !== false) {
                return $gateway;
            }
        }

        return null;
    }

    function termburg_checkout_user_can_admin_test($user_id) {
        if (!$user_id) return false;

        return user_can($user_id, 'manage_woocommerce') || user_can($user_id, 'manage_options');
    }

    function termburg_admin_skip_payment_enabled() {
        if (defined('TERMBURG_ADMIN_SKIP_PAYMENT') && TERMBURG_ADMIN_SKIP_PAYMENT) {
            return true;
        }

        $value = null;
        if (function_exists('get_field')) {
            $value = get_field('tb_admin_skip_payment', 'option');
        }

        if ($value === null || $value === '') {
            $value = get_option('options_tb_admin_skip_payment', '');
        }

        return in_array($value, array(true, 1, '1', 'yes', 'on'), true);
    }

    function termburg_get_wp_cookie_user_id_for_checkout() {
        if (!function_exists('wp_validate_auth_cookie')) return false;
        if (empty($_COOKIE) || !is_array($_COOKIE)) return false;

        foreach ($_COOKIE as $name => $value) {
            if (strpos($name, 'wordpress_logged_in_') !== 0) continue;

            $user_id = wp_validate_auth_cookie($value, 'logged_in');
            if ($user_id) return $user_id;
        }

        return false;
    }

    function termburg_get_user_from_token_checkout($request) {
        $auth = $request->get_header("authorization");
        if (!$auth || strpos($auth, "Bearer ") !== 0) return false;

        $token = substr($auth, 7);
        $parts = explode(".", $token);
        if (count($parts) !== 2) return false;

        $secret = defined("AUTH_KEY") ? AUTH_KEY : "termburg-secret-key-2026";
        $expected_sig = hash_hmac("sha256", $parts[0], $secret);
        if (!hash_equals($expected_sig, $parts[1])) return false;

        $json = base64_decode(strtr($parts[0], "-_", "+/"));
        $payload = json_decode($json, true);
        if (!$payload || !isset($payload["user_id"]) || !isset($payload["exp"])) return false;
        if ($payload["exp"] < time()) return false;

        return $payload["user_id"];
    }
