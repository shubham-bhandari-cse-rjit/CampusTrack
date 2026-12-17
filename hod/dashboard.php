<?php
session_start();
require_once "../db.php";

// Sirf HOD ko access milega
if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "faculty" ||
    ($_SESSION["faculty_type"] ?? "") !== "hod"
) {
    header("Location: ../login.php");
    exit();
}

$hod_id = $_SESSION["user_id"];
$message = "";
$message_type = "";

// Handle status update request
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_status"])) {
    $complaint_id = (int) ($_POST["complaint_id"] ?? 0);
    $new_status = trim($_POST["status"] ?? "");
    $allowed_statuses = ["Pending", "In Progress", "Resolved"];

    if ($complaint_id > 0 && in_array($new_status, $allowed_statuses, true)) {
        $update_sql = "UPDATE complaints SET status = ? WHERE id = ? AND assigned_to = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("sii", $new_status, $complaint_id, $hod_id);

        if ($update_stmt->execute() && $update_stmt->affected_rows >= 0) {
            $message = "Complaint #$complaint_id status updated to $new_status.";
            $message_type = "success";
        } else {
            $message = "Failed to update complaint status.";
            $message_type = "error";
        }
        $update_stmt->close();
    } else {
        $message = "Invalid complaint or status selected.";
        $message_type = "error";
    }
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
            u.full_name AS student_name
        FROM complaints c
        JOIN users u ON c.student_id = u.id
        WHERE c.assigned_to = ?
        ORDER BY c.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $hod_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>HOD Dashboard - CampusTrack</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f3f4f6;
            margin: 0;
            padding: 25px;
        }
        .container {
            max-width: 1150px;
            margin: auto;
        }
        .header {
            background: #243b64;
            color: white;
            padding: 22px;
            border-radius: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header h2 {
            margin: 0;
        }
        .logout {
            color: white;
            background: #dc3545;
            padding: 10px 15px;
            text-decoration: none;
            border-radius: 6px;
        }
        .card {
            background: white;
            margin-top: 22px;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px #00000012;
            overflow-x: auto;
        }
        .alert {
            padding: 12px 15px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-size: 14px;
        }
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
            font-size: 14px;
        }
        th {
            background: #e9eef7;
        }
        /* Status Badges */
        .badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: bold;
            white-space: nowrap;
        }
        .badge-pending {
            background: #fef3c7;
            color: #92400e;
        }
        .badge-in-progress {
            background: #dbeafe;
            color: #1e40af;
        }
        .badge-resolved {
            background: #d1fae5;
            color: #065f46;
        }
        /* Action Form */
        .status-form {
            display: flex;
            gap: 6px;
            align-items: center;
        }
        .status-form select {
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            font-size: 13px;
        }
        .status-form button {
            background: #243b64;
            color: white;
            border: none;
            padding: 6px 10px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 13px;
        }
        .status-form button:hover {
            background: #1b2d4d;
        }
        .empty {
            color: #666;
            padding: 20px 0;
        }
    </style>
</head>
<body>

<div class="container">

    <div class="header">
        <h2>HOD Dashboard</h2>
        <a class="logout" href="../logout.php">Logout</a>
    </div>

    <div class="card">
        <h3>Assigned Complaints</h3>

        <?php if ($message !== "") { ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php } ?>

        <?php if ($result->num_rows > 0) { ?>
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

                <?php while ($row = $result->fetch_assoc()) {
                    $status = $row["status"] ?: "Pending";
                    $badge_class = match (strtolower($status)) {
                        "in progress" => "badge-in-progress",
                        "resolved"    => "badge-resolved",
                        default       => "badge-pending",
                    };
                ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row["id"]); ?></td>
                        <td><?php echo htmlspecialchars($row["student_name"]); ?></td>
                        <td><?php echo htmlspecialchars($row["title"]); ?></td>
                        <td><?php echo htmlspecialchars($row["category"]); ?></td>
                        <td><?php echo htmlspecialchars($row["location"]); ?></td>
                        <td>
                            <span class="badge <?php echo $badge_class; ?>">
                                <?php echo htmlspecialchars($status); ?>
                            </span>
                        </td>
                        <td>
                            <form class="status-form" method="POST">
                                <input type="hidden" name="complaint_id" value="<?php echo (int) $row["id"]; ?>">
                                <select name="status">
                                    <option value="Pending" <?php echo ($status === "Pending") ? "selected" : ""; ?>>Pending</option>
                                    <option value="In Progress" <?php echo ($status === "In Progress") ? "selected" : ""; ?>>In Progress</option>
                                    <option value="Resolved" <?php echo ($status === "Resolved") ? "selected" : ""; ?>>Resolved</option>
                                </select>
                                <button type="submit" name="update_status">Update</button>
                            </form>
                        </td>
                        <td><?php echo date("d M Y, h:i A", strtotime($row["created_at"])); ?></td>
                    </tr>
                <?php } ?>
            </table>
        <?php } else { ?>
            <p class="empty">Abhi koi complaint assign nahi hui hai.</p>
        <?php } ?>

    </div>

</div>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
