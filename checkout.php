<?php
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/variants.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: shop.php');
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Invalid or expired security token. Please reload the page and try again.');
    header('Location: shop.php#checkout-section');
    exit;
}

if (!is_logged_in()) {
    set_flash('error', 'Please sign in to your account before completing checkout.');
    header('Location: login.php?redirect=shop.php%23checkout-section');
    exit;
}

$user_id        = (int)$_SESSION['user_id'];
$address        = trim($_POST['address'] ?? '');
$payment_method = (($_POST['payment_method'] ?? 'cod') === 'card') ? 'card' : 'cod';
$cart_raw       = $_POST['cart_json'] ?? '[]';
$cart_data      = json_decode($cart_raw, true);

if (mb_strlen($address) < 8) {
    set_flash('error', 'Please provide a complete shipping address (minimum 8 characters).');
    header('Location: shop.php#checkout-section');
    exit;
}

$card_last4 = '';
if ($payment_method === 'card') {
    $card_name   = trim($_POST['card_name'] ?? '');
    $card_digits = preg_replace('/\D+/', '', (string)($_POST['card_number'] ?? ''));
    $card_expiry = trim($_POST['card_expiry'] ?? '');
    $card_cvv    = preg_replace('/\D+/', '', (string)($_POST['card_cvv'] ?? ''));

    if (mb_strlen($card_name) < 2 || strlen($card_digits) < 13 || strlen($card_digits) > 19 || !preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $card_expiry) || strlen($card_cvv) < 3 || strlen($card_cvv) > 4) {
        set_flash('error', 'Please enter valid Credit / Debit Card details (name, 13–19 digit card number, MM/YY expiry, and 3–4 digit CVV).');
        header('Location: shop.php#checkout-section');
        exit;
    }
    $card_last4 = substr($card_digits, -4);
}

if (!is_array($cart_data) || count($cart_data) === 0) {
    set_flash('error', 'Your shopping bag is empty. Add at least one hoodie before checking out.');
    header('Location: shop.php');
    exit;
}

// Merge duplicate cart lines (same product + color + size) and total the quantity per
// product so split cart lines cannot bypass stock validation
$cart_lines        = [];
$merged_quantities = [];
foreach ($cart_data as $entry) {
    if (!is_array($entry)) {
        continue;
    }
    $pid   = (int)($entry['product_id'] ?? 0);
    $qty   = (int)($entry['quantity'] ?? 0);
    $color = trim((string)($entry['color'] ?? ''));
    $size  = trim((string)($entry['size'] ?? ''));
    if ($pid <= 0 || $qty <= 0) {
        continue;
    }
    $line_key = $pid . '|' . $color . '|' . $size;
    if (!isset($cart_lines[$line_key])) {
        $cart_lines[$line_key] = [
            'product_id' => $pid,
            'color'      => $color,
            'size'       => $size,
            'quantity'   => 0,
        ];
    }
    $cart_lines[$line_key]['quantity'] += $qty;
    if (!isset($merged_quantities[$pid])) {
        $merged_quantities[$pid] = 0;
    }
    $merged_quantities[$pid] += $qty;
}

if (count($cart_lines) === 0) {
    set_flash('error', 'No valid items found in your shopping bag.');
    header('Location: shop.php');
    exit;
}

if (!$conn->begin_transaction()) {
    set_flash('error', 'Unable to initialize checkout transaction. Please try again.');
    header('Location: shop.php#checkout-section');
    exit;
}

