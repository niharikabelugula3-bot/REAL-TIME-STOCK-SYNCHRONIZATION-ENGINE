let previousPrices = {};
let searchQuery = '';
let miniChart = null;

document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('stockSearch');
    if (searchInput) {
        searchInput.addEventListener('input', (e) => {
            searchQuery = e.target.value.toLowerCase();
            renderDashboard(window.lastStockData || []);
        });
    }

    // Initial load
    fetchStockData();

    // Poll every 3 seconds
    setInterval(fetchStockData, 3000);

    // Setup Modal interactions
    setupModal();
});

async function fetchStockData() {
    try {
        // Trigger sync engine in background
        fetch('api/sync_engine.php').catch(e => console.error("Sync Engine error:", e));

        const res = await fetch('api/get_stocks.php');
        const result = await res.json();

        if (result.status === 'success') {
            window.lastStockData = result.data;
            renderDashboard(result.data);
            updateAnalytics(result.analytics);
            updateTicker(result.data);

            // Dispatch event for charts
            window.dispatchEvent(new CustomEvent('stockDataUpdated', { detail: result }));
        }
    } catch (error) {
        console.error("Failed to fetch stock data:", error);
    }
}

function renderDashboard(stocks) {
    const dashboard = document.getElementById('stockDashboard');
    if (!dashboard) return;

    if (stocks.length === 0) {
        dashboard.innerHTML = '<div class="loading-state">No stocks available.</div>';
        return;
    }

    const filtered = stocks.filter(s => s.name.toLowerCase().includes(searchQuery) || s.symbol.toLowerCase().includes(searchQuery));

    // Check if we need a full render vs patch
    const currentCards = dashboard.querySelectorAll('.stock-card');
    if (currentCards.length !== filtered.length || filtered.some(s => !document.getElementById(`stock-${s.symbol}`))) {
        let html = '';
        filtered.forEach(stock => {
            const priceVal = parseFloat(stock.current_price);
            const changeVal = parseFloat(stock.price_change);
            const changeClass = changeVal >= 0 ? 'success' : 'error';
            const changeSign = changeVal >= 0 ? '+' : '';

            html += `
                <div class="stock-card" id="stock-${stock.symbol}">
                    <div class="stock-header">
                        <span class="stock-symbol">${stock.symbol}</span>
                        <span class="stock-status status-${stock.market_status}">${stock.market_status}</span>
                    </div>
                    <div class="stock-price">
                        &#8377;<span class="price-val" id="price-${stock.symbol}">${priceVal.toFixed(2)}</span>
                        <span class="stock-change ${changeClass}" id="change-${stock.symbol}">${changeSign}${changeVal.toFixed(2)}</span>
                    </div>
                    <div class="stock-meta">
                        <div><span>Product:</span> <strong>${stock.name}</strong></div>
                        <div><span>Cheapest Seller:</span> <strong>${stock.cheapest_seller}</strong></div>
                        <div><span>Available Stores:</span> <strong>${stock.stores_available}</strong></div>
                    </div>
                    <button class="btn btn-outline open-modal-btn" data-symbol="${stock.symbol}" style="margin-top: 16px; width: 100%; font-size: 13px; font-weight: 600; border-color: var(--accent); color: var(--accent);">&#128269; View Details</button>
                </div>
            `;
            previousPrices[stock.symbol] = priceVal;
        });
        dashboard.innerHTML = html;
    } else {
        // Patch update
        filtered.forEach(stock => {
            const priceVal = parseFloat(stock.current_price);
            const changeVal = parseFloat(stock.price_change);
            const prevPrice = previousPrices[stock.symbol] || priceVal;

            const card = document.getElementById(`stock-${stock.symbol}`);
            const priceEl = document.getElementById(`price-${stock.symbol}`);
            const changeEl = document.getElementById(`change-${stock.symbol}`);

            if (priceVal !== prevPrice) {
                // Flash animation
                card.classList.remove('flash-up', 'flash-down');
                void card.offsetWidth; // trigger reflow
                card.classList.add(priceVal > prevPrice ? 'flash-up' : 'flash-down');

                priceEl.textContent = priceVal.toFixed(2);

                const changeClass = changeVal >= 0 ? 'success' : 'error';
                const changeSign = changeVal >= 0 ? '+' : '';
                changeEl.className = `stock-change ${changeClass}`;
                changeEl.textContent = `${changeSign}${changeVal.toFixed(2)}`;

                previousPrices[stock.symbol] = priceVal;
            }
        });
    }
}

