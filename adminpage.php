<?php
session_start();

// Hakikisha user amelogin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    // Kama bado hajalogin, rudisha homepage
    header("Location: index.html");
    exit();
}

// Hakikisha role ni admin
if ($_SESSION['role'] !== 'admin') {
    // Kama si admin, rudisha kwenye page ya user au homepage
    header("Location: userpage.php");
    exit();
}

// Ikiwa ni admin, endelea na page content hapa chini
?>

<?php

require_once 'config/database.php';

// Fetch all orders with user and menu info
try {
    $stmt = $pdo->query("SELECT o.id as order_id, o.user_id, o.menu_id,o.order_status,
        u.username, u.department, m.menu_name, m.meal_type
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.id
        LEFT JOIN menu m ON o.menu_id = m.id
        ORDER BY o.order_date DESC");
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // compute counts
    $pendingCount = 0;
    $completedCount = 0;
    $cancelledCount = 0;
    foreach ($orders as $ord) {
        if (isset($ord['order_status'])) {
            if ($ord['order_status'] === 'pending') $pendingCount++;
            if ($ord['order_status'] === 'completed') $completedCount++;
            if ($ord['order_status'] === 'cancelled') $cancelledCount++;
        }
    }
} catch (PDOException $e) {
    $orders = [];
    $pendingCount = 0;
    $completedCount = 0;
    $cancelledCount = 0;
}
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width= , initial-scale=1.0">
    <title>admin page</title>
<link rel="stylesheet" href="all.min.css">
        <style>
                :root{ --accent:#28a745; --muted:#6b7a80; --bg:#f4f7fa; }
                body{ margin:0; padding:0; background: linear-gradient(180deg,#f6fbf9,#f4f7fa); font-family: 'Segoe UI', Tahoma, Arial, sans-serif; color:#203040; }
                header{ background: linear-gradient(90deg,#0f2b4c,var(--accent));

                 padding:18px 24px; 
                 color:#fff; 
                 display:flex; 
                 align-items:center;
                  justify-content:space-between;
                   gap:12px; }
                header h1{ margin:0; 
                font-size:20px;
                 letter-spacing:0.6px;
                 }
                header .user-info{ font-size:14px; opacity:0.95; }

                #sidebar{ width:240px;
                 position:fixed; 
                 left:0;
                  top:0; 
                  bottom:0;
                   padding-top:84px;
                    background:#063b2b;
                     color:#eaf6ee;
                      box-shadow: 2px 0 10px rgba(10,20,10,0.04);
                     }
                #sidebar p{ 
                    padding:12px 20px;
                     margin:0; 
                     font-weight:700;
                      color:#dff6e8;
                     }
                #sidebar a{
                     display:block; 
                     padding:12px 20px; 
                     color:var(--muted); 
                     text-decoration:none; 
                     font-weight:600; 
                    }
                #sidebar a i{ margin-right:8px;
                 color:#9fe0b7;
                 }
                #sidebar a:hover{ background: rgba(255,255,255,0.03);
                 color:#fff;
                 }

                #main_content{ margin-left:240px; padding:28px; }

                /* stats cards */
                .stats{ display:flex; gap:20px; align-items:stretch; margin-bottom:24px; }
                .stat-card{ flex:1; background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%); border-radius:15px; padding:24px; box-shadow: 0 8px 30px rgba(20,40,80,0.08); display:flex; justify-content:space-between; align-items:center; border: 1px solid #e9ecef; transition: all 0.3s ease; }
                .stat-card:hover{ box-shadow: 0 12px 40px rgba(20,40,80,0.12); transform: translateY(-3px); }
                .stat-card .meta{ color:var(--muted); font-weight:700; font-size:14px; }
                .stat-card .value{ font-size:36px; font-weight:800; color:var(--accent); background: linear-gradient(90deg, var(--accent), #1f8b4a); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }

                #status{ 
                    background:transparent;
                     padding:0; 
                    }
                .card-table{
                     background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
                      border-radius:15px; 
                      padding:20px;
                       box-shadow: 0 10px 30px rgba(20,40,80,0.1);
                        border: 1px solid #e9ecef; transition: all 0.3s ease;
                     }
                .card-table:hover{ 
                    box-shadow: 0 15px 40px rgba(20,40,80,0.15);
                     transform: translateY(-2px); }
                .card-table h2{ margin:0 0 16px 0; 
                font-size:22px; 
                color:#203040; 
                font-weight:700;
                 text-align:center;
                  background: linear-gradient(90deg, var(--accent), #1f8b4a); 
                  -webkit-background-clip: text;
                   -webkit-text-fill-color: transparent;
                 }

                table{
                     width:100%;
                      border-collapse:collapse;
                       font-size:15px;
                        border-radius:10px;
                         overflow:hidden;
                          box-shadow: 0 4px 15px rgba(0,0,0,0.05);
                         }
                thead th{ 
                    text-align:left;
                     padding:15px 16px;
                      color:#ffffff; 
                      background:linear-gradient(135deg,var(--accent) 0%, #1f8b4a 50%, #0f5132 100%);
                       font-weight:700; 
                       border-bottom: 2px solid #ffffff; 
                    }
                tbody tr{
                     border-bottom:1px solid #eef3f6;
                      transition: background-color 0.2s ease; 
                    }
                tbody tr:hover{
                     background-color: rgba(40, 167, 69, 0.05);
                     }
                td{
                     padding:15px 16px;
                      vertical-align:middle;
                     }
                .order-status{ 
                    font-weight:700;
                     text-transform:capitalize; 
                     padding:6px 12px; 
                     border-radius:20px;
                      display:inline-block;
                     }
                .order-status.pending{
                     color:#ffffff; 
                     background: linear-gradient(135deg, #ffc107 0%, #ff8f00 100%); 
                    }
                .order-status.completed{ 
                    color:#ffffff; 
                    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
                 }
                .order-status.cancelled{
                     color:#ffffff; 
                     background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%);
                     }

                .cancel-order{
                     background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
                      color:#fff; 
                      border:none;
                       padding:10px 16px;
                        border-radius:25px; 
                        cursor:pointer;
                         font-weight:600; 
                         transition: all 0.3s ease;
                          box-shadow: 0 2px 5px rgba(220, 53, 69, 0.3); 
                        }
                .cancel-order:hover{ 
                    background: linear-gradient(135deg, #c82333 0%, #a71e2a 100%);
                     transform: scale(1.05); box-shadow: 0 4px 10px rgba(220, 53, 69, 0.4);
                     }
                .cancel-order:disabled{
                     opacity:0.6; 
                     cursor:not-allowed; 
                     transform: none;
                     }

                /* Internal admin action buttons (moved from style.css) */ 
                .complete-order, .update-order, .cancel-order {
                    display: inline-block;
                    padding: 6px 10px;
                    font-size: 14px;
                    line-height: 1;
                    border-radius: 6px;
                    border: none;
                    cursor: pointer;
                    color: #ffffff;
                    transition: background-color 0.12s ease, transform 0.08s ease;
                    margin: 0 4px 4px 0;
                    box-shadow: 0 1px 0 rgba(0,0,0,0.06);
                }
                .complete-order {
                    background: linear-gradient(#34c759, #28a745);
                    padding:10px 12px;
                    border-radius:25px;
                    font-weight:600;
                }
                .complete-order:hover:not([disabled]) { background: linear-gradient(#2fbf52, #218838); transform: translateY(-1px); }
                .update-order {
                    background: linear-gradient(#4da3ff, #007bff);
                    padding:10px 12px;
                    border-radius:25px;
                    font-weight:600;
                }
                .update-order:hover:not([disabled]) { background: linear-gradient(#3b94ff, #0069d9); transform: translateY(-1px); }
                .complete-order[disabled], .update-order[disabled], .cancel-order[disabled] {
                    opacity: 0.65;
                    cursor: not-allowed;
                    transform: none;
                }
                .complete-order:focus, .update-order:focus, .cancel-order:focus {
                    outline: 2px solid rgba(0,123,255,0.18);
                    outline-offset: 2px;
                }

                @media (max-width:900px){ .stats{ flex-direction:column; } header{ flex-direction:column; align-items:flex-start; gap:6px; } #main_content{ padding:16px; } #sidebar{ width:200px; } }
        </style>
</head>
<body>
    


 <header>ADMIN PAGE FOR THE STAFFF 
     <p style="text-align: right; font-size: 15px;"> <i class="fa fa-user"></i><?php echo htmlspecialchars($_SESSION['username']); ?></p>
 </header>

<div id="sidebar"> 
<p> <i class="fa-solid fa-home" style="padding: 10px 15px;font-weight:bold;"></i>DASHBOARD </p>
<a href="orderplan.php"> <i class="fa fa-building" style=" color:blue;"></i>meals plan</a>
<a href="reportadmin.html"> <i class="fa-solid  fa-file-invoice"  style=" color:blue;"></i>report</a>
<a href="admin-user.php"> <i class="fa-solid fa-users"  style=" color:blue;"></i> User</a>
<a href="logout.php"> <i class="fa-solid fa-right-from-bracket"  style=" color:blue;"></i>Logout</a>

</div>


<div id="main_content">
    <div class="stats">
        <div class="stat-card">
            <div>
                <div class="meta">Total pending</div>
                <div class="value"><?php echo (int)$pendingCount; ?></div>
            </div>
            <div style="text-align:right; color:var(--muted);">Updated: <?php echo date('H:i'); ?></div>
        </div>
        <div class="stat-card">
            <div>
                <div class="meta">Total completed</div>
                <div class="value"><?php echo (int)$completedCount; ?></div>
            </div>
            <div style="text-align:right; color:var(--muted);">All time</div>
        </div>
        <div class="stat-card">
            <div>
                <div class="meta">Total cancelled</div>
                <div class="value"><?php echo (int)$cancelledCount; ?></div>
            </div>
            <div style="text-align:right; color:var(--muted);">All time</div>
        </div>
    </div>

    <div id="status" class="card-table"> 
    <h2>User order requests</h2>
    <table>
       <thead>
              <tr>
                <th>order id</th>
                <th>username</th>
                <th>meal type</th>
                <th>menu</th>
                <th>status</th>
                <th>action</th>
              </tr>
</thead>
<tbody>
<?php if (!empty($orders)): ?>
    <?php foreach ($orders as $o): ?>
        <tr id="order-row-<?php echo htmlspecialchars($o['order_id']); ?>">
            <td><?php echo htmlspecialchars($o['order_id']); ?></td>
            <td><?php echo htmlspecialchars($o['username'] ?? ''); ?> <br><small><?php echo htmlspecialchars($o['department'] ?? ''); ?></small></td>
            <td><?php echo htmlspecialchars($o['meal_type'] ?? ''); ?></td>
            <td><?php echo htmlspecialchars($o['menu_name'] ?? ''); ?></td>
            <td class="order-status <?php echo htmlspecialchars($o['order_status'] ?? ''); ?>">
                <?php echo htmlspecialchars($o['order_status'] ?? ''); ?></td>
            <td>
                <?php if (($o['order_status'] ?? '') === 'pending'): ?>
                    <button class="complete-order" data-order-id="<?php echo htmlspecialchars($o['order_id']); ?>">Complete</button>
                    <button class="cancel-order" data-order-id="<?php echo htmlspecialchars($o['order_id']); ?>">Cancel</button>
                <?php elseif (($o['order_status'] ?? '') === 'completed'): ?>
                    <button class="complete-order" disabled>Complete</button>
                    <button class="cancel-order" disabled>Cancel</button>
                <?php elseif (($o['order_status'] ?? '') === 'cancelled'): ?>
                    <button class="complete-order" disabled>Complete</button>
                    <button class="update-order" data-order-id="<?php echo htmlspecialchars($o['order_id']); ?>" data-action="notify_cancelled">Update</button>
                <?php else: ?>
                    -
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
<?php else: ?>
    <tr><td colspan="6">No orders found</td></tr>
<?php endif; ?>
</tbody>
</table>


</div>




</div>


<script>
// Attach admin action handlers and polling to refresh orders
document.addEventListener('click', function(e) {
    const completeBtn = e.target.closest && e.target.closest('.complete-order');
    const cancelBtn = e.target.closest && e.target.closest('.cancel-order');
    const updateBtn = e.target.closest && e.target.closest('.update-order');
    const btn = completeBtn || cancelBtn || updateBtn;
    if (!btn) return;

    const orderId = btn.getAttribute('data-order-id');
    if (!orderId) return;

    const action = completeBtn ? 'complete_order' : cancelBtn ? 'cancel_order' : 'notify_cancelled';
    const confirmText = completeBtn
        ? 'Mark order #' + orderId + ' as completed?'
        : cancelBtn
            ? 'Cancel order #' + orderId + '?'
            : 'Revert cancelled order #' + orderId + ' back to pending?';
    if (!confirm(confirmText)) return;

    btn.disabled = true;
    btn.textContent = completeBtn ? 'Completing...' : cancelBtn ? 'Cancelling...' : 'Updating...';

    fetch('api/orders.php?action=' + action, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: 'order_id=' + encodeURIComponent(orderId)
    })
    .then(r => r.json())
    .then(data => {
        if (data && data.success) {
            fetchOrdersAndUpdate();
            alert(data.message || (completeBtn ? 'Order completed' : cancelBtn ? 'Order cancelled' : 'Order restored to pending'));
        } else {
            alert((data && data.error) || 'Failed to update order');
            btn.disabled = false;
            btn.textContent = completeBtn ? 'Complete' : cancelBtn ? 'Cancel' : 'Update';
        }
    })
    .catch(err => {
        console.error(err);
        alert('Error updating order');
        btn.disabled = false;
        btn.textContent = completeBtn ? 'Complete' : cancelBtn ? 'Cancel' : 'Update';
    });
});

// Polling: fetch latest orders JSON and update table every 8 seconds
async function fetchOrdersAndUpdate() {
    try {
        const res = await fetch('api/orders.php?action=get_all_orders', { credentials: 'same-origin' });
        if (!res.ok) return; // permission or other issue
        const data = await res.json();
        if (!data || !Array.isArray(data.orders)) return;

        const tbody = document.querySelector('table tbody');
        if (!tbody) return;

        // clear current rows
        tbody.innerHTML = '';

        let pending = 0, completed = 0, cancelled = 0;
        data.orders.forEach(o => {
            if (o.order_status === 'pending') pending++;
            if (o.order_status === 'completed') completed++;
            if (o.order_status === 'cancelled') cancelled++;

            const actionButtons = o.order_status === 'pending'
                ? `<button class="complete-order" data-order-id="${escapeHtml(o.order_id)}">Complete</button> <button class="cancel-order" data-order-id="${escapeHtml(o.order_id)}">Cancel</button>`
                : (o.order_status === 'completed'
                    ? `<button class="complete-order" disabled>Complete</button> <button class="cancel-order" disabled>Cancel</button>`
                    : `<button class="complete-order" disabled>Complete</button> <button class="update-order" data-order-id="${escapeHtml(o.order_id)}" data-action="notify_cancelled">Update</button>`);

            const tr = document.createElement('tr');
            tr.id = 'order-row-' + o.order_id;
            tr.innerHTML = `
                <td>${escapeHtml(o.order_id)}</td>
                <td>${escapeHtml(o.username || '')}<br><small>${escapeHtml(o.department || '')}</small></td>
                <td>${escapeHtml(o.meal_type || '')}</td>
                <td>${escapeHtml(o.menu_name || '')}</td>
                <td class="order-status ${escapeHtml(o.order_status || '')}">${escapeHtml(o.order_status || '')}</td>
                <td>${actionButtons}</td>
            `;
            tbody.appendChild(tr);
        });

        const pendingCard = document.querySelector('.stats .stat-card:nth-child(1) .value');
        const completedCard = document.querySelector('.stats .stat-card:nth-child(2) .value');
        const cancelledCard = document.querySelector('.stats .stat-card:nth-child(3) .value');
        if (pendingCard) pendingCard.textContent = pending;
        if (completedCard) completedCard.textContent = completed;
        if (cancelledCard) cancelledCard.textContent = cancelled;
    } catch (err) {
        console.error('Failed to fetch orders', err);
    }
}

function escapeHtml(str) {
    return String(str).replace(/[&<>\"']/g, function(m){return {'&':'&amp;','<':'&lt;','>':'&gt;','\"':'&quot;',"'":"&#39;"}[m];});
}

// Start polling
fetchOrdersAndUpdate();
setInterval(fetchOrdersAndUpdate, 8000);

// Send heartbeat to mark admin as active in users table
async function sendHeartbeat() {
    try {
        await fetch('api/heartbeat.php', { method: 'POST', credentials: 'same-origin' });
    } catch (err) {
        console.error('Heartbeat failed', err);
    }
}

sendHeartbeat();
setInterval(sendHeartbeat, 60000); // every 60s
</script>
</body>
</html>