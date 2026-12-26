
<?php

require_once "includes/auth.php";
require_once "config/db.php";

$user_id = (int) $_SESSION["user_id"];

$stmt = $conn->prepare("
    SELECT
        request_id,
        animal_type,
        condition_type,
        location,
        status,
        photo,
        video,
        created_at
    FROM rescue_requests
    WHERE user_id = ?
    ORDER BY request_id DESC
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

    <title>My Requests | Stray Paw</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"
    >

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            background: #faf9f7;
            color: #30262d;
        }

        /* Navigation Header */

        .site-header {
            background: #ffffff;
            padding: 15px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.07);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .site-logo {
            color: #0b6b4f;
            font-size: 23px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
        }

        .site-nav {
            display: flex;
            align-items: center;
            gap: 25px;
        }

        .site-nav a {
            text-decoration: none;
            color: #444;
            font-size: 14px;
            font-weight: 600;
            transition: 0.3s;
        }

        .site-nav a:hover,
        .site-nav a.active {
            color: #0b6b4f;
        }

        .site-nav a.active {
            border-bottom: 2px solid #0b6b4f;
            padding-bottom: 5px;
        }

        .site-nav .logout-link {
            color: #a95d5a;
        }

        .site-nav .logout-link:hover {
            color: #07553f;
        }

        /* Main Container */

        .container {
            width: 90%;
            max-width: 1150px;
            margin: 40px auto;
        }

        /* Page Header */

        .requests-page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 30px;
        }

        .requests-page-header h1 {
            margin: 0 0 8px;
            font-size: 30px;
            color: #07553f;
        }

        .requests-page-header p {
            margin: 0;
            color: #918487;
            font-size: 14px;
        }

        /* Buttons */

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 18px;
            border-radius: 8px;
            background: #0b6b4f;
            color: white;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: 0.3s;
        }

        .btn:hover {
            background: #07553f;
        }

        /* Requests List */

        .requests-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .request-card {
            background: #ffffff;
            border: 1px solid #e9e2de;
            border-radius: 15px;
            padding: 24px;
            box-shadow: 0 6px 20px rgba(30, 60, 45, 0.05);
        }

        .request-card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 18px;
            border-bottom: 1px solid #edf0ec;
        }

        .request-id {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .request-id span {
            font-size: 12px;
            color: #918487;
        }

        .request-id strong {
            font-size: 17px;
            color: #07553f;
        }

        /* Request Content */

        .request-card-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 30px;
            padding: 22px 0;
        }

        .request-animal {
            display: flex;
            align-items: center;
            gap: 15px;
            min-width: 220px;
        }

        .request-animal h3 {
            margin: 0 0 4px;
            color: #07553f;
            font-size: 18px;
        }

        .request-animal p {
            margin: 0;
            color: #918487;
            font-size: 13px;
        }

        .animal-icon {
            width: 50px;
            height: 50px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e3f1ea;
            color: #0b6b4f;
            font-size: 21px;
            flex-shrink: 0;
        }

        /* Request Information */

        .request-info {
            display: grid;
            grid-template-columns: repeat(2, minmax(180px, 1fr));
            gap: 12px 30px;
            flex: 1;
        }

        .request-info div {
            display: flex;
            align-items: center;
            gap: 9px;
            color: #655b56;
            font-size: 13px;
            overflow-wrap: anywhere;
        }

        .request-info i {
            width: 17px;
            color: #0b6b4f;
            flex-shrink: 0;
        }

        /* Status Badges */

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 12px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: currentColor;
        }

        .status-badge.pending {
            background: #fbf0da;
            color: #b4863c;
        }

        .status-badge.rescued,
        .status-badge.completed {
            background: #e5f0e5;
            color: #63845d;
        }

        .status-badge.assigned {
            background: #e3f1ea;
            color: #0b6b4f;
        }

        .status-badge.in-progress {
            background: #f8e9df;
            color: #b66b46;
        }

        .status-badge.rejected {
            background: #f8e1df;
            color: #a95d5a;
        }

        /* Request Actions */

        .request-card-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            padding-top: 18px;
            border-top: 1px solid #edf0ec;
        }

        .view-btn,
        .delete-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 9px 15px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: 0.2s ease;
        }

        .view-btn {
            background: #e3f1ea;
            color: #07553f;
            border: 1px solid #c9e1d5;
        }

        .view-btn:hover {
            background: #0b6b4f;
            color: #ffffff;
        }

        .delete-btn {
            background: #f8e1df;
            color: #a95d5a;
            border: 1px solid #f1d4d0;
        }

        .delete-btn:hover {
            background: #a95d5a;
            color: #ffffff;
        }

        /* Empty Requests */

        .empty-requests {
            background: #ffffff;
            border: 1px solid #e9e2de;
            border-radius: 15px;
            padding: 60px 20px;
            text-align: center;
            box-shadow: 0 6px 20px rgba(30, 60, 45, 0.05);
        }

        .empty-icon {
            width: 70px;
            height: 70px;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #e3f1ea;
            color: #0b6b4f;
            font-size: 28px;
        }

        .empty-requests h2 {
            margin: 0 0 8px;
            color: #07553f;
        }

        .empty-requests p {
            margin: 0 0 25px;
            color: #918487;
            font-size: 14px;
        }

        /* Responsive Design */

        @media (max-width: 1000px) {

            .site-header {
                flex-direction: column;
                gap: 15px;
            }

            .site-nav {
                justify-content: center;
                flex-wrap: wrap;
            }

        }

        @media (max-width: 850px) {

            .requests-page-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .request-card-content {
                align-items: flex-start;
                flex-direction: column;
            }

            .request-info {
                width: 100%;
            }

        }

        @media (max-width: 600px) {

            .site-header {
                padding: 15px;
            }

            .site-nav {
                justify-content: center;
                flex-wrap: wrap;
                gap: 13px 18px;
            }

            .site-nav a {
                font-size: 12px;
            }

            .container {
                width: 94%;
                margin: 25px auto;
            }

            .requests-page-header h1 {
                font-size: 24px;
            }

            .request-card {
                padding: 18px;
            }

            .request-card-top {
                align-items: flex-start;
                gap: 12px;
                flex-direction: column;
            }

            .request-info {
                grid-template-columns: 1fr;
            }

            .request-card-actions {
                justify-content: stretch;
                flex-direction: column;
            }

            .view-btn,
            .delete-btn {
                width: 100%;
            }

        }

    </style>

