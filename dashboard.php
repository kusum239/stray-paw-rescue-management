
<?php

session_start();

require_once "config/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];

$current_page = basename($_SERVER["PHP_SELF"]);


/* USER INFORMATION */

$stmt = $conn->prepare("
    SELECT user_id, name, email
    FROM users
    WHERE user_id = ?
    LIMIT 1
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$userResult = $stmt->get_result();
$user = $userResult->fetch_assoc();

if (!$user) {
    session_unset();
    session_destroy();

    header("Location: login.php");
    exit();
}

$userName = $user["name"];


/* TOTAL REPORTS */

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM rescue_requests
    WHERE user_id = ?
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$totalReports = (int) ($stmt->get_result()->fetch_assoc()["total"] ?? 0);


/* PENDING REPORTS */

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM rescue_requests
    WHERE user_id = ?
    AND status = 'Pending'
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$pendingReports = (int) ($stmt->get_result()->fetch_assoc()["total"] ?? 0);


/* RESCUED REPORTS */

$stmt = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM rescue_requests
    WHERE user_id = ?
    AND status IN ('Rescued', 'Completed')
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$rescuedReports = (int) ($stmt->get_result()->fetch_assoc()["total"] ?? 0);


/* VOLUNTEER STATUS */

$volunteerStatus = "Not Applied";

$stmt = $conn->prepare("
    SELECT status
    FROM volunteer_application
    WHERE user_id = ?
    ORDER BY application_id DESC
    LIMIT 1
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$volunteer = $stmt->get_result()->fetch_assoc();

if ($volunteer) {
    $volunteerStatus = $volunteer["status"];
}


/* RECENT REQUESTS */

$stmt = $conn->prepare("
    SELECT
        request_id,
        animal_type,
        location,
        created_at,
        status
    FROM rescue_requests
    WHERE user_id = ?
    ORDER BY request_id DESC
    LIMIT 5
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$requests = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | Stray Paw</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">


<style>

/* =====================================
   USER DASHBOARD - ADMIN MATCHING THEME
===================================== */

:root {
    --primary: #0b6b4f;
    --primary-dark: #07553f;
    --primary-light: #e3f1ea;
    --cream: #faf9f7;
    --white: #ffffff;
    --text: #74686d;
    --text-dark: #30262d;
    --muted: #918487;
    --border: #e9e2de;
}


/* PAGE */

body {
    background: #faf9f7;
    font-family: "Poppins", sans-serif;
}


/* SIDEBAR */

.dashboard-sidebar {
    width: 250px;
    min-height: 100vh;
    background: #ffffff;
    color: #30262d;
    position: fixed;
    left: 0;
    top: 0;
    display: flex;
    flex-direction: column;
    border-right: 1px solid #e9e2de;
    z-index: 1000;
}


/* SIDEBAR BRAND */

.sidebar-logo {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 25px 22px;
    border-bottom: 1px solid #eee7e3;
}

.sidebar-logo .paw-logo {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    background: #e3f1ea;
    color: #0b6b4f;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
}

.sidebar-logo span {
    font-size: 20px;
    font-weight: 700;
    color: #30262d;
}


/* NAVIGATION */

.sidebar-nav {
    padding: 25px 14px;
    flex: 1;
}

.sidebar-nav a,
.sidebar-bottom a {
    display: flex;
    align-items: center;
    gap: 13px;
    color: #74686d;
    text-decoration: none;
    padding: 13px 15px;
    border-radius: 11px;
    margin-bottom: 6px;
    font-size: 14px;
    transition: 0.2s ease;
}

.sidebar-nav a i,
.sidebar-bottom a i {
    width: 20px;
    text-align: center;
}


/* ACTIVE AND HOVER */

.sidebar-nav a:hover,
.sidebar-nav a.active {
    background: #0b6b4f;
    color: #ffffff;
}


/* BOTTOM NAVIGATION */

.sidebar-bottom {
    padding: 15px;
    border-top: 1px solid #eee7e3;
}

.sidebar-bottom a:hover {
    background: #e3f1ea;
    color: #0b6b4f;
}

.logout-link {
    color: #74686d !important;
}


/* MAIN CONTENT */

.dashboard-main {
    margin-left: 250px;
    width: calc(100% - 250px);
    min-height: 100vh;
    background: #faf9f7;
    position: relative;
}


/* HEADER */

.dashboard-header {
    height: 78px;
    background: #ffffff;
    border-bottom: 1px solid #e9e2de;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 35px;
}

.page-title {
    font-size: 25px;
    font-weight: 600;
    color: #30262d;
}

.header-user {
    display: flex;
    align-items: center;
    gap: 18px;
}

.user-avatar {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: #d8ece2;
    color: #0b6b4f;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
}

.user-info strong {
    display: block;
    color: #30262d;
    font-size: 13px;
}

.user-info small {
    color: #918487;
    font-size: 11px;
}

.notification {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #74686d;
    cursor: pointer;
}

.notification:hover {
    background: #e3f1ea;
    color: #0b6b4f;
}

.mobile-menu {
    display: none;
}


/* DASHBOARD CONTENT */

.dashboard-content {
    padding: 30px 35px;
}


/* WELCOME SECTION */

.welcome-section {
    background: #e3f1ea;
    border-radius: 14px;
    padding: 28px 32px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 25px;
}

.welcome-section h1 {
    color: #30262d;
    font-size: 24px;
    margin: 0 0 8px;
}

.welcome-section p {
    color: #827477;
    font-size: 13px;
    margin: 0;
}


/* NEW RESCUE BUTTON */

.new-rescue-btn {
    background: #0b6b4f;
    color: #ffffff;
    text-decoration: none;
    padding: 13px 20px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 9px;
    box-shadow: 0 5px 15px rgba(11, 107, 79, 0.15);
    transition: 0.2s;
}

.new-rescue-btn:hover {
    background: #07553f;
}


/* STATISTICS */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card {
    background: #ffffff;
    border: 1px solid #e9e2de;
    border-radius: 14px;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 15px;
    transition: 0.2s;
}

.stat-card:hover {
    border-color: #0b6b4f;
    transform: translateY(-3px);
    box-shadow: 0 4px 12px rgba(11, 107, 79, 0.10);
}

.stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 19px;
    flex-shrink: 0;
}

.reports-icon,
.volunteer-icon {
    background: #e3f1ea;
    color: #0b6b4f;
}

.pending-icon {
    background: #fbf0da;
    color: #b4863c;
}

.rescued-icon {
    background: #e5f0e5;
    color: #71996b;
}

.stat-details span {
    color: #918487;
    font-size: 12px;
}

.stat-details h2 {
    color: #30262d;
    font-size: 25px;
    margin: 4px 0 0;
}

.status-text {
    font-size: 17px !important;
}


/* QUICK ACTIONS */

.quick-actions {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 30px;
}

.quick-card {
    background: #ffffff;
    border: 1px solid #e9e2de;
    border-radius: 14px;
    padding: 18px;
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    color: #30262d;
    transition: 0.2s;
}

.quick-card:hover {
    border-color: #0b6b4f;
    transform: translateY(-3px);
}

.quick-icon {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    background: #e3f1ea;
    color: #0b6b4f;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.quick-card h3 {
    font-size: 13px;
    margin: 0 0 4px;
}

.quick-card p {
    color: #918487;
    font-size: 10px;
    margin: 0;
}

.quick-card > i {
    margin-left: auto;
    color: #8fa89d;
    font-size: 12px;
}


/* RECENT REQUESTS */

.requests-section {
    background: #ffffff;
    border: 1px solid #e9e2de;
    border-radius: 14px;
    overflow: hidden;
}

.section-heading {
    padding: 20px 22px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid #eee7e3;
}

.section-heading h2 {
    color: #30262d;
    font-size: 16px;
    margin: 0;
}

.section-heading p {
    color: #918487;
    font-size: 11px;
    margin: 4px 0 0;
}

.section-heading a {
    color: #0b6b4f;
    text-decoration: none;
    font-size: 12px;
    font-weight: 600;
}


/* TABLE */

.table-wrapper {
    width: 100%;
    overflow-x: auto;
}

.requests-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 700px;
}

.requests-table th {
    text-align: left;
    background: #faf9f7;
    color: #76696e;
    font-size: 11px;
    padding: 13px 18px;
    text-transform: uppercase;
}

.requests-table td {
    padding: 15px 18px;
    border-top: 1px solid #eee7e3;
    color: #30262d;
    font-size: 13px;
}


/* ANIMAL CELL */

.animal-cell {
    display: flex;
    align-items: center;
    gap: 10px;
}

.animal-cell .animal-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: #e3f1ea;
    color: #0b6b4f;
    display: flex;
    align-items: center;
    justify-content: center;
}

