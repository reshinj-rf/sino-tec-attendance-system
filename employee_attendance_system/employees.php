<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

require_once "db_connect.php";

$success_msg = "";
$error_msg   = "";

// Variables for Edit mode
$edit_mode   = false;
$edit_id     = "";
$emp_code    = "";
$full_name   = "";
$email       = "";
$phone       = "";
$designation = "";
$dept_id     = "";

// 1. DELETE Employee
if (isset($_GET['delete_id'])) {
    $del_id = intval($_GET['delete_id']);
    $stmt = mysqli_prepare($conn, "DELETE FROM employees WHERE emp_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $del_id);

    if (mysqli_stmt_execute($stmt)) {$success_msg = "Employee deleted successfully!";
    } else {
        $error_msg = "Error deleting employee.";
    }
    mysqli_stmt_close($stmt);
}

// 2. LOAD Employee data into form for EDITING
if (isset($_GET['edit_id'])) {
    $edit_id = intval($_GET['edit_id']);
    $stmt = mysqli_prepare($conn, "SELECT * FROM employees WHERE emp_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $edit_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    if ($row = mysqli_fetch_assoc($res)) {$edit_mode   = true;
        $emp_code    =$row['emp_code'];
        $full_name   =$row['full_name'];
        $email       =$row['email'];
        $phone       =$row['phone'];
        $designation =$row['designation'];
        $dept_id     =$row['dept_id'];
    }
    mysqli_stmt_close($stmt);
}

// 3. ADD or UPDATE Employee on Form Submit
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $emp_code    = trim($_POST['emp_code']);
    $full_name   = trim($_POST['full_name']);
    $email       = trim($_POST['email']);
    $phone       = trim($_POST['phone']);
    $designation = trim($_POST['designation']);
    $dept_id     = intval($_POST['dept_id']);

    try {
        if (!empty($_POST['emp_id'])) {$id = intval($_POST['emp_id']);$sql = "UPDATE employees SET emp_code=?, full_name=?, email=?, phone=?, designation=?, dept_id=? WHERE emp_id=?";
            $stmt = mysqli_prepare($conn,$sql);
            mysqli_stmt_bind_param($stmt, "sssssii", $emp_code, $full_name,$email, $phone,$designation, $dept_id,$id);
            mysqli_stmt_execute($stmt);$success_msg = "Employee updated successfully!";
            mysqli_stmt_close($stmt);
        } else {
            $sql = "INSERT INTO employees (emp_code, full_name, email, phone, designation, dept_id) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn,$sql);
            mysqli_stmt_bind_param($stmt, "sssssi", $emp_code,$full_name, $email,$phone, $designation,$dept_id);
            mysqli_stmt_execute($stmt);$success_msg = "New employee added successfully!";
            mysqli_stmt_close($stmt);
        }
        $edit_mode = false;
        $emp_code =$full_name = $email =$phone = $designation =$dept_id = "";
    } catch (mysqli_sql_exception $e) {$error_msg = "Error: Employee Code or Email already exists!";
    }
}

$dept_list = mysqli_query($conn, "SELECT dept_id, dept_name FROM departments ORDER BY dept_name ASC");
$emp_sql   = "SELECT e.*, d.dept_name FROM employees e INNER JOIN departments d ON e.dept_id = d.dept_id ORDER BY e.emp_id DESC";
$emp_list  = mysqli_query($conn,$emp_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employees - Sino Tec Attendance System</title>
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
                <a href="employees.php" class="active">Employees</a>
                <a href="mark_attendance.php">Mark Attendance</a>
                <a href="reports.php">Reports</a>
            </nav>
        </aside>

        <!-- Right Main Content -->
        <main class="main-content">
            <div class="welcome-header">
                <h1>Manage Employees</h1>
                <p class="today-date">Add, update, or remove employee records</p>
            </div>

            <div class="box">
                <h3 style="color: #1e3a8a; margin-bottom: 15px;">
                    <?php echo $edit_mode ? "Update Employee Details" : "Add New Employee"; ?>
                </h3>

                <?php if (!empty($success_msg)): ?>
                    <div class="alert-success"><?php echo htmlspecialchars($success_msg); ?></div>
                <?php endif; ?>
                <?php if (!empty($error_msg)): ?>
                    <div class="alert-error"><?php echo htmlspecialchars($error_msg); ?></div>
                <?php endif; ?>

                <form method="POST" action="employees.php">
                    <?php if ($edit_mode): ?>
                        <input type="hidden" name="emp_id" value="<?php echo $edit_id; ?>">
                    <?php endif; ?>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label>Employee Code</label>
                            <input type="text" name="emp_code" placeholder="e.g., EMP004" value="<?php echo htmlspecialchars($emp_code); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="full_name" placeholder="Enter full name" value="<?php echo htmlspecialchars($full_name); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" placeholder="name@sinotec.lk" value="<?php echo htmlspecialchars($email); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="text" name="phone" placeholder="0771234567" value="<?php echo htmlspecialchars($phone); ?>">
                        </div>
                        <div class="form-group">
                            <label>Designation</label>
                            <input type="text" name="designation" placeholder="e.g., Software Engineer" value="<?php echo htmlspecialchars($designation); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Department</label>
                            <select name="dept_id" required>
                                <option value="">-- Select Department --</option>
                                <?php while ($d = mysqli_fetch_assoc($dept_list)): ?>
                                    <option value="<?php echo $d['dept_id']; ?>" <?php if ($dept_id ==$d['dept_id']) echo "selected"; ?>>
                                        <?php echo htmlspecialchars($d['dept_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>

                    <button type="submit" class="btn-primary" style="width: auto; padding: 10px 25px;">
                        <?php echo $edit_mode ? "Update Employee" : "Add Employee"; ?>
                    </button>
                    <?php if ($edit_mode): ?>
                        <a href="employees.php" style="margin-left: 15px; color: #64748b; text-decoration: none;">Cancel</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="box">
                <h3 style="color: #1e3a8a;">All Employees</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Designation</th>
                            <th>Department</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($emp = mysqli_fetch_assoc($emp_list)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($emp['emp_code']); ?></td>
                                <td><?php echo htmlspecialchars($emp['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($emp['email']); ?></td>
                                <td><?php echo htmlspecialchars($emp['phone']); ?></td>
                                <td><?php echo htmlspecialchars($emp['designation']); ?></td>
                                <td><?php echo htmlspecialchars($emp['dept_name']); ?></td>
                                <td>
                                    <a href="employees.php?edit_id=<?php echo $emp['emp_id']; ?>" style="color: #1d4ed8; font-weight: 600; text-decoration: none; margin-right: 10px;">Edit</a>
                                    <a href="employees.php?delete_id=<?php echo $emp['emp_id']; ?>" onclick="return confirm('Are you sure you want to delete this employee?');" style="color: #dc2626; font-weight: 600; text-decoration: none;">Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

</body>
</html>