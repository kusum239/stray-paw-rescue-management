<?php
require_once "includes/auth.php";
require_once "config/db.php";

$user_id = (int) $_SESSION["user_id"];
$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $animal_type = trim($_POST["animal_type"] ?? "");
    $condition_type = trim($_POST["condition_type"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $location = trim($_POST["location"] ?? "");
    $emergency = $_POST["emergency"] ?? "No";

    if (empty($animal_type) || empty($condition_type) || empty($description) || empty($location)) {
        $message = "Please fill in all required fields.";
        $message_type = "error";
    } else {

        $upload_dir = "uploads/reports/";
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $files = ["photo" => "", "video" => ""];
        $rules = [
            "photo" => ["image_", ["jpg", "jpeg", "png", "webp"]],
            "video" => ["video_", ["mp4", "webm", "mov"]],
        ];

        foreach ($rules as $field => [$prefix, $allowed]) {
            if (!empty($message) || !isset($_FILES[$field]) || $_FILES[$field]["error"] === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $extension = strtolower(pathinfo($_FILES[$field]["name"], PATHINFO_EXTENSION));

            if ($_FILES[$field]["error"] !== UPLOAD_ERR_OK) {
                $message = ucfirst($field) . " upload failed.";
            } elseif (!in_array($extension, $allowed, true)) {
                $message = "Invalid $field format.";
            } else {
                $files[$field] = uniqid($prefix, true) . "." . $extension;
                if (!move_uploaded_file($_FILES[$field]["tmp_name"], $upload_dir . $files[$field])) {
                    $message = "Unable to upload $field.";
                }
            }

            if (!empty($message)) {
                $message_type = "error";
            }
        }

        if (empty($message)) {
            $stmt = $conn->prepare("
                INSERT INTO rescue_requests
                (user_id, animal_type, condition_type, description, location, emergency, photo, video, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending', NOW())
            ");

            if (!$stmt) {
                die("Database error: " . htmlspecialchars($conn->error));
            }

            $stmt->bind_param("isssssss", $user_id, $animal_type, $condition_type, $description,
                $location, $emergency, $files["photo"], $files["video"]);

            if ($stmt->execute()) {
                $stmt->close();
                header("Location: dashboard.php?report=success");
                exit;
            }

            $message = "Failed to submit the rescue request.";
            $message_type = "error";
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Report an Animal | Stray Paw</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
* { box-sizing:border-box; }
body { margin:0; font-family:'Poppins',sans-serif; background:#faf9f7; color:#30262d; }

/* Header and logo */
.site-header { background:#fff; padding:15px 5%; display:flex; justify-content:space-between; align-items:center; box-shadow:0 2px 10px rgba(0,0,0,.07); position:sticky; top:0; z-index:1000; }
.site-logo { display:flex; align-items:center; gap:12px; color:#30262d; font-size:20px; font-weight:700; text-decoration:none; white-space:nowrap; }
.paw-logo { width:42px; height:42px; border-radius:12px; background:#e3f1ea; color:#0b6b4f; display:flex; align-items:center; justify-content:center; font-size:20px; flex-shrink:0; }
.site-nav { display:flex; align-items:center; gap:25px; }
.site-nav a { text-decoration:none; color:#444; font-size:14px; font-weight:600; transition:.3s; }
.site-nav a:hover, .site-nav a.active { color:#0b6b4f; }
.site-nav a.active { border-bottom:2px solid #0b6b4f; padding-bottom:5px; }
.site-nav .logout-link { color:#a95d5a; }
.site-nav .logout-link:hover { color:#07553f; }

/* Form */
.container { width:90%; max-width:750px; margin:40px auto; }
.card { background:#fff; padding:30px; border-radius:12px; box-shadow:0 4px 15px rgba(0,0,0,.06); border:1px solid #e9e2de; }
h1 { margin:0 0 10px; color:#07553f; font-size:27px; }
.subtitle { color:#918487; margin-bottom:25px; font-size:14px; }
.form-group { margin-bottom:20px; }
.form-group > label { display:block; font-weight:600; margin-bottom:8px; font-size:14px; }
input, select, textarea { width:100%; padding:12px; border:1px solid #e9e2de; border-radius:7px; font-family:inherit; font-size:14px; outline:none; background:#fff; }
input:focus, select:focus, textarea:focus { border-color:#0b6b4f; box-shadow:0 0 0 3px rgba(11,107,79,.08); }
textarea { min-height:120px; resize:vertical; }
input[type="file"] { padding:9px; }
input[readonly] { background:#f8faf8; cursor:default; }
.required { color:#d9534f; }
.emergency-box { display:flex; gap:25px; align-items:center; }
.emergency-box label { display:flex; align-items:center; gap:7px; }
.emergency-box input { width:auto; accent-color:#0b6b4f; }
.submit-btn { width:100%; padding:14px; border:none; border-radius:7px; background:#0b6b4f; color:#fff; font-family:inherit; font-size:15px; font-weight:600; cursor:pointer; transition:.3s; }
.submit-btn:hover { background:#07553f; }
.message { padding:12px; border-radius:6px; margin-bottom:20px; font-size:14px; }
.error { background:#fee2e2; color:#b91c1c; }
.info { font-size:12px; color:#918487; margin-top:6px; }
.location-btn { margin-top:10px; padding:11px 15px; background:#e3f1ea; color:#07553f; border:1px solid #c9e1d5; border-radius:7px; font-family:inherit; font-size:13px; font-weight:600; cursor:pointer; }
.location-btn:hover { background:#d8ece2; }
.location-btn:disabled { opacity:.6; cursor:not-allowed; }
.location-status { font-size:12px; color:#918487; margin-top:8px; }

@media (max-width:1000px) {
    .site-header { flex-direction:column; gap:15px; }
    .site-nav { justify-content:center; flex-wrap:wrap; }
}
@media (max-width:600px) {
    .site-header { padding:15px; }
    .site-nav { gap:13px 18px; }
    .site-nav a { font-size:12px; }
    .container { width:94%; margin:25px auto; }
    .card { padding:20px; }
    h1 { font-size:23px; }
}
</style>
</head>
<body>

<header class="site-header">
    <a href="dashboard.php" class="site-logo">
        <span class="paw-logo"><i class="fa-solid fa-paw"></i></span>
        <span>Stray Paw</span>
    </a>
    <nav class="site-nav">
        <a href="dashboard.php">Dashboard</a>
        <a href="report.php" class="active">Report Animal</a>
        <a href="requests.php">My Requests</a>
        <a href="volunteer.php">Volunteer</a>
        <a href="profile.php">My Profile</a>
        <a href="logout.php" class="logout-link" onclick="return confirm('Are you sure you want to log out?');">
            <i class="fa-solid fa-right-from-bracket"></i> Log Out
        </a>
    </nav>
</header>

<main class="container">
    <div class="card">
        <h1>Report an Animal</h1>
        <p class="subtitle">Submit the details of an animal that needs rescue.</p>

        <?php if (!empty($message)): ?>
            <div class="message <?= htmlspecialchars($message_type) ?>"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <div class="form-group">
                <label>Animal Type <span class="required">*</span></label>
                <select name="animal_type" required>
                    <option value="">Select animal</option>
                    <option>Dog</option>
                    <option>Cat</option>
                    <option>Other</option>
                </select>
            </div>

            <div class="form-group">
                <label>Animal Condition <span class="required">*</span></label>
                <select name="condition_type" required>
                    <option value="">Select condition</option>
                    <option>Injured</option>
                    <option>Sick</option>
                    <option>Abandoned</option>
                    <option>Trapped</option>
                    <option>Homeless</option>
                    <option>Other</option>
                </select>
            </div>

            <div class="form-group">
                <label>Description <span class="required">*</span></label>
                <textarea name="description" placeholder="Describe the animal's condition and situation..." required></textarea>
            </div>

            <div class="form-group">
                <label>Location <span class="required">*</span></label>
                <input type="text" name="location" id="location" placeholder="Detecting your location..." required readonly>
                <button type="button" id="detectLocation" class="location-btn">
                    <i class="fa-solid fa-location-crosshairs"></i> Detect My Location
                </button>
                <div class="location-status" id="locationMessage">Please allow location access in your browser.</div>
            </div>

            <div class="form-group">
                <label>Is this an emergency?</label>
                <div class="emergency-box">
                    <label><input type="radio" name="emergency" value="Yes"> Yes</label>
                    <label><input type="radio" name="emergency" value="No" checked> No</label>
                </div>
            </div>

            <div class="form-group">
                <label>Animal Photo</label>
                <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp">
                <div class="info">Accepted formats: JPG, JPEG, PNG, WEBP</div>
            </div>

            <div class="form-group">
                <label>Animal Video</label>
                <input type="file" name="video" accept=".mp4,.webm,.mov">
                <div class="info">Accepted formats: MP4, WEBM, MOV</div>
            </div>

            <button type="submit" class="submit-btn">
                <i class="fa-solid fa-paper-plane"></i> Submit Rescue Request
            </button>
        </form>
    </div>
</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const input = document.getElementById("location");
    const status = document.getElementById("locationMessage");
    const button = document.getElementById("detectLocation");

    function finish(text) {
        status.textContent = text;
        button.disabled = false;
    }

    function detectLocation() {
        if (!navigator.geolocation) {
            finish("Geolocation is not supported by your browser.");
            return;
        }

        status.textContent = "Detecting your current location...";
        button.disabled = true;

        navigator.geolocation.getCurrentPosition(
            async function (position) {
                const { latitude, longitude } = position.coords;
                try {
                    const response = await fetch(
                        `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${latitude}&lon=${longitude}`
                    );
                    if (!response.ok) throw new Error("Location lookup failed");

                    const data = await response.json();
                    if (!data || !data.address) {
                        finish("Unable to find the address. Please try again.");
                        return;
                    }

                    const a = data.address;
                    const parts = [a.road, a.suburb || a.neighbourhood,
                        a.city || a.town || a.village, a.state, a.country].filter(Boolean);
                    input.value = parts.length ? [...new Set(parts)].join(", ") : data.display_name;
                    finish("✓ Your location has been detected successfully.");
                } catch (error) {
                    finish("Unable to detect address. Please try again.");
                }
            },
            function (error) {
                const messages = {
                    1: "Location permission denied. Please allow location access.",
                    2: "Your current location is unavailable.",
                    3: "Location request timed out. Please try again."
                };
                finish(messages[error.code] || "Unable to detect your location.");
            },
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
        );
    }

    detectLocation();
    button.addEventListener("click", detectLocation);
});
</script>
</body>
</html>