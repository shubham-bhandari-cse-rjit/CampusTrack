<?php
require_once "../db.php";
require_once "../includes/complaint_helpers.php";

ensure_session_started();
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "faculty" ||
    !is_valid_faculty_college_email((string) ($_SESSION["email"] ?? ""))
) {
    header("Location: ../login.php");
    exit();
}
if (($_SESSION["faculty_type"] ?? "") === "hod") {
    header("Location: ../hod/dashboard.php");
    exit();
}

$faculty_id = (int) $_SESSION["user_id"];
$csrf_token = get_csrf_token();
ensure_complaint_schema($conn);

$message = $_SESSION["faculty_dash_message"] ?? "";
$message_type = $_SESSION["faculty_dash_type"] ?? "";
unset($_SESSION["faculty_dash_message"], $_SESSION["faculty_dash_type"]);

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_status"])) {
    $complaint_id = (int) ($_POST["complaint_id"] ?? 0);
    $new_status = trim((string) ($_POST["status"] ?? ""));

    if (!verify_csrf_token($_POST["csrf_token"] ?? null)) {
        $_SESSION["faculty_dash_message"] = "Invalid security token. Please refresh and try again.";
        $_SESSION["faculty_dash_type"] = "error";
    } elseif ($complaint_id > 0 && in_array($new_status, allowed_hod_statuses(), true)) {
        $stmt = $conn->prepare("UPDATE complaints SET status = ? WHERE id = ? AND assigned_to = ?");
        if ($stmt && $stmt->bind_param("sii", $new_status, $complaint_id, $faculty_id) && $stmt->execute()) {
            $_SESSION["faculty_dash_message"] = "Complaint #$complaint_id status updated to $new_status.";
            $_SESSION["faculty_dash_type"] = "success";
            $stmt->close();
        } else {
            $_SESSION["faculty_dash_message"] = "Failed to update complaint status.";
            $_SESSION["faculty_dash_type"] = "error";
        }
    } else {
        $_SESSION["faculty_dash_message"] = "Invalid complaint or status selected.";
        $_SESSION["faculty_dash_type"] = "error";
    }

    header("Location: dashboard.php");
    exit();
}

$sql = "SELECT
            c.id,
            c.title,
            c.category,
            c.location,
            COALESCE(NULLIF(c.status, ''), 'Pending') AS status,
            c.created_at,
            u.full_name AS student_name
        FROM complaints c
        INNER JOIN users u ON c.student_id = u.id
        WHERE c.assigned_to = ?
        ORDER BY c.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $faculty_id);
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
    <title>Faculty Dashboard - CampusTrack</title>
    <link rel="stylesheet" href="../hod/style.css">
</head>
<body>

<div class="container">

    <div class="header">
        <div>
            <h2>Faculty Dashboard</h2>
            <p class="header-subtitle">Welcome, <?php echo htmlspecialchars($_SESSION["name"] ?? "Faculty"); ?></p>
        </div>
        <div class="header-actions">
            <a class="logout" href="../logout.php">Logout</a>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Assigned Complaints</div>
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
        <h3>Complaints Assigned to You</h3>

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
                    <th>Update Status</th>
                    <th>Date</th>
                </tr>
                <?php foreach ($complaints as $row) {
                    $cid = (int) $row["id"];
                    $status = normalize_complaint_status($row["status"] ?? "");
                ?>
                    <tr>
                        <td>#<?php echo $cid; ?></td>
                        <td><?php echo htmlspecialchars($row["student_name"]); ?></td>
                        <td><?php echo htmlspecialchars($row["title"]); ?></td>
                        <td><?php echo htmlspecialchars($row["category"]); ?></td>
                        <td><?php echo htmlspecialchars($row["location"]); ?></td>
                        <td>
                            <span class="badge <?php echo status_badge_class($status); ?>">
                                <?php echo htmlspecialchars($status); ?>
                            </span>
                        </td>
                        <td>
                            <form class="status-form" method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                <input type="hidden" name="complaint_id" value="<?php echo $cid; ?>">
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
                    </tr>
                <?php } ?>
            </table>
        <?php } else { ?>
            <p class="empty">No complaints are currently assigned to you.</p>
        <?php } ?>
    </div>

</div>

</body>
</html>
<?php
$conn->close();
?>
