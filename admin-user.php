<?php
session_start();

// Require DB connection
require_once __DIR__ . '/config/database.php';

// Ensure user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])){
    header('Location: homepage.html');
    exit();
}

if ($_SESSION['role'] !== 'admin') {
    header('Location: userpage.php');
    exit();
}

// Fetch users
try {
    $stmt = $pdo->query('SELECT * FROM users ORDER BY id DESC');
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $users = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin - Users</title>
  <link rel="stylesheet" href="all.min.css">
  <style>
    /* keep styles from the original HTML */
    #head{
       background: linear-gradient(90deg,#0b3b2a,#0f5f3a);
        padding: 18px 20px; 
        color: white;
         border-radius: 8px;
         }
    .page-header{ display:flex; justify-content:space-between;
     align-items:center;
      gap:12px;
       margin-bottom:14px }
    .page-header .title{ font-size:20px; font-weight:800; }
    .page-header .who{ color:#cfeee0; font-weight:600 }
    #btn{  padding: 15px; }
    .action-buttons { display: flex; gap: 15px; margin-bottom: 0; }
    .action-buttons .btn { padding: 10px 15px; text-decoration: none; color: white; border-radius: 5px; font-weight: bold; display: flex; align-items: center; gap: 8px; }
    .btn.register { background-color: #3498db; }
    .btn.view-new { background-color: #2ecc71; }
    .controls{ display:flex; align-items:center; gap:12px; width:100%; margin-bottom:16px; }
    .action-buttons{ flex:0 0 auto; }
    .search-bar{ margin-left: auto; display:flex; align-items:center; gap:8px; flex:0 0 auto; }
    .search-input-wrapper{ position:relative; display:inline-block; }
    .search-input-wrapper .search-icon{ position:absolute; left:10px; top:50%; transform:translateY(-50%); color:rgba(0,0,0,0.35); font-size:14px; pointer-events:none; }
    .search-bar input{ padding:10px 12px 10px 36px; border-radius:8px; border:1px solid #e6eef0; width:320px; max-width:360px; box-shadow: inset 0 1px 0 rgba(255,255,255,0.03); }
    .search-bar button{ padding:8px 10px; border-radius:8px; border:none; background:#2b6b4a; color:#fff; cursor:pointer; }
    /* Styled users table */
    .table-wrap{ background:#fff; border-radius:10px; padding:12px; box-shadow: 0 6px 18px rgba(20,40,80,0.06); }
    table { width:100%; border-collapse:collapse; font-family: 'Segoe UI', Tahoma, Arial, sans-serif; }
    thead th{ background: linear-gradient(90deg,#2b6b4a,#1f5a3d); color:#fff; font-weight:600; padding:12px 14px; text-align:left; }
    tbody tr{ border-bottom:1px solid #eef3f6; }
    tbody tr:nth-child(even){ background:#fbfcfd; }
    td{ padding:12px 14px; vertical-align:middle; }
    .profile { display:flex; align-items:center; gap:10px; }
    .avatar { width:44px; height:44px; border-radius:50%; background:#e6f4ea; color:#1b5e20; display:inline-flex; align-items:center; justify-content:center; font-weight:700; }
    .profile img{ width:44px; height:44px; border-radius:50%; object-fit:cover; }
    .badge{ display:inline-block; padding:6px 10px; border-radius:999px; font-size:13px; font-weight:700; }
    .badge.online{ background:#e6ffef; color:#017a3a; border:1px solid #c8f1d6; }
    .badge.offline{ background:#f4f6f8; color:#5b6b74; border:1px solid #e7edf2; }
    .actions { display:flex; gap:8px; }
    .actions .btn{ width:36px; height:36px; display:inline-flex; align-items:center; justify-content:center; border-radius:8px; border: none; background:transparent; cursor:pointer; color:#2b4a3a; text-decoration:none; }
    .actions .btn:hover{ background: rgba(43,74,58,0.08); }
    .actions .btn.delete{ color:#b91c1c; }
    .actions .btn.block{ color:#b86b00; }
    .actions .btn.manage{ color:#0b62a4; }
    .actions .btn.call{ color:#0b6b9a; }
    .actions .btn.whatsapp{ color:#25D366; }
    .actions .btn.call:hover { background: rgba(11,107,154,0.08); }
    .action-buttons .btn{ padding:10px 14px; border-radius:10px; box-shadow:0 6px 18px rgba(11,70,40,0.06); }
    .flash{ background: linear-gradient(180deg,#fff,#f7fffa); border:1px solid #d7efe0; padding:12px 14px; border-radius:8px; margin-bottom:12px; }
    @media (max-width:900px){ table thead th:nth-child(4), table thead th:nth-child(5), table thead th:nth-child(7){ display:none; } table td:nth-child(4), table td:nth-child(5), table td:nth-child(7){ display:none; } }
  </style>
</head>
<body>
  <main class="main-content">
    <header>
      <div id="head">
        <div class="page-header">
          <div class="title">Users Management</div>
          <div class="who">Signed in: <?php echo htmlspecialchars($_SESSION['username']); ?></div>
        </div>
      </div>
    </header>

    <?php if (!empty($_SESSION['message'])): ?>
      <div class="flash">
        <?php echo htmlspecialchars($_SESSION['message']); unset($_SESSION['message']); ?>
      </div>
    <?php endif; ?>

    <section class="content">
      <div style="display:flex; align-items:center; gap:12px; width:100%; margin-bottom:12px;">
        <div class="action-buttons" id="btn">
          <a href="register.php" class="btn register"><i class="fa fa-user-plus"></i> Register User</a>
        </div>
        <div class="search-bar" role="search" aria-label="Search users">
          <div class="search-input-wrapper">
            <i class="fa fa-search search-icon" aria-hidden="true"></i>
            <input id="user-search" type="search" placeholder="Search by name, email, phone, dept or role">
          </div>
          <button id="clear-search" title="Clear search">Clear</button>
        </div>
      </div>

      <!-- Users Table -->
      <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Profile</th>
            <th>Name</th>
            <th>Email</th>
            <th> phone number</th>
            <th>Department</th>
            <th>Role</th>
            <th>Registered At</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
<?php if (count($users) === 0): ?>
          <tr><td colspan="9">No users found.</td></tr>
<?php else: ?>
<?php foreach ($users as $user): ?>
          <tr>
            <td><?php echo htmlspecialchars($user['id']); ?></td>
            <td class="profile">
                <?php if (!empty($user['profile_pic'])): ?>
                  <img src="<?php echo htmlspecialchars($user['profile_pic']); ?>" alt="profile">
                <?php else: ?>
                  <span class="avatar"><?php echo htmlspecialchars(strtoupper(substr($user['username'] ?? 'U',0,1))); ?></span>
                <?php endif; ?>
            </td>
            <td><?php echo htmlspecialchars($user['username'] ?? $user['fullname'] ?? ''); ?></td>
            <td><?php echo htmlspecialchars($user['email'] ?? ''); ?></td>
            <td> <?php echo htmlspecialchars($user['phone_number']?? '') ?></td>
            <td><?php echo htmlspecialchars($user['department'] ?? ''); ?></td>
            <td><?php echo htmlspecialchars($user['role'] ?? ''); ?></td>
            <td><?php echo htmlspecialchars($user['created_at'] ?? $user['registered_at'] ?? ''); ?></td>
            <td class="user-status" data-user-id="<?php echo htmlspecialchars($user['id']); ?>">
              <?php
              // server-side quick check: consider online if last_activity within 2 minutes
              $isOnline = false;
              if (!empty($user['last_activity'])) {
                $last = strtotime($user['last_activity']);
                if ($last >= time() - 120) $isOnline = true;
              }
              echo $isOnline ? '<span class="badge online">Active</span>' : '<span class="badge offline">Offline</span>';
              ?>
            </td>
            <td>
              <?php
                $blocked = !empty($user['is_blocked']);
                $phoneDigits = preg_replace('/\D+/', '', $user['phone_number'] ?? '');
                $telLink = $phoneDigits ? 'tel:' . $phoneDigits : '#';
                $whatsappLink = $phoneDigits ? 'https://wa.me/' . $phoneDigits : '#';
              ?>
              <div class="actions">
                <a href="edit_user.php?id=<?php echo urlencode($user['id']); ?>" class="btn manage" title="Manage">
                  <i class="fa fa-pen" aria-hidden="true"></i>
                </a>
                <a href="block_user.php?id=<?php echo urlencode($user['id']); ?>" class="btn block" title="<?php echo $blocked ? 'Unblock' : 'Block'; ?>" onclick="return confirm('<?php echo $blocked ? 'Unblock' : 'Block'; ?> user?');">
                  <i class="<?php echo $blocked ? 'fa fa-unlock' : 'fa fa-ban'; ?>" aria-hidden="true"></i>
                </a>
                <a href="delete_user.php?id=<?php echo urlencode($user['id']); ?>" class="btn delete" title="Delete" onclick="return confirm('Delete user?');">
                  <i class="fa fa-trash" aria-hidden="true"></i>
                </a>
                <?php if ($phoneDigits): ?>
                  <a href="<?php echo htmlspecialchars($telLink); ?>" class="btn call" title="Call user">
                    <i class="fa fa-phone" aria-hidden="true"></i>
                  </a>
                  <a href="<?php echo htmlspecialchars($whatsappLink); ?>" class="btn whatsapp" title="WhatsApp user" target="_blank" rel="noopener noreferrer">
                    <i class="fa fa-whatsapp" aria-hidden="true"></i>
                  </a>
                <?php else: ?>
                  <span class="btn" style="opacity:0.35; cursor:default;" title="Phone number not available">
                    <i class="fa fa-phone" aria-hidden="true"></i>
                  </span>
                <?php endif; ?>
              </div>
            </td>
          </tr>
<?php endforeach; ?>
<?php endif; ?>
        </tbody>
      </table>
    </section>
  </main>
  <script>
    // Poll users status and update the table every 8 seconds
    async function fetchStatuses() {
      try {
        const res = await fetch('api/users_status.php', { credentials: 'same-origin' });
        if (!res.ok) return;
        const data = await res.json();
        if (!data || !data.success || !Array.isArray(data.users)) return;
        data.users.forEach(u => {
          const cell = document.querySelector('.user-status[data-user-id="' + u.id + '"]');
          const msgBtn = document.querySelector('.message[data-user-id="' + u.id + '"]');
          if (cell) {
            const last = u.last_activity ? Date.parse(u.last_activity) : 0;
            const online = last >= Date.now() - 120000; // 2 minutes
            cell.innerHTML = online ? '<span class="badge online">Active</span>' : '<span class="badge offline">Offline</span>';
          }
          if (msgBtn) {
            msgBtn.disabled = !(u.last_activity && (Date.parse(u.last_activity) >= Date.now() - 120000));
            msgBtn.style.opacity = msgBtn.disabled ? '0.5' : '1';
          }
        });
      } catch (err) {
        console.error('Failed to fetch statuses', err);
      }
    }

    // Start polling
    fetchStatuses();
    setInterval(fetchStatuses, 8000);
  </script>
  <script>
    // Client-side user table filtering
    (function(){
      const input = document.getElementById('user-search');
      const clearBtn = document.getElementById('clear-search');
      if (!input) return;

      function normalize(s){ return (s||'').toString().toLowerCase(); }

      function filterUsers(){
        const q = normalize(input.value.trim());
        const tbody = document.querySelector('table tbody');
        if (!tbody) return;
        const rows = Array.from(tbody.querySelectorAll('tr'));
        rows.forEach(row => {
          // skip header or empty rows (header is in thead)
          if (row.querySelector('th')) return;
          const tds = row.querySelectorAll('td');
          const name = normalize(tds[2] && tds[2].textContent);
          const email = normalize(tds[3] && tds[3].textContent);
          const phone = normalize(tds[4] && tds[4].textContent);
          const dept = normalize(tds[5] && tds[5].textContent);
          const role = normalize(tds[6] && tds[6].textContent);
          const hay = name + ' ' + email + ' ' + phone + ' ' + dept + ' ' + role;
          const show = q === '' || hay.indexOf(q) !== -1;
          row.style.display = show ? '' : 'none';
        });
      }

      input.addEventListener('input', filterUsers);
      clearBtn.addEventListener('click', function(e){ e.preventDefault(); input.value=''; input.focus(); filterUsers(); });
    })();
  </script>
</body>
</html>
