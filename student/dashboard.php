
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login.php");
    exit();
}

$name = $_SESSION['name'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard | CampusTrack</title>
    <link rel="stylesheet" href="dashboard.css">
</head>
<body>

    <div class="sidebar">
        <h2>CampusTrack</h2>

        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="submit_complaint.php">Submit Complaint</a>
        <a href="my_complaints.php">My Complaints</a>

        <a href="../logout.php" class="logout">Logout</a>
    </div>

    <div class="main-content">

        <div class="topbar">
            <h2>Student Dashboard</h2>
            <span>Student</span>
        </div>

        <div class="welcome">
            <h1>Welcome, <?php echo htmlspecialchars($name); ?>!</h1>
            <p>Manage and track your campus complaints easily.</p>
        </div>

        <div class="cards">

            <div class="card">
                <h3>Submit Complaint</h3>
                <p>Report a new campus problem.</p>
                <a href="submit_complaint.php">Submit Now</a>
            </div>

            <div class="card">
                <h3>My Complaints</h3>
                <p>View your submitted complaints.</p>
                <a href="my_complaints.php">View Complaints</a>
            </div>

            <div class="card">
                <h3>Track Status</h3>
                <p>Check the progress of your complaints.</p>
                <a href="my_complaints.php">Track Now</a>
            </div>

        </div>

    </div>

</body>
</html>