function updateAnalytics(analytics) {
    const tGainer = document.getElementById('topGainer');
    if (tGainer && analytics.top_gainers.length > 0) {
        tGainer.textContent = analytics.top_gainers[0].symbol;
    }

    const tLoser = document.getElementById('topLoser');
    if (tLoser && analytics.top_losers.length > 0) {
        tLoser.textContent = analytics.top_losers[0].symbol;
    }

    const mSearch = document.getElementById('mostSearched');
    if (mSearch && analytics.most_searched.length > 0) {
        mSearch.textContent = analytics.most_searched[0].symbol;
    }
}

// Soft update ticker values
function updateTicker(stocks) {
    const ticker = document.getElementById('stockTicker');
    if (!ticker) return;

    if (ticker.children.length <= 1) {
        // First load
        let html = '';
        const items = [...stocks, ...stocks, ...stocks]; // Triple to fill width
        items.forEach((stock, i) => {
            const changeVal = parseFloat(stock.price_change);
            const changeClass = changeVal >= 0 ? 'up' : 'down';
            const arrow = changeVal >= 0 ? '▲' : '▼';
            html += `<div class="ticker__item" id="tick-${i}-${stock.symbol}">
                <span class="symbol">${stock.symbol}</span> 
                &#8377;<span class="price tick-price">${parseFloat(stock.current_price).toFixed(2)}</span> 
                <span class="${changeClass} tick-change">${arrow} ${Math.abs(changeVal).toFixed(2)}</span>
            </div>`;
        });
        ticker.innerHTML = html;
    } else {
        // Update existing elements by id
        const items = [...stocks, ...stocks, ...stocks];
        items.forEach((stock, i) => {
            const el = document.getElementById(`tick-${i}-${stock.symbol}`);
            if (el) {
                const changeVal = parseFloat(stock.price_change);
                const changeClass = changeVal >= 0 ? 'up' : 'down';
                const arrow = changeVal >= 0 ? '▲' : '▼';

                el.querySelector('.tick-price').textContent = parseFloat(stock.current_price).toFixed(2);

                const changeEl = el.querySelector('.tick-change');
                changeEl.className = `${changeClass} tick-change`;
                changeEl.textContent = `${arrow} ${Math.abs(changeVal).toFixed(2)}`;
            }
        });
    }
}

// ---- MODAL LOGIC ----

function setupModal() {
    const modal = document.getElementById('productModal');
    const closeBtn = document.getElementById('closeModal');
    const overlay = document.querySelector('.modal-overlay');

    if (!modal) return;

    const closeModal = () => modal.classList.remove('active');

    if (closeBtn) closeBtn.addEventListener('click', closeModal);

    if (overlay) {
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) closeModal();
        });
    }

    // Event delegation for OPEN buttons
    document.addEventListener('click', (e) => {
        if (e.target.classList.contains('open-modal-btn')) {
            const symbol = e.target.dataset.symbol;
            openModalForStock(symbol);
        }
    });
}

