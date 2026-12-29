<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];
$current_page = basename($_SERVER["PHP_SELF"]);

function runQuery($conn, $sql, $user_id)
{
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    return $result;
}

$user = runQuery($conn, "SELECT name FROM users WHERE user_id = ? LIMIT 1", $user_id)->fetch_assoc();

if (!$user) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}
$userName = $user["name"];

$counts = runQuery($conn, "
    SELECT COUNT(*) AS total,
           SUM(status = 'Pending') AS pending,
           SUM(status IN ('Rescued', 'Completed')) AS rescued
    FROM rescue_requests WHERE user_id = ?
", $user_id)->fetch_assoc();

$volunteer = runQuery($conn, "
    SELECT status FROM volunteer_application
    WHERE user_id = ? ORDER BY application_id DESC LIMIT 1
", $user_id)->fetch_assoc();
$volunteerStatus = $volunteer["status"] ?? "Not Applied";

/* First five requests, ascending */
$requests = runQuery($conn, "
    SELECT request_id, animal_type, location, created_at, status
    FROM rescue_requests
    WHERE user_id = ?
    ORDER BY request_id ASC
    LIMIT 5
", $user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard | Stray Paw</title>
<link rel="stylesheet" href="assets/css/style.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
body { background:#faf9f7; font-family:"Poppins",sans-serif; }

/* Sidebar */
.dashboard-sidebar { width:250px; min-height:100vh; background:#fff; color:#30262d; position:fixed; left:0; top:0; display:flex; flex-direction:column; border-right:1px solid #e9e2de; z-index:1000; }
.sidebar-logo { display:flex; align-items:center; gap:12px; padding:25px 22px; border-bottom:1px solid #eee7e3; }
.sidebar-logo .paw-logo { width:42px; height:42px; border-radius:12px; background:#e3f1ea; color:#0b6b4f; display:flex; align-items:center; justify-content:center; font-size:20px; flex-shrink:0; }
.sidebar-logo span { font-size:20px; font-weight:700; color:#30262d; }
.sidebar-nav { padding:25px 14px; flex:1; }
.sidebar-nav a, .sidebar-bottom a { display:flex; align-items:center; gap:13px; color:#74686d; text-decoration:none; padding:13px 15px; border-radius:11px; margin-bottom:6px; font-size:14px; transition:.2s; }
.sidebar-nav a i, .sidebar-bottom a i { width:20px; text-align:center; }
.sidebar-nav a:hover, .sidebar-nav a.active { background:#0b6b4f; color:#fff; }
.sidebar-bottom { padding:15px; border-top:1px solid #eee7e3; }
.sidebar-bottom a:hover { background:#e3f1ea; color:#0b6b4f; }
.logout-link { color:#74686d !important; }

/* Main and header */
.dashboard-main { margin-left:250px; width:calc(100% - 250px); min-height:100vh; background:#faf9f7; position:relative; }
.dashboard-header { height:78px; background:#fff; border-bottom:1px solid #e9e2de; display:flex; align-items:center; justify-content:space-between; padding:0 35px; }
.page-title { font-size:25px; font-weight:600; color:#30262d; }
.header-user { display:flex; align-items:center; gap:18px; }
.user-avatar { width:42px; height:42px; border-radius:50%; background:#d8ece2; color:#0b6b4f; display:flex; align-items:center; justify-content:center; font-weight:600; }
.user-info strong { display:block; color:#30262d; font-size:13px; }
.user-info small { color:#918487; font-size:11px; }
.notification { width:38px; height:38px; border-radius:50%; display:flex; align-items:center; justify-content:center; color:#74686d; cursor:pointer; }
.notification:hover { background:#e3f1ea; color:#0b6b4f; }
.dashboard-content { padding:30px 35px; }

/* Welcome */
.welcome-section { background:#e3f1ea; border-radius:14px; padding:28px 32px; display:flex; align-items:center; justify-content:space-between; margin-bottom:25px; }
.welcome-section h1 { color:#30262d; font-size:24px; margin:0 0 8px; }
.welcome-section p { color:#827477; font-size:13px; margin:0; }
.new-rescue-btn { background:#0b6b4f; color:#fff; text-decoration:none; padding:13px 20px; border-radius:10px; font-size:13px; font-weight:600; display:inline-flex; align-items:center; gap:9px; box-shadow:0 5px 15px rgba(11,107,79,.15); transition:.2s; }
.new-rescue-btn:hover { background:#07553f; }

/* Statistics */
.stats-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:18px; margin-bottom:25px; }
.stat-card { background:#fff; border:1px solid #e9e2de; border-radius:14px; padding:20px; display:flex; align-items:center; gap:15px; transition:.2s; text-decoration:none; color:inherit; }
.stat-card:hover { border-color:#0b6b4f; transform:translateY(-3px); box-shadow:0 4px 12px rgba(11,107,79,.10); }
.stat-icon { width:48px; height:48px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:19px; flex-shrink:0; }
.reports-icon, .volunteer-icon { background:#e3f1ea; color:#0b6b4f; }
.pending-icon { background:#fbf0da; color:#b4863c; }
.rescued-icon { background:#e5f0e5; color:#71996b; }
.stat-details span { color:#918487; font-size:12px; }
.stat-details h2 { color:#30262d; font-size:25px; margin:4px 0 0; }
.status-text { font-size:17px !important; }

/* Quick actions */
.quick-actions { display:grid; grid-template-columns:repeat(3,1fr); gap:18px; margin-bottom:30px; }
.quick-card { background:#fff; border:1px solid #e9e2de; border-radius:14px; padding:18px; display:flex; align-items:center; gap:12px; text-decoration:none; color:#30262d; transition:.2s; }
.quick-card:hover { border-color:#0b6b4f; transform:translateY(-3px); }
.quick-icon { width:42px; height:42px; border-radius:10px; background:#e3f1ea; color:#0b6b4f; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.quick-card h3 { font-size:13px; margin:0 0 4px; }
.quick-card p { color:#918487; font-size:10px; margin:0; }
.quick-card > i { margin-left:auto; color:#8fa89d; font-size:12px; }

/* Recent requests */
.requests-section { background:#fff; border:1px solid #e9e2de; border-radius:14px; overflow:hidden; }
.section-heading { padding:20px 22px; display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid #eee7e3; }
.section-heading h2 { color:#30262d; font-size:16px; margin:0; }
.section-heading p { color:#918487; font-size:11px; margin:4px 0 0; }
.section-heading a { color:#0b6b4f; text-decoration:none; font-size:12px; font-weight:600; }
.table-wrapper { width:100%; overflow-x:auto; }
.requests-table { width:100%; border-collapse:collapse; min-width:700px; }
.requests-table th { text-align:left; background:#faf9f7; color:#76696e; font-size:11px; padding:13px 18px; text-transform:uppercase; }
.requests-table td { padding:15px 18px; border-top:1px solid #eee7e3; color:#30262d; font-size:13px; }
.animal-cell, .location-cell { display:flex; align-items:center; gap:10px; }
.animal-icon { width:38px; height:38px; border-radius:10px; background:#e3f1ea; color:#0b6b4f; display:flex; align-items:center; justify-content:center; }
.animal-cell strong { display:block; font-size:12px; }
.animal-cell small { color:#918487; font-size:10px; }
.location-cell { gap:7px; }
.location-cell i { color:#0b6b4f; }
.status-badge { display:inline-flex; align-items:center; gap:6px; padding:5px 11px; border-radius:20px; background:#eee9eb; color:#756a6e; font-size:11px; white-space:nowrap; }
.status-dot { width:6px; height:6px; border-radius:50%; background:currentColor; }
.status-badge.pending { background:#fbf0da; color:#a97825; }
.status-badge.rescued, .status-badge.completed, .status-badge.approved { background:#e5f0e5; color:#63845d; }
.status-badge.rejected { background:#f8e1df; color:#a95d5a; }
.action-buttons { display:flex; align-items:center; gap:8px; }
.view-btn, .delete-btn { text-decoration:none; padding:6px 11px; border-radius:7px; font-size:11px; font-weight:600; }
.view-btn { background:#e3f1ea; color:#0b6b4f; }
.view-btn:hover { background:#0b6b4f; color:#fff; }
.delete-btn { background:#f8e1df; color:#a95d5a; }
.delete-btn:hover { background:#a95d5a; color:#fff; }
.no-data { text-align:center; padding:35px !important; color:#918487 !important; }
.no-data i { display:block; margin-bottom:8px; color:#0b6b4f; font-size:24px; }
.no-data a { color:#0b6b4f; text-decoration:none; font-weight:600; }

/* Responsive */
@media (max-width:1100px) {
    .stats-grid { grid-template-columns:repeat(2,1fr); }
    .quick-actions { grid-template-columns:1fr; }
}
@media (max-width:768px) {
    .dashboard-sidebar { width:70px; }
    .sidebar-logo { justify-content:center; padding:20px 10px; }
    .sidebar-logo > span, .sidebar-nav span, .sidebar-bottom span, .user-info { display:none; }
    .sidebar-nav { padding:20px 8px; }
    .sidebar-nav a, .sidebar-bottom a { justify-content:center; padding:13px 8px; }
    .dashboard-main { margin-left:70px; width:calc(100% - 70px); }
    .dashboard-header { padding:0 18px; }
    .dashboard-content { padding:20px; }
    .stats-grid { grid-template-columns:1fr; }
    .welcome-section { padding:22px; flex-direction:column; align-items:flex-start; gap:18px; }
    .welcome-section h1 { font-size:20px; }
}
@media (max-width:480px) {
    .page-title { font-size:19px; }
    .dashboard-content { padding:15px; }
    .section-heading { padding:16px; }
}
</style>
</head>
<body>

<aside class="dashboard-sidebar">
    <div class="sidebar-logo">
        <div class="paw-logo"><i class="fa-solid fa-paw"></i></div>
        <span>Stray Paw</span>
    </div>
    <nav class="sidebar-nav">
        <?php
        $links = [
            "dashboard.php" => ["chart-line", "Dashboard"],
            "report.php"    => ["file-circle-plus", "Report Animal"],
            "requests.php"  => ["file-circle-exclamation", "My Requests"],
            "volunteer.php" => ["hand-holding-heart", "Volunteer"],
            "profile.php"   => ["user", "My Profile"],
        ];
        foreach ($links as $file => [$icon, $label]): ?>
            <a href="<?= $file ?>" class="<?= $current_page === $file ? 'active' : '' ?>">
                <i class="fa-solid fa-<?= $icon ?>"></i><span><?= $label ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-bottom">
        <a href="index.php"><i class="fa-solid fa-globe"></i><span>View Website</span></a>
        <a href="logout.php" class="logout-link"><i class="fa-solid fa-right-from-bracket"></i><span>Logout</span></a>
    </div>
</aside>

<main class="dashboard-main">

    <header class="dashboard-header">
        <span class="page-title">Rescue Ops</span>
        <div class="header-user">
            <div class="notification"><i class="fa-regular fa-bell"></i></div>
            <div class="user-avatar"><?= htmlspecialchars(strtoupper(substr($userName, 0, 1))) ?></div>
            <div class="user-info">
                <strong><?= htmlspecialchars($userName) ?></strong>
                <small>User</small>
            </div>
        </div>
    </header>

    <section class="dashboard-content">

        <div class="welcome-section">
            <div>
                <h1>Welcome back, <?= htmlspecialchars($userName) ?>!</h1>
                <p>Here is an overview of your rescue activities.</p>
            </div>
            <a href="report.php" class="new-rescue-btn"><i class="fa-solid fa-plus"></i> New Rescue</a>
        </div>

        <div class="stats-grid">
            <a href="requests.php" class="stat-card">
                <div class="stat-icon reports-icon"><i class="fa-solid fa-file-lines"></i></div>
                <div class="stat-details"><span>Reports Submitted</span><h2><?= (int) $counts["total"] ?></h2></div>
            </a>
            <div class="stat-card">
                <div class="stat-icon pending-icon"><i class="fa-regular fa-clock"></i></div>
                <div class="stat-details"><span>Pending</span><h2><?= (int) $counts["pending"] ?></h2></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon rescued-icon"><i class="fa-solid fa-paw"></i></div>
                <div class="stat-details"><span>Rescued</span><h2><?= (int) $counts["rescued"] ?></h2></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon volunteer-icon"><i class="fa-solid fa-hand-holding-heart"></i></div>
                <div class="stat-details"><span>Volunteer Status</span><h2 class="status-text"><?= htmlspecialchars($volunteerStatus) ?></h2></div>
            </div>
        </div>

        <div class="quick-actions">
            <?php
            $cards = [
                ["requests.php", "list-check", "My Requests", "Track your rescue reports"],
                ["requests.php", "notes-medical", "My Rescue Updates", "Check the latest rescue status"],
                ["about.php", "house", "About Stray Paw", "Learn about our rescue mission"],
            ];
            foreach ($cards as [$link, $icon, $title, $text]): ?>
                <a href="<?= $link ?>" class="quick-card">
                    <div class="quick-icon"><i class="fa-solid fa-<?= $icon ?>"></i></div>
                    <div><h3><?= $title ?></h3><p><?= $text ?></p></div>
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="requests-section">
            <div class="section-heading">
                <div><h2>Recent Requests</h2><p>Your rescue reports</p></div>
                <a href="requests.php">View All <i class="fa-solid fa-arrow-right"></i></a>
            </div>

            <div class="table-wrapper">
                <table class="requests-table">
                    <thead>
                        <tr><th>Report ID</th><th>Animal</th><th>Location</th><th>Date</th><th>Status</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                    <?php if ($requests->num_rows > 0): ?>
                        <?php $serial = 1; ?>
                        <?php while ($row = $requests->fetch_assoc()): ?>
                            <?php
                            $detailsUrl = "request_details.php?id=" . (int) $row["request_id"];
                            $animalType = strtolower(trim($row["animal_type"]));
                            $icon = in_array($animalType, ["cat", "dog"], true) ? $animalType : "paw";
                            $status = $row["status"] ?? "Pending";
                            $statusClass = strtolower(str_replace(" ", "-", $status));
                            ?>
                            <tr style="cursor:pointer" onclick="if (!event.target.closest('a')) location.href='<?= $detailsUrl ?>'">
                                <td><strong>#RQ-<?= $serial++ ?></strong></td>
                                <td>
                                    <div class="animal-cell">
                                        <div class="animal-icon"><i class="fa-solid fa-<?= $icon ?>"></i></div>
                                        <div><strong><?= htmlspecialchars($row["animal_type"]) ?></strong><small>Animal Report</small></div>
                                    </div>
                                </td>
                                <td>
                                    <div class="location-cell">
                                        <i class="fa-solid fa-location-dot"></i>
                                        <?= htmlspecialchars($row["location"] ?? "N/A") ?>
                                    </div>
                                </td>
                                <td><?= !empty($row["created_at"]) ? date("M d, Y", strtotime($row["created_at"])) : "N/A" ?></td>
                                <td>
                                    <span class="status-badge <?= htmlspecialchars($statusClass) ?>">
                                        <span class="status-dot"></span><?= htmlspecialchars($status) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="<?= $detailsUrl ?>" class="view-btn">View</a>
                                        <a href="delete_request.php?id=<?= (int) $row["request_id"] ?>" class="delete-btn"
                                           onclick="return confirm('Are you sure you want to delete this rescue request?');">Delete</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="no-data">
                                <i class="fa-solid fa-paw"></i>
                                <p>You haven't submitted any rescue reports yet.</p>
                                <a href="report.php">Report an Animal</a>
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </section>
</main>

<script src="assets/js/script.js"></script>
</body>
</html>