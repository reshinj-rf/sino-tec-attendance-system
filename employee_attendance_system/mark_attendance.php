<?php
session_start();
date_default_timezone_set('Asia/Colombo');

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

require_once "db_connect.php";

$success_msg   = "";
$error_msg     = "";
$selected_date = isset($_GET['date']) ? $_GET['date'] : date("Y-m-d");

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_attendance'])) {
    $selected_date = $_POST['att_date'];
    $statuses      = $_POST['status'] ?? [];
    $remarks_list  = $_POST['remarks'] ?? [];

    if (!empty($statuses)) {
        $sql = "INSERT INTO attendance (emp_id, att_date, status, remarks)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE status = VALUES(status), remarks = VALUES(remarks)";
        $stmt = mysqli_prepare($conn, $sql);

        foreach ($statuses as $emp_id => $status) {
            $emp_id  = intval($emp_id);
            $remarks = trim($remarks_list[$emp_id] ?? "");
            mysqli_stmt_bind_param($stmt, "isss", $emp_id, $selected_date, $status, $remarks);
            mysqli_stmt_execute($stmt);
        }

        mysqli_stmt_close($stmt);
        $success_msg = "Attendance saved successfully for " . htmlspecialchars($selected_date) . "!";
    } else {
        $error_msg = "No employees found to mark attendance.";
    }
}

$sql = "SELECT e.emp_id, e.emp_code, e.full_name, d.dept_name, a.status, a.remarks
        FROM employees e
        INNER JOIN departments d ON e.dept_id = d.dept_id
        LEFT JOIN attendance a ON e.emp_id = a.emp_id AND a.att_date = ?
        ORDER BY e.emp_code ASC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $selected_date);
mysqli_stmt_execute($stmt);
$emp_result = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mark Attendance - Sino Tec Attendance System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <!-- Top Header Bar -->
    <header class="topbar">
        <div class="brand-area">
            <span class="company-badge">Sino Tec</span>
            <span class="system-title">Attendance System</span>
        </div>
        <div class="user-area">
            <a href="logout.php" class="logout-btn">Logout</a>
            <div class="profile-icon" title="<?php echo htmlspecialchars($_SESSION['username']); ?>">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
            </div>
        </div>
    </header>

    <div class="app-layout">
        <!-- Left Sidebar Navigation -->
        <aside class="sidebar">
            <nav class="sidebar-nav">
                <a href="dashboard.php">Dashboard</a>
                <a href="employees.php">Employees</a>
                <a href="mark_attendance.php" class="active">Mark Attendance</a>
                <a href="reports.php">Reports</a>
            </nav>
        </aside>

        <!-- Right Main Content -->
        <main class="main-content">
            <div class="welcome-header">
                <h1>Mark Daily Attendance</h1>
                <p class="today-date">Record daily Present, Absent, or Late status</p>
            </div>

            <div class="box">
                <?php if (!empty($success_msg)): ?>
                    <div class="alert-success"><?php echo $success_msg; ?></div>
                <?php endif; ?>
                <?php if (!empty($error_msg)): ?>
                    <div class="alert-error"><?php echo htmlspecialchars($error_msg); ?></div>
                <?php endif; ?>

                <form method="GET" action="mark_attendance.php" style="margin-bottom: 20px; display: flex; align-items: center; gap: 12px;">
                    <label for="date" style="font-weight: 600; color: #334155;">Select Date:</label>
                    <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($selected_date); ?>" style="padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 6px;">
                    <button type="submit" class="btn-primary" style="width: auto; padding: 9px 18px;">Load Date</button>
                </form>

                <form method="POST" action="mark_attendance.php?date=<?php echo urlencode($selected_date); ?>">
                    <input type="hidden" name="att_date" value="<?php echo htmlspecialchars($selected_date); ?>">

                    <table>
                        <thead>
                            <tr>
                                <th>Emp Code</th>
                                <th>Full Name</th>
                                <th>Department</th>
                                <th>Status</th>
                                <th>Remarks (Optional)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($emp_result) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($emp_result)): ?>
                                    <?php $current_status = $row['status'] ?? 'Present'; ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['emp_code']); ?></td>
                                        <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['dept_name']); ?></td>
                                        <td>
                                            <select name="status[<?php echo $row['emp_id']; ?>]" style="padding: 7px; border: 1px solid #cbd5e1; border-radius: 5px;">
                                                <option value="Present" <?php if ($current_status == 'Present') echo 'selected'; ?>>Present</option>
                                                <option value="Absent"  <?php if ($current_status == 'Absent')  echo 'selected'; ?>>Absent</option>
                                                <option value="Late"    <?php if ($current_status == 'Late')    echo 'selected'; ?>>Late</option>
                                            </select>
                                        </td>
                                        <td>
                                            <input type="text" name="remarks[<?php echo $row['emp_id']; ?>]"
                                                   value="<?php echo htmlspecialchars($row['remarks'] ?? ''); ?>"
                                                   placeholder="e.g., On time / Traffic"
                                                   style="width: 100%; padding: 7px; border: 1px solid #cbd5e1; border-radius: 5px;">
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; color: #64748b;">No employees found. Please add employees first.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>

                    <div style="margin-top: 20px;">
                        <button type="submit" name="save_attendance" class="btn-primary" style="width: auto; padding: 10px 28px;">
                            Save Attendance
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

</body>
</html>