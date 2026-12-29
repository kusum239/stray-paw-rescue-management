<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: ../admin_login.php");
    exit();
}

if ($conn->query("SHOW COLUMNS FROM rescue_requests LIKE 'assigned_volunteer_id'")->num_rows === 0) {
    $conn->query("ALTER TABLE rescue_requests ADD COLUMN assigned_volunteer_id INT NULL");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id = intval($_POST["delete_id"] ?? 0);
    $stmt = $conn->prepare("DELETE FROM rescue_requests WHERE request_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: requests.php");
    exit();
}

// volunteer id => name
$names = [];
$res = $conn->query("SELECT * FROM volunteers");
while ($r = $res->fetch_assoc()) $names[$r["volunteer_id"] ?? $r["id"]] = $r["name"];

$all = $conn->query("SELECT * FROM rescue_requests ORDER BY request_id DESC")->fetch_all(MYSQLI_ASSOC);

$stats = ["total" => count($all), "pending" => 0, "progress" => 0, "done" => 0];
foreach ($all as $q) {
    $s = strtolower($q["status"] ?: "pending");
    if ($s === "pending") $stats["pending"]++;
    if ($s === "in progress") $stats["progress"]++;
    if ($s === "rescued" || $s === "completed") $stats["done"]++;
}

$search = trim($_GET["search"] ?? "");
$status = $_GET["status"] ?? "";
$rows = array_filter($all, function ($q) use ($search, $status) {
    if ($status !== "" && strcasecmp($q["status"] ?: "Pending", $status) !== 0) return false;
    $hay = ($q["animal_type"] ?? "") . " " . ($q["condition_type"] ?? "") . " " . ($q["location"] ?? "");
    return $search === "" || stripos($hay, $search) !== false;
});
function e($v) { return htmlspecialchars((string)($v ?: "—")); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Requests | Stray Paw Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
body { margin: 0; background: #f4f6f5; font-family: "Segoe UI", Arial, sans-serif; color: #333; }
.topbar { background: #1b4d3e; padding: 0 40px; min-height: 70px; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; }
.brand { color: #fff; font-weight: 700; font-size: 22px; }
.topbar nav a { color: #fff; text-decoration: none; padding: 8px 14px; border-radius: 6px; display: inline-block; }
.topbar nav a.active { background: rgba(255,255,255,.18); text-decoration: underline; }
.wrap { max-width: 1512px; margin: 30px auto; padding: 0 20px; }
.stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 18px; margin-bottom: 30px; }
.box { background: #fff; border-radius: 10px; padding: 22px; box-shadow: 0 2px 8px rgba(0,0,0,.06); }
.stat { border-top: 5px solid #1b4d3e; font-weight: 700; }
.stat h2 { margin: 12px 0 0; font-size: 32px; }
.yellow { border-top-color: #f5b800; } .green { border-top-color: #28a745; } .red { border-top-color: #dc3545; }
.filter { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 10px; margin-bottom: 25px; }
input[type=text], select { padding: 11px 14px; border: 1px solid #ccc; border-radius: 5px; font-size: 15px; }
.filter button { background: #1b4d3e; padding: 12px 20px; }
.flash { background: #d4edda; color: #155724; padding: 14px; border-radius: 8px; margin-bottom: 20px; font-weight: 600; }
.table { overflow-x: auto; }
h3 { margin: 0 0 20px; color: #1b4d3e; font-size: 24px; }
table { width: 100%; border-collapse: collapse; }
th { text-align: left; padding: 16px 12px; background: #f4f6f8; color: #1b4d3e; text-transform: uppercase; font-size: 14px; }
td { padding: 14px 12px; border-bottom: 1px solid #eef0f2; font-size: 15px; }
.badge { padding: 4px 12px; border-radius: 20px; font-size: 13px; font-weight: 600; }
.badge.active, .badge.approved { background: #d4edda; color: #155724; }
.badge.pending { background: #fff3cd; color: #7a5c00; }
.badge.inactive { background: #f8d7da; color: #721c24; }
button { border: 0; padding: 7px 12px; border-radius: 4px; color: #fff; font-weight: 600; cursor: pointer; background: #28a745; }
button.off { background: #a87b00; }
button.del { background: #dc3545; }
.badge.rescued, .badge.completed { background: #d4edda; color: #155724; }
.badge.in-progress { background: #cfe2ff; color: #084298; }
.badge.rejected { background: #f8d7da; color: #721c24; }
.view { background: #1b4d3e; color: #fff; text-decoration: none; padding: 7px 12px; border-radius: 4px; font-size: 13px; font-weight: 600; }
td form { display: inline; }
</style>
</head>
<body>
<header class="topbar">
    <div class="brand"><i class="fa-solid fa-paw"></i> Stray Paw Admin</div>
    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="requests.php" class="active">Requests</a>
        <a href="animals.php">Animals</a>
        <a href="shelters.php">Shelters</a>
        <a href="volunteers.php">Volunteers</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<div class="wrap">
    <div class="stats">
        <div class="box stat">TOTAL REQUESTS<h2><?= $stats["total"] ?></h2></div>
        <div class="box stat yellow">PENDING<h2><?= $stats["pending"] ?></h2></div>
        <div class="box stat">IN PROGRESS<h2><?= $stats["progress"] ?></h2></div>
        <div class="box stat green">RESCUED / COMPLETED<h2><?= $stats["done"] ?></h2></div>
    </div>

    <form method="GET" class="box filter">
        <div>
            <input type="text" name="search" placeholder="Search animal, condition, location" value="<?= htmlspecialchars($search) ?>">
            <button>Search</button>
        </div>
        <select name="status" onchange="this.form.submit()">
            <option value="">All Statuses</option>
            <?php foreach (["Pending", "In Progress", "Rescued", "Completed", "Rejected"] as $s): ?>
                <option <?= $status === $s ? "selected" : "" ?>><?= $s ?></option>
            <?php endforeach; ?>
        </select>
    </form>

    <div class="box table">
        <h3>Rescue Requests</h3>
        <table>
            <tr><th>ID</th><th>Animal</th><th>Condition</th><th>Location</th><th>Emergency</th><th>Status</th><th>Volunteer</th><th>Actions</th></tr>
            <?php foreach ($rows as $q): $st = $q["status"] ?: "Pending"; ?>
            <tr>
                <td>#<?= (int)$q["request_id"] ?></td>
                <td><?= e($q["animal_type"] ?? "") ?></td>
                <td><?= e($q["condition_type"] ?? "") ?></td>
                <td><?= e($q["location"] ?? "") ?></td>
                <td><?= e($q["emergency"] ?? "No") ?></td>
                <td><span class="badge <?= htmlspecialchars(str_replace(" ", "-", strtolower($st))) ?>"><?= e($st) ?></span></td>
                <td><?= e($names[$q["assigned_volunteer_id"] ?? 0] ?? "Not assigned") ?></td>
                <td>
                    <a class="view" href="request_details.php?id=<?= (int)$q["request_id"] ?>">View / Assign</a>
                    <form method="POST" onsubmit="return confirm('Delete this request?')">
                        <button class="del" name="delete_id" value="<?= (int)$q["request_id"] ?>">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="8">No requests found.</td></tr><?php endif; ?>
        </table>
    </div>
</div>
</body>
</html>