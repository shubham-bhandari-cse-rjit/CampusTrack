
<?php
require_once "db.php";

$message = "";
$error = "";

$branches = $conn->query(
    "SELECT id, branch_code, branch_name FROM branches ORDER BY branch_code"
);

$departments = $conn->query(
    "SELECT id, department_name FROM departments ORDER BY department_name"
);

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $role = $_POST["role"] ?? "";
    $password = $_POST["password"] ?? "";
    $confirm = $_POST["confirm_password"] ?? "";

    $enrollment = null;
    $faculty_id = null;
    $branch = null;
    $branch_id = null;
    $semester = null;
    $designation = null;
    $department_id = null;
    $faculty_type = null;

    if ($role == "student") {

        $enrollment = trim($_POST["enrollment_number"] ?? "");
        $branch_id = (int)($_POST["branch_id"] ?? 0);
        $semester = $_POST["semester"] ?? "";

        $stmt = $conn->prepare(
            "SELECT branch_code FROM branches WHERE id = ?"
        );
        $stmt->bind_param("i", $branch_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            $branch = $row["branch_code"];
        } else {
            $error = "Select a valid branch!";
        }
        $stmt->close();

        $faculty_type = null;

    } elseif ($role == "faculty") {

        $faculty_id = trim($_POST["faculty_id"] ?? "");
        $designation = trim($_POST["designation"] ?? "");
        $department_id = (int)($_POST["department_id"] ?? 0);
        $branch_id = (int)($_POST["branch_id"] ?? 0);
        $faculty_type = $_POST["faculty_type"] ?? "";

        $stmt = $conn->prepare(
            "SELECT branch_code FROM branches WHERE id = ?"
        );
        $stmt->bind_param("i", $branch_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            $branch = $row["branch_code"];
        } else {
            $error = "Select a valid branch!";
        }
        $stmt->close();

        if (!in_array($faculty_type, ["faculty", "hod"], true)) {
            $error = "Select Faculty or HOD!";
        }

        if ($faculty_type == "hod" && !$error) {

            $check = $conn->prepare(
                "SELECT id FROM branch_hods WHERE branch_id = ?"
            );
            $check->bind_param("i", $branch_id);
            $check->execute();

            if ($check->get_result()->num_rows > 0) {
                $error = "This branch already has an assigned HOD!";
            }

            $check->close();
        }

    } else {
        $error = "Invalid registration role!";
    }

    if (!$error && $name == "") {
        $error = "Full name is required!";
    }

    if (!$error && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Enter a valid email!";
    }

    if (!$error && strlen($password) < 8) {
        $error = "Password must be at least 8 characters!";
    }

    if (!$error && $password !== $confirm) {
        $error = "Passwords do not match!";
    }

    if (!$error && $role == "student" &&
        ($enrollment == "" || !$semester)) {
        $error = "Fill all student details!";
    }

    if (!$error && $role == "faculty" &&
        ($faculty_id == "" || $designation == "" ||
        $department_id <= 0)) {
        $error = "Fill all faculty details!";
    }

    if (!$error) {

        try {
            $conn->begin_transaction();

            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare(
                "INSERT INTO users
                (full_name, email, password, role,
                enrollment_number, faculty_id, branch,
                semester, designation, department_id,
                branch_id, faculty_type)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "sssssssssiss",
                $name,
                $email,
                $hashed_password,
                $role,
                $enrollment,
                $faculty_id,
                $branch,
                $semester,
                $designation,
                $department_id,
                $branch_id,
                $faculty_type
            );

            $stmt->execute();
            $newUserId = $conn->insert_id;
            $stmt->close();

            if ($role == "faculty" && $faculty_type == "hod") {

                $hod = $conn->prepare(
                    "INSERT INTO branch_hods
                    (branch_id, faculty_user_id)
                    VALUES (?, ?)"
                );

                $hod->bind_param("ii", $branch_id, $newUserId);
                $hod->execute();
                $hod->close();
            }

            $conn->commit();

            $message = "Registration successful! You can now login.";

        } catch (mysqli_sql_exception $e) {

            $conn->rollback();
            $error = "Registration failed. Email, Enrollment, Faculty ID or HOD assignment may already exist.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CampusTrack Registration</title>

<style>
* {
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #eef3f9;
    margin: 0;
    padding: 30px 15px;
}

.container {
    max-width: 500px;
    margin: auto;
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 5px 25px rgba(0,0,0,0.08);
}

h2 {
    text-align: center;
    color: #2563eb;
}

label {
    display: block;
    margin-top: 15px;
    font-weight: bold;
}

input, select {
    width: 100%;
    padding: 12px;
    margin-top: 7px;
    border: 1px solid #ccd5e1;
    border-radius: 7px;
}

button {
    width: 100%;
    padding: 13px;
    margin-top: 22px;
    background: #2563eb;
    color: white;
    border: none;
    border-radius: 7px;
    cursor: pointer;
    font-size: 16px;
}

.hidden {
    display: none;
}

.success {
    color: green;
    text-align: center;
}

.error {
    color: red;
    text-align: center;
}
</style>
</head>

<body>

<div class="container">

<h2>CampusTrack</h2>
<h3>Create Account</h3>

<?php if ($message): ?>
<p class="success">
<?php echo htmlspecialchars($message); ?>
<br><a href="login.php">Go to Login</a>
</p>
<?php endif; ?>

<?php if ($error): ?>
<p class="error"><?php echo htmlspecialchars($error); ?></p>
<?php endif; ?>

<form method="POST">

<label>Full Name</label>
<input type="text" name="full_name" required>

<label>College Email</label>
<input type="email" name="email" required>

<label>Register As</label>
<select name="role" id="role" required>
<option value="">Select Role</option>
<option value="student">Student</option>
<option value="faculty">Faculty</option>
</select>

<div id="studentFields" class="hidden">

<label>Enrollment Number</label>
<input type="text" name="enrollment_number">

<label>Branch</label>
<select name="branch_id">
<option value="">Select Branch</option>
<?php
$branches->data_seek(0);
while ($b = $branches->fetch_assoc()):
?>
<option value="<?php echo $b['id']; ?>">
<?php echo htmlspecialchars($b['branch_code']); ?>
</option>
<?php endwhile; ?>
</select>

<label>Semester</label>
<select name="semester">
<option value="">Select Semester</option>
<?php for ($i = 1; $i <= 8; $i++): ?>
<option value="<?php echo $i; ?>">
<?php echo $i; ?>
</option>
<?php endfor; ?>
</select>

</div>

<div id="facultyFields" class="hidden">

<label>Faculty ID</label>
<input type="text" name="faculty_id">

<label>Faculty Type</label>
<select name="faculty_type">
<option value="">Select Type</option>
<option value="faculty">Faculty</option>
<option value="hod">HOD</option>
</select>

<label>Designation</label>
<input type="text" name="designation"
placeholder="Assistant Professor / HOD">

<label>Branch</label>
<select name="branch_id">
<option value="">Select Branch</option>
<?php
$branches->data_seek(0);
while ($b = $branches->fetch_assoc()):
?>
<option value="<?php echo $b['id']; ?>">
<?php echo htmlspecialchars($b['branch_code']); ?>
</option>
<?php endwhile; ?>
</select>

<label>Department</label>
<select name="department_id">
<option value="">Select Department</option>
<?php while ($d = $departments->fetch_assoc()): ?>
<option value="<?php echo $d['id']; ?>">
<?php echo htmlspecialchars($d['department_name']); ?>
</option>
<?php endwhile; ?>
</select>

</div>

<label>Password</label>
<input type="password" name="password" required>

<label>Confirm Password</label>
<input type="password" name="confirm_password" required>

<button type="submit">Create Account</button>

</form>

<p style="text-align:center">
Already have an account?
<a href="login.php">Login</a>
</p>

</div>

<script>
const role = document.getElementById("role");
const studentFields = document.getElementById("studentFields");
const facultyFields = document.getElementById("facultyFields");

function updateFields() {
    studentFields.classList.add("hidden");
    facultyFields.classList.add("hidden");

    if (role.value === "student") {
        studentFields.classList.remove("hidden");
    }

    if (role.value === "faculty") {
        facultyFields.classList.remove("hidden");
    }
}

role.addEventListener("change", updateFields);
</script>

</body>
</html>

