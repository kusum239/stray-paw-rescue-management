
<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: ../admin_login.php");
    exit();
}

$animal_id = isset($_GET['animal_id']) ? intval($_GET['animal_id']) : 0;
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $selected_animal_id = intval($_POST['animal_id']);
    $treatment_date = $_POST['treatment_date'];
    $diagnosis = trim($_POST['diagnosis']);
    $treatment_given = trim($_POST['treatment_given']);
    $veterinarian_name = trim($_POST['veterinarian_name']);
    $remarks = trim($_POST['remarks']);

    if (
        $selected_animal_id <= 0 ||
        empty($treatment_date) ||
        empty($diagnosis) ||
        empty($treatment_given)
    ) {
        $message = "Please fill in all required fields.";
    } else {

        // Check whether the selected animal exists
        $check = $conn->prepare(
            "SELECT animal_id FROM rescued_animals WHERE animal_id = ?"
        );

        $check->bind_param("i", $selected_animal_id);
        $check->execute();

        $check_result = $check->get_result();

        if ($check_result->num_rows === 0) {

            $message = "Selected animal does not exist.";

        } else {

            // Insert treatment record
            $stmt = $conn->prepare(
                "INSERT INTO treatment_history
                (animal_id, treatment_date, diagnosis, treatment_given,
                veterinarian_name, remarks)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "isssss",
                $selected_animal_id,
                $treatment_date,
                $diagnosis,
                $treatment_given,
                $veterinarian_name,
                $remarks
            );

            if ($stmt->execute()) {

                $stmt->close();
                $check->close();

                header(
                    "Location: treatment_history.php?animal_id=" .
                    $selected_animal_id
                );
                exit();

            } else {
                $message = "Error saving treatment: " . $stmt->error;
            }

            $stmt->close();
        }

        $check->close();
    }
}

// Fetch rescued animals
$animals_result = $conn->query(
    "SELECT animal_id, animal_type, breed, color
     FROM rescued_animals
     ORDER BY animal_id DESC"
);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Treatment | Stray Paw Admin</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f8f7f4;
            padding: 30px;
        }

        .container {
            max-width: 650px;
            margin: 20px auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.07);
        }

        h2 {
            color: #1f5343;
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin: 15px 0 7px;
            font-weight: bold;
            color: #333;
        }

        input, select, textarea {
            width: 100%;
            padding: 11px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-sizing: border-box;
        }

        textarea {
            min-height: 90px;
            resize: vertical;
        }

        button {
            background: #1f5343;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 20px;
        }

        button:hover {
            background: #07553f;
        }

        .message {
            padding: 12px;
            background: #ffe5e5;
            color: #a12626;
            border-radius: 5px;
        }

        .back {
            display: inline-block;
            margin-left: 10px;
            color: #1f5343;
            text-decoration: none;
        }
    </style>

</head>

<body>

<div class="container">

    <h2>
        <i class="fa-solid fa-stethoscope"></i>
        Add Medical Treatment
    </h2>

    <?php if ($message): ?>
        <p class="message">
            <?= htmlspecialchars($message) ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <label>Select Animal *</label>

        <select name="animal_id" required>

            <option value="">-- Select Animal --</option>

            <?php if ($animals_result): ?>

                <?php while ($animal = $animals_result->fetch_assoc()): ?>

                    <option
                        value="<?= $animal['animal_id'] ?>"
                        <?= ($animal['animal_id'] == $animal_id) ? 'selected' : '' ?>
                    >

                        #<?= $animal['animal_id'] ?> -
                        <?= htmlspecialchars($animal['animal_type']) ?>

                        <?= !empty($animal['breed'])
                            ? ' - ' . htmlspecialchars($animal['breed'])
                            : '' ?>

                        <?= !empty($animal['color'])
                            ? ' (' . htmlspecialchars($animal['color']) . ')'
                            : '' ?>

                    </option>

                <?php endwhile; ?>

            <?php endif; ?>

        </select>

        <label>Treatment Date *</label>

        <input
            type="date"
            name="treatment_date"
            value="<?= date('Y-m-d') ?>"
            required
        >

        <label>Diagnosis *</label>

        <input
            type="text"
            name="diagnosis"
            placeholder="e.g. Fever, Leg Injury"
            required
        >

        <label>Treatment Given *</label>

        <textarea
            name="treatment_given"
            placeholder="Describe the treatment provided"
            required
        ></textarea>

        <label>Veterinarian Name</label>

        <input
            type="text"
            name="veterinarian_name"
            placeholder="e.g. Dr. John"
        >

        <label>Remarks / Notes</label>

        <textarea
            name="remarks"
            placeholder="Additional medical information"
        ></textarea>

        <button type="submit">
            <i class="fa-solid fa-save"></i>
            Save Treatment Record
        </button>

        <a
            href="treatment_history.php<?= $animal_id ? '?animal_id=' . $animal_id : '' ?>"
            class="back"
        >
            Cancel
        </a>

    </form>

</div>

</body>
</html>