.animal-cell strong {
    display: block;
    font-size: 12px;
}

.animal-cell small {
    color: #918487;
    font-size: 10px;
}


/* LOCATION */

.location-cell {
    display: flex;
    align-items: center;
    gap: 7px;
}

.location-cell i {
    color: #0b6b4f;
}


/* STATUS BADGES */

.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 11px;
    border-radius: 20px;
    background: #eee9eb;
    color: #756a6e;
    font-size: 11px;
    white-space: nowrap;
}

.status-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: currentColor;
}

.status-badge.pending {
    background: #fbf0da;
    color: #a97825;
}

.status-badge.rescued,
.status-badge.completed,
.status-badge.approved {
    background: #e5f0e5;
    color: #63845d;
}

.status-badge.rejected {
    background: #f8e1df;
    color: #a95d5a;
}


/* ACTION BUTTONS */

.action-buttons {
    display: flex;
    align-items: center;
    gap: 8px;
}

.view-btn,
.delete-btn {
    text-decoration: none;
    padding: 6px 11px;
    border-radius: 7px;
    font-size: 11px;
    font-weight: 600;
}

.view-btn {
    background: #e3f1ea;
    color: #0b6b4f;
}

.view-btn:hover {
    background: #0b6b4f;
    color: #ffffff;
}

