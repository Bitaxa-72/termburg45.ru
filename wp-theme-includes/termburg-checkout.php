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
});

add_filter("woocommerce_get_return_url", "termburg_checkout_use_order_return_url", 10, 2);

function termburg_checkout_use_order_return_url($return_url, $order) {
    if ($order instanceof WC_Order) {
        $custom_return_url = $order->get_meta("_termburg_return_url");
        if ($custom_return_url) {
            return esc_url_raw($custom_return_url);
        }
    }

    return $return_url;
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
    $return_url = esc_url_raw(isset($params["returnUrl"]) ? $params["returnUrl"] : home_url("/account"));
    $purchase_date = termburg_checkout_normalize_limit_date(isset($params["visitDate"]) ? $params["visitDate"] : "");
    if (!$purchase_date) {
        $purchase_date = current_time("Y-m-d");
    }

    if (empty($product_name) || $amount <= 0) {
        return new WP_REST_Response(array("error" => "Product name and amount required"), 400);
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

    if (!class_exists("WC_Order")) {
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

    // Find or create product
    $product_id = termburg_find_or_create_product($product_name, $amount);
    if (!$product_id) {
        return new WP_REST_Response(array("error" => "Failed to create product"), 500);
    }

    // Create order
    $order = wc_create_order();

    // Add line item with correct price
    $item = new WC_Order_Item_Product();
    $product = wc_get_product($product_id);
    if ($product) {
        $item->set_product($product);
    }
    $item->set_name($product_name);
    $item->set_quantity($quantity);
    // The frontend sends amount as the final line total, not a unit price.
    $item->set_subtotal($amount);
    $item->set_total($amount);
    $order->add_item($item);

    // Set billing info
    $order->set_billing_email($email);
    if ($phone) $order->set_billing_phone($phone);
    if ($name) {
        $parts = explode(" ", $name, 2);
        $order->set_billing_first_name($parts[0]);
        if (isset($parts[1])) $order->set_billing_last_name($parts[1]);
    }

    // Link to user if authenticated
    $user_id = termburg_get_user_from_token_checkout($request);
    if ($user_id) {
        $order->set_customer_id($user_id);
    }

    // Set payment method
    $order->set_payment_method("yookassa_epl");
    $order->set_payment_method_title("ЮKassa");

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

    // Get payment URL
    $payment_url = "";
    $available_gateways = WC()->payment_gateways->get_available_payment_gateways();
    if (isset($available_gateways["yookassa_epl"])) {
        $gateway = $available_gateways["yookassa_epl"];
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

    return null;
}

function termburg_is_valid_certificate_amount($amount) {
    $amount_int = intval(round(floatval($amount)));

    return abs(floatval($amount) - $amount_int) < 0.001
        && $amount_int >= 1000
        && $amount_int <= 99999999
        && $amount_int % 500 === 0;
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
