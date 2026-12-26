
<?php
require_once "includes/auth.php";
require_once "config/db.php";

$user_id = $_SESSION["user_id"];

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
            $_FILES["photo"]["error"] === UPLOAD_ERR_OK
        ) {

            $allowed_images = ["jpg", "jpeg", "png", "webp"];

            $original_name = $_FILES["photo"]["name"];
            $extension = strtolower(
                pathinfo($original_name, PATHINFO_EXTENSION)
            );

            if (!in_array($extension, $allowed_images)) {
                $message = "Invalid photo format.";
                $message_type = "error";
            } else {

                $image_name = uniqid("image_", true) . "." . $extension;

                move_uploaded_file(
                    $_FILES["photo"]["tmp_name"],
                    $upload_dir . $image_name
                );
            }
        }

        // Video upload
        if (
            empty($message) &&
            isset($_FILES["video"]) &&
            $_FILES["video"]["error"] === UPLOAD_ERR_OK
        ) {

            $allowed_videos = ["mp4", "webm", "mov"];

            $original_name = $_FILES["video"]["name"];
            $extension = strtolower(
                pathinfo($original_name, PATHINFO_EXTENSION)
            );

            if (!in_array($extension, $allowed_videos)) {
                $message = "Invalid video format.";
                $message_type = "error";
            } else {

                $video_name = uniqid("video_", true) . "." . $extension;

                move_uploaded_file(
                    $_FILES["video"]["tmp_name"],
                    $upload_dir . $video_name
                );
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
                die("Database error: " . $conn->error);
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

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Report an Animal | Stray Paw</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f8;
            color: #222;
        }

        .container {
            width: 90%;
            max-width: 750px;
            margin: 40px auto;
        }

        .card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        h1 {
            margin-top: 0;
            margin-bottom: 10px;
        }

        .subtitle {
            color: #666;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 11px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
        }

        textarea {
            min-height: 120px;
            resize: vertical;
        }

        input[type="file"] {
            padding: 8px;
        }

        .required {
            color: red;
        }

        .emergency-box {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .emergency-box label {
            font-weight: normal;
            margin: 0;
        }

        .emergency-box input {
            width: auto;
        }

        button {
            width: 100%;
            padding: 13px;
            border: none;
            border-radius: 7px;
            background: #0b6b4f;
            color: white;
            font-size: 16px;
            cursor: pointer;
        }

        button:hover {
            background: #07553f;
        }

        button:disabled {
            background: #999;
            cursor: not-allowed;
        }

        .message {
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .error {
            background: #fee2e2;
            color: #b91c1c;
        }

        .info {
            font-size: 13px;
            color: #666;
            margin-top: 5px;
        }

        .location-btn {
            margin-top: 10px;
            background: #0b6b4f;
        }

        .location-btn:hover {
            background: #07553f;
        }

        .location-status {
            font-size: 13px;
            color: #666;
            margin-top: 8px;
        }

    </style>

</head>

<body>

<div class="container">

    <div class="card">

        <h1>Report an Animal</h1>

        <p class="subtitle">
            Submit the details of an animal that needs rescue.
        </p>

        <?php if (!empty($message)): ?>

            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php endif; ?>

        <form
            method="POST"
            enctype="multipart/form-data"
        >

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
                    📍 Detect My Location
                </button>

                <div class="location-status" id="locationMessage">
                    Please allow location access in your browser.
                </div>

            </div>

            <!-- Emergency -->

            <div class="form-group">

                <label>
                    Is this an emergency?
                </label>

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

                <label>
                    Animal Photo
                </label>

                <input
                    type="file"
                    name="photo"
                    accept=".jpg,.jpeg,.png,.webp"
                >

                <div class="info">
                    Accepted: JPG, JPEG, PNG, WEBP
                </div>

            </div>

            <!-- Video Upload -->

            <div class="form-group">

                <label>
                    Animal Video
                </label>

                <input
                    type="file"
                    name="video"
                    accept=".mp4,.webm,.mov"
                >

                <div class="info">
                    Accepted: MP4, WEBM, MOV
                </div>

            </div>

            <button type="submit">
                Submit Rescue Request
            </button>

        </form>

    </div>

</div>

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

    // Automatically detect location when page opens
    detectLocation();

    // Detect location again when button is clicked
    detectButton.addEventListener("click", detectLocation);

});

</script>

</body>

</html>