.delete-btn {
    background: #f8e1df;
    color: #a95d5a;
}

.delete-btn:hover {
    background: #a95d5a;
    color: #ffffff;
}


/* EMPTY MESSAGE */

.no-data {
    text-align: center;
    padding: 35px !important;
    color: #918487 !important;
}

.no-data i {
    display: block;
    margin-bottom: 8px;
    color: #0b6b4f;
    font-size: 24px;
}

.no-data a {
    color: #0b6b4f;
    text-decoration: none;
    font-weight: 600;
}


/* RESPONSIVE */

@media (max-width: 1100px) {

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .quick-actions {
        grid-template-columns: 1fr;
    }

}


@media (max-width: 768px) {

    .dashboard-sidebar {
        width: 70px;
    }

    .sidebar-logo {
        justify-content: center;
        padding: 20px 10px;
    }

    .sidebar-logo > span,
    .sidebar-nav span,
    .sidebar-bottom span {
        display: none;
    }

    .sidebar-nav {
        padding: 20px 8px;
    }

    .sidebar-nav a,
    .sidebar-bottom a {
        justify-content: center;
        padding: 13px 8px;
    }

    .dashboard-main {
        margin-left: 70px;
        width: calc(100% - 70px);
    }

    .dashboard-header {
        padding: 0 18px;
    }

    .dashboard-content {
        padding: 20px;
    }

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .welcome-section {
        padding: 22px;
        flex-direction: column;
        align-items: flex-start;
        gap: 18px;
    }

    .welcome-section h1 {
        font-size: 20px;
    }

    .user-info,
    .header-user > .fa-chevron-down {
        display: none;
    }

    .mobile-menu {
        display: none;
    }

}


@media (max-width: 480px) {

    .page-title {
        font-size: 19px;
    }

    .dashboard-content {
        padding: 15px;
    }

    .section-heading {
        padding: 16px;
    }

}

</style>

</head>

<body>


<!-- USER SIDEBAR -->

