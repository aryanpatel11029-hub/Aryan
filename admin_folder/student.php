<?php
// ==========================================
// 1. DATABASE & SYSTEM SETUP
// ==========================================
date_default_timezone_set('Asia/Kolkata');
$today_formatted = date('l, d F Y');

// Include existing MySQLi database connection
$conn = null;
if (file_exists('db_config.php')) {
    $conn = include 'db_config.php';
}

$admin_profile = [
    'name'     => 'Admin',
    'role'     => 'System Administrator',
    'initials' => 'AP'
];

// Ensure students table exists
if ($conn && !$conn->connect_error) {
    $conn->query("CREATE TABLE IF NOT EXISTS students (
        id INT AUTO_INCREMENT PRIMARY KEY,
        roll_no VARCHAR(20) NOT NULL,
        class VARCHAR(20) NOT NULL,
        name VARCHAR(100) NOT NULL,
        status VARCHAR(20) DEFAULT 'Active',
        UNIQUE KEY unique_student (class, roll_no)
    )");
}

$message = "";
$message_type = "";

// ==========================================
// 2. HANDLE ACTIONS (ADD / EDIT / DELETE)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_student') {
        $roll_no = trim($_POST['roll_no'] ?? '');
        $class   = trim($_POST['class'] ?? '');
        $name    = trim($_POST['name'] ?? '');

        if (!empty($roll_no) && !empty($class) && !empty($name)) {
            $stmt = $conn->prepare("INSERT INTO students (roll_no, class, name) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE name = VALUES(name)");
            $stmt->bind_param("sss", $roll_no, $class, $name);
            if ($stmt->execute()) {
                $message = "Student saved successfully!";
                $message_type = "success";
            } else {
                $message = "Error saving student: " . $conn->error;
                $message_type = "error";
            }
            $stmt->close();
        } else {
            $message = "Please fill in all required fields.";
            $message_type = "error";
        }
    } elseif ($_POST['action'] === 'delete_student') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $delStmt = $conn->prepare("DELETE FROM students WHERE id = ?");
            $delStmt->bind_param("i", $id);
            if ($delStmt->execute()) {
                $message = "Student record deleted successfully.";
                $message_type = "success";
            }
            $delStmt->close();
        }
    }
}

// ==========================================
// 3. FILTERS & QUERIES
// ==========================================
$filter_class = isset($_GET['class']) ? trim($_GET['class']) : 'All';
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

// Distinct classes from database
$classes_list = [];
if ($conn && !$conn->connect_error) {
    $cQuery = $conn->query("SELECT DISTINCT class FROM students ORDER BY class ASC");
    if ($cQuery) {
        while ($r = $cQuery->fetch_assoc()) {
            if (!empty($r['class'])) $classes_list[] = $r['class'];
        }
    }
}
if (empty($classes_list)) {
    $classes_list = ['5CE-B', '5IT-B'];
}

// Build query
$where_clauses = [];
$params = [];
$param_types = "";

if ($filter_class !== 'All' && !empty($filter_class)) {
    $where_clauses[] = "s.class = ?";
    $params[] = $filter_class;
    $param_types .= "s";
}

if (!empty($search_query)) {
    $where_clauses[] = "(s.name LIKE ? OR s.roll_no LIKE ?)";
    $term = "%" . $search_query . "%";
    $params[] = $term;
    $params[] = $term;
    $param_types .= "ss";
}

$where_sql = count($where_clauses) > 0 ? "WHERE " . implode(" AND ", $where_clauses) : "";

$query = "SELECT s.id, s.roll_no, s.class, s.name, 
                 COUNT(CASE WHEN a.status = 'Present' THEN 1 END) as present_sessions,
                 COUNT(CASE WHEN a.status = 'Absent' OR a.status IS NULL THEN 1 END) as absent_sessions
          FROM students s
          LEFT JOIN absences a ON s.roll_no = a.roll_no AND s.class = a.class
          $where_sql
          GROUP BY s.id, s.roll_no, s.class, s.name
          ORDER BY s.class ASC, CAST(s.roll_no AS UNSIGNED) ASC";

$students_data = [];
if ($conn && !$conn->connect_error) {
    if (!empty($param_types)) {
        $stmt = $conn->prepare($query);
        $stmt->bind_param($param_types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();
    } else {
        $res = $conn->query($query);
    }

    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $total_marked = $row['present_sessions'] + $row['absent_sessions'];
            $pct = $total_marked > 0 ? round(($row['present_sessions'] / $total_marked) * 100) : 100;
            $row['attendance_pct'] = $pct;
            $students_data[] = $row;
        }
    }
}

