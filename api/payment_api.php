<?php
/**
 * GiftZone - Payment API
 * Stripe payment gateway integration (test/sandbox mode)
 * Handles order creation and payment processing
 */
require_once __DIR__ . '/../functions.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$payment_method = sanitize_input($_POST['payment_method'] ?? 'stripe');

try {
    // Begin transaction
    $pdo->beginTransaction();

    // Get cart items
    $stmt = $pdo->prepare("
        SELECT c.*, g.title, g.price, g.stock
        FROM cart c
        JOIN gift_cards g ON c.gift_card_id = g.id
        WHERE c.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($cart_items)) {
        throw new Exception('Your cart is empty.');
    }

    // Calculate total and verify stock
    $total = 0;
    foreach ($cart_items as $item) {
        if ($item['quantity'] > $item['stock']) {
            throw new Exception("'{$item['title']}' does not have enough stock.");
        }
        $total += $item['price'] * $item['quantity'];
    }

    // Simulate Stripe payment processing
    // In production, this would call the Stripe API:
    // \Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);
    // $charge = \Stripe\Charge::create([...]);
    $transaction_id = 'txn_' . bin2hex(random_bytes(12));
    $payment_status = 'completed'; // Simulated success

    // Create order
    $order_number = generate_order_number();
    $stmt = $pdo->prepare("
        INSERT INTO orders (user_id, order_number, total_amount, payment_status, payment_method, transaction_id)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$user_id, $order_number, $total, $payment_status, $payment_method, $transaction_id]);
    $order_id = $pdo->lastInsertId();

    // Create order items and generate card codes
    foreach ($cart_items as $item) {
        $card_code = generate_card_code();
        $stmt = $pdo->prepare("
            INSERT INTO order_items (order_id, gift_card_id, quantity, unit_price, recipient_name, recipient_email, personal_message, card_code, delivery_status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'sent')
        ");
        $stmt->execute([
            $order_id,
            $item['gift_card_id'],
            $item['quantity'],
            $item['price'],
            $item['recipient_name'],
            $item['recipient_email'],
            $item['personal_message'],
            $card_code
        ]);

        // Update stock
        $stmt = $pdo->prepare("UPDATE gift_cards SET stock = stock - ? WHERE id = ?");
        $stmt->execute([$item['quantity'], $item['gift_card_id']]);
    }

    // Clear cart
    $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
    $stmt->execute([$user_id]);

    // Commit transaction
    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Payment processed successfully!',
        'order_number' => $order_number,
        'transaction_id' => $transaction_id,
        'total' => format_price($total),
        'redirect' => 'order_confirmation.php?order=' . urlencode($order_number)
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
