<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StockSync Admin | Inventory Management</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <style>
        .admin-container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 20px;
        }
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        .admin-table-container {
            background: var(--bg-card);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        .admin-table {
            width: 100%;
            border-collapse: collapse;
            color: var(--text-primary);
        }
        .admin-table th, .admin-table td {
            padding: 18px 20px;
            text-align: left;
            border-bottom: 1px solid var(--border-subtle);
        }
        .admin-table th {
            background: rgba(255,255,255,0.02);
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--text-muted);
            font-weight: 700;
        }
        .admin-table tr:last-child td { border-bottom: none; }
        .admin-table tr:hover { background: rgba(255,255,255,0.015); }

        .btn-sm { padding: 8px 14px; font-size: 12px; }
        .btn-edit { background: rgba(99,120,255,0.1); color: var(--accent-light); border: 1px solid rgba(99,120,255,0.2); }
        .btn-delete { background: rgba(255,77,109,0.1); color: var(--error); border: 1px solid rgba(255,77,109,0.2); }
        .btn-edit:hover { background: var(--accent); color: white; }
        .btn-delete:hover { background: var(--error); color: white; }

        /* Modal Styles */
        .admin-modal {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.85);
            backdrop-filter: blur(8px);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }
        .admin-modal.active { display: flex; }
        .modal-form-content {
            background: var(--bg-card);
            border: 1px solid var(--border-subtle);
            padding: 35px;
            border-radius: 20px;
            width: 500px;
            max-width: 90%;
            box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5);
            animation: modalFadeIn 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }
        @keyframes modalFadeIn {
            from { opacity: 0; transform: scale(0.95) translateY(10px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }

        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 20px; }
        .form-group { display: flex; flex-direction: column; gap: 8px; margin-bottom: 15px; }
        .form-group label { font-size: 12px; color: var(--text-muted); font-weight: 600; }
        .form-group input, .form-group select {
            background: rgba(255,255,255,0.05);
            border: 1px solid var(--border-subtle);
            color: white;
            padding: 12px;
            border-radius: 10px;
            font-size: 14px;
        }
        .form-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 25px; }
    </style>
