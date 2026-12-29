<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: ../admin_login.php");
    exit();
}

function columns($conn, $table) {
    $cols = [];
    $r = $conn->query("SHOW COLUMNS FROM `$table`");
    while ($c = $r->fetch_assoc()) $cols[$c["Field"]] = $c;
    return $cols;
}

/* 1. Make sure the needed columns exist */
$vcols = columns($conn, "volunteers");
$need = ["name" => "VARCHAR(100)", "email" => "VARCHAR(150)", "phone" => "VARCHAR(20)",
         "date_joined" => "DATE", "status" => "VARCHAR(50)", "assigned_task" => "VARCHAR(255)"];
foreach ($need as $col => $type) {
    if (!isset($vcols[$col])) $conn->query("ALTER TABLE volunteers ADD COLUMN `$col` $type NULL");
}
if (isset($vcols["status"]) && stripos($vcols["status"]["Type"], "enum") === 0) {
    $conn->query("ALTER TABLE volunteers MODIFY status VARCHAR(50) NULL");
}
if (!isset(columns($conn, "volunteer_application")["status"])) {
    $conn->query("ALTER TABLE volunteer_application ADD COLUMN status VARCHAR(50) NOT NULL DEFAULT 'Pending'");
}
$vcols = columns($conn, "volunteers");
$pk = isset($vcols["volunteer_id"]) ? "volunteer_id" : "id";
$uid = isset(columns($conn, "users")["user_id"]) ? "user_id" : "id";

