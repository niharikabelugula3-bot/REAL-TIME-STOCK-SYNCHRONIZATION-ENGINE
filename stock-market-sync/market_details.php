<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
require_once 'api/db.php';

$symbol = isset($_GET['symbol']) ? strtoupper(trim($_GET['symbol'])) : '';
$stock = null;

if ($symbol) {
    $stmt = $pdo->prepare("SELECT * FROM stocks WHERE symbol = ?");
    $stmt->execute([$symbol]);
    $stock = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (!$stock) {
    header("Location: dashboard.php");
    exit;
}

// Handle role-aware navigation
$userRole = $_SESSION['role'] ?? 'user';
$dashLink = ($userRole === 'admin') ? 'dashboard.php' : 'user_dashboard.php';

// Parse name & category
$rawName = $stock['name'];
$productName = $rawName;
$category = 'Misc';
if (preg_match('/^(.*?)\s*\((.*?)\)$/', $rawName, $m)) {
    $productName = trim($m[1]);
    $category    = trim($m[2]);
}

$price      = (float)$stock['current_price'];
$change     = (float)$stock['price_change'];
$pct        = ($price - $change) != 0 ? round(($change / ($price - $change)) * 100, 2) : 0;
$isUp       = $change >= 0;
$trendColor = $isUp ? '#00d68f' : '#ff4d6d';
$trendSign  = $isUp ? '+' : '';
$trendArrow = $isUp ? '▲' : '▼';

$weekLow  = round($price * 0.93, 2);
$weekHigh = round($price * 1.07, 2);
$monthLow = round($price * 0.87, 2);
$monthHigh= round($price * 1.13, 2);

$stores = (int)$stock['stores_available'];
$availScore = $stores > 100 ? 5 : ($stores > 50 ? 4 : ($stores > 20 ? 3 : ($stores > 10 ? 2 : 1)));
$stars = str_repeat('★', $availScore) . str_repeat('☆', 5 - $availScore);

$categoryEmojis = ['Hardware' => '🔧', 'Electronics' => '💻', 'Clothes' => '👗', 'Misc' => '📦'];
$emoji = $categoryEmojis[$category] ?? '📦';

// Category descriptions
$descriptions = [
    'Hardware'    => 'Industrial and construction hardware products tracked across supplier networks and wholesale marketplaces.',
    'Electronics' => 'Consumer and commercial electronics monitored real-time from authorised retail and e-commerce channels.',
    'Clothes'     => 'Apparel products tracked across fashion retail chains, departmental stores, and online platforms.',
    'Misc'        => 'Miscellaneous products tracked across various retail and wholesale markets.'
];
$desc = $descriptions[$category] ?? $descriptions['Misc'];

// Simulated sellers
$sellerSuffix = ['Direct', 'Wholesale', 'Online', 'Retail', 'Bulk'];
$allSellers = [
    ['name' => $stock['cheapest_seller'], 'price' => $price, 'stock' => rand(10,50), 'rating' => 4.8, 'badge' => 'Cheapest'],
    ['name' => 'MarketHub',  'price' => round($price * 1.02, 2), 'stock' => rand(5,30),  'rating' => 4.5, 'badge' => ''],
    ['name' => 'ShopZone',  'price' => round($price * 1.04, 2), 'stock' => rand(2,20),  'rating' => 4.2, 'badge' => ''],
    ['name' => 'PriceKing',  'price' => round($price * 1.06, 2), 'stock' => rand(1,15),  'rating' => 3.9, 'badge' => ''],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StockSync | <?php echo htmlspecialchars($productName); ?> Market Details</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* ── Market Details Page Styles ── */
        .md-body { background: var(--bg-primary); }

        .md-hero {
            background: linear-gradient(135deg, rgba(99,120,255,0.08) 0%, rgba(131,56,236,0.05) 100%);
            border-bottom: 1px solid var(--border-subtle);
            padding: 32px 40px 28px;
            position: relative;
            overflow: hidden;
        }
        .md-hero::before {
            content: '';
            position: absolute;
            top: -60px; right: -60px;
            width: 300px; height: 300px;
            background: radial-gradient(circle, rgba(99,120,255,0.1), transparent 70%);
            border-radius: 50%;
        }

        .breadcrumb {
            font-size: 13px;
            color: var(--text-muted);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .breadcrumb a {
            color: var(--accent-light);
            text-decoration: none;
            transition: color 0.2s;
        }
        .breadcrumb a:hover { color: #fff; }
        .breadcrumb-sep { color: var(--border-muted); }

        .hero-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 24px;
        }

        .hero-left {}

        .hero-category {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--accent-light);
            background: var(--accent-dim);
            border: 1px solid rgba(99,120,255,0.25);
            padding: 4px 12px;
            border-radius: 20px;
            margin-bottom: 12px;
        }

        .hero-title {
            font-size: 36px;
            font-weight: 900;
            letter-spacing: -1px;
            margin-bottom: 4px;
        }

        .hero-subtitle {
            font-size: 14px;
            color: var(--text-muted);
        }

        .hero-right {
            text-align: right;
        }

        .hero-price {
            font-size: 48px;
            font-weight: 900;
            letter-spacing: -2px;
            font-variant-numeric: tabular-nums;
            font-family: 'JetBrains Mono', monospace;
            line-height: 1;
        }

        .hero-change {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 18px;
            font-weight: 700;
            font-family: 'JetBrains Mono', monospace;
            padding: 6px 14px;
            border-radius: 20px;
            margin-top: 8px;
        }
        .hero-change.up   { background: rgba(0,214,143,0.12); color: var(--success); border: 1px solid rgba(0,214,143,0.25); }
        .hero-change.down { background: rgba(255,77,109,0.12); color: var(--error);   border: 1px solid rgba(255,77,109,0.25); }

        .hero-timestamp {
            font-size: 11px;
            color: var(--text-muted);
            margin-top: 8px;
            font-variant-numeric: tabular-nums;
        }

        /* ── Main Content Grid ── */
        .md-container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 28px 24px;
            display: grid;
            grid-template-columns: 1fr 340px;
            gap: 20px;
        }

        .md-main { display: flex; flex-direction: column; gap: 20px; }
        .md-side  { display: flex; flex-direction: column; gap: 20px; }

        /* ── Cards ── */
        .md-card {
            background: var(--bg-card);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-lg);
            padding: 24px;
        }

        .md-card-title {
            font-size: 11px;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .md-card-title::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--border-subtle);
        }

        /* ── KPI Bar ── */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
        }

        .kpi-item {
            background: rgba(255,255,255,0.025);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-md);
            padding: 16px;
            display: flex;
            flex-direction: column;
            gap: 6px;
            transition: border-color 0.2s, background 0.2s;
        }
        .kpi-item:hover {
            background: rgba(99,120,255,0.04);
            border-color: var(--border-muted);
        }
        .kpi-label {
            font-size: 10px;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.8px;
            font-weight: 600;
        }
        .kpi-value {
            font-size: 20px;
            font-weight: 800;
            color: var(--text-primary);
            font-family: 'JetBrains Mono', monospace;
            font-variant-numeric: tabular-nums;
        }
        .kpi-sub {
            font-size: 11px;
            color: var(--text-muted);
        }

        /* ── Chart ── */
        .chart-area { height: 280px; position: relative; }

        .chart-tabs {
            display: flex;
            gap: 4px;
            margin-bottom: 16px;
        }
        .chart-tab {
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 600;
            border-radius: var(--radius-sm);
            border: 1px solid var(--border-subtle);
            background: transparent;
            color: var(--text-muted);
            cursor: pointer;
            transition: all 0.2s;
            font-family: inherit;
        }
        .chart-tab.active, .chart-tab:hover {
            background: var(--accent-dim);
            border-color: var(--border-active);
            color: var(--accent-light);
        }

        /* ── Sellers Table ── */
        .sellers-table { width: 100%; border-collapse: collapse; }
        .sellers-table th {
            font-size: 10px;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.8px;
            padding: 0 12px 12px;
            text-align: left;
            border-bottom: 1px solid var(--border-subtle);
        }
        .sellers-table td {
            padding: 14px 12px;
            font-size: 14px;
            color: var(--text-primary);
            border-bottom: 1px solid var(--border-subtle);
        }
        .sellers-table tr:last-child td { border-bottom: none; }
        .sellers-table tr:hover td { background: rgba(99,120,255,0.03); }

        .seller-badge {
            font-size: 10px;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 10px;
            background: rgba(0,214,143,0.12);
            color: var(--success);
            border: 1px solid rgba(0,214,143,0.2);
            margin-left: 6px;
        }

        .seller-price {
            font-family: 'JetBrains Mono', monospace;
            font-weight: 600;
        }

        .seller-rating { color: var(--warning); font-size: 12px; }

        .seller-stock-bar {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            color: var(--text-secondary);
        }
        .bar-track {
            width: 60px;
            height: 4px;
            background: var(--border-subtle);
            border-radius: 4px;
            overflow: hidden;
        }
        .bar-fill {
            height: 100%;
            border-radius: 4px;
            background: linear-gradient(90deg, var(--accent), var(--success));
        }

        /* ── Price Range ── */
        .range-section { display: flex; flex-direction: column; gap: 14px; }
        .range-row { display: flex; flex-direction: column; gap: 6px; }
        .range-row-header {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            color: var(--text-muted);
        }
        .range-row-header span:last-child { color: var(--text-secondary); font-weight: 600; }
        .range-row-track {
            height: 6px;
            background: rgba(255,255,255,0.05);
            border-radius: 6px;
            overflow: hidden;
            position: relative;
        }
        .range-row-fill {
            position: absolute;
            height: 100%;
            border-radius: 6px;
        }

        /* ── Info Side Cards ── */
        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid var(--border-subtle);
            font-size: 13px;
        }
        .info-row:last-child { border-bottom: none; }
        .info-row-label { color: var(--text-muted); font-size: 12px; }
        .info-row-val { font-weight: 600; color: var(--text-primary); font-family: 'JetBrains Mono', monospace; }

        /* ── Description ── */
        .desc-text {
            font-size: 14px;
            color: var(--text-secondary);
            line-height: 1.7;
        }

        /* ── Market Sentiment ── */
        .sentiment-bar-wrap {
            margin: 18px 0 8px;
        }
        .sentiment-labels {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            color: var(--text-muted);
            margin-bottom: 6px;
        }
        .sentiment-track {
            height: 8px;
            border-radius: 8px;
            background: linear-gradient(90deg, var(--error) 0%, var(--warning) 45%, var(--success) 100%);
            position: relative;
        }
        .sentiment-needle {
            position: absolute;
            top: 50%;
            transform: translate(-50%, -50%);
            width: 14px; height: 14px;
            background: white;
            border-radius: 50%;
            box-shadow: 0 0 0 3px var(--accent), 0 2px 8px rgba(0,0,0,0.5);
        }
        .sentiment-score {
            text-align: center;
            margin-top: 12px;
            font-size: 22px;
            font-weight: 800;
            font-family: 'JetBrains Mono', monospace;
        }
        .sentiment-label {
            text-align: center;
            font-size: 11px;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-top: 2px;
        }

        /* ── Responsive ── */
        @media (max-width: 1024px) {
            .md-container { grid-template-columns: 1fr; }
            .md-side { order: -1; flex-direction: row; flex-wrap: wrap; }
            .md-side > * { flex: 1 1 280px; }
        }
        @media (max-width: 768px) {
            .md-hero { padding: 24px 20px 20px; }
            .hero-title { font-size: 26px; }
            .hero-price { font-size: 34px; }
            .hero-top { flex-direction: column; align-items: flex-start; }
            .hero-right { text-align: left; }
            .kpi-grid { grid-template-columns: 1fr 1fr; }
            .md-container { padding: 16px; }
        }
        @media (max-width: 480px) {
            .kpi-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body class="md-body">

<!-- Navbar -->
<nav class="navbar">
    <div class="logo">
        <div class="logo-icon">&#9650;</div>
        StockSync<span class="highlight">.</span>
    </div>
    <div class="nav-right">
        <span class="welcome-text">Agent: <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong></span>
        <a href="<?php echo $dashLink; ?>" class="btn btn-outline">&larr; Back to Dashboard</a>
        <a href="api/logout.php" class="btn btn-outline">Logout &rarr;</a>
    </div>
</nav>

<!-- Hero Banner -->
<div class="md-hero">
    <div class="breadcrumb">
        <a href="<?php echo $dashLink; ?>">Dashboard</a>
        <span class="breadcrumb-sep">/</span>
        <a href="<?php echo $dashLink; ?>">Market</a>
        <span class="breadcrumb-sep">/</span>
        <span><?php echo htmlspecialchars($productName); ?></span>
    </div>
    <div class="hero-top">
        <div class="hero-left">
            <div class="hero-category"><?php echo $emoji; ?> &nbsp;<?php echo htmlspecialchars($category); ?></div>
            <h1 class="hero-title"><?php echo htmlspecialchars($productName); ?></h1>
            <div class="hero-subtitle">Code: <strong><?php echo htmlspecialchars($symbol); ?></strong> &nbsp;&bull;&nbsp; Market Status: <strong style="color:var(--success)"><?php echo htmlspecialchars($stock['market_status']); ?></strong></div>
        </div>
        <div class="hero-right">
            <div class="hero-price">&#8377;<?php echo number_format($price, 2); ?></div>
            <div class="hero-change <?php echo $isUp ? 'up' : 'down'; ?>">
                <?php echo $trendArrow; ?> &nbsp;<?php echo $trendSign . number_format($change, 2); ?> &nbsp;<span style="opacity:0.7;font-size:14px;">(<?php echo $trendSign . $pct; ?>%)</span>
            </div>
            <div class="hero-timestamp">Last updated: <?php echo date('d M Y, h:i A'); ?></div>
        </div>
    </div>
</div>

<!-- Main Content -->
<div class="md-container">

    <!-- LEFT / MAIN COLUMN -->
    <div class="md-main">

        <!-- KPI Bar -->
        <div class="md-card">
            <div class="md-card-title">Key Metrics</div>
            <div class="kpi-grid">
                <div class="kpi-item">
                    <div class="kpi-label">Current Price</div>
                    <div class="kpi-value" style="color:<?php echo $trendColor; ?>">&#8377;<?php echo number_format($price, 2); ?></div>
                    <div class="kpi-sub">Live market price</div>
                </div>
                <div class="kpi-item">
                    <div class="kpi-label">Price Change</div>
                    <div class="kpi-value" style="color:<?php echo $trendColor; ?>"><?php echo $trendSign . number_format($change, 2); ?></div>
                    <div class="kpi-sub"><?php echo $trendSign . $pct; ?>% from open</div>
                </div>
                <div class="kpi-item">
                    <div class="kpi-label">Available Stores</div>
                    <div class="kpi-value"><?php echo $stores; ?></div>
                    <div class="kpi-sub">Active locations</div>
                </div>
                <div class="kpi-item">
                    <div class="kpi-label">Cheapest Seller</div>
                    <div class="kpi-value" style="font-size:15px;"><?php echo htmlspecialchars($stock['cheapest_seller']); ?></div>
                    <div class="kpi-sub">Best price source</div>
                </div>
            </div>
        </div>

        <!-- Price Chart -->
        <div class="md-card">
            <div class="md-card-title">Price History</div>
            <div class="chart-tabs">
                <button class="chart-tab active" onclick="setTab(this,'live')">Live</button>
                <button class="chart-tab" onclick="setTab(this,'1d')">1D</button>
                <button class="chart-tab" onclick="setTab(this,'1w')">1W</button>
                <button class="chart-tab" onclick="setTab(this,'1m')">1M</button>
            </div>
            <div class="chart-area">
                <canvas id="detailChart"></canvas>
            </div>
        </div>

        <!-- Seller Comparison -->
        <div class="md-card">
            <div class="md-card-title">Seller Comparison</div>
            <table class="sellers-table">
                <thead>
                    <tr>
                        <th>Seller</th>
                        <th>Price</th>
                        <th>Rating</th>
                        <th>Stock</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allSellers as $s): ?>
                    <tr>
                        <td>
                            <?php echo htmlspecialchars($s['name']); ?>
                            <?php if ($s['badge']): ?><span class="seller-badge"><?php echo $s['badge']; ?></span><?php endif; ?>
                        </td>
                        <td class="seller-price">&#8377;<?php echo number_format($s['price'], 2); ?></td>
                        <td>
                            <span class="seller-rating"><?php echo str_repeat('★', round($s['rating'])); ?></span>
                            <span style="font-size:11px;color:var(--text-muted);margin-left:4px;"><?php echo $s['rating']; ?></span>
                        </td>
                        <td>
                            <div class="seller-stock-bar">
                                <div class="bar-track"><div class="bar-fill" style="width:<?php echo min(100, $s['stock'] * 2); ?>%"></div></div>
                                <?php echo $s['stock']; ?> units
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    </div>

    <!-- RIGHT / SIDE COLUMN -->
    <div class="md-side">

        <!-- Price Ranges -->
        <div class="md-card">
            <div class="md-card-title">Price Ranges</div>
            <div class="range-section">
                <div class="range-row">
                    <div class="range-row-header">
                        <span>Weekly Low</span>
                        <span>Est. Weekly Range</span>
                    </div>
                    <div class="range-row-track">
                        <div class="range-row-fill" style="left:5%;right:5%;background:linear-gradient(90deg,var(--error),var(--success));"></div>
                    </div>
                    <div class="range-row-header">
                        <span style="color:var(--error);font-family:'JetBrains Mono',monospace;font-size:12px;font-weight:700;">&#8377;<?php echo number_format($weekLow, 2); ?></span>
                        <span style="color:var(--success);font-family:'JetBrains Mono',monospace;font-size:12px;font-weight:700;">&#8377;<?php echo number_format($weekHigh, 2); ?></span>
                    </div>
                </div>
                <div class="range-row">
                    <div class="range-row-header">
                        <span>Monthly Low</span>
                        <span>Est. Monthly Range</span>
                    </div>
                    <div class="range-row-track">
                        <div class="range-row-fill" style="left:5%;right:5%;background:linear-gradient(90deg,rgba(255,77,109,0.5),rgba(0,214,143,0.5));"></div>
                    </div>
                    <div class="range-row-header">
                        <span style="color:var(--error);font-family:'JetBrains Mono',monospace;font-size:12px;font-weight:700;">&#8377;<?php echo number_format($monthLow, 2); ?></span>
                        <span style="color:var(--success);font-family:'JetBrains Mono',monospace;font-size:12px;font-weight:700;">&#8377;<?php echo number_format($monthHigh, 2); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Market Sentiment -->
        <div class="md-card">
            <div class="md-card-title">Market Sentiment</div>
            <?php
                // Score: 50 = neutral. Shift based on change %
                $sentimentScore = max(10, min(90, 50 + ($pct * 4)));
            ?>
            <div class="sentiment-bar-wrap">
                <div class="sentiment-labels"><span>Bearish</span><span>Neutral</span><span>Bullish</span></div>
                <div class="sentiment-track">
                    <div class="sentiment-needle" style="left:<?php echo $sentimentScore; ?>%"></div>
                </div>
            </div>
            <div class="sentiment-score" style="color:<?php echo $trendColor; ?>"><?php echo round($sentimentScore); ?></div>
            <div class="sentiment-label"><?php echo $sentimentScore > 60 ? 'Bullish' : ($sentimentScore < 40 ? 'Bearish' : 'Neutral'); ?> Signal</div>
        </div>

        <!-- Product Info -->
        <div class="md-card">
            <div class="md-card-title">Product Details</div>
            <div class="info-row">
                <span class="info-row-label">Symbol</span>
                <span class="info-row-val"><?php echo htmlspecialchars($symbol); ?></span>
            </div>
            <div class="info-row">
                <span class="info-row-label">Category</span>
                <span class="info-row-val"><?php echo $emoji . ' ' . htmlspecialchars($category); ?></span>
            </div>
            <div class="info-row">
                <span class="info-row-label">Availability</span>
                <span class="info-row-val" style="color:var(--warning);letter-spacing:2px;"><?php echo $stars; ?></span>
            </div>
            <div class="info-row">
                <span class="info-row-label">Market Status</span>
                <span class="info-row-val" style="color:var(--success);"><?php echo htmlspecialchars($stock['market_status']); ?></span>
            </div>
            <div class="info-row">
                <span class="info-row-label">Total Sellers</span>
                <span class="info-row-val"><?php echo count($allSellers); ?></span>
            </div>
            <p class="desc-text" style="margin-top:16px;"><?php echo $desc; ?></p>
        </div>

        <!-- Back Button -->
        <a href="<?php echo $dashLink; ?>" class="btn btn-primary" style="text-align:center;">&#8592; Return to Dashboard</a>

    </div>
