<?php
require_once "includes/auth.php";
require_once "config/db.php";

$user_id = (int) $_SESSION["user_id"];
$message = "";
$error = "";

$stmt = $conn->prepare("SELECT * FROM volunteer_application WHERE user_id = ? ORDER BY application_id DESC LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$existing = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $availability = trim($_POST["availability"] ?? "");

    if ($availability === "") {
        $error = "Please select your availability.";
    } elseif ($existing) {
        $error = "You have already submitted a volunteer application.";
    } else {
        $stmt = $conn->prepare("INSERT INTO volunteer_application (user_id, availability) VALUES (?, ?)");
        $stmt->bind_param("is", $user_id, $availability);

        if ($stmt->execute()) {
            $message = "Your volunteer application has been submitted successfully.";
            $existing = ["availability" => $availability, "status" => "Pending"];
        } else {
            $error = "Unable to submit application. Please try again.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Volunteer | Stray Paw</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
* { box-sizing:border-box; }
body { margin:0; font-family:'Poppins',sans-serif; background:#faf9f7; color:#30262d; }

/* Header and logo */
.user-header { background:#fff; min-height:75px; padding:0 6%; display:flex; justify-content:space-between; align-items:center; gap:20px; box-shadow:0 2px 12px rgba(0,0,0,.05); position:sticky; top:0; z-index:1000; }
.user-logo { display:flex; align-items:center; gap:12px; font-size:20px; font-weight:700; color:#30262d; text-decoration:none; white-space:nowrap; }
.paw-logo { width:42px; height:42px; border-radius:12px; background:#e3f1ea; color:#0b6b4f; display:flex; align-items:center; justify-content:center; font-size:20px; flex-shrink:0; }
.user-nav { display:flex; align-items:center; gap:25px; }
.user-nav a { text-decoration:none; color:#625c5e; font-size:13px; font-weight:500; padding:27px 0; transition:.3s; white-space:nowrap; }
.user-nav a:hover, .user-nav a.active { color:#0b6b4f; }
.user-nav a.active { border-bottom:3px solid #0b6b4f; }
.user-nav .logout-btn { background:#0b6b4f; color:#fff; padding:10px 18px; border-radius:7px; }
.user-nav .logout-btn:hover { background:#07553f; color:#fff; }

/* Content */
.volunteer-section { max-width:1000px; margin:55px auto; padding:0 20px; }
.page-heading { margin-bottom:30px; }
.page-heading h1 { font-size:30px; color:#173f32; margin:0 0 10px; }
.page-heading p { font-size:14px; color:#918487; line-height:1.8; margin:0; max-width:650px; }
.volunteer-banner { background:#0b6b4f; border-radius:15px; padding:30px 35px; color:#fff; margin-bottom:25px; display:flex; align-items:center; justify-content:space-between; gap:20px; }
.banner-content h2 { font-size:21px; margin:0 0 8px; }
.banner-content p { font-size:13px; line-height:1.8; color:#e3f1ea; margin:0; max-width:600px; }
.banner-icon { width:75px; height:75px; min-width:75px; border-radius:50%; background:rgba(255,255,255,.14); display:flex; align-items:center; justify-content:center; font-size:34px; }
.form-card { background:#fff; border:1px solid #e9e2de; border-radius:14px; padding:32px; box-shadow:0 5px 20px rgba(0,0,0,.035); }
.card-heading { font-size:19px; color:#173f32; font-weight:600; margin:0 0 8px; }
.card-description { font-size:12px; color:#918487; margin:0 0 25px; line-height:1.7; }
.form-group { margin-bottom:23px; }
.form-group label { display:block; font-size:13px; font-weight:600; margin-bottom:10px; }
.form-group select { width:100%; padding:14px; border:1px solid #e9e2de; border-radius:8px; background:#fff; font-family:inherit; font-size:13px; color:#30262d; outline:none; cursor:pointer; }
.form-group select:focus { border-color:#0b6b4f; box-shadow:0 0 0 3px rgba(11,107,79,.08); }
.btn { display:inline-flex; align-items:center; justify-content:center; gap:9px; padding:13px 23px; border:none; border-radius:8px; background:#0b6b4f; color:#fff; font-family:inherit; font-size:13px; font-weight:600; cursor:pointer; transition:.3s; }
.btn:hover { background:#07553f; transform:translateY(-1px); }
.success-message, .error-message { padding:14px 17px; margin-bottom:22px; border-radius:8px; font-size:13px; display:flex; align-items:center; gap:10px; }
.success-message { background:#e5f0e5; color:#426b52; }
.error-message { background:#f8e1df; color:#a95d5a; }

/* Application status */
.application-status { background:#f7faf7; border:1px solid #dfeae1; border-radius:12px; padding:25px; }
.status-title { display:flex; align-items:center; gap:12px; margin-bottom:18px; }
.status-icon { width:45px; height:45px; border-radius:10px; background:#e3f1ea; color:#0b6b4f; display:flex; align-items:center; justify-content:center; font-size:20px; }
.status-title h3 { font-size:17px; color:#173f32; margin:0; }
.status-title span { font-size:11px; color:#918487; }
.status-info { display:grid; grid-template-columns:1fr 1fr; gap:15px; }
.status-detail { background:#fff; border:1px solid #e9e2de; border-radius:9px; padding:17px; }
.status-detail small { display:block; font-size:11px; color:#918487; margin-bottom:7px; }
.status-detail strong { font-size:14px; color:#173f32; }
.status-badge { display:inline-block; padding:5px 12px; border-radius:20px; background:#fbf0da; color:#a17a34; font-size:11px; font-weight:600; }
.status-badge.active { background:#e5f0e5; color:#63845d; }
.status-badge.rejected { background:#f8e1df; color:#a95d5a; }
.status-note { margin-top:18px; font-size:12px; line-height:1.8; color:#655b56; }

@media (max-width:850px) {
    .user-header { flex-direction:column; padding:15px 5%; }
    .user-nav { justify-content:center; flex-wrap:wrap; gap:15px 20px; }
    .user-nav a { padding:8px 0; }
    .volunteer-section { margin:35px auto; }
}
@media (max-width:550px) {
    .user-nav { gap:12px 15px; }
    .user-nav a { font-size:11px; }
    .page-heading h1 { font-size:25px; }
    .volunteer-banner { padding:23px; }
    .banner-icon { width:55px; height:55px; min-width:55px; font-size:25px; }
    .banner-content h2 { font-size:17px; }
    .form-card { padding:22px 18px; }
    .status-info { grid-template-columns:1fr; }
    .btn { width:100%; }
}
</style>
</head>
<body>

<header class="user-header">
    <a href="dashboard.php" class="user-logo">
        <span class="paw-logo"><i class="fa-solid fa-paw"></i></span>
        <span>Stray Paw</span>
    </a>
    <nav class="user-nav">
        <a href="dashboard.php">Dashboard</a>
        <a href="report.php">Report Animal</a>
        <a href="requests.php">My Requests</a>
        <a href="volunteer.php" class="active">Volunteer</a>
        <a href="profile.php">My Profile</a>
        <a href="logout.php" class="logout-btn" onclick="return confirm('Are you sure you want to log out?');">
            <i class="fa-solid fa-right-from-bracket"></i> Log Out
        </a>
    </nav>
</header>

<main class="volunteer-section">

    <div class="page-heading">
        <h1>Become a Volunteer</h1>
        <p>Join our rescue community and help provide care and support to stray animals. Every helping hand makes a difference.</p>
    </div>

    <section class="volunteer-banner">
        <div class="banner-content">
            <h2>Be a Voice for the Voiceless</h2>
            <p>Your time and compassion can help injured and abandoned animals receive the care and attention they deserve. Apply today and become part of our rescue community.</p>
        </div>
        <div class="banner-icon"><i class="fa-solid fa-hand-holding-heart"></i></div>
    </section>

    <section class="form-card">

        <?php if ($message): ?>
            <div class="success-message"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error-message"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($existing): ?>
            <?php
            $status = $existing["status"] ?? "Pending";
            $key = strtolower(trim($status));
            $statusClass = in_array($key, ["active", "approved"], true) ? "active" : ($key === "rejected" ? "rejected" : "");
            ?>
            <h2 class="card-heading">Your Volunteer Application</h2>
            <p class="card-description">Here is the latest information about your volunteer application.</p>

            <div class="application-status">
                <div class="status-title">
                    <div class="status-icon"><i class="fa-solid fa-paw"></i></div>
                    <div>
                        <h3>Application Submitted</h3>
                        <span>Thank you for your interest in volunteering.</span>
                    </div>
                </div>
                <div class="status-info">
                    <div class="status-detail">
                        <small>Your Availability</small>
                        <strong><?= htmlspecialchars($existing["availability"] ?? "Not provided") ?></strong>
                    </div>
                    <div class="status-detail">
                        <small>Application Status</small>
                        <span class="status-badge <?= $statusClass ?>"><?= htmlspecialchars($status) ?></span>
                    </div>
                </div>
                <p class="status-note">
                    <i class="fa-solid fa-circle-info"></i>
                    Your application status will be updated by the administrator. Please check this page for updates.
                </p>
            </div>

        <?php else: ?>
            <h2 class="card-heading">Volunteer Application Form</h2>
            <p class="card-description">Please select your availability to submit your application.</p>

            <form method="POST">
                <div class="form-group">
                    <label for="availability"><i class="fa-regular fa-calendar"></i> Your Availability</label>
                    <select id="availability" name="availability" required>
                        <option value="">Select your availability</option>
                        <?php
                        $options = ["Weekdays" => "Weekdays", "Weekends" => "Weekends", "Both" => "Both Weekdays and Weekends"];
                        foreach ($options as $value => $label): ?>
                            <option value="<?= $value ?>" <?= ($_POST["availability"] ?? "") === $value ? "selected" : "" ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="btn" type="submit">
                    <i class="fa-solid fa-hand-holding-heart"></i> Submit Application
                </button>
            </form>
        <?php endif; ?>

    </section>
</main>

</body>
</html>