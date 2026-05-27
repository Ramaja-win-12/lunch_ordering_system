<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header('Location: homepage.html');
    exit();
}

if ($_SESSION['role'] !== 'admin') {
    header('Location: userpage.php');
    exit();
}

try {
    $stmt = $pdo->query("SELECT * FROM users WHERE COALESCE(created_at, registered_at) >= CURDATE() AND COALESCE(created_at, registered_at) < CURDATE() + INTERVAL 1 DAY ORDER BY id DESC");
    $newUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $newUsers = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>New Users Registered Today</title>
  <link rel="stylesheet" href="all.min.css">
  <style>
    body { 
        margin:0; font-family: 'Segoe UI', Tahoma, Arial, sans-serif; background:#eef3f7; color:#1f2a37; }
    .wrapper {
         max-width:1180px; margin:0 auto; padding:28px; }
    #head { 
        background: linear-gradient(90deg,#0b3b2a,#0f5f3a); padding:22px 26px; color:#fff; border-radius:15px; box-shadow:0 20px 40px rgba(10,20,30,0.12); }
    .page-header {
         display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; }
    .title { 
        font-size:24px; font-weight:800; }
    .who { 
        color:#cfeee0; font-weight:600; }
    .top-actions {
         margin:22px 0; display:flex; flex-wrap:wrap; gap:12px; }
    .top-actions a { 
        display:inline-flex; align-items:center; gap:10px; padding:12px 18px; background:#1d72b8; color:#fff; border-radius:12px; text-decoration:none; font-weight:700; transition:transform .2s, box-shadow .2s; }
    .top-actions a:hover {
         transform:translateY(-2px); box-shadow:0 10px 24px rgba(27,101,184,0.22); }
    .flash {
         padding:16px 18px; border-radius:14px; margin-bottom:18px; background:#f0f8ff; border:1px solid #bcdff5; color:#0f3f6a; }
    .card { background:#fff; border-radius:18px; padding:24px; box-shadow:0 18px 45px rgba(15,23,42,0.08); }
    .empty-state { text-align:center; padding:42px 24px; color:#475569; }
    .empty-state strong { color:#0f3f6a; }
    table { width:100%; border-collapse:collapse; margin-top:16px; }
    th, td { padding:14px 16px; border-bottom:1px solid #e5eaf0; text-align:left; }
    thead th { background:#0b3b2a; color:#fff; font-weight:700; }
    tbody tr:nth-child(even) { background:#f9fbfd; }
    .badge-new { display:inline-block; padding:6px 12px; border-radius:999px; background:#2ecc71; color:#fff; font-size:13px; font-weight:700; }
    .profile { display:flex; align-items:center; gap:10px; }
    .avatar { width:40px; height:40px; border-radius:50%; background:#dcefe6; color:#1b5e20; display:inline-flex; align-items:center; justify-content:center; font-weight:700; }
    @media (max-width:980px) { .page-header { flex-direction:column; align-items:flex-start; } table thead th:nth-child(5), table td:nth-child(5) { display:none; } }
  </style>
</head>
<body>
  <div class="wrapper">
    <header id="head">
      <div class="page-header">
        <div>
          <div class="title">New Users Registered Today</div>
          <div class="who">Signed in as: <?php echo htmlspecialchars($_SESSION['username']); ?></div>
        </div>
        <span class="badge-new">Today</span>
      </div>
    </header>

    <div class="top-actions">
      <a href="admin-user.php"><i class="fa fa-arrow-left"></i> Back to All Users</a>
      <a href="register.php"><i class="fa fa-user-plus"></i> Register New User</a>
    </div>

    <div class="card">
      <?php if (empty($newUsers)): ?>
        <div class="empty-state">
          <h3>No user registered today</h3>
          <p>The admin didn't create any new user accounts today.</p>
        </div>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Profile</th>
              <th>Name</th>
              <th>Email</th>
              <th>Phone</th>
              <th>Department</th>
              <th>Role</th>
              <th>Registered At</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($newUsers as $user): ?>
              <tr>
                <td><?php echo htmlspecialchars($user['id']); ?></td>
                <td class="profile">
                  <?php if (!empty($user['profile_pic'])): ?>
                    <img src="<?php echo htmlspecialchars($user['profile_pic']); ?>" alt="profile" width="40" height="40" style="border-radius:50%; object-fit:cover;">
                  <?php else: ?>
                    <span class="avatar"><?php echo htmlspecialchars(strtoupper(substr($user['username'] ?? 'U', 0, 1))); ?></span>
                  <?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars($user['username'] ?? $user['fullname'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($user['email'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($user['phone_number'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($user['department'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($user['role'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($user['created_at'] ?? $user['registered_at'] ?? ''); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
