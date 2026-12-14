
<?php
session_start();
require_once "../db.php";

// Sirf HOD ko access milega
if (
    !isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "faculty" ||
    ($_SESSION["faculty_type"] ?? "") !== "hod"
) {
    header("Location: ../login.php");
    exit();
}

$hod_id = $_SESSION["user_id"];

// HOD ko assigned complaints
$sql = "SELECT 
            c.id,
            c.title,
            c.category,
            c.description,
            c.location,
            c.status,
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
            max-width: 1100px;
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
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }
        th {
            background: #e9eef7;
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

        <?php if ($result->num_rows > 0) { ?>
            <table>
                <tr>
                    <th>ID</th>
                    <th>Student</th>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Location</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>

                <?php while ($row = $result->fetch_assoc()) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row["id"]); ?></td>
                        <td><?php echo htmlspecialchars($row["student_name"]); ?></td>
                        <td><?php echo htmlspecialchars($row["title"]); ?></td>
                        <td><?php echo htmlspecialchars($row["category"]); ?></td>
                        <td><?php echo htmlspecialchars($row["location"]); ?></td>
                        <td><?php echo htmlspecialchars($row["status"]); ?></td>
                        <td><?php echo htmlspecialchars($row["created_at"]); ?></td>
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
