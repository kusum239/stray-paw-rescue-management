<?php
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true]);
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin_login.php");
    exit();
}

require_once "../config/db.php";

$users = [];
$id_col = 'id';

$table_check = $conn->query("SHOW TABLES LIKE 'users'");

if ($table_check && $table_check->num_rows > 0) {

    // Find the ID column
    $col_res = $conn->query("SHOW COLUMNS FROM users");
    if ($col_res) {
        while ($c = $col_res->fetch_assoc()) {
            if (in_array(strtolower($c['Field']), ['id', 'user_id', 'userid'])) {
                $id_col = $c['Field'];
                break;
            }
        }
    }

    $res = $conn->query("SELECT * FROM users ORDER BY `$id_col` DESC");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $users[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Registered Users | Stray Paw Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
* { box-sizing:border-box; margin:0; padding:0; font-family:"Segoe UI",Tahoma,Geneva,Verdana,sans-serif; }
/* keeps the icon font from being overridden by the rule above */
.fa-solid { font-family:"Font Awesome 6 Free"; }
body { background:#f3f7f6; padding:28px; color:#1f2937; }

/* Navigation */
.nav-bar { width:100%; min-height:67px; display:flex; align-items:center; justify-content:space-between; background:#195444; padding:0 28px; border-radius:9px; margin-bottom:30px; }
.brand { display:flex; align-items:center; gap:12px; color:#fff; font-size:21px; font-weight:700; white-space:nowrap; }
.paw-logo { width:42px; height:42px; border-radius:12px; background:#e3f1ea; color:#0b6b4f; display:flex; align-items:center; justify-content:center; font-size:20px; flex-shrink:0; }
.nav-links { display:flex; align-items:center; gap:25px; }
.nav-links a { color:#fff; text-decoration:none; font-size:16px; font-weight:600; padding:4px 0; }
.nav-links a:hover { opacity:.85; }
.nav-links a.active { text-decoration:underline; text-underline-offset:3px; }
.nav-links a.logout { color:#ff8f8f; }

/* Card and table */
.card { background:#fff; border-radius:13px; padding:32px 30px; box-shadow:0 4px 14px rgba(0,0,0,.06); }
.card h2 { color:#263b50; font-size:27px; font-weight:700; margin-bottom:25px; }
.table-wrapper { width:100%; overflow-x:auto; }
table { width:100%; border-collapse:collapse; text-align:left; }
thead { background:#f5f7f9; }
th { color:#29415a; font-size:15px; font-weight:700; padding:17px 18px; border-bottom:1px solid #dce3e7; }
td { padding:18px; font-size:16px; color:#151515; border-bottom:1px solid #e1e7e5; vertical-align:middle; }
tbody tr:last-child td { border-bottom:none; }
.joined { white-space:nowrap; }
.empty-message { text-align:center; color:#7f8c8d; padding:30px; }

@media (max-width:1000px) {
    body { padding:15px; }
    .nav-bar { flex-direction:column; align-items:flex-start; padding:18px; gap:15px; }
    .nav-links { flex-wrap:wrap; gap:15px; }
    .card { padding:25px 18px; }
}
</style>
</head>
<body>

<div class="nav-bar">
    <div class="brand">
        <span class="paw-logo"><i class="fa-solid fa-paw"></i></span>
        <span>Stray Paw Admin</span>
    </div>
    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="requests.php">Requests</a>
        <a href="animals.php">Animals</a>
        <a href="shelters.php">Shelters</a>
        <a href="volunteers.php">Volunteers</a>
        <a href="users.php" class="active">Users</a>
        <a href="../logout.php" class="logout">Logout</a>
    </div>
</div>

<div class="card">
    <h2>Registered Users</h2>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr><th>ID</th><th>Name</th><th>Email</th><th>Role / Joined</th></tr>
            </thead>
            <tbody>
            <?php if (!empty($users)): ?>
                <?php foreach ($users as $user): ?>
                    <?php
                    $u_name = $user['name'] ?? $user['username'] ?? '';
                    $date = ($user['created_at'] ?? '') ?: (($user['joined_at'] ?? '') ?: ($user['created'] ?? ''));
                    $u_joined = $date ? date('Y-m-d H:i:s', strtotime($date)) : '';
                    ?>
                    <tr>
                        <td>#<?= htmlspecialchars((string) ($user[$id_col] ?? '')) ?></td>
                        <td><?= htmlspecialchars($u_name) ?></td>
                        <td><?= htmlspecialchars($user['email'] ?? '') ?></td>
                        <td class="joined"><?= htmlspecialchars($u_joined) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4" class="empty-message">No registered users found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>