</head>
<body class="md-body">
    <nav class="navbar">
        <div class="logo">
            <div class="logo-icon">&#9650;</div>
            StockSync Admin<span class="highlight">.</span>
        </div>
        <div class="nav-right">
            <a href="dashboard.php" class="btn btn-outline">&larr; Live View</a>
            <a href="api/logout.php" class="btn btn-outline">Logout</a>
        </div>
    </nav>

    <div class="admin-container">
        <div class="admin-header">
            <div>
                <h1 class="hero-title" style="margin:0">Stock Management</h1>
                <p class="hero-subtitle">Add, edit, or remove marketplace items</p>
            </div>
            <button class="btn btn-primary" onclick="openModal('add')">+ Add New Stock</button>
        </div>

        <div class="admin-table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Symbol</th>
                        <th>Product Name</th>
                        <th>Current Price</th>
                        <th>24h Change</th>
                        <th>Seller</th>
                        <th>Stores</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="stockTableBody">
                    <!-- Loaded via JS -->
                </tbody>
            </table>
        </div>
    </div>

    <!-- Stock Modal -->
    <div id="stockModal" class="admin-modal">
        <div class="modal-form-content">
            <h2 id="modalTitle" style="margin-bottom: 5px;">Edit Stock</h2>
            <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 20px;">Fill in the product details below</p>
            <form id="stockForm">
                <div class="form-group" id="symbolGroup">
                    <label>Stock Symbol (e.g., AAPL)</label>
                    <input type="text" id="formSymbol" required>
                </div>
                <div class="form-group">
                    <label>Product Full Name</label>
                    <input type="text" id="formName" required placeholder="e.g. Copper Cables (Hardware)">
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Price (₹)</label>
                        <input type="number" step="0.01" id="formPrice" required>
                    </div>
                    <div class="form-group">
                        <label>Initial Change (₹)</label>
                        <input type="number" step="0.01" id="formChange">
                    </div>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Market Status</label>
                        <select id="formStatus">
                            <option value="OPEN">OPEN</option>
                            <option value="CLOSED">CLOSED</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Available Stores</label>
                        <input type="number" id="formStores" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Cheapest Seller Name</label>
                    <input type="text" id="formSeller" required>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-outline" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let editMode = 'add';

        async function loadStocks() {
            const res = await fetch('api/get_stocks.php');
            const data = await res.json();
            const body = document.getElementById('stockTableBody');
            body.innerHTML = data.stocks.map(s => `
                <tr>
                    <td style="font-family:'JetBrains Mono'; font-weight:700; color:var(--accent-light)">${s.symbol}</td>
                    <td>${s.name}</td>
                    <td style="font-family:'JetBrains Mono'">₹${parseFloat(s.current_price).toLocaleString()}</td>
                    <td style="font-family:'JetBrains Mono'; color:${s.price_change>=0?'var(--success)':'var(--error)'}">
                        ${s.price_change >= 0 ? '+' : ''}${s.price_change}
                    </td>
                    <td>${s.cheapest_seller}</td>
                    <td>${s.stores_available}</td>
                    <td>
                        <div style="display:flex; gap:8px">
                            <button class="btn btn-sm btn-edit" onclick="openModal('edit', '${s.symbol}')">Edit</button>
                            <button class="btn btn-sm btn-delete" onclick="deleteStock('${s.symbol}')">Delete</button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        function openModal(mode, symbol = '') {
            editMode = mode;
            document.getElementById('stockModal').classList.add('active');
            document.getElementById('modalTitle').innerText = mode === 'add' ? 'Add New Marketplace Item' : 'Edit Marketplace Item';
            
            if (mode === 'add') {
                document.getElementById('stockForm').reset();
                document.getElementById('formSymbol').disabled = false;
            } else {
                fetch('api/get_stocks.php')
                .then(r => r.json())
                .then(data => {
                    const st = data.stocks.find(x => x.symbol === symbol);
                    if (st) {
                        document.getElementById('formSymbol').value = st.symbol;
                        document.getElementById('formSymbol').disabled = true;
                        document.getElementById('formName').value = st.name;
                        document.getElementById('formPrice').value = st.current_price;
                        document.getElementById('formChange').value = st.price_change;
                        document.getElementById('formStatus').value = st.market_status;
                        document.getElementById('formSeller').value = st.cheapest_seller;
                        document.getElementById('formStores').value = st.stores_available;
                    }
                });
            }
        }

        function closeModal() {
            document.getElementById('stockModal').classList.remove('active');
        }

        document.getElementById('stockForm').onsubmit = async (e) => {
            e.preventDefault();
            const payload = {
                symbol: document.getElementById('formSymbol').value,
                name: document.getElementById('formName').value,
                current_price: document.getElementById('formPrice').value,
                price_change: document.getElementById('formChange').value,
                market_status: document.getElementById('formStatus').value,
                cheapest_seller: document.getElementById('formSeller').value,
                stores_available: document.getElementById('formStores').value
            };

            const url = `api/manage_stocks.php?action=${editMode}`;
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const result = await res.json();
            
            if (result.status === 'success') {
                alert(result.message);
                closeModal();
                loadStocks();
            } else {
                alert('Error: ' + result.message);
            }
        };

        async function deleteStock(symbol) {
            if (!confirm('Are you sure you want to delete ' + symbol + '?')) return;
            const res = await fetch('api/manage_stocks.php?action=delete', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ symbol })
            });
            const result = await res.json();
            if (result.status === 'success') {
                loadStocks();
            } else {
                alert('Error deleting stock');
            }
        }

        loadStocks();
    </script>
</body>
</html>
