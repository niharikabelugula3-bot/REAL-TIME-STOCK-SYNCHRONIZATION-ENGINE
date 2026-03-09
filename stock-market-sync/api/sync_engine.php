<?php
require_once 'db.php';
header('Content-Type: application/json');

try {
    $stmt = $pdo->query("SELECT id, current_price, price_change FROM stocks");
    $stocks = $stmt->fetchAll();

    foreach ($stocks as $stock) {
        // Simulate random market fluctuation between -5 and +5
        $fluctuation = (mt_rand(-500, 500) / 100);
        
        $new_price = max(0.01, $stock['current_price'] + $fluctuation);
        $new_price_change = $stock['price_change'] + $fluctuation;
        
        $updateStmt = $pdo->prepare("UPDATE stocks SET current_price = ?, price_change = ? WHERE id = ?");
        $updateStmt->execute([$new_price, $new_price_change, $stock['id']]);
    }

    echo json_encode(['status' => 'success', 'message' => 'Market data synchronized successfully']);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Sync failed: ' . $e->getMessage()]);
}
?>
