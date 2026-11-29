
<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: ../admin_login.php");
    exit();
}

// Approve, deactivate or delete volunteer application
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id = intval($_POST["volunteer_id"] ?? 0);
    $action = $_POST["action"] ?? "";

    if ($id > 0) {
        if ($action === "approve") {
            $stmt = $conn->prepare(
                "UPDATE volunteer_application SET status='Active' WHERE application_id=?"
            );
        } elseif ($action === "deactivate") {
            $stmt = $conn->prepare(
                "UPDATE volunteer_application SET status='Inactive' WHERE application_id=?"
            );
        } elseif ($action === "delete") {
            $stmt = $conn->prepare(
                "DELETE FROM volunteer_application WHERE application_id=?"
            );
        } else {
            $stmt = null;
        }

        if ($stmt) {
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();
        }
    }

    header("Location: volunteers.php");
    exit();
}

// Volunteer statistics
$stats = [
    "total" => 0,
    "pending" => 0,
    "active" => 0,
    "inactive" => 0
];

$result = $conn->query("
    SELECT LOWER(status) AS status_name, COUNT(*) AS total
    FROM volunteer_application
    GROUP BY LOWER(status)
");

while ($row = $result->fetch_assoc()) {
    $count = (int)$row["total"];
    $statusName = $row["status_name"];

    $stats["total"] += $count;

    if (isset($stats[$statusName])) {
        $stats[$statusName] = $count;
    }
}

// Search and filter
$search = trim($_GET["search"] ?? "");
$status = $_GET["status"] ?? "";

$sql = "
    SELECT
        va.application_id,
        va.user_id,
        va.availability,
        va.status,
        va.created_at,
        u.name,
        u.email,
        u.phone
    FROM volunteer_application va
    LEFT JOIN users u ON va.user_id = u.user_id
    WHERE 1=1
";

$types = "";
$params = [];

if ($search !== "") {
    $sql .= " AND (
        u.name LIKE ?
        OR u.email LIKE ?
        OR u.phone LIKE ?
    )";

    $like = "%$search%";
    $types .= "sss";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if (in_array($status, ["Pending", "Active", "Inactive"], true)) {
    $sql .= " AND va.status = ?";
    $types .= "s";
    $params[] = $status;
}

$sql .= " ORDER BY va.application_id DESC";

$stmt = $conn->prepare($sql);

if ($types !== "") {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$volunteers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Volunteers | Stray Paw Admin</title>

    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        body {
            margin: 0;
            background: #f4f6f5;
            font-family: "Segoe UI", Arial, sans-serif;
            color: #333;
        }

        .topbar {
            background: #1b4d3e;
            padding: 0 40px;
            height: 70px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .brand {
            color: white;
            font-weight: 700;
            font-size: 22px;
        }

        .topbar nav {
            display: flex;
            gap: 8px;
        }

        .topbar nav a {
            color: white;
            text-decoration: none;
            padding: 8px 14px;
            border-radius: 6px;
        }

        .topbar nav a.active {
            background: rgba(255,255,255,.18);
        }

        .wrap {
            max-width: 1512px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 30px;
        }

        .stat, .panel, .filterbar {
            background: white;
            border-radius: 10px;
            padding: 22px;
            box-shadow: 0 2px 8px rgba(0,0,0,.06);
        }

        .stat {
            border-top: 5px solid #1b4d3e;
        }

        .stat h2 {
            margin-bottom: 0;
            font-size: 32px;
        }

        .pending { border-top-color: #f5b800; }
        .active { border-top-color: #28a745; }
        .inactive { border-top-color: #dc3545; }

        .filterbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            gap: 15px;
        }

        input, select {
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 15px;
        }

        button {
            cursor: pointer;
        }

        .search-btn {
            background: #1b4d3e;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 5px;
        }

        .panel {
            overflow-x: auto;
        }

        .panel h3 {
            color: #1b4d3e;
            font-size: 23px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th {
            background: #f4f6f8;
            color: #1b4d3e;
            text-align: left;
            padding: 15px 12px;
        }

        td {
            padding: 14px 12px;
            border-bottom: 1px solid #eee;
        }

        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .badge.active {
            background: #d4edda;
            color: #155724;
        }

        .badge.pending {
            background: #fff3cd;
            color: #856404;
        }

        .badge.inactive {
            background: #f8d7da;
            color: #721c24;
        }

        .btn {
            border: none;
            padding: 7px 10px;
            border-radius: 4px;
            color: white;
            font-size: 12px;
            margin: 2px;
        }

        .approve { background: #28a745; }
        .deactivate { background: #e0a800; }
        .delete { background: #dc3545; }

        .empty {
            text-align: center;
            padding: 30px;
            color: #777;
        }

        @media(max-width: 768px) {
            .topbar {
                height: auto;
                padding: 20px;
                flex-direction: column;
                gap: 15px;
            }

            .topbar nav {
                flex-wrap: wrap;
                justify-content: center;
            }

            .stats {
                grid-template-columns: repeat(2, 1fr);
            }

            .filterbar {
                flex-direction: column;
                align-items: stretch;
            }

            .filterbar input {
                max-width: 100%;
            }
        }
    </style>
</head>

<body>

<header class="topbar">
    <div class="brand">
        <i class="fa-solid fa-paw"></i> Stray Paw Admin
    </div>

    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="requests.php">Requests</a>
        <a href="shelters.php">Shelters</a>
        <a href="volunteers.php" class="active">Volunteers</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<div class="wrap">

    <div class="stats">
        <div class="stat">
            <small>TOTAL VOLUNTEERS</small>
            <h2><?= $stats["total"] ?></h2>
        </div>

        <div class="stat pending">
            <small>PENDING REVIEW</small>
            <h2><?= $stats["pending"] ?></h2>
        </div>

        <div class="stat active">
            <small>ACTIVE / APPROVED</small>
            <h2><?= $stats["active"] ?></h2>
        </div>

        <div class="stat inactive">
            <small>INACTIVE</small>
            <h2><?= $stats["inactive"] ?></h2>
        </div>
    </div>

    <form method="GET" class="filterbar">

        <div>
            <input
                type="text"
                name="search"
                placeholder="Search by name, email, phone"
                value="<?= htmlspecialchars($search) ?>"
            >

            <button type="submit" class="search-btn">
                Search
            </button>
        </div>

        <select name="status" onchange="this.form.submit()">
            <option value="">All Statuses</option>

            <option value="Pending" <?= $status === "Pending" ? "selected" : "" ?>>
                Pending
            </option>

            <option value="Active" <?= $status === "Active" ? "selected" : "" ?>>
                Active
            </option>

            <option value="Inactive" <?= $status === "Inactive" ? "selected" : "" ?>>
                Inactive
            </option>
        </select>

    </form>

    <div class="panel">

        <h3>Registered Volunteers Directory</h3>

        <table>
            <thead>
                <tr>
                    <th>Application ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Availability</th>
                    <th>Date Applied</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

            <?php if (!empty($volunteers)): ?>

                <?php foreach ($volunteers as $v): ?>

                    <?php
                    $st = strtolower($v["status"] ?? "pending");
                    ?>

                    <tr>
                        <td>#<?= (int)$v["application_id"] ?></td>

                        <td>
                            <?= htmlspecialchars($v["name"] ?? "Unknown") ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($v["email"] ?? "—") ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($v["phone"] ?? "—") ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($v["availability"] ?? "—") ?>
                        </td>

                        <td>
                            <?= !empty($v["created_at"])
                                ? htmlspecialchars(date("Y-m-d", strtotime($v["created_at"])))
                                : "—" ?>
                        </td>

                        <td>
                            <span class="badge <?= htmlspecialchars($st) ?>">
                                <?= htmlspecialchars($v["status"] ?? "") ?>
                            </span>
                        </td>

                        <td>
                            <form method="POST" style="display:inline;">

                                <input
                                    type="hidden"
                                    name="volunteer_id"
                                    value="<?= (int)$v["application_id"] ?>"
                                >

                                <?php if ($st !== "active"): ?>
                                    <button
                                        class="btn approve"
                                        name="action"
                                        value="approve"
                                    >
                                        Approve
                                    </button>
                                <?php endif; ?>

                                <?php if ($st !== "inactive"): ?>
                                    <button
                                        class="btn deactivate"
                                        name="action"
                                        value="deactivate"
                                    >
                                        Deactivate
                                    </button>
                                <?php endif; ?>

                                <button
                                    class="btn delete"
                                    name="action"
                                    value="delete"
                                    onclick="return confirm('Delete this volunteer application?')"
                                >
                                    Delete
                                </button>

                            </form>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="8" class="empty">
                        No volunteer applications found.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>

    </div>

</div>

</body>
</html>
