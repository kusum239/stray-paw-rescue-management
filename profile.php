<?php
require_once "includes/auth.php";
require_once "config/db.php";

$user_id = (int) $_SESSION["user_id"];

$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    die("User profile not found.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Profile | Stray Paw</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
* { box-sizing:border-box; }
body { margin:0; font-family:'Poppins',sans-serif; background:#faf9f7; color:#30262d; }

/* Header */
.user-header { background:#fff; min-height:75px; padding:0 6%; display:flex; justify-content:space-between; align-items:center; gap:20px; box-shadow:0 2px 12px rgba(0,0,0,.05); position:sticky; top:0; z-index:1000; }
.user-logo { display:flex; align-items:center; gap:12px; font-size:20px; font-weight:700; color:#30262d; text-decoration:none; white-space:nowrap; }
.logo-paw { width:42px; height:42px; border-radius:12px; background:#e3f1ea; color:#0b6b4f; display:flex; align-items:center; justify-content:center; font-size:20px; flex-shrink:0; }
.user-nav { display:flex; align-items:center; gap:25px; }
.user-nav a { text-decoration:none; color:#625c5e; font-size:13px; font-weight:500; padding:27px 0; transition:.3s; white-space:nowrap; }
.user-nav a:hover, .user-nav a.active { color:#0b6b4f; }
.user-nav a.active { border-bottom:3px solid #0b6b4f; }
.user-nav .logout-btn { background:#0b6b4f; color:#fff; padding:10px 18px; border-radius:7px; }
.user-nav .logout-btn:hover { background:#07553f; color:#fff; }

/* Profile */
.profile-section { max-width:1050px; margin:55px auto; padding:0 20px; }
.profile-heading { margin-bottom:30px; }
.profile-heading h1 { font-size:30px; color:#173f32; margin:0 0 8px; font-weight:700; }
.profile-heading p { color:#918487; font-size:14px; margin:0; line-height:1.7; }
.profile-layout { display:grid; grid-template-columns:280px 1fr; gap:25px; align-items:stretch; }
.profile-sidebar, .profile-details { background:#fff; border:1px solid #e9e2de; border-radius:14px; box-shadow:0 5px 20px rgba(0,0,0,.035); }
.profile-sidebar { padding:35px 25px; text-align:center; }
.profile-avatar { width:100px; height:100px; background:#e3f1ea; color:#0b6b4f; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:38px; font-weight:600; margin:0 auto 18px; border:5px solid #f4f8f5; }
.profile-sidebar h2 { font-size:19px; color:#173f32; margin:0 0 6px; overflow-wrap:anywhere; }
.user-email { font-size:12px; color:#918487; word-break:break-word; }
.account-status { display:inline-block; margin-top:20px; padding:7px 15px; border-radius:20px; background:#e5f0e5; color:#63845d; font-size:11px; font-weight:600; }
.profile-details { padding:30px; }
.details-heading { font-size:18px; font-weight:600; color:#173f32; margin:0 0 25px; padding-bottom:17px; border-bottom:1px solid #eee8e4; }
.detail-item { display:flex; align-items:center; gap:18px; padding:18px 0; border-bottom:1px solid #f0ece9; }
.detail-icon { width:43px; height:43px; flex-shrink:0; background:#eaf3ee; border-radius:10px; display:flex; align-items:center; justify-content:center; color:#0b6b4f; font-size:18px; }
.detail-info { min-width:0; }
.detail-label { display:block; font-size:11px; color:#918487; margin-bottom:5px; }
.detail-value { display:block; font-size:14px; font-weight:500; overflow-wrap:anywhere; }
.profile-note { margin-top:25px; padding:17px 20px; background:#f0f6f2; border-left:4px solid #0b6b4f; border-radius:7px; color:#456858; font-size:12px; line-height:1.8; }
.profile-footer { text-align:center; padding:22px 15px; margin-top:55px; background:#fff; border-top:1px solid #e9e2de; color:#918487; font-size:12px; }

@media (max-width:850px) {
    .user-header { flex-direction:column; padding:15px 5%; }
    .user-nav { justify-content:center; flex-wrap:wrap; gap:15px 20px; }
    .user-nav a { padding:8px 0; }
    .profile-layout { grid-template-columns:1fr; }
    .profile-section { margin:35px auto; }
}
@media (max-width:480px) {
    .user-nav { gap:12px 15px; }
    .user-nav a { font-size:11px; }
    .profile-heading h1 { font-size:25px; }
    .profile-details { padding:22px 18px; }
    .profile-sidebar { padding:28px 18px; }
}
</style>
</head>
<body>

<header class="user-header">
    <a href="dashboard.php" class="user-logo">
        <span class="logo-paw"><i class="fa-solid fa-paw"></i></span>
        <span>Stray Paw</span>
    </a>
    <nav class="user-nav">
        <a href="dashboard.php">Dashboard</a>
        <a href="report.php">Report Animal</a>
        <a href="requests.php">My Requests</a>
        <a href="volunteer.php">Volunteer</a>
        <a href="profile.php" class="active">My Profile</a>
        <a href="logout.php" class="logout-btn" onclick="return confirm('Are you sure you want to log out?');">
            <i class="fa-solid fa-right-from-bracket"></i> Log Out
        </a>
    </nav>
</header>

<main class="profile-section">
    <div class="profile-heading">
        <h1>My Profile</h1>
        <p>View your personal information and account details.</p>
    </div>

    <div class="profile-layout">
        <div class="profile-sidebar">
            <div class="profile-avatar"><?= htmlspecialchars(strtoupper(substr($user["name"] ?? "U", 0, 1))) ?></div>
            <h2><?= htmlspecialchars($user["name"] ?? "") ?></h2>
            <p class="user-email"><?= htmlspecialchars($user["email"] ?? "") ?></p>
            <span class="account-status"><i class="fa-solid fa-circle-check"></i> Registered User</span>
        </div>

        <div class="profile-details">
            <h3 class="details-heading"><i class="fa-regular fa-user"></i> Personal Information</h3>
            <?php
            $details = [
                ["user", "Full Name", $user["name"] ?? ""],
                ["envelope", "Email Address", $user["email"] ?? ""],
                ["phone", "Phone Number", $user["phone"] ?? "Not provided"],
                ["location-dot", "Address", $user["address"] ?? "Not provided"],
            ];
            foreach ($details as [$icon, $label, $value]): ?>
                <div class="detail-item">
                    <div class="detail-icon"><i class="fa-solid fa-<?= $icon ?>"></i></div>
                    <div class="detail-info">
                        <span class="detail-label"><?= $label ?></span>
                        <span class="detail-value"><?= htmlspecialchars($value) ?></span>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="profile-note">
                <i class="fa-solid fa-heart"></i>
                Thank you for being part of Stray Paw. Your support helps us provide better care and rescue assistance to stray animals.
            </div>
        </div>
    </div>
</main>

<footer class="profile-footer">
    © 2026 Stray Paw Rescue Management System. All Rights Reserved.
</footer>

</body>
</html>