<aside class="dashboard-sidebar">

    <div class="sidebar-logo">

        <div class="paw-logo">
            <i class="fa-solid fa-paw"></i>
        </div>

        <span>Stray Paw</span>

    </div>


    <nav class="sidebar-nav">

        <a href="dashboard.php"
           class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>">

            <i class="fa-solid fa-chart-line"></i>
            <span>Dashboard</span>

        </a>


        <a href="report.php"
           class="<?= $current_page == 'report.php' ? 'active' : '' ?>">

            <i class="fa-solid fa-file-circle-plus"></i>
            <span>Report Animal</span>

        </a>


        <a href="requests.php"
           class="<?= in_array($current_page, ['requests.php', 'request_details.php']) ? 'active' : '' ?>">

            <i class="fa-solid fa-file-circle-exclamation"></i>
            <span>My Requests</span>

        </a>


        <a href="volunteer.php"
           class="<?= $current_page == 'volunteer.php' ? 'active' : '' ?>">

            <i class="fa-solid fa-hand-holding-heart"></i>
            <span>Volunteer</span>

        </a>


    


        <a href="profile.php"
           class="<?= $current_page == 'profile.php' ? 'active' : '' ?>">

            <i class="fa-solid fa-user"></i>
            <span>My Profile</span>

        </a>

    </nav>


    <div class="sidebar-bottom">

        <a href="index.php">

            <i class="fa-solid fa-globe"></i>
            <span>View Website</span>

        </a>


        <a href="logout.php" class="logout-link">

            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Logout</span>

        </a>

    </div>

</aside>


<!-- MAIN DASHBOARD -->

