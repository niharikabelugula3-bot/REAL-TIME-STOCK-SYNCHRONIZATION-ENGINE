<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
// Redirect admins to admin dashboard
if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    header("Location: dashboard.php");
    exit;
}
$username = htmlspecialchars($_SESSION['username']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StockSync | My Dashboard</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
    <div class="logo">
        <div class="logo-icon">&#9650;</div>
        StockSync<span class="highlight">.</span>
    </div>
    <div class="nav-right">
        <span class="welcome-text">Hello, <strong><?php echo $username; ?></strong></span>
        <a href="change_password.php" class="btn btn-outline">&#128274; Settings</a>
        <a href="api/logout.php" class="btn btn-outline">Logout &rarr;</a>
    </div>
</nav>

<!-- Ticker -->
<div class="ticker-wrap">
    <div class="ticker" id="stockTicker">
        <div class="ticker__item">Loading market data...</div>
    </div>
</div>

<!-- Hero -->
<div class="ud-hero">
    <div class="hero-inner">
        <div>
            <div class="hero-greeting">&#128075; Welcome back</div>
            <h1 class="hero-name"><?php echo $username; ?></h1>
            <p class="hero-sub">Your personalized market overview · <?php echo date('D, d M Y'); ?></p>
        </div>
        <div class="hero-badges">
            <span class="hero-badge badge-user">&#128101; User Account</span>
            <span class="hero-badge badge-live">Live Market</span>
        </div>
    </div>
</div>

<!-- Main Content -->
<div class="ud-container">

    <!-- Market Overview Strip -->
    <div class="market-strip">
        <div class="strip-card slide-up" style="animation-delay:0.05s">
            <div class="strip-icon">&#128200;</div>
            <div class="strip-label">Tracked Products</div>
            <div class="strip-value" id="stripTotal" style="color:var(--accent-light)">—</div>
            <div class="strip-sub">Active market items</div>
        </div>
        <div class="strip-card slide-up" style="animation-delay:0.1s">
            <div class="strip-icon">&#128994;</div>
            <div class="strip-label">Top Gainer</div>
            <div class="strip-value" id="stripGainer" style="color:var(--success);font-size:16px">—</div>
            <div class="strip-sub" id="stripGainerPct">loading...</div>
        </div>
        <div class="strip-card slide-up" style="animation-delay:0.15s">
            <div class="strip-icon">&#128308;</div>
            <div class="strip-label">Top Loser</div>
            <div class="strip-value" id="stripLoser" style="color:var(--error);font-size:16px">—</div>
            <div class="strip-sub" id="stripLoserPct">loading...</div>
        </div>
        <div class="strip-card slide-up" style="animation-delay:0.2s">
            <div class="strip-icon">&#9889;</div>
            <div class="strip-label">Market Pulse</div>
            <div class="strip-value" id="stripPulse" style="font-size:14px">—</div>
            <div class="strip-sub">Avg. price change</div>
        </div>
    </div>

    <!-- Main Grid -->
    <div class="ud-grid">

        <!-- LEFT -->
        <div class="ud-left">

            <!-- Watchlist -->
            <div class="ud-panel slide-up" style="animation-delay:0.1s">
                <div class="ud-panel-title">Live Market Watchlist</div>
                <div id="watchlistContainer">
                    <div style="color:var(--text-muted);font-size:13px;text-align:center;padding:24px;">Loading stocks...</div>
                </div>
            </div>

            <!-- Market Chart -->
            <div class="ud-panel slide-up" style="animation-delay:0.2s">
                <div class="ud-panel-title">Market Index Chart</div>
                <div class="chart-wrap">
                    <canvas id="marketChart"></canvas>
                </div>
            </div>

        </div>

        <!-- RIGHT -->
        <div class="ud-right">

            <!-- Profile Card -->
            <div class="ud-panel slide-up" style="animation-delay:0.05s">
                <div class="ud-panel-title">My Profile</div>
                <div class="profile-avatar"><?php echo strtoupper(substr($username, 0, 1)); ?></div>
                <div class="profile-name"><?php echo $username; ?></div>
                <div class="profile-role">&#128101; Standard User &bull; StockSync Member</div>
                <div class="profile-stats">
                    <div><div class="pstat-val" id="pTotalProducts">—</div><div class="pstat-label">Products</div></div>
                    <div><div class="pstat-val" style="color:var(--success)" id="pGainers">—</div><div class="pstat-label">Gainers</div></div>
                    <div><div class="pstat-val" style="color:var(--error)" id="pLosers">—</div><div class="pstat-label">Losers</div></div>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="ud-panel slide-up" style="animation-delay:0.15s">
                <div class="ud-panel-title">Quick Stats</div>
                <div class="qstat-grid">
                    <div class="qstat-box">
                        <div class="qstat-label">Open Markets</div>
                        <div class="qstat-val" id="qOpen" style="color:var(--success)">—</div>
                    </div>
                    <div class="qstat-box">
                        <div class="qstat-label">Closed</div>
                        <div class="qstat-val" id="qClosed" style="color:var(--error)">—</div>
                    </div>
                    <div class="qstat-box">
                        <div class="qstat-label">Avg. Price</div>
                        <div class="qstat-val" id="qAvg" style="font-size:14px;color:var(--accent-light)">—</div>
                    </div>
                    <div class="qstat-box">
                        <div class="qstat-label">Sellers</div>
                        <div class="qstat-val" id="qSellers" style="color:var(--text-secondary)">—</div>
                    </div>
                </div>
            </div>

            <!-- Price Alerts Panel -->
            <div class="ud-panel slide-up" style="animation-delay:0.25s">
                <div class="ud-panel-title">Market Insights</div>
                <div id="insightsContainer">
                    <div style="color:var(--text-muted);font-size:13px;">Loading insights...</div>
                </div>
            </div>

        </div>
    </div>
</div>

<footer class="footer glass-panel">
    <p>&copy; 2026 StockSync Real-Time Engine &bull; Logged in as <strong><?php echo $username; ?></strong></p>
</footer>

    <script src="assets/js/core.js"></script>
</body>
</html>
</body>
</html>
