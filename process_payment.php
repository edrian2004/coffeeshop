<?php
include "db_connect.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $customerName = $_POST['customerName'];
    $paymentMethod = $_POST['paymentMethod'];
    $totalAmount = $_POST['totalAmount'];
    $cart = json_decode($_POST['cart'], true);

    try {
        $pdo->beginTransaction();

        // Insert into orders
        $stmt = $pdo->prepare("INSERT INTO orders (customer_name, payment_method, total_amount) VALUES (?,?,?)");
        $stmt->execute([$customerName, $paymentMethod, $totalAmount]);
        $orderId = $pdo->lastInsertId();

        // Insert order items
        $stmtItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, size, quantity, price, subtotal) VALUES (?,?,?,?,?,?)");
        foreach ($cart as $item) {
            $stmtItem->execute([
                $orderId,
                $item['id'],
                $item['size'],
                $item['qty'],
                $item['price'],
                $item['subtotal']
            ]);
        }

        $pdo->commit();
        echo json_encode(["status" => "success", "message" => "Order saved successfully!"]);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
}
