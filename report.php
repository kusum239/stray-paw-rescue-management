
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

    if (
        empty($animal_type) ||
        empty($condition_type) ||
        empty($description) ||
        empty($location)
    ) {
        $message = "Please fill in all required fields.";
        $message_type = "error";
    } else {

        $upload_dir = "uploads/reports/";

        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $image_name = "";
        $video_name = "";

        // Photo upload

        if (
            isset($_FILES["photo"]) &&
            $_FILES["photo"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES["photo"]["error"] !== UPLOAD_ERR_OK) {

                $message = "Photo upload failed.";
                $message_type = "error";

            } else {

                $allowed_images = ["jpg", "jpeg", "png", "webp"];

                $extension = strtolower(
                    pathinfo($_FILES["photo"]["name"], PATHINFO_EXTENSION)
                );

                if (!in_array($extension, $allowed_images, true)) {

                    $message = "Invalid photo format.";
                    $message_type = "error";

                } else {

                    $image_name = uniqid("image_", true) . "." . $extension;

                    if (!move_uploaded_file(
                        $_FILES["photo"]["tmp_name"],
                        $upload_dir . $image_name
                    )) {
                        $message = "Unable to upload photo.";
                        $message_type = "error";
                    }
                }
            }
        }

        // Video upload

        if (
            empty($message) &&
            isset($_FILES["video"]) &&
            $_FILES["video"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {

            if ($_FILES["video"]["error"] !== UPLOAD_ERR_OK) {

                $message = "Video upload failed.";
                $message_type = "error";

            } else {

                $allowed_videos = ["mp4", "webm", "mov"];

                $extension = strtolower(
                    pathinfo($_FILES["video"]["name"], PATHINFO_EXTENSION)
                );

                if (!in_array($extension, $allowed_videos, true)) {

                    $message = "Invalid video format.";
                    $message_type = "error";

                } else {

                    $video_name = uniqid("video_", true) . "." . $extension;

                    if (!move_uploaded_file(
                        $_FILES["video"]["tmp_name"],
                        $upload_dir . $video_name
                    )) {
                        $message = "Unable to upload video.";
                        $message_type = "error";
                    }
                }
            }
        }

        // Insert rescue request

        if (empty($message)) {

            $sql = "
                INSERT INTO rescue_requests
                (
                    user_id,
                    animal_type,
                    condition_type,
                    description,
                    location,
                    emergency,
                    photo,
                    video,
                    status,
                    created_at
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending', NOW())
            ";

            $stmt = $conn->prepare($sql);

            if (!$stmt) {
                die("Database error: " . htmlspecialchars($conn->error));
            }

            $stmt->bind_param(
                "isssssss",
                $user_id,
                $animal_type,
                $condition_type,
                $description,
                $location,
                $emergency,
                $image_name,
                $video_name
            );

            if ($stmt->execute()) {

                $stmt->close();

                header("Location: dashboard.php?report=success");
                exit;

            } else {

                $message = "Failed to submit the rescue request.";
                $message_type = "error";

                $stmt->close();
            }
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
            max-width: 750px;
            margin: 40px auto;
        }

        .card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.06);
            border: 1px solid #e9e2de;
        }

        h1 {
            margin-top: 0;
            margin-bottom: 10px;
            color: #07553f;
            font-size: 27px;
        }

        .subtitle {
            color: #918487;
            margin-bottom: 25px;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group > label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 14px;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #e9e2de;
            border-radius: 7px;
            font-family: inherit;
            font-size: 14px;
            outline: none;
            background: #fff;
        }

        input:focus,
        select:focus,
        textarea:focus {
            border-color: #0b6b4f;
            box-shadow: 0 0 0 3px rgba(11, 107, 79, 0.08);
        }

        textarea {
            min-height: 120px;
            resize: vertical;
        }

        input[type="file"] {
            padding: 9px;
        }

        input[readonly] {
            background: #f8faf8;
            cursor: default;
        }

        .required {
            color: #d9534f;
        }

        /* Emergency Options */

        .emergency-box {
            display: flex;
            gap: 25px;
            align-items: center;
        }

        .emergency-box label {
            display: flex;
            align-items: center;
            gap: 7px;
            font-weight: 400;
            margin: 0;
        }

        .emergency-box input {
            width: auto;
            accent-color: #0b6b4f;
        }

        /* Submit Button */

        .submit-btn {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 7px;
            background: #0b6b4f;
            color: white;
            font-family: inherit;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
        }

        .submit-btn:hover {
            background: #07553f;
        }

        .submit-btn:disabled {
            background: #999;
            cursor: not-allowed;
        }

        /* Messages */

        .message {
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .error {
            background: #fee2e2;
            color: #b91c1c;
        }

        .info {
            font-size: 12px;
            color: #918487;
            margin-top: 6px;
        }

        /* Location Button */

        .location-btn {
            margin-top: 10px;
            padding: 11px 15px;
            background: #e3f1ea;
            color: #07553f;
            border: 1px solid #c9e1d5;
            border-radius: 7px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .location-btn:hover {
            background: #d8ece2;
        }

        .location-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .location-status {
            font-size: 12px;
            color: #918487;
            margin-top: 8px;
        }

        /* Mobile Responsive */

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

            .card {
                padding: 20px;
            }

            h1 {
                font-size: 23px;
            }

        }

    </style>

</head>

<body>

    <!-- Navigation Header -->

    <header class="site-header">

        <div class="sidebar-logo">

        <div class="paw-logo">
            <i class="fa-solid fa-paw"></i>
        </div>

        <span>Stray Paw</span>

    </div>

        <nav class="site-nav">

            <a href="dashboard.php">
                Dashboard
            </a>

            <a href="report.php" class="active">
                Report Animal
            </a>

            <a href="requests.php">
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

    <!-- Report Form -->

    <main class="container">

        <div class="card">

            <h1>Report an Animal</h1>

            <p class="subtitle">
                Submit the details of an animal that needs rescue.
            </p>

            <?php if (!empty($message)): ?>

                <div class="message <?php echo htmlspecialchars($message_type); ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>

            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">

                <!-- Animal Type -->

                <div class="form-group">

                    <label>
                        Animal Type <span class="required">*</span>
                    </label>

                    <select name="animal_type" required>

                        <option value="">Select animal</option>
                        <option value="Dog">Dog</option>
                        <option value="Cat">Cat</option>
                        <option value="Other">Other</option>

                    </select>

                </div>

                <!-- Animal Condition -->

                <div class="form-group">

                    <label>
                        Animal Condition <span class="required">*</span>
                    </label>

                    <select name="condition_type" required>

                        <option value="">Select condition</option>
                        <option value="Injured">Injured</option>
                        <option value="Sick">Sick</option>
                        <option value="Abandoned">Abandoned</option>
                        <option value="Trapped">Trapped</option>
                        <option value="Homeless">Homeless</option>
                        <option value="Other">Other</option>

                    </select>

                </div>

                <!-- Description -->

                <div class="form-group">

                    <label>
                        Description <span class="required">*</span>
                    </label>

                    <textarea
                        name="description"
                        placeholder="Describe the animal's condition and situation..."
                        required
                    ></textarea>

                </div>

                <!-- Automatically Detected Location -->

                <div class="form-group">

                    <label>
                        Location <span class="required">*</span>
                    </label>

                    <input
                        type="text"
                        name="location"
                        id="location"
                        placeholder="Detecting your location..."
                        required
                        readonly
                    >

                    <button
                        type="button"
                        id="detectLocation"
                        class="location-btn"
                    >
                        <i class="fa-solid fa-location-crosshairs"></i>
                        Detect My Location
                    </button>

                    <div class="location-status" id="locationMessage">
                        Please allow location access in your browser.
                    </div>

                </div>

                <!-- Emergency -->

                <div class="form-group">

                    <label>Is this an emergency?</label>

                    <div class="emergency-box">

                        <label>
                            <input
                                type="radio"
                                name="emergency"
                                value="Yes"
                            >
                            Yes
                        </label>

                        <label>
                            <input
                                type="radio"
                                name="emergency"
                                value="No"
                                checked
                            >
                            No
                        </label>

                    </div>

                </div>

                <!-- Photo Upload -->

                <div class="form-group">

                    <label>Animal Photo</label>

                    <input
                        type="file"
                        name="photo"
                        accept=".jpg,.jpeg,.png,.webp"
                    >

                    <div class="info">
                        Accepted formats: JPG, JPEG, PNG, WEBP
                    </div>

                </div>

                <!-- Video Upload -->

                <div class="form-group">

                    <label>Animal Video</label>

                    <input
                        type="file"
                        name="video"
                        accept=".mp4,.webm,.mov"
                    >

                    <div class="info">
                        Accepted formats: MP4, WEBM, MOV
                    </div>

                </div>

                <button type="submit" class="submit-btn">
                    <i class="fa-solid fa-paper-plane"></i>
                    Submit Rescue Request
                </button>

            </form>

        </div>

    </main>

    <!-- Automatic Location Detection -->

    <script>

        document.addEventListener("DOMContentLoaded", function () {

            const locationInput = document.getElementById("location");
            const locationMessage = document.getElementById("locationMessage");
            const detectButton = document.getElementById("detectLocation");

            function detectLocation() {

                if (!navigator.geolocation) {

                    locationMessage.textContent =
                        "Geolocation is not supported by your browser.";

                    return;
                }

                locationMessage.textContent =
                    "Detecting your current location...";

                detectButton.disabled = true;

                navigator.geolocation.getCurrentPosition(

                    async function (position) {

                        const latitude = position.coords.latitude;
                        const longitude = position.coords.longitude;

                        try {

                            const response = await fetch(
                                `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${latitude}&lon=${longitude}`
                            );

                            if (!response.ok) {
                                throw new Error("Location lookup failed");
                            }

                            const data = await response.json();

                            if (data && data.address) {

                                const address = data.address;

                                const parts = [
                                    address.road,
                                    address.suburb || address.neighbourhood,
                                    address.city || address.town || address.village,
                                    address.state,
                                    address.country
                                ].filter(Boolean);

                                locationInput.value =
                                    parts.length > 0
                                        ? [...new Set(parts)].join(", ")
                                        : data.display_name;

                                locationMessage.textContent =
                                    "✓ Your location has been detected successfully.";

                            } else {

                                locationMessage.textContent =
                                    "Unable to find the address. Please try again.";
                            }

                        } catch (error) {

                            locationMessage.textContent =
                                "Unable to detect address. Please try again.";
                        }

                        detectButton.disabled = false;
                    },

                    function (error) {

                        if (error.code === error.PERMISSION_DENIED) {

                            locationMessage.textContent =
                                "Location permission denied. Please allow location access.";

                        } else if (error.code === error.POSITION_UNAVAILABLE) {

                            locationMessage.textContent =
                                "Your current location is unavailable.";

                        } else if (error.code === error.TIMEOUT) {

                            locationMessage.textContent =
                                "Location request timed out. Please try again.";

                        } else {

                            locationMessage.textContent =
                                "Unable to detect your location.";
                        }

                        detectButton.disabled = false;
                    },

                    {
                        enableHighAccuracy: true,
                        timeout: 15000,
                        maximumAge: 0
                    }
                );
            }

            detectLocation();

            detectButton.addEventListener("click", detectLocation);

        });

    </script>

</body>

</html>
