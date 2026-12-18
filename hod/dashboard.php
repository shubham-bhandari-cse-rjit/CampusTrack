<?php
require_once "../db.php";
require_once "complaint_helpers.php";

// Sirf HOD ko access milega
$hod_id = require_hod_auth();
$csrf_token = get_csrf_token();
ensure_hod_complaint_schema($conn);

$message = $_SESSION["hod_dash_message"] ?? "";
$message_type = $_SESSION["hod_dash_type"] ?? "";
unset($_SESSION["hod_dash_message"], $_SESSION["hod_dash_type"]);

// Handle quick status update request
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_status"])) {
    $complaint_id = (int) ($_POST["complaint_id"] ?? 0);
    $new_status = trim((string) ($_POST["status"] ?? ""));

    if (!verify_csrf_token($_POST["csrf_token"] ?? null)) {
        $_SESSION["hod_dash_message"] = "Invalid security token. Please refresh and try again.";
        $_SESSION["hod_dash_type"] = "error";
    } elseif ($complaint_id > 0 && in_array($new_status, allowed_hod_statuses(), true)) {
        if (update_hod_complaint_status($conn, $complaint_id, $hod_id, $new_status)) {
            $_SESSION["hod_dash_message"] = "Complaint #$complaint_id status updated to $new_status.";
            $_SESSION["hod_dash_type"] = "success";
        } else {
            $_SESSION["hod_dash_message"] = "Failed to update complaint status.";
            $_SESSION["hod_dash_type"] = "error";
        }
    } else {
        $_SESSION["hod_dash_message"] = "Invalid complaint or status selected.";
        $_SESSION["hod_dash_type"] = "error";
    }

    header("Location: dashboard.php");
    exit();
}

// HOD ko assigned complaints
$sql = "SELECT
            c.id,
            c.title,
            c.category,
            c.description,
            c.location,
            COALESCE(NULLIF(c.status, ''), 'Pending') AS status,
            c.created_at,
            u.full_name AS student_name,
            COUNT(cr.id) AS remark_count
        FROM complaints c
        JOIN users u ON c.student_id = u.id
        LEFT JOIN complaint_remarks cr ON cr.complaint_id = c.id
        WHERE c.assigned_to = ?
        GROUP BY c.id, c.title, c.category, c.description, c.location, c.status, c.created_at, u.full_name
        ORDER BY c.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $hod_id);
$stmt->execute();
$result = $stmt->get_result();

$complaints = [];
while ($row = $result->fetch_assoc()) {
    $complaints[] = $row;
}
$stmt->close();
$counts = summarize_complaint_counts($complaints);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HOD Dashboard - CampusTrack</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">

    <div class="header">
        <div>
            <h2>HOD Dashboard</h2>
            <p class="header-subtitle">Welcome, <?php echo htmlspecialchars($_SESSION["name"] ?? "HOD"); ?></p>
        </div>
        <div class="header-actions">
            <a class="logout" href="../logout.php">Logout</a>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Total Assigned</div>
            <div class="stat-value"><?php echo $counts["total"]; ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Pending</div>
            <div class="stat-value"><?php echo $counts["pending"]; ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Seen</div>
            <div class="stat-value"><?php echo $counts["seen"]; ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Completed</div>
            <div class="stat-value"><?php echo $counts["completed"]; ?></div>
        </div>
    </div>

    <div class="card">
        <h3>Assigned Complaints</h3>

        <?php if ($message !== "") { ?>
            <div class="alert alert-<?php echo $message_type === "success" ? "success" : "error"; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php } ?>

        <?php if (count($complaints) > 0) { ?>
            <table>
                <tr>
                    <th>ID</th>
                    <th>Student</th>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Location</th>
                    <th>Status</th>
                    <th>Remarks</th>
                    <th>Update Status</th>
                    <th>Date</th>
                    <th>Details</th>
                </tr>

                <?php foreach ($complaints as $row) {
                    $complaint_id = (int) $row["id"];
                    $status = normalize_hod_status($row["status"] ?? "");
                    $badge_class = status_badge_class($status);
                    $remark_count = (int) $row["remark_count"];
                    $detail_url = "complaint_details.php?id=" . $complaint_id;
                ?>
                    <tr>
                        <td>#<?php echo $complaint_id; ?></td>
                        <td><?php echo htmlspecialchars($row["student_name"]); ?></td>
                        <td>
                            <a class="complaint-link" href="<?php echo htmlspecialchars($detail_url); ?>">
                                <?php echo htmlspecialchars($row["title"]); ?>
                            </a>
                        </td>
                        <td><?php echo htmlspecialchars($row["category"]); ?></td>
                        <td><?php echo htmlspecialchars($row["location"]); ?></td>
                        <td>
                            <span class="badge <?php echo $badge_class; ?>">
                                <?php echo htmlspecialchars($status); ?>
                            </span>
                        </td>
                        <td>
                            <span class="remark-count">
                                <?php echo $remark_count . ($remark_count === 1 ? " remark" : " remarks"); ?>
                            </span>
                        </td>
                        <td>
                            <form class="status-form" method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                <input type="hidden" name="complaint_id" value="<?php echo $complaint_id; ?>">
                                <select name="status">
                                    <?php foreach (allowed_hod_statuses() as $allowed_status) { ?>
                                        <option value="<?php echo htmlspecialchars($allowed_status); ?>" <?php echo ($status === $allowed_status) ? "selected" : ""; ?>>
                                            <?php echo htmlspecialchars($allowed_status); ?>
                                        </option>
                                    <?php } ?>
                                </select>
                                <button type="submit" name="update_status">Update</button>
                            </form>
                        </td>
                        <td><?php echo htmlspecialchars(format_display_datetime($row["created_at"] ?? null)); ?></td>
                        <td>
                            <a class="btn btn-secondary" href="<?php echo htmlspecialchars($detail_url); ?>">Open</a>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        <?php } else { ?>
            <p class="empty">No complaints have been assigned to you yet.</p>
        <?php } ?>

    </div>

</div>

</body>
</html>
<?php
$conn->close();
?>