function openModalForStock(symbol) {
    if (!window.lastStockData) return;
    const stock = window.lastStockData.find(s => s.symbol === symbol);
    if (!stock) return;

    const modal = document.getElementById('productModal');
    if (!modal) return;

    // Parse "Product Name (Category)" format
    let name = stock.name;
    let category = 'Misc';
    const match = name.match(/^(.*?)\s*\((.*?)\)$/);
    if (match) {
        name = match[1].trim();
        category = match[2].trim();
    }

    // Category emoji
    const categoryEmojis = { 'Hardware': '🔧', 'Electronics': '💻', 'Clothes': '👗', 'Misc': '📦' };
    const emoji = categoryEmojis[category] || '📦';

    // Price sparkle: score out of 5 based on availability
    const stores = parseInt(stock.stores_available);
    const availScore = stores > 100 ? 5 : stores > 50 ? 4 : stores > 20 ? 3 : stores > 10 ? 2 : 1;
    const availBar = '★'.repeat(availScore) + '☆'.repeat(5 - availScore);

    // Last updated (use current time as approximate)
    const now = new Date();
    const timeStr = now.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' });

    document.getElementById('modalName').textContent = name;
    document.getElementById('modalCategory').textContent = `${emoji} ${category}`;
    document.getElementById('modalCode').textContent = symbol;

    document.getElementById('modalStatus').textContent = stock.market_status;
    document.getElementById('modalStatus').className = `stock-status status-${stock.market_status}`;

    const priceVal = parseFloat(stock.current_price);
    const changeVal = parseFloat(stock.price_change);
    const pctChange = ((changeVal / (priceVal - changeVal)) * 100).toFixed(2);
    document.getElementById('modalPrice').textContent = priceVal.toFixed(2);

    const changeSign = changeVal >= 0 ? '+' : '';
    const trendArrow = changeVal >= 0 ? '▲' : '▼';
    const modalChange = document.getElementById('modalChange');
    modalChange.textContent = `${trendArrow} ${changeSign}${changeVal.toFixed(2)} (${changeSign}${pctChange}%)`;
    modalChange.style.color = changeVal >= 0 ? 'var(--success)' : 'var(--error)';

    document.getElementById('modalSeller').textContent = stock.cheapest_seller;
    document.getElementById('modalStores').textContent = stock.stores_available;
    document.getElementById('modalAvailBar').textContent = availBar;
    document.getElementById('modalPct').textContent = `${changeSign}${pctChange}%`;
    document.getElementById('modalPct').style.color = changeVal >= 0 ? 'var(--success)' : 'var(--error)';
    document.getElementById('modalUpdated').textContent = `Last synced: ${timeStr}`;

    // Estimated weekly range
    const low = (priceVal * 0.95).toFixed(2);
    const high = (priceVal * 1.05).toFixed(2);
    document.getElementById('modalRangeLow').textContent = `₹${low}`;
    document.getElementById('modalRangeHigh').textContent = `₹${high}`;

    updateMiniChart(stock);

    // Wire up the View Full Market Details button
    const actionBtn = document.getElementById('modalActionBtn');
    if (actionBtn) {
        actionBtn.onclick = () => {
            window.location.href = `market_details.php?symbol=${encodeURIComponent(symbol)}`;
        };
    }

    modal.classList.add('active');
}

function updateMiniChart(stock) {
    const ctx = document.getElementById('modalChart');
    if (!ctx) return;

    const price = parseFloat(stock.current_price);
    const change = parseFloat(stock.price_change);
    const isPositive = change >= 0;
    const color = isPositive ? '#2ea043' : '#da3633';
    const bgColor = isPositive ? 'rgba(46, 160, 67, 0.1)' : 'rgba(218, 54, 51, 0.1)';

    const steps = 10;
    const basePrice = price - change;
    const dataPoints = [];

    for (let i = 0; i <= steps; i++) {
        const randomness = (Math.random() - 0.5) * Math.abs(change) * 0.4;
        const stepVal = basePrice + (change * (i / steps)) + randomness;
        dataPoints.push(Math.max(0, stepVal));
    }
    dataPoints[steps] = price; // ensure last point is exact

    if (miniChart) {
        miniChart.destroy();
        miniChart = null;
    }

    miniChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: Array(steps + 1).fill(''),
            datasets: [{
                data: dataPoints,
                borderColor: color,
                backgroundColor: bgColor,
                borderWidth: 2,
                fill: true,
                tension: 0.4,
                pointRadius: 0,
                pointHoverRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: { enabled: false }
            },
            scales: {
                x: { display: false },
                y: { display: false }
            }
        }
    });
}