try {
    $product_rows = [];

    $prodStmt = $conn->prepare("SELECT product_id, name, price, stock, colors, sizes FROM products WHERE product_id = ? FOR UPDATE");
    if (!$prodStmt) {
        throw new RuntimeException('Failed to prepare product lookup.');
    }

    foreach ($merged_quantities as $pid => $qty) {
        $prodStmt->bind_param('i', $pid);
        if (!$prodStmt->execute()) {
            $prodStmt->close();
            throw new RuntimeException('Failed to query product inventory.');
        }
        $res  = $prodStmt->get_result();
        $prod = $res ? $res->fetch_assoc() : null;
        if ($res) {
            $res->free();
        }

        if (!$prod) {
            $prodStmt->close();
            $conn->rollback();
            set_flash('error', 'One of the selected items is no longer available.');
            header('Location: shop.php');
            exit;
        }

        $available_stock = (int)$prod['stock'];
        if ($available_stock < $qty) {
            $prodStmt->close();
            $conn->rollback();
            set_flash('error', 'Insufficient stock for "' . $prod['name'] . '" (Available: ' . $available_stock . ', Requested: ' . $qty . ').');
            header('Location: shop.php');
            exit;
        }

        $product_rows[$pid] = $prod;
    }
    $prodStmt->close();

    // Validate each line's color / size against what the product actually offers
    $validated_items = [];
    $subtotal = 0.0;

    foreach ($cart_lines as $line) {
        $prod     = $product_rows[$line['product_id']];
        $color_ok = in_array($line['color'], product_color_options($prod), true);
        $size_ok  = in_array($line['size'], product_size_options($prod), true);

        if (!$color_ok || !$size_ok) {
            $conn->rollback();
            set_flash('error', 'The color or size chosen for "' . $prod['name'] . '" is no longer valid. Please remove it from your bag and add it again.');
            header('Location: shop.php');
            exit;
        }

        $unit_price = (float)$prod['price'];
        $subtotal  += $unit_price * $line['quantity'];
        $validated_items[] = [
            'product_id' => $line['product_id'],
            'quantity'   => $line['quantity'],
            'price'      => $unit_price,
            'color'      => $line['color'],
            'size'       => $line['size'],
        ];
    }

    $shipping     = ($subtotal >= 10000.0) ? 0.0 : 350.0;
    $total_amount = $subtotal + $shipping;

    $orderStmt = $conn->prepare("INSERT INTO orders (user_id, total_amount, address, status) VALUES (?, ?, ?, 'Pending')");
    if (!$orderStmt) {
        throw new RuntimeException('Failed to prepare order insert.');
    }
    $orderStmt->bind_param('ids', $user_id, $total_amount, $address);
    if (!$orderStmt->execute()) {
        $orderStmt->close();
        throw new RuntimeException('Failed to create order record.');
    }
    $order_id = (int)$conn->insert_id;
    $orderStmt->close();
    if ($order_id <= 0) {
        throw new RuntimeException('Invalid order identifier generated.');
    }

    $itemStmt  = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price, selected_color, selected_size) VALUES (?, ?, ?, ?, ?, ?)");
    $stockStmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE product_id = ? AND stock >= ?");
    if (!$itemStmt || !$stockStmt) {
        if ($itemStmt) $itemStmt->close();
        if ($stockStmt) $stockStmt->close();
        throw new RuntimeException('Failed to prepare order line statements.');
    }

    foreach ($validated_items as $vi) {
        $itemStmt->bind_param('iiidss', $order_id, $vi['product_id'], $vi['quantity'], $vi['price'], $vi['color'], $vi['size']);
        if (!$itemStmt->execute()) {
            $itemStmt->close();
            $stockStmt->close();
            throw new RuntimeException('Failed to insert order line item.');
        }

        $stockStmt->bind_param('iii', $vi['quantity'], $vi['product_id'], $vi['quantity']);
        if (!$stockStmt->execute() || $stockStmt->affected_rows <= 0) {
            $itemStmt->close();
            $stockStmt->close();
            throw new RuntimeException('Stock update affected 0 rows for product #' . $vi['product_id'] . '.');
        }
    }
    $itemStmt->close();
    $stockStmt->close();

    if (!$conn->commit()) {
        throw new RuntimeException('Failed to commit order transaction.');
    }

    $method_note = ($payment_method === 'card')
        ? 'via Credit / Debit Card (•••• ' . $card_last4 . ')'
        : 'via Cash on Delivery';
    set_flash('success', 'Order #' . $order_id . ' placed successfully ' . $method_note . '! Total: ' . format_pkr($total_amount) . '.');
    header('Location: shop.php?order_placed=1');
    exit;
} catch (Throwable $ex) {
    $conn->rollback();
    set_flash('error', 'Unable to process your order right now. Please try again.');
    header('Location: shop.php#checkout-section');
    exit;
}
