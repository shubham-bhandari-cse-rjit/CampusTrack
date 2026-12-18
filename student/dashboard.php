<?php
require_once "../db.php";
require_once "student_helpers.php";

$student_id = require_student_auth();
ensure_complaint_schema($conn);

$name = $_SESSION["name"] ?? "Student";
$complaints = fetch_student_complaints($conn, $student_id);
$counts = summarize_student_complaint_counts($complaints);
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
            <p>Manage your campus complaints and track whether the HOD has seen or completed them.</p>
        </div>

        <div class="cards">

            <div class="card">
                <h3>Submit Complaint</h3>
                <p>Report a new campus problem.</p>
                <a href="submit_complaint.php">Submit Now</a>
            </div>

            <div class="card">
                <h3>My Complaints</h3>
                <p>View your submitted complaints and HOD remarks.</p>
                <a href="my_complaints.php">View Complaints</a>
            </div>

            <div class="card">
                <h3>Track Status</h3>
                <p>Check whether your complaint is Pending, Seen, or Completed.</p>
                <a href="my_complaints.php">Track Now</a>
            </div>

        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-label">Total Complaints</div>
                <div class="stat-value"><?php echo $counts["total"]; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Pending (Not Seen Yet)</div>
                <div class="stat-value"><?php echo $counts["pending"]; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Seen by HOD</div>
                <div class="stat-value"><?php echo $counts["seen"]; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Completed</div>
                <div class="stat-value"><?php echo $counts["completed"]; ?></div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <div>
                    <h3>My Complaints &amp; Live Status</h3>
                    <p class="panel-subtitle">Updates automatically whenever your HOD reviews or changes a complaint status</p>
                </div>
                <a class="btn-link" href="my_complaints.php">View All &amp; Filter</a>
            </div>

            <?php if (count($complaints) > 0) { ?>
                <table>
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Assigned To</th>
                        <th>HOD Status</th>
                        <th>Latest Remark</th>
                        <th>Submitted</th>
                        <th>Details</th>
                    </tr>

                    <?php foreach ($complaints as $row) {
                        $cid = (int) $row["id"];
                        $status = normalize_complaint_status($row["status"] ?? "");
                        $badge_class = status_badge_class($status);
                        $seen_label = student_seen_label($status);
                        $assigned_display = !empty($row["assigned_to_name"])
                            ? (($row["assigned_to_type"] ?? "") === "hod" ? "HOD: " : "") . $row["assigned_to_name"]
                            : ($row["department_name"] ?? "Department Queue");
                        $latest_remark = trim((string) ($row["latest_remark"] ?? ""));
                        $remark_count = (int) ($row["remark_count"] ?? 0);
                        $detail_url = "my_complaints.php?id=" . $cid;
                    ?>
                        <tr>
                            <td>#<?php echo $cid; ?></td>
                            <td>
                                <a class="complaint-link" href="<?php echo htmlspecialchars($detail_url); ?>">
                                    <?php echo htmlspecialchars($row["title"]); ?>
                                </a>
                            </td>
                            <td><?php echo htmlspecialchars($row["category"]); ?></td>
                            <td><?php echo htmlspecialchars($assigned_display); ?></td>
                            <td>
                                <span class="badge <?php echo $badge_class; ?>">
                                    <?php echo htmlspecialchars($status); ?>
                                </span>
                                <span class="seen-note"><?php echo htmlspecialchars($seen_label); ?></span>
                            </td>
                            <td>
                                <?php if ($latest_remark !== "") {
                                    $snippet = truncate_text($latest_remark, 70);
                                ?>
                                    <div class="remark-snippet">
                                        <?php echo htmlspecialchars($snippet); ?>
                                        <span class="remark-meta-small">
                                            <?php echo $remark_count . ($remark_count === 1 ? " remark" : " remarks"); ?>
                                        </span>
                                    </div>
                                <?php } else { ?>
                                    <span class="seen-note">No remarks yet</span>
                                <?php } ?>
                            </td>
                            <td><?php echo htmlspecialchars(format_display_datetime($row["created_at"] ?? null)); ?></td>
                            <td>
                                <a class="btn-secondary" href="<?php echo htmlspecialchars($detail_url); ?>">View</a>
                            </td>
                        </tr>
                    <?php } ?>
                </table>
            <?php } else { ?>
                <p class="empty">You have not submitted any complaints yet. Use "Submit Complaint" to create one.</p>
            <?php } ?>
        </div>

    </div>

</body>
</html>
<?php
$conn->close();
?>
