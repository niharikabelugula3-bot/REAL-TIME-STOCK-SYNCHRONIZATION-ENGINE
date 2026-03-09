<?php
require_once 'db.php';

header('Content-Type: application/json');

try {
    $stmt = $pdo->query("SELECT * FROM stocks ORDER BY symbol ASC");
    $stocks = $stmt->fetchAll();

    // calculate top gainers and losers
    $gainersStmt = $pdo->query("SELECT symbol, name, price_change FROM stocks ORDER BY price_change DESC LIMIT 3");
    $gainers = $gainersStmt->fetchAll();

    $losersStmt = $pdo->query("SELECT symbol, name, price_change FROM stocks ORDER BY price_change ASC LIMIT 3");
    $losers = $losersStmt->fetchAll();

    // an overall trend indicator
    $totalChangeStmt = $pdo->query("SELECT SUM(price_change) as total_change FROM stocks");
    $totalChange = $totalChangeStmt->fetchColumn();
    $trend = $totalChange > 0 ? 'BULLISH' : 'BEARISH';
    
    // search simulated
    $searchedStmt = $pdo->query("SELECT symbol, name FROM stocks ORDER BY RAND() LIMIT 2");
    $searched = $searchedStmt->fetchAll();

    echo json_encode([
        'status' => 'success',
        'data' => $stocks,
        'analytics' => [
            'top_gainers' => $gainers,
            'top_losers' => $losers,
            'most_searched' => $searched,
            'market_trend' => $trend
        ]
    ]);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Failed to fetch stock data']);
}
?>
