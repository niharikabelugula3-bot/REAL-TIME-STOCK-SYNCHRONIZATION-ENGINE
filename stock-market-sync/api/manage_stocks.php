<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

// Security check: Only admins can manage stocks
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
    exit;
}

$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    if ($action === 'add') {
        $stmt = $pdo->prepare("INSERT INTO stocks (symbol, name, current_price, price_change, market_status, cheapest_seller, stores_available) VALUES (?, ?, ?, ?, ?, ?, ?)");
        try {
            $stmt->execute([
                $data['symbol'],
                $data['name'],
                $data['current_price'],
                $data['price_change'] ?? 0,
                $data['market_status'] ?? 'OPEN',
                $data['cheapest_seller'],
                $data['stores_available']
            ]);
            echo json_encode(['status' => 'success', 'message' => 'Stock added successfully']);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
        }
    } elseif ($action === 'edit') {
        $stmt = $pdo->prepare("UPDATE stocks SET name = ?, current_price = ?, price_change = ?, market_status = ?, cheapest_seller = ?, stores_available = ? WHERE symbol = ?");
        try {
            $stmt->execute([
                $data['name'],
                $data['current_price'],
                $data['price_change'],
                $data['market_status'],
                $data['cheapest_seller'],
                $data['stores_available'],
                $data['symbol']
            ]);
            echo json_encode(['status' => 'success', 'message' => 'Stock updated successfully']);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
        }
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM stocks WHERE symbol = ?");
        try {
            $stmt->execute([$data['symbol']]);
            echo json_encode(['status' => 'success', 'message' => 'Stock deleted successfully']);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
        }
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}
?>