<main class="dashboard-main">


    <header class="dashboard-header">

        <div>

            <span class="page-title">Rescue Ops</span>

        </div>


        <div class="header-user">

            <div class="notification">
                <i class="fa-regular fa-bell"></i>
            </div>


            <div class="user-avatar">

                <?= htmlspecialchars(strtoupper(substr($userName, 0, 1))) ?>

            </div>


            <div class="user-info">

                <strong><?= htmlspecialchars($userName) ?></strong>
                <small>User</small>

            </div>

        </div>

    </header>


    <section class="dashboard-content">


        <!-- WELCOME -->

        <div class="welcome-section">

            <div>

                <h1>
                    Welcome back,
                    <?= htmlspecialchars($userName) ?>!
                </h1>

                <p>
                    Here is an overview of your rescue activities.
                </p>

            </div>


            <a href="report.php" class="new-rescue-btn">

                <i class="fa-solid fa-plus"></i>
                New Rescue

            </a>

        </div>


        <!-- STATISTICS -->

        <div class="stats-grid">


            <div class="stat-card">

                <div class="stat-icon reports-icon">
                    <i class="fa-solid fa-file-lines"></i>
                </div>

                <div class="stat-details">

                    <span>Reports Submitted</span>
                    <h2><?= $totalReports ?></h2>

                </div>

            </div>


            <div class="stat-card">

                <div class="stat-icon pending-icon">
                    <i class="fa-regular fa-clock"></i>
                </div>

                <div class="stat-details">

                    <span>Pending</span>
                    <h2><?= $pendingReports ?></h2>

                </div>

            </div>


            <div class="stat-card">

                <div class="stat-icon rescued-icon">
                    <i class="fa-solid fa-paw"></i>
                </div>

                <div class="stat-details">

                    <span>Rescued</span>
                    <h2><?= $rescuedReports ?></h2>

                </div>

            </div>


            <div class="stat-card volunteer-card">

                <div class="stat-icon volunteer-icon">
                    <i class="fa-solid fa-hand-holding-heart"></i>
                </div>

                <div class="stat-details">

                    <span>Volunteer Status</span>
                    <h2 class="status-text">
                        <?= htmlspecialchars($volunteerStatus) ?>
                    </h2>

                </div>

            </div>


        </div>


        <!-- QUICK ACTIONS -->

        <div class="quick-actions">


            <a href="requests.php" class="quick-card">

                <div class="quick-icon">
                    <i class="fa-solid fa-list-check"></i>
                </div>

                <div>

                    <h3>My Requests</h3>
                    <p>Track your rescue reports</p>

                </div>

                <i class="fa-solid fa-arrow-right"></i>

            </a>


            <a href="requests.php" class="quick-card">

                <div class="quick-icon">
                    <i class="fa-solid fa-notes-medical"></i>
                </div>

                <div>

                    <h3>My Rescue Updates</h3>
                    <p>Check the latest rescue status</p>

                </div>

                <i class="fa-solid fa-arrow-right"></i>

            </a>


            <a href="about.php" class="quick-card">

                <div class="quick-icon">
                    <i class="fa-solid fa-house"></i>
                </div>

                <div>

                    <h3>About Stray Paw</h3>
                    <p>Learn about our rescue mission</p>

                </div>

                <i class="fa-solid fa-arrow-right"></i>

            </a>


        </div>


        <!-- RECENT REQUESTS -->

        <div class="requests-section">


            <div class="section-heading">

                <div>

                    <h2>Recent Requests</h2>
                    <p>Your latest rescue reports</p>

                </div>


                <a href="requests.php">

                    View All
                    <i class="fa-solid fa-arrow-right"></i>

                </a>

            </div>


            <div class="table-wrapper">

                <table class="requests-table">

                    <thead>

                        <tr>

                            <th>Report ID</th>
                            <th>Animal</th>
                            <th>Location</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Action</th>

                        </tr>

                    </thead>


                    <tbody>


                    <?php if ($requests->num_rows > 0): ?>


                        <?php while ($row = $requests->fetch_assoc()): ?>


                            <tr>

                                <td>

                                    <strong>
                                        #RQ-<?= htmlspecialchars($row["request_id"]) ?>
                                    </strong>

                                </td>


                                <td>

                                    <div class="animal-cell">

                                        <div class="animal-icon">

                                            <?php

                                            $animalType = strtolower(trim($row["animal_type"]));

                                            if ($animalType === "cat") {
                                                echo '<i class="fa-solid fa-cat"></i>';
                                            } elseif ($animalType === "dog") {
                                                echo '<i class="fa-solid fa-dog"></i>';
                                            } else {
                                                echo '<i class="fa-solid fa-paw"></i>';
                                            }

                                            ?>

                                        </div>


                                        <div>

                                            <strong>
                                                <?= htmlspecialchars($row["animal_type"]) ?>
                                            </strong>

                                            <small>Animal Report</small>

                                        </div>

                                    </div>

                                </td>


                                <td>

                                    <div class="location-cell">

                                        <i class="fa-solid fa-location-dot"></i>

                                        <?= htmlspecialchars($row["location"]) ?>

                                    </div>

                                </td>


                                <td>

                                    <?php

                                    if (!empty($row["created_at"])) {
                                        echo date("M d, Y", strtotime($row["created_at"]));
                                    } else {
                                        echo "N/A";
                                    }

                                    ?>

                                </td>


                                <td>

                                    <?php

                                    $status = $row["status"] ?? "Pending";

                                    $statusClass = strtolower(
                                        str_replace(" ", "-", $status)
                                    );

                                    ?>

                                    <span class="status-badge <?= htmlspecialchars($statusClass) ?>">

                                        <span class="status-dot"></span>

                                        <?= htmlspecialchars($status) ?>

                                    </span>

                                </td>


                                <td>

                                    <div class="action-buttons">

                                        <a
                                            href="request_details.php?id=<?= urlencode($row["request_id"]) ?>"
                                            class="view-btn">

                                            View

                                        </a>


                                        <a
                                            href="delete_request.php?id=<?= urlencode($row["request_id"]) ?>"
                                            class="delete-btn"
                                            onclick="return confirm('Are you sure you want to delete this rescue request?');">

                                            Delete

                                        </a>

                                    </div>

                                </td>


                            </tr>


                        <?php endwhile; ?>


                    <?php else: ?>


                        <tr>

                            <td colspan="6" class="no-data">

                                <i class="fa-solid fa-paw"></i>

                                <p>
                                    You haven't submitted any rescue reports yet.
                                </p>

                                <a href="report.php">
                                    Report an Animal
                                </a>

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