/* 2. Copy new user applications into the volunteers table */
$apps = $conn->query("SELECT u.*, a.user_id AS applicant, a.availability, a.status AS app_status
                      FROM volunteer_application a JOIN users u ON a.user_id = u.`$uid`");
while ($a = $apps->fetch_assoc()) {
    $email = $a["email"] ?? "";
    $find = $conn->prepare("SELECT 1 FROM volunteers WHERE email = ?");
    $find->bind_param("s", $email);
    $find->execute();
    if ($find->get_result()->num_rows) continue;

    $data = [
        "name" => $a["name"] ?? $a["full_name"] ?? $a["username"] ?? "",
        "email" => $email,
        "phone" => $a["phone"] ?? "",
        "date_joined" => date("Y-m-d"),
        "status" => $a["app_status"] ?: "Pending",
        "assigned_task" => $a["availability"]
    ];
    if (isset($vcols["user_id"])) $data["user_id"] = $a["applicant"];

    $fields = "`" . implode("`,`", array_keys($data)) . "`";
    $marks = implode(",", array_fill(0, count($data), "?"));
    $values = array_values($data);
    $add = $conn->prepare("INSERT INTO volunteers ($fields) VALUES ($marks)");
    $add->bind_param(str_repeat("s", count($values)), ...$values);
    $add->execute();
}

/* 3. Approve, deactivate, delete */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id = intval($_POST["row_id"] ?? 0);
    $action = $_POST["action"] ?? "";

    $get = $conn->prepare("SELECT email FROM volunteers WHERE `$pk` = ?");
    $get->bind_param("i", $id);
    $get->execute();
    $email = $get->get_result()->fetch_assoc()["email"] ?? "";

    if ($action === "approve" || $action === "deactivate") {
        $new = $action === "approve" ? "Active" : "Inactive";
        $s = $conn->prepare("UPDATE volunteers SET status = ? WHERE `$pk` = ?");
        $s->bind_param("si", $new, $id);
        $s->execute();
        // so the user also sees the new status
        $s = $conn->prepare("UPDATE volunteer_application a JOIN users u ON a.user_id = u.`$uid`
                             SET a.status = ? WHERE u.email = ?");
        $s->bind_param("ss", $new, $email);
        $s->execute();
    } elseif ($action === "delete") {
        $s = $conn->prepare("DELETE a FROM volunteer_application a JOIN users u ON a.user_id = u.`$uid`
                             WHERE u.email = ?");
        $s->bind_param("s", $email);
        $s->execute();
        $s = $conn->prepare("DELETE FROM volunteers WHERE `$pk` = ?");
        $s->bind_param("i", $id);
        $s->execute();
    }
    // read the saved status back, so the message shows what really happened
    $get = $conn->prepare("SELECT status FROM volunteers WHERE `$pk` = ?");
    $get->bind_param("i", $id);
    $get->execute();
    $saved = $get->get_result()->fetch_assoc()["status"] ?? "Deleted";
    $_SESSION["flash"] = "Volunteer #$id: $saved";
    header("Location: volunteers.php");
    exit();
}

$all = $conn->query("SELECT * FROM volunteers ORDER BY `$pk` DESC")->fetch_all(MYSQLI_ASSOC);
$flash = $_SESSION["flash"] ?? "";
unset($_SESSION["flash"]);

$stats = ["total" => count($all), "pending" => 0, "active" => 0, "inactive" => 0];
foreach ($all as $v) {
    $k = strtolower(trim($v["status"] ?? ""));
    if ($k === "approved") $k = "active";
    if (isset($stats[$k])) $stats[$k]++;
}

$search = trim($_GET["search"] ?? "");
$status = $_GET["status"] ?? "";
$rows = array_filter($all, function ($v) use ($search, $status) {
    if ($status !== "" && strcasecmp($v["status"] ?? "", $status) !== 0) return false;
    $hay = ($v["name"] ?? "") . " " . ($v["email"] ?? "") . " " . ($v["phone"] ?? "");
    return $search === "" || stripos($hay, $search) !== false;
});
function e($v) { return htmlspecialchars((string)($v ?: "—")); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Volunteers | Stray Paw Admin</title>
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
</style>
</head>
<body>
<header class="topbar">
    <div class="brand"><i class="fa-solid fa-paw"></i> Stray Paw Admin</div>
    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="requests.php">Requests</a>
        <a href="animals.php">Animals</a>
        <a href="shelters.php">Shelters</a>
        <a href="volunteers.php" class="active">Volunteers</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<div class="wrap">
    <?php if ($flash): ?><div class="flash"><?= e($flash) ?></div><?php endif; ?>

    <div class="stats">
        <div class="box stat">TOTAL VOLUNTEERS<h2><?= $stats["total"] ?></h2></div>
        <div class="box stat yellow">PENDING REVIEW<h2><?= $stats["pending"] ?></h2></div>
        <div class="box stat green">ACTIVE / APPROVED<h2><?= $stats["active"] ?></h2></div>
        <div class="box stat red">INACTIVE<h2><?= $stats["inactive"] ?></h2></div>
    </div>

    <form method="GET" class="box filter">
        <div>
            <input type="text" name="search" placeholder="Search by name, email, phone" value="<?= htmlspecialchars($search) ?>">
            <button>Search</button>
        </div>
        <select name="status" onchange="this.form.submit()">
            <option value="">All Statuses</option>
            <?php foreach (["Pending", "Active", "Inactive"] as $s): ?>
                <option <?= $status === $s ? "selected" : "" ?>><?= $s ?></option>
            <?php endforeach; ?>
        </select>
    </form>

    <div class="box table">
        <h3>Registered Volunteers Directory</h3>
        <table>
            <tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Date Joined</th><th>Status</th><th>Availability / Task</th><th>Actions</th></tr>
            <?php foreach ($rows as $v): $st = strtolower(trim($v["status"] ?? "")); ?>
            <tr>
                <td>#<?= (int)$v[$pk] ?></td>
                <td><?= e($v["name"]) ?></td>
                <td><?= e($v["email"]) ?></td>
                <td><?= e($v["phone"]) ?></td>
                <td><?= e(substr((string)$v["date_joined"], 0, 10)) ?></td>
                <td><span class="badge <?= htmlspecialchars($st) ?>"><?= e($v["status"]) ?></span></td>
                <td><?= e($v["assigned_task"]) ?></td>
                <td>
                    <form method="POST" action="volunteers.php">
                        <input type="hidden" name="row_id" value="<?= (int)$v[$pk] ?>">
                        <?php if ($st !== "active" && $st !== "approved"): ?>
                            <button name="action" value="approve">Approve</button>
                        <?php endif; ?>
                        <?php if ($st !== "inactive"): ?>
                            <button class="off" name="action" value="deactivate">Deactivate</button>
                        <?php endif; ?>
                        <button class="del" name="action" value="delete" onclick="return confirm('Delete this volunteer?')">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="8">No volunteers found.</td></tr><?php endif; ?>
        </table>
    </div>
</div>
</body>
</html>