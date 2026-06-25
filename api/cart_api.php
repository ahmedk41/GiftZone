<?php
/**
 * GiftZone - Cart API
 * RESTful JSON API for cart operations (add/update/remove)
 * Called via jQuery AJAX
 */
require_once __DIR__ . '/../functions.php';

header('Content-Type: application/json');

// Check authentication
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in to manage your cart.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'add':
        $gift_card_id = intval($_POST['gift_card_id'] ?? 0);
        $quantity = max(1, intval($_POST['quantity'] ?? 1));
        $recipient_name = sanitize_input($_POST['recipient_name'] ?? '');
        $recipient_email = sanitize_input($_POST['recipient_email'] ?? '');
        $personal_message = sanitize_input($_POST['personal_message'] ?? '');

        // Verify the gift card exists and is active
        $stmt = $pdo->prepare("SELECT id, stock FROM gift_cards WHERE id = ? AND status = 'active'");
        $stmt->execute([$gift_card_id]);
        $card = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$card) {
            echo json_encode(['success' => false, 'message' => 'Gift card not found or unavailable.']);
            exit;
        }

        if ($quantity > $card['stock']) {
            echo json_encode(['success' => false, 'message' => 'Not enough stock available.']);
            exit;
        }

        // Check if already in cart — update quantity if so
        $stmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND gift_card_id = ?");
        $stmt->execute([$user_id, $gift_card_id]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            $new_qty = $existing['quantity'] + $quantity;
            if ($new_qty > $card['stock']) {
                $new_qty = $card['stock'];
            }
            $stmt = $pdo->prepare("UPDATE cart SET quantity = ?, recipient_name = ?, recipient_email = ?, personal_message = ? WHERE id = ?");
            $stmt->execute([$new_qty, $recipient_name, $recipient_email, $personal_message, $existing['id']]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO cart (user_id, gift_card_id, quantity, recipient_name, recipient_email, personal_message) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $gift_card_id, $quantity, $recipient_name, $recipient_email, $personal_message]);
        }

        $cart_count = get_cart_count();
        echo json_encode([
            'success' => true,
            'message' => 'Added to cart!',
            'cart_count' => $cart_count
        ]);
        break;

    case 'update':
        $cart_id = intval($_POST['cart_id'] ?? 0);
        $quantity = max(1, intval($_POST['quantity'] ?? 1));

        // Verify ownership
        $stmt = $pdo->prepare("
            SELECT c.id, g.stock, g.price
            FROM cart c
            JOIN gift_cards g ON c.gift_card_id = g.id
            WHERE c.id = ? AND c.user_id = ?
        ");
        $stmt->execute([$cart_id, $user_id]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$item) {
            echo json_encode(['success' => false, 'message' => 'Cart item not found.']);
            exit;
        }

        $quantity = min($quantity, $item['stock']);

        $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
        $stmt->execute([$quantity, $cart_id]);

        $cart_count = get_cart_count();
        $cart_total = get_cart_total();
        $item_total = $item['price'] * $quantity;

        echo json_encode([
            'success' => true,
            'quantity' => $quantity,
            'item_total' => number_format($item_total, 3) . ' ' . SITE_CURRENCY_SYMBOL,
            'cart_total' => number_format($cart_total, 3) . ' ' . SITE_CURRENCY_SYMBOL,
            'cart_count' => $cart_count
        ]);
        break;

    case 'remove':
        $cart_id = intval($_POST['cart_id'] ?? 0);

        // Verify ownership
        $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
        $stmt->execute([$cart_id, $user_id]);

        $cart_count = get_cart_count();
        $cart_total = get_cart_total();

        echo json_encode([
            'success' => true,
            'message' => 'Item removed from cart.',
            'cart_count' => $cart_count,
            'cart_total' => number_format($cart_total, 3) . ' ' . SITE_CURRENCY_SYMBOL
        ]);
        break;

    case 'count':
        echo json_encode([
            'success' => true,
            'cart_count' => get_cart_count(),
            'cart_total' => number_format(get_cart_total(), 3) . ' ' . SITE_CURRENCY_SYMBOL
        ]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
}
?>
