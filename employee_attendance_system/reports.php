<?php
session_start();
date_default_timezone_set('Asia/Colombo');

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

require_once "db_connect.php";

$filter_dept = $_GET['dept_id']   ?? "";
$filter_emp  = $_GET['emp_id']    ?? "";
$from_date   = $_GET['from_date'] ?? "";
$to_date     = $_GET['to_date']   ?? "";

$conditions = [];
$params     = [];
$types      = "";

if (!empty($filter_dept)) {
    $conditions[] = "d.dept_id = ?";
    $params[]     = intval($filter_dept);
    $types       .= "i";
}
if (!empty($filter_emp)) {
    $conditions[] = "e.emp_id = ?";
    $params[]     = intval($filter_emp);
    $types       .= "i";
}
if (!empty($from_date)) {
    $conditions[] = "a.att_date >= ?";
    $params[]     = $from_date;
    $types       .= "s";
}
if (!empty($to_date)) {
    $conditions[] = "a.att_date <= ?";
    $params[]     = $to_date;
    $types       .= "s";
}

$sql = "SELECT a.att_date, e.emp_code, e.full_name, d.dept_name, a.status, a.remarks
        FROM attendance a
        INNER JOIN employees e ON a.emp_id = e.emp_id
        INNER JOIN departments d ON e.dept_id = d.dept_id";

if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}
$sql .= " ORDER BY a.att_date DESC, e.emp_code ASC";

$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$records       = [];
$present_count = 0;
$absent_count  = 0;
$late_count    = 0;

while ($row = mysqli_fetch_assoc($result)) {
    $records[] = $row;
    if ($row['status'] === 'Present') {
        $present_count++;
    } elseif ($row['status'] === 'Absent') {
        $absent_count++;
    } elseif ($row['status'] === 'Late') {
        $late_count++;
    }
}
$total_records   = count($records);
$attendance_rate = ($total_records > 0) ? round((($present_count + $late_count) / $total_records) * 100, 1) : 0;

$dept_list = mysqli_query($conn, "SELECT dept_id, dept_name FROM departments ORDER BY dept_name ASC");
$emp_list  = mysqli_query($conn, "SELECT emp_id, emp_code, full_name FROM employees ORDER BY emp_code ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Sino Tec Attendance System</title>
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
                <a href="mark_attendance.php">Mark Attendance</a>
                <a href="reports.php" class="active">Reports</a>
            </nav>
        </aside>

        <!-- Right Main Content -->
        <main class="main-content">
            <div class="welcome-header">
                <h1>Attendance Reports</h1>
                <p class="today-date">Filter and analyze departmental and employee attendance</p>
            </div>

            <div class="box">
                <form method="GET" action="reports.php">
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                        <div class="form-group">
                            <label>Department</label>
                            <select name="dept_id">
                                <option value="">All Departments</option>
                                <?php while ($d = mysqli_fetch_assoc($dept_list)): ?>
                                    <option value="<?php echo $d['dept_id']; ?>" <?php if ($filter_dept == $d['dept_id']) echo "selected"; ?>>
                                        <?php echo htmlspecialchars($d['dept_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Employee</label>
                            <select name="emp_id">
                                <option value="">All Employees</option>
                                <?php while ($e = mysqli_fetch_assoc($emp_list)): ?>
                                    <option value="<?php echo $e['emp_id']; ?>" <?php if ($filter_emp == $e['emp_id']) echo "selected"; ?>>
                                        <?php echo htmlspecialchars($e['emp_code'] . " - " . $e['full_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>From Date</label>
                            <input type="date" name="from_date" value="<?php echo htmlspecialchars($from_date); ?>">
                        </div>
                        <div class="form-group">
                            <label>To Date</label>
                            <input type="date" name="to_date" value="<?php echo htmlspecialchars($to_date); ?>">
                        </div>
                    </div>

                    <div style="margin-top: 10px;">
                        <button type="submit" class="btn-primary" style="width: auto; padding: 10px 22px;">Filter Report</button>
                        <a href="reports.php" style="margin-left: 15px; color: #64748b; text-decoration: none;">Reset</a>
                        <button type="button" onclick="window.print()" style="margin-left: 15px; padding: 10px 18px; background: #475569; color: #fff; border: none; border-radius: 6px; cursor: pointer;">Print Report</button>
                    </div>
                </form>
            </div>

            <div class="card-grid">
                <div class="card card-emp">
                    <h3>Total Records</h3>
                    <p><?php echo $total_records; ?></p>
                </div>
                <div class="card card-present">
                    <h3>Present</h3>
                    <p><?php echo $present_count; ?></p>
                </div>
                <div class="card card-absent">
                    <h3>Absent</h3>
                    <p><?php echo $absent_count; ?></p>
                </div>
                <div class="card card-dept">
                    <h3>Late (Rate: <?php echo $attendance_rate; ?>%)</h3>
                    <p><?php echo $late_count; ?></p>
                </div>
            </div>

            <div class="box">
                <h3 style="color: #1e3a8a;">Detailed Attendance History</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Emp Code</th>
                            <th>Full Name</th>
                            <th>Department</th>
                            <th>Status</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($total_records > 0): ?>
                            <?php foreach ($records as $rec): ?>
                                <?php $badge_class = "badge-" . strtolower($rec['status']); ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($rec['att_date']); ?></td>
                                    <td><?php echo htmlspecialchars($rec['emp_code']); ?></td>
                                    <td><?php echo htmlspecialchars($rec['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($rec['dept_name']); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $badge_class; ?>">
                                            <?php echo htmlspecialchars($rec['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($rec['remarks']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align: center; color: #64748b;">No attendance records match the selected filters.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

</body>
</html>