</div>

<footer class="footer glass-panel" style="margin:8px 20px 20px;">
    <p>&copy; 2026 StockSync Real-Time Engine By Antigravity. | <?php echo htmlspecialchars($productName); ?> Market Details</p>
</footer>

<script>
const priceBase = <?php echo $price; ?>;
const priceChange = <?php echo $change; ?>;
const isUp = <?php echo $isUp ? 'true' : 'false'; ?>;
const color = '<?php echo $trendColor; ?>';
const bgColor = isUp ? 'rgba(0,214,143,0.08)' : 'rgba(255,77,109,0.08)';

let detailChartInstance = null;
let currentTab = 'live';

function generatePoints(base, chg, steps, volatility) {
    const pts = [];
    let v = base - chg;
    for (let i = 0; i <= steps; i++) {
        const noise = (Math.random() - 0.5) * volatility;
        v = base - chg + (chg * (i / steps)) + noise;
        pts.push(Math.max(0, +v.toFixed(2)));
    }
    pts[steps] = base;
    return pts;
}

function buildChart(tab) {
    const ctx = document.getElementById('detailChart');
    if (!ctx) return;

    const configs = {
        live: { steps: 20, vol: Math.abs(priceChange) * 0.3, label: 'Live Sync' },
        '1d': { steps: 24, vol: Math.abs(priceChange) * 1.5, label: '1 Day' },
        '1w': { steps: 28, vol: Math.abs(priceChange) * 4,   label: '1 Week' },
        '1m': { steps: 30, vol: Math.abs(priceChange) * 10,  label: '1 Month' },
    };

    const cfg = configs[tab];
    const data = generatePoints(priceBase, priceChange, cfg.steps, cfg.vol);
    const labels = Array(cfg.steps + 1).fill('');

    if (detailChartInstance) { detailChartInstance.destroy(); }

    detailChartInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels,
            datasets: [{
                label: cfg.label,
                data,
                borderColor: color,
                backgroundColor: (context) => {
                    const chart = context.chart;
                    const { ctx: c, chartArea } = chart;
                    if (!chartArea) return bgColor;
                    const g = c.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
                    g.addColorStop(0, bgColor.replace('0.08', '0.2'));
                    g.addColorStop(1, 'transparent');
                    return g;
                },
                borderWidth: 2.5,
                fill: true,
                tension: 0.45,
                pointRadius: 0,
                pointHoverRadius: 6,
                pointHoverBackgroundColor: color,
                pointHoverBorderColor: '#fff',
                pointHoverBorderWidth: 2,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(8,12,20,0.95)',
                    borderColor: 'rgba(99,120,255,0.3)',
                    borderWidth: 1,
                    titleColor: '#8892b0',
                    bodyColor: '#f0f4ff',
                    bodyFont: { family: 'JetBrains Mono', size: 13 },
                    padding: 12,
                    cornerRadius: 10,
                    callbacks: {
                        label: ctx => `  ₹${ctx.parsed.y.toFixed(2)}`
                    }
                }
            },
            scales: {
                x: { display: false },
                y: {
                    grid: { color: 'rgba(99,120,255,0.06)', drawBorder: false },
                    ticks: {
                        color: '#4a5580',
                        font: { family: 'JetBrains Mono', size: 11 },
                        callback: v => '₹' + v.toFixed(0)
                    },
                    border: { display: false }
                }
            },
            animation: { duration: 500, easing: 'easeOutQuart' }
        }
    });
}

function setTab(el, tab) {
    document.querySelectorAll('.chart-tab').forEach(t => t.classList.remove('active'));
    el.classList.add('active');
    currentTab = tab;
    buildChart(tab);
}

buildChart('live');

// Live update for the live tab every 3s
setInterval(() => {
    if (currentTab === 'live' && detailChartInstance) {
        const d = detailChartInstance.data.datasets[0].data;
        const lastVal = d[d.length - 1];
        const noise = (Math.random() - 0.48) * Math.abs(priceChange) * 0.3;
        d.push(+(Math.max(0, lastVal + noise)).toFixed(2));
        d.shift();
        detailChartInstance.update('none');
    }
}, 3000);
</script>
</body>
</html>
