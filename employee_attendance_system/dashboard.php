<?php
session_start();

// Set Sri Lanka timezone so Today's date is always accurate
date_default_timezone_set('Asia/Colombo');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

require_once "db_connect.php";

// 1. Get total departments
$dept_res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM departments");
$total_departments = mysqli_fetch_assoc($dept_res)['total'];

// 2. Get total employees
$emp_res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM employees");
$total_employees = mysqli_fetch_assoc($emp_res)['total'];

// 3. Get today's Present count
$present_res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM attendance WHERE att_date = CURDATE() AND status = 'Present'");
$present_today = mysqli_fetch_assoc($present_res)['total'];

// 4. Get today's Absent or Late count
$absent_late_res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM attendance WHERE att_date = CURDATE() AND status IN ('Absent', 'Late')");
$absent_late_today = mysqli_fetch_assoc($absent_late_res)['total'];

// 5. Fetch today's attendance overview list
$today_sql = "SELECT e.emp_code, e.full_name, d.dept_name, a.status, a.remarks
              FROM attendance a
              INNER JOIN employees e ON a.emp_id = e.emp_id
              INNER JOIN departments d ON e.dept_id = d.dept_id
              WHERE a.att_date = CURDATE()
              ORDER BY e.emp_code ASC";
$today_result = mysqli_query($conn, $today_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sino Tec Attendance System</title>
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
                <!-- Person SVG Icon -->
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
            </div>
        </div>
    </header>

    <!-- Main Layout: Left Sidebar + Right Content -->
    <div class="app-layout">
        <!-- Left Sidebar Navigation -->
        <aside class="sidebar">
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="active">Dashboard</a>
                <a href="employees.php">Employees</a>
                <a href="mark_attendance.php">Mark Attendance</a>
                <a href="reports.php">Reports</a>
            </nav>
        </aside>

        <!-- Right Main Content Area -->
        <main class="main-content">
            <div class="welcome-header">
                <h1>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></h1>
                <p class="today-date">Today - <?php echo date("Y/m/d"); ?></p>
            </div>

            <!-- 4 Animated Summary Cards -->
            <div class="card-grid">
                <div class="card card-dept">
                    <h3>Departments</h3>
                    <p><?php echo $total_departments; ?></p>
                </div>
                <div class="card card-emp">
                    <h3>Total Employees</h3>
                    <p><?php echo $total_employees; ?></p>
                </div>
                <div class="card card-present">
                    <h3>Present Today</h3>
                    <p><?php echo $present_today; ?></p>
                </div>
                <div class="card card-absent">
                    <h3>Absent / Late Today</h3>
                    <p><?php echo $absent_late_today; ?></p>
                </div>
            </div>

            <!-- Overview Box -->
            <div class="box overview-box">
                <h3>Overview</h3>
                <p class="overview-summary">
                    Today, <strong><?php echo $present_today; ?></strong> out of <strong><?php echo $total_employees; ?></strong> employees are marked Present
                    (<strong><?php echo $absent_late_today; ?></strong> Absent / Late).
                </p>

                <?php if (mysqli_num_rows($today_result) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Emp Code</th>
                                <th>Full Name</th>
                                <th>Department</th>
                                <th>Status</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($today_result)): ?>
                                <?php $badge_class = "badge-" . strtolower($row['status']); ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['emp_code']); ?></td>
                                    <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['dept_name']); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $badge_class; ?>">
                                            <?php echo htmlspecialchars($row['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['remarks']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="color: #64748b; margin-top: 14px;">
                        No attendance has been marked for today yet.
                        <a href="mark_attendance.php" style="color: #2563eb; font-weight: 600; text-decoration: none;">Mark Attendance Now &rarr;</a>
                    </p>
                <?php endif; ?>
            </div>
        </main>
    </div>

</body>
</html>