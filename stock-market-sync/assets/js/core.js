/**
 * STOCKSYNC CORE ENGINE
 * Shared logic for real-time market synchronization and UI updates
 */

const StockSync = {
    previousPrices: {},
    chartLabels: [],
    chartData: [],
    marketChart: null,
    miniChart: null,
    searchQuery: '',
    categoryColors: {
        'Hardware':    { bg: 'rgba(251,146,60,0.12)', color: '#fb923c', emoji: '🔧' },
        'Electronics': { bg: 'rgba(99,120,255,0.12)', color: '#818cf8', emoji: '💻' },
        'Clothes':     { bg: 'rgba(236,72,153,0.12)', color: '#f472b6', emoji: '👗' },
        'Misc':        { bg: 'rgba(148,163,184,0.12)', color: '#94a3b8', emoji: '📦' },
    },

    init() {
        this.setupSearch();
        this.fetchAndRender();
        setInterval(() => this.fetchAndRender(), 4000);
        this.initMainChart();
    },

    setupSearch() {
        const input = document.getElementById('stockSearch');
        if (input) {
            input.addEventListener('input', (e) => {
                this.searchQuery = e.target.value.toLowerCase();
                this.renderGrid(window.lastStockData || []);
            });
        }
    },

    async fetchAndRender() {
        try {
            // Trigger sync in background
            fetch('api/sync_engine.php').catch(() => {});

            const res = await fetch('api/get_stocks.php');
            const result = await res.json();

            if (result.status === 'success') {
                const stocks = result.data;
                window.lastStockData = stocks;
                
                this.updateMarketStrip(stocks);
                this.renderGrid(stocks);
                this.renderWatchlist(stocks);
                this.updateTicker(stocks);
                this.updateAnalytics(result.analytics);
                this.updateChartData(stocks);
            }
        } catch (e) { console.error("Sync Error:", e); }
    },

    updateMarketStrip(stocks) {
        let total = 0, gainers = 0, losers = 0;
        let topG = null, topL = null;
        
        stocks.forEach(s => {
            const p = parseFloat(s.current_price);
            const c = parseFloat(s.price_change);
            total += p;
            if (c > 0) { gainers++; if (!topG || c > parseFloat(topG.price_change)) topG = s; }
            if (c < 0) { losers++;  if (!topL || c < parseFloat(topL.price_change)) topL = s; }
        });

        const avg = total / stocks.length;
        const avgChange = stocks.reduce((a,s)=>a+parseFloat(s.price_change),0) / stocks.length;

        // Strip Elements
        const elTotal = document.getElementById('stripTotal');
        const elGainer = document.getElementById('stripGainer');
        const elLoser = document.getElementById('stripLoser');
        const elPulse = document.getElementById('stripPulse');

        if (elTotal) elTotal.textContent = stocks.length;
        if (elGainer && topG) {
            const pct = ((parseFloat(topG.price_change)/(parseFloat(topG.current_price)-parseFloat(topG.price_change)))*100).toFixed(2);
            elGainer.textContent = topG.symbol;
            document.getElementById('stripGainerPct').textContent = '+' + pct + '%';
        }
        if (elLoser && topL) {
            const pct = ((parseFloat(topL.price_change)/(parseFloat(topL.current_price)-parseFloat(topL.price_change)))*100).toFixed(2);
            elLoser.textContent = topL.symbol;
            document.getElementById('stripLoserPct').textContent = pct + '%';
        }
        if (elPulse) {
            elPulse.textContent = (avgChange >= 0 ? '+' : '') + avgChange.toFixed(2);
            elPulse.style.color = avgChange >= 0 ? 'var(--success)' : 'var(--error)';
        }

        // Profile stats if they exist
        const pTotal = document.getElementById('pTotalProducts');
        if (pTotal) {
            pTotal.textContent = stocks.length;
            document.getElementById('pGainers').textContent = gainers;
            document.getElementById('pLosers').textContent = losers;
            document.getElementById('qAvg').textContent = '₹' + avg.toLocaleString('en-IN', {maximumFractionDigits:0});
        }
    },

    renderGrid(stocks) {
        const grid = document.getElementById('stockDashboard');
        if (!grid) return;

        const filtered = stocks.filter(s => s.name.toLowerCase().includes(this.searchQuery) || s.symbol.toLowerCase().includes(this.searchQuery));
        
        // Simple full render for now, can be optimized later
        grid.innerHTML = filtered.map(s => {
            const p = parseFloat(s.current_price);
            const c = parseFloat(s.price_change);
            const prevState = this.previousPrices[s.symbol] || p;
            const flashClass = p > prevState ? 'flash-up' : (p < prevState ? 'flash-down' : '');
            this.previousPrices[s.symbol] = p;

            return `
                <div class="stock-card ${flashClass}" id="stock-${s.symbol}">
                    <div class="stock-header">
                        <span class="stock-symbol">${s.symbol}</span>
                        <span class="stock-status status-${s.market_status}">${s.market_status}</span>
                    </div>
                    <div class="stock-price">
                        &#8377;<span class="price-val">${p.toFixed(2)}</span>
                        <span class="stock-change ${c >= 0 ? 'success' : 'error'}">${c >= 0 ? '+' : ''}${c.toFixed(2)}</span>
                    </div>
                    <div class="stock-meta">
                        <div><span>Product</span> <strong>${s.name.split(' (')[0]}</strong></div>
                        <div><span>Seller</span> <strong>${s.cheapest_seller}</strong></div>
                    </div>
                    <button class="btn btn-outline open-modal-btn" data-symbol="${s.symbol}" onclick="StockSync.openModal('${s.symbol}')">View Details</button>
                    ${window.isAdmin ? `<button class="btn btn-outline" style="border-color:var(--accent-light); margin-top:8px" onclick="StockSync.openAdminModal('${s.symbol}')">⚙ Live Edit</button>` : ''}
                </div>
            `;
        }).join('');
    },

    renderWatchlist(stocks) {
        const wl = document.getElementById('watchlistContainer');
        if (!wl) return;

        wl.innerHTML = stocks.slice(0, 6).map(s => {
            const c = parseFloat(s.price_change);
            const catStr = s.name.match(/\((.*?)\)/)?.[1] || 'Misc';
            const cat = this.categoryColors[catStr] || this.categoryColors['Misc'];

            return `
                <div class="watchlist-item" onclick="window.location='market_details.php?symbol=${s.symbol}'">
                    <div class="wi-left">
                        <div class="wi-icon" style="background:${cat.bg};color:${cat.color}">${cat.emoji}</div>
                        <div>
                            <div class="wi-symbol">${s.symbol}</div>
                            <div class="wi-name">${s.name.split(' (')[0]}</div>
                        </div>
                    </div>
                    <div class="wi-right">
                        <div class="wi-price">₹${parseFloat(s.current_price).toFixed(2)}</div>
                        <div class="wi-change ${c >= 0 ? 'success' : 'error'}" style="background:${c>=0?'var(--success-bg)':'var(--error-bg)'}">
                            ${c>=0?'+':''}${c.toFixed(2)}
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    },

    updateTicker(stocks) {
        const ticker = document.getElementById('stockTicker');
        if (!ticker) return;
        const triple = [...stocks, ...stocks, ...stocks];
        ticker.innerHTML = triple.map(s => {
            const c = parseFloat(s.price_change);
            return `<div class="ticker__item"><span class="symbol">${s.symbol}</span> ₹${parseFloat(s.current_price).toFixed(2)} <span class="${c>=0?'up':'down'}">${c>=0?'▲':'▼'} ${Math.abs(c).toFixed(2)}</span></div>`;
        }).join('');
    },

    updateAnalytics(analytics) {
        const insights = document.getElementById('insightsContainer');
        if (!insights) return;

        const items = [
            analytics.top_gainers[0] ? { icon: '🚀', text: `<strong>${analytics.top_gainers[0].symbol}</strong> leads gainers`, badge: 'Bullish', cls: 'alert-up' } : null,
            analytics.top_losers[0] ? { icon: '⚠️', text: `<strong>${analytics.top_losers[0].symbol}</strong> is plunging`, badge: 'Bearish', cls: 'alert-down' } : null,
            { icon: '💡', text: `Trend: <strong>${analytics.market_trend}</strong>`, badge: 'Signal', cls: 'alert-info' }
        ].filter(Boolean);

        insights.innerHTML = items.map(i => `
            <div class="alert-item"><span class="alert-icon">${i.icon}</span><span class="alert-text">${i.text}</span><span class="alert-badge ${i.cls}">${i.badge}</span></div>
        `).join('');
    },

    initMainChart() {
        const ctx = document.getElementById('marketChart');
        if (!ctx) return;
        this.marketChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: this.chartLabels,
                datasets: [{
                    label: 'Market Index',
                    data: this.chartData,
                    borderColor: '#6378ff',
                    backgroundColor: (c) => {
                        const area = c.chart.chartArea;
                        if(!area) return 'transparent';
                        const g = c.chart.ctx.createLinearGradient(0, area.top, 0, area.bottom);
                        g.addColorStop(0, 'rgba(99,120,255,0.2)'); g.addColorStop(1, 'transparent');
                        return g;
                    },
                    borderWidth: 2, fill: true, tension: 0.4, pointRadius: 0
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: {display:false}, tooltip: {enabled:true} },
                scales: { x: {display:false}, y: {display:false} }
            }
        });
    },

    updateChartData(stocks) {
        if (!this.marketChart) return;
        let total = 0; stocks.forEach(s => total += parseFloat(s.current_price));
        const avg = total/stocks.length;
        const now = new Date().toLocaleTimeString('en-IN', {hour:'2-digit', minute:'2-digit', second:'2-digit'});
        
        this.chartLabels.push(now);
        this.chartData.push(avg);
        if (this.chartLabels.length > 20) { this.chartLabels.shift(); this.chartData.shift(); }
        this.marketChart.update('none');
    },

    // Admin Modal Logic
    openAdminModal(symbol) {
        const stock = window.lastStockData.find(s => s.symbol === symbol);
        if (!stock) return;

        document.getElementById('editSymbol').value = stock.symbol;
        document.getElementById('editName').value = stock.name;
        document.getElementById('editPrice').value = stock.current_price;
        document.getElementById('editChange').value = stock.price_change;
        document.getElementById('editStatus').value = stock.market_status;
        document.getElementById('editStores').value = stock.stores_available;
        document.getElementById('editSeller').value = stock.cheapest_seller;

        const modal = document.getElementById('adminEditModal');
        modal.classList.add('active');

        // Setup form submission if not already done
        const form = document.getElementById('adminEditForm');
        form.onsubmit = async (e) => {
            e.preventDefault();
            const payload = {
                symbol: document.getElementById('editSymbol').value,
                name: document.getElementById('editName').value,
                current_price: document.getElementById('editPrice').value,
                price_change: document.getElementById('editChange').value,
                market_status: document.getElementById('editStatus').value,
                stores_available: document.getElementById('editStores').value,
                cheapest_seller: document.getElementById('editSeller').value
            };

            try {
                const res = await fetch('api/manage_stocks.php?action=edit', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const result = await res.json();
                if (result.status === 'success') {
                    this.closeAdminModal();
                    this.fetchAndRender(); // Immediate refresh
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (err) {
                console.error("Update Error:", err);
            }
        };
    },

    closeAdminModal() {
        const modal = document.getElementById('adminEditModal');
        if (modal) modal.classList.remove('active');
    },

    // Modal logic for detail view
    openModal(symbol) {
        const stock = window.lastStockData.find(s => s.symbol === symbol);
        if (!stock) return;
        
        const modal = document.getElementById('productModal');
        if (!modal) return;

        const cat = stock.name.match(/\((.*?)\)/)?.[1] || 'Misc';
        const emoji = this.categoryColors[cat]?.emoji || '📦';
        const p = parseFloat(stock.current_price);
        const c = parseFloat(stock.price_change);
        const pct = ((c/(p-c))*100).toFixed(2);

        document.getElementById('modalName').textContent = stock.name.split(' (')[0];
        document.getElementById('modalCategory').textContent = `${emoji} ${cat}`;
        document.getElementById('modalCode').textContent = stock.symbol;
        document.getElementById('modalPrice').textContent = p.toFixed(2);
        
        const pill = document.getElementById('modalChange');
        pill.textContent = `${c>=0?'▲': '▼'} ${c.toFixed(2)} (${pct}%)`;
        pill.style.color = c >= 0 ? 'var(--success)' : 'var(--error)';

        document.getElementById('modalSeller').textContent = stock.cheapest_seller;
        document.getElementById('modalStores').textContent = stock.stores_available;
        
        const btn = document.getElementById('modalActionBtn');
        if (btn) btn.onclick = () => window.location.href = `market_details.php?symbol=${symbol}`;

        // Close button logic
        const closeBtn = document.getElementById('closeModal');
        if (closeBtn) closeBtn.onclick = () => modal.classList.remove('active');

        modal.classList.add('active');
    }
};

document.addEventListener('DOMContentLoaded', () => StockSync.init());