</head>

<body>

    <!-- Navigation Header -->

    <header class="site-header">

        <a href="dashboard.php" class="site-logo">
            🐾 Stray Paw
        </a>

        <nav class="site-nav">

            <a href="dashboard.php">
                Dashboard
            </a>

            <a href="report.php">
                Report Animal
            </a>

            <a href="requests.php" class="active">
                My Requests
            </a>

            <a href="volunteer.php">
                Volunteer
            </a>

            <a href="profile.php">
                My Profile
            </a>

            <a
                href="logout.php"
                class="logout-link"
                onclick="return confirm('Are you sure you want to log out?');"
            >
                <i class="fa-solid fa-right-from-bracket"></i>
                Log Out
            </a>

        </nav>

    </header>

    <!-- Main Content -->

    <main class="container">

        <div class="requests-page-header">

            <div>

                <h1>My Rescue Requests</h1>

                <p>
                    View and manage the rescue requests you have submitted.
                </p>

            </div>

            <a href="report.php" class="btn">
                <i class="fa-solid fa-plus"></i>
                Report an Animal
            </a>

        </div>

        <?php if ($requests->num_rows > 0): ?>

            <div class="requests-list">

                <?php while ($request = $requests->fetch_assoc()): ?>

                    <?php

                    $status = $request["status"] ?? "Pending";

                    $statusClass = strtolower(
                        str_replace(" ", "-", trim($status))
                    );

                    $animalType = strtolower(
                        trim($request["animal_type"] ?? "")
                    );

                    ?>

                    <div class="request-card">

                        <div class="request-card-top">

                            <div class="request-id">

                                <span>Report ID</span>

                                <strong>
                                    #RQ-<?php echo htmlspecialchars($request["request_id"]); ?>
                                </strong>

                            </div>

                            <span class="status-badge <?php echo htmlspecialchars($statusClass); ?>">

                                <span class="status-dot"></span>

                                <?php echo htmlspecialchars($status); ?>

                            </span>

                        </div>

                        <div class="request-card-content">

                            <div class="request-animal">

                                <div class="animal-icon">

                                    <?php

                                    if ($animalType === "dog") {
                                        echo '<i class="fa-solid fa-dog"></i>';
                                    } elseif ($animalType === "cat") {
                                        echo '<i class="fa-solid fa-cat"></i>';
                                    } else {
                                        echo '<i class="fa-solid fa-paw"></i>';
                                    }

                                    ?>

                                </div>

                                <div>

                                    <h3>
                                        <?php echo htmlspecialchars($request["animal_type"] ?? "Unknown"); ?>
                                    </h3>

                                    <p>
                                        <?php echo htmlspecialchars($request["condition_type"] ?? "N/A"); ?>
                                    </p>

                                </div>

                            </div>

                            <div class="request-info">

                                <div>
                                    <i class="fa-solid fa-location-dot"></i>

                                    <span>
                                        <?php echo htmlspecialchars($request["location"] ?? "N/A"); ?>
                                    </span>
                                </div>

                                <div>
                                    <i class="fa-regular fa-calendar"></i>

                                    <span>
                                        <?php
                                        echo !empty($request["created_at"])
                                            ? date("M d, Y", strtotime($request["created_at"]))
                                            : "N/A";
                                        ?>
                                    </span>
                                </div>

                                <div>
                                    <i class="fa-solid fa-camera"></i>

                                    <span>
                                        <?php echo !empty($request["photo"]) ? "Photo attached" : "No photo"; ?>
                                    </span>
                                </div>

                                <div>
                                    <i class="fa-solid fa-video"></i>

                                    <span>
                                        <?php echo !empty($request["video"]) ? "Video attached" : "No video"; ?>
                                    </span>
                                </div>

                            </div>

                        </div>

                        <div class="request-card-actions">

                            <a
                                href="request_details.php?id=<?php echo urlencode($request["request_id"]); ?>"
                                class="view-btn"
                            >
                                <i class="fa-solid fa-eye"></i>
                                View Details
                            </a>

                            <a
                                href="delete_request.php?id=<?php echo urlencode($request["request_id"]); ?>"
                                class="delete-btn"
                                onclick="return confirm('Are you sure you want to delete this rescue request?');"
                            >
                                <i class="fa-solid fa-trash"></i>
                                Delete
                            </a>

                        </div>

                    </div>

                <?php endwhile; ?>

            </div>

        <?php else: ?>

            <div class="empty-requests">

                <div class="empty-icon">
                    <i class="fa-solid fa-paw"></i>
                </div>

                <h2>No Rescue Requests Yet</h2>

                <p>
                    You have not submitted any rescue requests.
                </p>

                <a href="report.php" class="btn">
                    <i class="fa-solid fa-plus"></i>
                    Report an Animal
                </a>

            </div>

        <?php endif; ?>

    </main>

</body>

</html>

<?php

$stmt->close();

?>
