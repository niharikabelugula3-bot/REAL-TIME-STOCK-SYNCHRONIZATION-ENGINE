<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StockSync | Dashboard</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="dashboard-body">
    <nav class="navbar">
        <div class="logo">
            <div class="logo-icon">&#9650;</div>
            StockSync Admin<span class="highlight">.</span>
        </div>
        <div class="nav-right">
            <span class="welcome-text">Admin: <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong></span>
            <a href="admin_stocks.php" class="btn btn-primary" style="margin-right: 10px;">⚙ Inventory Control</a>
            <a href="change_password.php" class="btn btn-outline">&#128274; Settings</a>
            <a href="api/logout.php" class="btn btn-outline">Logout &rarr;</a>
        </div>
    </nav>

    <div class="ticker-wrap">
        <div class="ticker" id="stockTicker">
            <div class="ticker__item">Loading market data...</div>
        </div>
    </div>

    <!-- Market Overview Strip (Added for Admin) -->
    <div class="ud-container" style="padding-top:24px; padding-bottom:0;">
        <div class="market-strip" style="margin-bottom:0px;">
            <div class="strip-card slide-up" style="animation-delay:0.05s">
                <div class="strip-icon">&#128200;</div>
                <div class="strip-label">Total Inventory</div>
                <div class="strip-value" id="stripTotal" style="color:var(--accent-light)">—</div>
            </div>
            <div class="strip-card slide-up" style="animation-delay:0.1s">
                <div class="strip-icon">&#128994;</div>
                <div class="strip-label">Market Leader</div>
                <div class="strip-value" id="stripGainer" style="color:var(--success);font-size:16px">—</div>
                <div class="strip-sub" id="stripGainerPct">loading...</div>
            </div>
            <div class="strip-card slide-up" style="animation-delay:0.15s">
                <div class="strip-icon">&#128308;</div>
                <div class="strip-label">Highest Volatility</div>
                <div class="strip-value" id="stripLoser" style="color:var(--error);font-size:16px">—</div>
                <div class="strip-sub" id="stripLoserPct">loading...</div>
            </div>
            <div class="strip-card slide-up" style="animation-delay:0.2s">
                <div class="strip-icon">&#9889;</div>
                <div class="strip-label">Market Pulse</div>
                <div class="strip-value" id="stripPulse" style="font-size:14px">—</div>
                <div class="strip-sub">Real-time avg change</div>
            </div>
        </div>
    </div>

    <main class="dashboard-container">
        
        <div class="left-panel">
            
            <section class="analytics-panel glass-panel slide-up" style="animation-delay: 0.1s;">
                <h3>Market Index Tracker</h3>
                <div class="chart-container">
                    <canvas id="marketChart"></canvas>
                </div>
            </section>

            <section class="ud-panel slide-up" style="animation-delay: 0.2s; background:rgba(8,12,20,0.9);">
                <div class="ud-panel-title">Market Intelligence</div>
                <div id="insightsContainer">
                    <div style="color:var(--text-muted);font-size:13px;">Analyzing trends...</div>
                </div>
            </section>
        </div>

        <div class="right-panel">
            <div class="search-bar glass-panel slide-up" style="animation-delay: 0.2s;">
                <input type="text" id="stockSearch" placeholder="Filter stocks..." />
            </div>
            <section class="stock-grid" id="stockDashboard">
                <!-- Stock cards populated via AJAX -->
                <div class="loading-state">Syncing Market Data...</div>
            </section>
        </div>

    </main>

    <!-- Product Modal -->
    <div id="productModal" class="modal">
        <div class="modal-overlay"></div>
        <div class="modal-content glass-panel" id="modalCard">
            <button class="close-btn" id="closeModal">&times;</button>

            <!-- Header: Category + Status -->
            <div class="modal-header">
                <span class="modal-category" id="modalCategory">Category</span>
                <span class="stock-status status-OPEN" id="modalStatus">OPEN</span>
            </div>

            <!-- Title + Code -->
            <h2 class="modal-title" id="modalName">Product Name</h2>
            <div class="modal-meta-row">
                <span class="modal-code">Code: <strong id="modalCode">CODE</strong></span>
                <span class="modal-updated" id="modalUpdated">Last synced: --</span>
            </div>

            <!-- Price Block -->
            <div class="modal-price-area">
                <div class="modal-price">&#8377;<span id="modalPrice">0.00</span></div>
                <div class="modal-change-pill" id="modalChange">+0.00</div>
            </div>

            <!-- Stats Grid -->
            <div class="modal-stats-grid">
                <div class="stat-box">
                    <span class="stat-label">Change %</span>
                    <strong class="stat-val" id="modalPct">+0.00%</strong>
                </div>
                <div class="stat-box">
                    <span class="stat-label">Cheapest Seller</span>
                    <strong class="stat-val" id="modalSeller">—</strong>
                </div>
                <div class="stat-box">
                    <span class="stat-label">Stores Available</span>
                    <strong class="stat-val" id="modalStores">0</strong>
                </div>
                <div class="stat-box">
                    <span class="stat-label">Availability</span>
                    <strong class="stat-val star-rating" id="modalAvailBar">☆☆☆☆☆</strong>
                </div>
            </div>

            <!-- Weekly Range -->
            <div class="modal-range-bar">
                <span class="range-label">Est. Weekly Low</span>
                <div class="range-track">
                    <span class="range-val" id="modalRangeLow">&#8377;0</span>
                    <div class="range-fill"></div>
                    <span class="range-val" id="modalRangeHigh">&#8377;0</span>
                </div>
                <span class="range-label">Est. Weekly High</span>
            </div>

            <!-- Mini Chart -->
            <div class="modal-chart-label">Price Trend (Recent)</div>
            <div class="modal-chart-container">
                <canvas id="modalChart"></canvas>
            </div>

            <!-- Action Button -->
            <button class="btn btn-primary" style="margin-top: 20px;" id="modalActionBtn">&#128200; View Full Market Details</button>
        </div>
    </div>

    <!-- Admin Edit Modal (Added for Live Edit) -->
    <div id="adminEditModal" class="admin-modal">
        <div class="modal-form-content">
            <h2 style="margin-bottom: 5px;">Edit Marketplace Item</h2>
            <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 20px;">Update live market rates and product details</p>
            <form id="adminEditForm">
                <input type="hidden" id="editSymbol">
                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text" id="editName" required>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Current Price (₹)</label>
                        <input type="number" step="0.01" id="editPrice" required>
                    </div>
                    <div class="form-group">
                        <label>Price Change (₹)</label>
                        <input type="number" step="0.01" id="editChange" required>
                    </div>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Market Status</label>
                        <select id="editStatus">
                            <option value="OPEN">OPEN</option>
                            <option value="CLOSED">CLOSED</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Stores Available</label>
                        <input type="number" id="editStores" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Cheapest Seller</label>
                    <input type="text" id="editSeller" required>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-outline" onclick="StockSync.closeAdminModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Market Rates</button>
                </div>
            </form>
        </div>
    </div>
    <footer class="footer glass-panel">
        <p>&copy; 2026 StockSync Real-Time Engine By Antigravity.</p>
    </footer>

    <script>window.isAdmin = true;</script>
    <script src="assets/js/core.js"></script>
</body>
</html>