// High-level summary metrics
$total_count = count($students_data);
$avg_att = $total_count > 0 ? round(array_sum(array_column($students_data, 'attendance_pct')) / $total_count) : 85;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Student Directory - Academic Portal</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <script src="https://unpkg.com/lucide@latest"></script>

  <style>
    :root {
      --bg-body: #f4f6fc;
      --card-bg: #ffffff;
      --primary: #4f46e5;
      --primary-hover: #4338ca;
      --text-dark: #1e293b;
      --text-muted: #64748b;
      --text-light: #94a3b8;
      --border-color: #e2e8f0;
      --radius-lg: 14px;
      --radius-md: 10px;
      --radius-sm: 8px;
      --shadow-sm: 0 1px 3px rgba(0,0,0,0.04);
    }

    * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; }
    body { background-color: var(--bg-body); color: var(--text-dark); display: flex; min-height: 100vh; }

    /* ================= SIDEBAR NAVIGATION ================= */
    .sidebar { width: 240px; background: #ffffff; border-right: 1px solid var(--border-color); display: flex; flex-direction: column; flex-shrink: 0; position: sticky; top: 0; height: 100vh; padding: 24px 16px; }
    .brand-box { display: flex; align-items: center; gap: 12px; padding: 0 8px 24px 8px; }
    .brand-icon { background: var(--primary); color: white; width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center; }
    .brand-text h2 { font-size: 15px; font-weight: 700; color: #0f172a; line-height: 1.2; }
    .brand-text span { font-size: 11px; color: var(--text-muted); }
    
    .nav-links { list-style: none; display: flex; flex-direction: column; gap: 6px; margin-top: 10px; flex: 1; }
    .nav-link { display: flex; align-items: center; gap: 12px; padding: 10px 14px; border-radius: var(--radius-sm); text-decoration: none; color: var(--text-muted); font-size: 13.5px; font-weight: 500; transition: all 0.2s; }
    .nav-link:hover { background: #f8fafc; color: var(--text-dark); }
    .nav-link.active { background: #4f46e5; color: #ffffff; font-weight: 600; box-shadow: 0 4px 10px rgba(79, 70, 229, 0.25); }
    .nav-link.active svg { stroke: #ffffff; }

    .logout-link { display: flex; align-items: center; gap: 12px; padding: 12px 14px; color: var(--text-muted); text-decoration: none; font-size: 13.5px; font-weight: 500; border-radius: var(--radius-sm); }
    .logout-link:hover { background: #fef2f2; color: #ef4444; }

    /* ================= MAIN WRAPPER ================= */
    .main-wrapper { flex: 1; display: flex; flex-direction: column; overflow-y: auto; }

    /* HEADER */
    .top-header { background: #ffffff; height: 70px; border-bottom: 1px solid var(--border-color); display: flex; align-items: center; justify-content: space-between; padding: 0 32px; position: sticky; top: 0; z-index: 10; }
    .header-actions { display: flex; align-items: center; gap: 20px; margin-left: auto; }
    .header-date { font-size: 13px; color: var(--text-muted); display: flex; align-items: center; gap: 6px; }
    .notification-btn { position: relative; background: none; border: none; cursor: pointer; color: var(--text-muted); display: flex; align-items: center; justify-content: center; }
    .notification-badge { position: absolute; top: -1px; right: -1px; width: 8px; height: 8px; background: #ef4444; border-radius: 50%; }
    .user-profile { display: flex; align-items: center; gap: 12px; }
    .user-avatar { width: 38px; height: 38px; border-radius: 50%; background: #3b82f6; color: #ffffff; font-weight: 700; font-size: 13px; display: flex; align-items: center; justify-content: center; }
    .user-meta { display: flex; flex-direction: column; }
    .user-name { font-size: 13px; font-weight: 700; color: var(--text-dark); }
    .user-role { font-size: 11px; color: var(--text-muted); }

    /* CONTENT BODY */
    .dashboard-content { padding: 24px 32px; display: flex; flex-direction: column; gap: 24px; }

    .page-title-row { display: flex; justify-content: space-between; align-items: center; }
    .page-title-text h1 { font-size: 22px; font-weight: 800; color: #0f172a; margin-bottom: 4px; }
    .page-title-text p { font-size: 13px; color: var(--text-muted); }
    
    .btn-add-student { background: var(--primary); color: white; border: none; padding: 10px 18px; border-radius: var(--radius-sm); font-size: 13px; font-weight: 600; display: flex; align-items: center; gap: 8px; cursor: pointer; box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25); transition: 0.2s; }
    .btn-add-student:hover { background: var(--primary-hover); }

    /* STAT CARDS */
    .stats-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
    .stat-card { background: var(--card-bg); border-radius: var(--radius-md); border: 1px solid var(--border-color); padding: 18px 22px; display: flex; align-items: center; gap: 16px; box-shadow: var(--shadow-sm); }
    .stat-icon { width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center; }
    .stat-purple { background: #ede9fe; color: #7c3aed; }
    .stat-green { background: #ecfdf5; color: #10b981; }
    .stat-blue { background: #eff6ff; color: #3b82f6; }
    .stat-val { font-size: 22px; font-weight: 800; color: var(--text-dark); }
    .stat-label { font-size: 12px; font-weight: 600; color: var(--text-muted); }

    /* FILTER BAR */
    .filter-bar { background: var(--card-bg); border-radius: var(--radius-md); border: 1px solid var(--border-color); padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; gap: 16px; box-shadow: var(--shadow-sm); flex-wrap: wrap; }
    .filter-form { display: flex; align-items: center; gap: 12px; flex: 1; flex-wrap: wrap; }
    .search-input-wrap { display: flex; align-items: center; gap: 8px; background: #f8fafc; border: 1px solid var(--border-color); padding: 8px 14px; border-radius: var(--radius-sm); flex: 1; min-width: 200px; max-width: 360px; }
    .search-input-wrap input { border: none; background: transparent; outline: none; font-size: 13px; width: 100%; }
    .filter-select { padding: 9px 14px; border: 1px solid var(--border-color); border-radius: var(--radius-sm); font-size: 13px; font-weight: 600; outline: none; background: #fff; }
    .filter-btn-reset { padding: 9px 14px; border: 1px solid var(--border-color); border-radius: var(--radius-sm); font-size: 13px; color: var(--text-muted); text-decoration: none; background: #f8fafc; }

    /* STUDENTS TABLE */
    .table-panel { background: var(--card-bg); border-radius: var(--radius-md); border: 1px solid var(--border-color); padding: 22px; box-shadow: var(--shadow-sm); }
    .students-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .students-table th { text-align: left; padding: 12px 10px; font-size: 11.5px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); border-bottom: 1px solid var(--border-color); }
    .students-table td { padding: 14px 10px; border-bottom: 1px solid #f1f5f9; color: var(--text-dark); }
    
    .class-badge { background: #e2e8f0; padding: 3px 8px; border-radius: 6px; font-size: 11.5px; font-weight: 700; color: #334155; }
    .pct-bar-wrap { width: 120px; height: 7px; background: #f1f5f9; border-radius: 10px; overflow: hidden; display: inline-block; margin-right: 8px; vertical-align: middle; }
    .pct-bar-fill { height: 100%; border-radius: 10px; }

    .delete-btn { background: none; border: none; color: #ef4444; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; padding: 4px; border-radius: 4px; }
    .delete-btn:hover { background: #fee2e2; }

    /* MODAL POPUP */
    .modal-backdrop { display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.4); z-index: 99; backdrop-filter: blur(4px); justify-content: center; align-items: center; }
    .modal-box { background: white; width: 100%; max-width: 440px; border-radius: var(--radius-lg); padding: 24px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); }
    .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; }
    .modal-header h3 { font-size: 16px; font-weight: 800; color: var(--text-dark); }
    .modal-close { background: none; border: none; font-size: 18px; cursor: pointer; color: var(--text-muted); }
    .modal-form { display: flex; flex-direction: column; gap: 14px; }
    .form-group { display: flex; flex-direction: column; gap: 6px; }
    .form-group label { font-size: 12px; font-weight: 700; color: var(--text-dark); }
    .form-group input, .form-group select { padding: 10px 12px; border: 1px solid var(--border-color); border-radius: 6px; font-size: 13px; outline: none; }
    .modal-btn-submit { background: var(--primary); color: white; border: none; padding: 11px; border-radius: 6px; font-weight: 700; font-size: 13.5px; cursor: pointer; margin-top: 6px; }

    /* FOOTER */
    .portal-footer { display: flex; justify-content: space-between; align-items: center; padding: 24px 32px; font-size: 12px; color: var(--text-light); border-top: 1px solid var(--border-color); margin-top: auto; }
    .footer-links { display: flex; gap: 18px; }
    .footer-links a { color: var(--text-muted); text-decoration: none; }

    @media (max-width: 1024px) {
      .stats-row { grid-template-columns: 1fr; }
    }
    @media (max-width: 768px) {
      body { flex-direction: column; }
      .sidebar { width: 100%; height: auto; position: relative; }
      .dashboard-content { padding: 16px; }
    }
  </style>
</head>
<body>

  <!-- ================= SIDEBAR NAVIGATION ================= -->
  <aside class="sidebar">
    <div class="brand-box">
      <div class="brand-icon">
        <i data-lucide="graduation-cap" style="width: 20px; height: 20px;"></i>
      </div>
      <div class="brand-text">
        <h2>Academic Portal</h2>
        <span>Attendance & Operations</span>
      </div>
    </div>

    <ul class="nav-links">
      <li><a href="index.php" class="nav-link"><i data-lucide="layout-dashboard" style="width: 18px; height: 18px;"></i><span>Dashboard</span></a></li>
      <li><a href="attendance_admin.php" class="nav-link"><i data-lucide="user-check" style="width: 18px; height: 18px;"></i><span>Attendance</span></a></li>
      <li><a href="timetable.php" class="nav-link"><i data-lucide="calendar" style="width: 18px; height: 18px;"></i><span>Timetable</span></a></li>
      <li><a href="students.php" class="nav-link active"><i data-lucide="users" style="width: 18px; height: 18px;"></i><span>Students</span></a></li>
      <li><a href="reports.php" class="nav-link"><i data-lucide="bar-chart-2" style="width: 18px; height: 18px;"></i><span>Reports</span></a></li>
      <li><a href="timetable_upload.php" class="nav-link"><i data-lucide="upload" style="width: 18px; height: 18px;"></i><span>TimeTable upload</span></a></li>
      <li><a href="settings.php" class="nav-link"><i data-lucide="settings" style="width: 18px; height: 18px;"></i><span>Settings</span></a></li>
    </ul>

    <a href="logout.php" class="logout-link">
      <i data-lucide="log-out" style="width: 18px; height: 18px;"></i>
      <span>Logout</span>
    </a>
  </aside>

  <!-- ================= MAIN WRAPPER ================= -->
  <div class="main-wrapper">
    <!-- TOP HEADER -->
    <header class="top-header">
      <div class="header-actions">
        <div class="header-date">
          <i data-lucide="calendar" style="width: 16px; height: 16px;"></i>
          <span><?= htmlspecialchars($today_formatted); ?></span>
        </div>

        <button class="notification-btn" title="Notifications">
          <i data-lucide="bell" style="width: 18px; height: 18px;"></i>
          <span class="notification-badge"></span>
        </button>

        <div class="user-profile">
          <div class="user-avatar"><?= htmlspecialchars($admin_profile['initials']); ?></div>
          <div class="user-meta">
            <span class="user-name"><?= htmlspecialchars($admin_profile['name']); ?></span>
            <span class="user-role"><?= htmlspecialchars($admin_profile['role']); ?></span>
          </div>
          <i data-lucide="chevron-down" style="width: 14px; height: 14px; color: var(--text-light);"></i>
        </div>
      </div>
    </header>

    <!-- CONTENT BODY -->
    <main class="dashboard-content">

      <!-- PAGE TITLE & ADD BUTTON -->
      <div class="page-title-row">
        <div class="page-title-text">
          <h1>Student Directory</h1>
          <p>Manage student rolls, class enrollments, and track individual attendance performance.</p>
        </div>
        <button type="button" class="btn-add-student" onclick="openStudentModal()">
          <i data-lucide="user-plus" style="width: 16px; height: 16px;"></i>
          <span>Add New Student</span>
        </button>
      </div>

      <!-- METRIC CARDS -->
      <div class="stats-row">
        <div class="stat-card">
          <div class="stat-icon stat-purple"><i data-lucide="users"></i></div>
          <div>
            <div class="stat-val"><?= $total_count; ?></div>
            <div class="stat-label">Total Registered Students</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon stat-green"><i data-lucide="activity"></i></div>
          <div>
            <div class="stat-val"><?= $avg_att; ?>%</div>
            <div class="stat-label">Average Attendance Rate</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon stat-blue"><i data-lucide="layers"></i></div>
          <div>
            <div class="stat-val"><?= count($classes_list); ?></div>
            <div class="stat-label">Active Academic Divisions</div>
          </div>
        </div>
      </div>

      <!-- FILTER AND SEARCH BAR -->
      <div class="filter-bar">
        <form method="GET" class="filter-form">
          <div class="search-input-wrap">
            <i data-lucide="search" style="width: 15px; height: 15px; color: var(--text-light);"></i>
            <input type="text" name="search" placeholder="Search by student name or roll..." value="<?= htmlspecialchars($search_query); ?>">
          </div>

          <select name="class" class="filter-select" onchange="this.form.submit()">
            <option value="All" <?= $filter_class === 'All' ? 'selected' : ''; ?>>All Classes</option>
            <?php foreach ($classes_list as $cls): ?>
              <option value="<?= htmlspecialchars($cls); ?>" <?= $filter_class === $cls ? 'selected' : ''; ?>>
                <?= htmlspecialchars($cls); ?>
              </option>
            <?php endforeach; ?>
          </select>

          <button type="submit" style="display:none;"></button>
          <?php if (!empty($search_query) || $filter_class !== 'All'): ?>
            <a href="students.php" class="filter-btn-reset">Reset</a>
          <?php endif; ?>
        </form>
      </div>

      <!-- STUDENTS DATA TABLE -->
      <div class="table-panel">
        <table class="students-table">
          <thead>
            <tr>
              <th style="width: 50px;">#</th>
              <th style="width: 120px;">Roll No</th>
              <th>Student Name</th>
              <th style="width: 130px;">Class</th>
              <th style="width: 200px;">Attendance Ratio</th>
              <th style="width: 80px; text-align: right;">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($students_data)): ?>
              <tr>
                <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 30px;">
                  No students found matching your filters.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($students_data as $idx => $st): ?>
                <?php 
                  $pct = $st['attendance_pct'];
                  $color = ($pct >= 75) ? '#10b981' : (($pct >= 50) ? '#f59e0b' : '#ef4444');
                ?>
                <tr>
                  <td><?= $idx + 1; ?></td>
                  <td><strong><?= htmlspecialchars($st['roll_no']); ?></strong></td>
                  <td><?= htmlspecialchars($st['name']); ?></td>
                  <td><span class="class-badge"><?= htmlspecialchars($st['class']); ?></span></td>
                  <td>
                    <div class="pct-bar-wrap">
                      <div class="pct-bar-fill" style="width: <?= $pct; ?>%; background: <?= $color; ?>;"></div>
                    </div>
                    <span style="font-weight: 700; font-size: 12px; color: <?= $color; ?>;"><?= $pct; ?>%</span>
                  </td>
                  <td style="text-align: right;">
                    <form method="POST" onsubmit="return confirm('Remove student <?= addslashes($st['name']); ?>?');" style="display:inline;">
                      <input type="hidden" name="action" value="delete_student">
                      <input type="hidden" name="id" value="<?= $st['id']; ?>">
                      <button type="submit" class="delete-btn" title="Delete Student">
                        <i data-lucide="trash-2" style="width: 16px; height: 16px;"></i>
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

    </main>

    <!-- FOOTER -->
    <footer class="portal-footer">
      <span>© <?= date('Y'); ?> Academic Operations Portal. All rights reserved.</span>
      <div class="footer-links">
        <a href="#privacy">Privacy Policy</a>
        <span>|</span>
        <a href="#terms">Terms of Service</a>
        <span>|</span>
        <a href="#help">Help & Support</a>
      </div>
    </footer>
  </div>

  <!-- ADD STUDENT MODAL -->
  <div class="modal-backdrop" id="studentModal">
    <div class="modal-box">
      <div class="modal-header">
        <h3>Add New Student</h3>
        <button type="button" class="modal-close" onclick="closeStudentModal()">&times;</button>
      </div>
      <form method="POST" class="modal-form">
        <input type="hidden" name="action" value="add_student">

        <div class="form-group">
          <label>Class / Division</label>
          <select name="class" required>
            <?php foreach ($classes_list as $cls): ?>
              <option value="<?= htmlspecialchars($cls); ?>"><?= htmlspecialchars($cls); ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label>Roll Number</label>
          <input type="text" name="roll_no" placeholder="e.g. 25 or 2026CSE050" required>
        </div>

        <div class="form-group">
          <label>Full Name</label>
          <input type="text" name="name" placeholder="e.g. PATEL ARYAN" required>
        </div>

        <button type="submit" class="modal-btn-submit">Save Student</button>
      </form>
    </div>
  </div>

  <script>
    lucide.createIcons();

    function openStudentModal() {
      document.getElementById('studentModal').style.display = 'flex';
    }

    function closeStudentModal() {
      document.getElementById('studentModal').style.display = 'none';
    }

    window.onclick = function(e) {
      const modal = document.getElementById('studentModal');
      if (e.target === modal) closeStudentModal();
    }
  </script>
</body>
</html>