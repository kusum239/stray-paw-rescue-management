<?php
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true]);
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../admin_login.php");
    exit();
}

require_once "../config/db.php";

$shelters = [];
$res = $conn->query("SELECT * FROM shelters ORDER BY 1 ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $shelters[] = $row;
    }
}
$total_shelters = count($shelters);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shelter Locations - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: #f4f6f5; color: #333; }

        .topbar { background: #0b6b4f; padding: 0 40px; min-height: 70px; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; }
        .brand { color: #fff; font-weight: 700; font-size: 22px; display: flex; align-items: center; gap: 12px; }
        .brand i.fa-solid { width: 42px; height: 42px; border-radius: 12px; background: #e3f1ea; color: #0b6b4f; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        .topbar nav { display: flex; flex-wrap: wrap; gap: 8px; }
        .topbar nav a { color: #fff; text-decoration: none; padding: 8px 14px; border-radius: 6px; }
        .topbar nav a.active { background: rgba(255,255,255,.18); }

        .card { max-width: 1512px; margin: 30px auto; background: #fff; padding: 25px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,.06); overflow-x: auto; }
        .header-actions { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        h2 { color: #0b6b4f; }
        .stat-badge { display: inline-block; background: #e3f1ea; padding: 12px 20px; border-radius: 6px; border-left: 4px solid #0b6b4f; margin-bottom: 20px; font-size: 14px; }

        table { width: 100%; border-collapse: collapse; text-align: left; min-width: 800px; }
        th, td { padding: 14px 15px; border-bottom: 1px solid #e1e8e5; }
        th { background: #e3f1ea; color: #0b6b4f; }

        .btn-add { background: #0b6b4f; color: #fff; padding: 9px 16px; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 14px; }
        .btn-edit, .btn-delete { color: #fff; padding: 6px 12px; text-decoration: none; border-radius: 4px; font-weight: 600; font-size: 13px; }
        .btn-edit { background: #0288d1; }
        .btn-delete { background: #d32f2f; margin-left: 5px; }
    </style>
</head>
<body>

<header class="topbar">
    <div class="brand"><i class="fa-solid fa-paw"></i> Stray Paw Admin</div>
    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="requests.php">Requests</a>
        <a href="shelters.php" class="active">Shelters</a>
        <a href="volunteers.php">Volunteers</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<div class="card">
    <div class="header-actions">
        <h2>Shelters</h2>
        <a href="add_shelter.php" class="btn-add">+ Add New Shelter</a>
    </div>

    <div class="stat-badge"><strong>Total Shelters:</strong> <?= $total_shelters ?></div>

    <table>
        <thead>
            <tr><th>ID</th><th>Shelter Name</th><th>Location</th><th>Contact Phone</th><th>Capacity</th><th>Actions</th></tr>
        </thead>
        <tbody>
            <?php foreach ($shelters as $s):
                $shelterId = (int) ($s['id'] ?? $s['shelter_id'] ?? 0);
            ?>
                <tr>
                    <td>#<?= $shelterId ?></td>
                    <td><strong><?= htmlspecialchars($s['name'] ?? $s['shelter_name'] ?? 'Unnamed shelter') ?></strong></td>
                    <td><?= htmlspecialchars($s['location'] ?? $s['address'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($s['phone'] ?? $s['contact'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($s['capacity'] ?? 'N/A') ?></td>
                    <td>
                        <a href="edit_shelter.php?id=<?= $shelterId ?>" class="btn-edit">Edit</a>
                        <a href="delete_shelter.php?id=<?= $shelterId ?>" class="btn-delete"
                           onclick="return confirm('Are you sure you want to delete this shelter?');">Delete</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$shelters): ?>
                <tr><td colspan="6" style="text-align:center;color:#7f8c8d;">No shelters registered yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>