
<?php
session_start();
require_once "../db.php";

// Student login check
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'student'
) {
    header("Location: ../login.php");
    exit();
}

$student_id = (int)$_SESSION['user_id'];

$message = "";
$error = "";

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get student's branch
$stmt = $conn->prepare(
    "SELECT u.branch_id, b.branch_code
     FROM users u
     LEFT JOIN branches b ON u.branch_id = b.id
     WHERE u.id = ? AND u.role = 'student'"
);

$stmt->bind_param("i", $student_id);
$stmt->execute();
$stmt->bind_result($branch_id, $branch_code);
$student_found = $stmt->fetch();
$stmt->close();

if (!$student_found || !$branch_id) {
    $error = "Your branch is not assigned. Contact administrator.";
}

// Handle complaint submission
if ($_SERVER["REQUEST_METHOD"] === "POST" && !$error) {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = "Invalid request. Please refresh the page.";
    }

    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $sub_category = trim($_POST['sub_category'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $location = trim($_POST['location'] ?? '');

    // Category => Department ID mapping (matching departments table)
    $category_department_map = [
        "Academic / Classroom" => 1, // Academic -> Branch HOD
        "IT / Network"         => 2, // IT
        "Hostel"               => 3, // Hostel
        "Mess"                 => 4, // Mess
        "Maintenance"          => 5, // Maintenance
        "Administration"       => 6  // Administration (Admission / Scholarship / Fee)
    ];

    if (!$error && $title === "") {
        $error = "Please enter complaint title!";
    }

    if (!$error && !array_key_exists($category, $category_department_map)) {
        $error = "Please select a valid category!";
    }

    if (!$error && $category === "Administration" && $sub_category === "") {
        $error = "Please select an Administration issue type (Admission, Scholarship, Fee, etc.)!";
    }

    if (!$error && $description === "") {
        $error = "Please describe your problem!";
    }

    if (!$error && $location === "") {
        $error = "Please enter location / room / office!";
    }

    // Decide Department ID and Assigned Authority
    $department_id = null;
    $assigned_to = null;
    $assigned_label = "";

    if (!$error) {
        $department_id = $category_department_map[$category];

        if ($category === "Academic / Classroom") {
            // Route to Student's Branch HOD
            $hod = $conn->prepare(
                "SELECT bh.faculty_user_id
                 FROM branch_hods bh
                 INNER JOIN users u ON u.id = bh.faculty_user_id
                 WHERE bh.branch_id = ?
                   AND u.role = 'faculty'
                   AND u.faculty_type = 'hod'
                 LIMIT 1"
            );

            $hod->bind_param("i", $branch_id);
            $hod->execute();
            $hod->bind_result($assigned_to);
            $hod_found = $hod->fetch();
            $hod->close();

            if (!$hod_found || !$assigned_to) {
                // Fall back to Admin queue if the branch has no assigned HOD yet
                $admin_stmt = $conn->prepare(
                    "SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1"
                );
                $admin_stmt->execute();
                $admin_stmt->bind_result($admin_id);
                $assigned_to = $admin_stmt->fetch() ? $admin_id : null;
                $admin_stmt->close();

                $assigned_label = $branch_code . " Department (Pending HOD Assignment)";
            } else {
                $assigned_label = $branch_code . " Branch HOD";
            }
        } else {
            // Route non-academic complaints (Administration, Hostel, Mess, IT, Maintenance) to Admin
            $admin_stmt = $conn->prepare(
                "SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1"
            );
            $admin_stmt->execute();
            $admin_stmt->bind_result($admin_id);
            if ($admin_stmt->fetch()) {
                $assigned_to = $admin_id;
            } else {
                $assigned_to = null; // Remains queued for Admin department
            }
            $admin_stmt->close();

            $assigned_label = $category . " Department";
        }
    }

    // Add sub-category prefix to title if Administration is selected
    $final_title = ($category === "Administration" && $sub_category !== "")
        ? "[" . $sub_category . "] " . $title
        : $title;

    // Photo upload (optional)
    $photo_path = null;
    $uploaded_file = null;

    if (!$error && isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {

        if ($_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
            $error = "Photo upload failed!";
        } elseif ($_FILES['photo']['size'] > 5 * 1024 * 1024) {
            $error = "Photo must be less than 5 MB!";
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES['photo']['tmp_name']);

            $allowed_mimes = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($allowed_mimes[$mime])) {
                $error = "Only JPG, PNG and WEBP photos are allowed!";
            } else {
                $upload_dir = __DIR__ . '/../uploads/complaints/';

                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                if (!is_writable($upload_dir)) {
                    $error = "Upload folder is not writable!";
                } else {
                    $filename = bin2hex(random_bytes(16)) . "." . $allowed_mimes[$mime];
                    $uploaded_file = $upload_dir . $filename;

                    if (move_uploaded_file($_FILES['photo']['tmp_name'], $uploaded_file)) {
                        $photo_path = "../uploads/complaints/" . $filename;
                    } else {
                        $error = "Unable to save photo!";
                    }
                }
            }
        }
    }

    // Save complaint
    if (!$error) {
        try {
            $stmt = $conn->prepare(
                "INSERT INTO complaints
                (student_id, title, category, description, location, photo, department_id, assigned_to)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "isssssii",
                $student_id,
                $final_title,
                $category,
                $description,
                $location,
                $photo_path,
                $department_id,
                $assigned_to
            );

            $stmt->execute();
            $stmt->close();

            $message = "Complaint submitted successfully! Routed to: " . $assigned_label . ".";
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        } catch (mysqli_sql_exception $e) {
            if ($uploaded_file && file_exists($uploaded_file)) {
                unlink($uploaded_file);
            }
            $error = "Complaint could not be submitted. Please check your database!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Complaint | CampusTrack</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 25px 15px;
            font-family: Arial, sans-serif;
            background: #eef3f9;
        }
        .container {
            max-width: 600px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
        }
        h2 {
            text-align: center;
            color: #2563eb;
            margin-bottom: 5px;
        }
        .subtitle {
            text-align: center;
            color: #64748b;
            margin-top: 0;
        }
        label {
            display: block;
            margin-top: 18px;
            font-weight: bold;
            color: #334155;
        }
        input, select, textarea {
            width: 100%;
            padding: 12px;
            margin-top: 7px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 15px;
        }
        textarea {
            min-height: 120px;
            resize: vertical;
        }
        button {
            width: 100%;
            margin-top: 22px;
            padding: 14px;
            border: none;
            border-radius: 7px;
            background: #2563eb;
            color: white;
            font-size: 16px;
            cursor: pointer;
        }
        button:hover {
            background: #1d4ed8;
        }
        .success {
            padding: 12px;
            background: #dcfce7;
            color: #166534;
            border-radius: 7px;
            text-align: center;
        }
        .error {
            padding: 12px;
            background: #fee2e2;
            color: #b91c1c;
            border-radius: 7px;
            text-align: center;
        }
        .branch {
            padding: 12px;
            margin-top: 15px;
            background: #eff6ff;
            color: #1d4ed8;
            border-radius: 7px;
            font-size: 14px;
            line-height: 1.5;
        }
        .back {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #2563eb;
            text-decoration: none;
        }
        #adminSubBox {
            display: none;
        }
    </style>
</head>
<body>

<div class="container">

    <h2>CampusTrack</h2>
    <p class="subtitle">Submit Your Campus Complaint</p>

    <?php if ($message): ?>
        <p class="success"><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="error"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>

    <?php if ($branch_id): ?>

    <div class="branch">
        Your Branch: <strong><?php echo htmlspecialchars($branch_code); ?></strong><br>
        Routing: <strong>Academic / Classroom</strong> issues go to your Branch HOD; <strong>Administration, Hostel, Mess, IT & Maintenance</strong> go to their respective departments.
    </div>

    <form method="POST" enctype="multipart/form-data">

        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

        <label>Complaint Category</label>
        <select name="category" id="categorySelect" onchange="toggleAdminSub()" required>
            <option value="">Select Category</option>
            <option value="Academic / Classroom">Academic / Classroom (Routes to Branch HOD)</option>
            <option value="Administration">Administration (Admission / Scholarship / Fee)</option>
            <option value="Hostel">Hostel</option>
            <option value="Mess">Mess</option>
            <option value="IT / Network">IT / Network</option>
            <option value="Maintenance">Maintenance</option>
        </select>

        <div id="adminSubBox">
            <label>Administration Issue Type</label>
            <select name="sub_category" id="subCategorySelect">
                <option value="">Select Office Issue</option>
                <option value="Admission Form">Admission Form</option>
                <option value="Scholarship">Scholarship</option>
                <option value="Fee Issue">Fee / Receipt Issue</option>
                <option value="Documents / TC">Documents / Marksheet / TC</option>
                <option value="Other Office Work">Other Office Work</option>
            </select>
        </div>

        <label>Complaint Title</label>
        <input type="text" name="title" placeholder="Enter short complaint title" maxlength="170" required>

        <label>Location / Room / Office</label>
        <input type="text" name="location" placeholder="e.g., CSE Room 101 / Admin Block / Boys Hostel 2" maxlength="150" required>

        <label>Complaint Description</label>
        <textarea name="description" placeholder="Explain your problem in detail..." required></textarea>

        <label>Upload Photo / Document (Optional)</label>
        <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp">

        <button type="submit">Submit Complaint</button>

    </form>

    <?php endif; ?>

    <a class="back" href="dashboard.php">Back to Dashboard</a>

</div>

<script>
function toggleAdminSub() {
    const category = document.getElementById("categorySelect").value;
    const subBox = document.getElementById("adminSubBox");
    const subSelect = document.getElementById("subCategorySelect");

    if (category === "Administration") {
        subBox.style.display = "block";
        subSelect.required = true;
    } else {
        subBox.style.display = "none";
        subSelect.required = false;
        subSelect.value = "";
    }
}
</script>

</body>
</html>