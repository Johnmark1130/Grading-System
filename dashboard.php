<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: auth.php");
    exit();
}

$student_id = $_SESSION['student_id'];
$name = $_SESSION['name'];
$enrolled = false;
$year_level = $student_type = $acad_year = $course = $section = $status = '-';
$subjects = [];
$grade_chart_data = [];

// Get current active academic year
$acadResult = $conn->query("SELECT Schoolyear FROM academic ORDER BY AcadID DESC LIMIT 1");
if ($acadResult && $acadRow = $acadResult->fetch_assoc()) {
    $acad_year = $acadRow['Schoolyear'];
}

// Fetch all enrollments for this student
$check = $conn->prepare("
    SELECT e.*, s.Subj_Description, s.Subj_Code
    FROM enrollment e
    JOIN subject s ON e.subID = s.sub_ID
    WHERE e.StudentID = ?
");
if (!$check) {
    die("SQL Error (enrollment check): " . $conn->error);
}
$check->bind_param("s", $student_id);
$check->execute();
$result = $check->get_result();

if ($result->num_rows > 0) {
    $enrolled = true;
    while ($row = $result->fetch_assoc()) {
        $subjects[] = $row;

        // Use first row for overview info
        if ($year_level === '-') {
            $year_level   = $row['yearlevel'] ?? '-';
            $course       = $row['course'] ?? '-';
            $section      = $row['Section'] ?? '-';
            $student_type = $row['Student_type'] ?? '-';
            $status       = $row['Status'] ?? '-';
        }

        // Grade chart data
        $grade_chart_data[] = [
            'subject' => $row['Subj_Description'],
            'final'   => isset($row['Final']) && is_numeric($row['Final']) ? (float)$row['Final'] : null
        ];
    }
}
$check->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Student Dashboard</title>
  <link rel="stylesheet" href="dashboard.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<header>
  <div class="logo">
    <div class="logo-icon"><i class="fas fa-graduation-cap"></i></div>
    <div class="logo-text">Student <span>Grading</span> System</div>
  </div>
  <div class="nav-menu">
    
    <a href="dashboard.php" class="nav-item active"><i class="fas fa-home"></i> Dashboard</a>
    <?php if ($enrolled): ?>
      <a href="grades.php" class="nav-item"><i class="fas fa-chart-bar"></i> Grades</a>
      <a href="subjects.php" class="nav-item"><i class="fas fa-book"></i> Subjects</a>
      <a href="profile.php" class="nav-item"><i class="fas fa-user"></i> Profile</a>
    <?php endif; ?>
    <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </div>
</header>

<div class="container">
  <main class="main-content">
    <div class="welcome-banner">
      <div class="welcome-text">
        <h2>Welcome</h2>
        <div class="user-name"><?= htmlspecialchars($name) ?></div>
        <div class="user-role">Student</div>
      </div>
      <div class="date-display">
        <div class="current-date"><?= date('l, F j, Y') ?></div>
        <div class="current-time" id="current-time"><?= date('h:i A') ?></div>
      </div>
    </div>

    <?php if (!$enrolled): ?>
      <div class="card">
        <div class="card-header">
          <h2 class="card-title"><i class="fas fa-info-circle"></i> Not Enrolled</h2>
        </div>
        <div class="card-body">
          <p>Hi <?= htmlspecialchars($name) ?>, you are currently not enrolled.</p>
          <p>Please contact the registrar or administrator.</p>
        </div>
      </div>
    <?php else: ?>
    <div class="dashboard-grid">

      <!-- Student Overview -->
      <div class="card">
        <div class="card-header">
          <h2 class="card-title"><i class="fas fa-id-card"></i> Student Overview</h2>
        </div>
        <div class="card-body">
          <p><strong>Name:</strong> <?= htmlspecialchars($name) ?></p>
          <p><strong>Student ID:</strong> <?= htmlspecialchars($student_id) ?></p>
          <p><strong>Academic Year:</strong> <?= htmlspecialchars($acad_year) ?></p>
          <p><strong>Year Level:</strong> <?= htmlspecialchars($year_level) ?></p>
          <p><strong>Student Type:</strong> <?= htmlspecialchars($student_type) ?></p>
          <p><strong>Course:</strong> <?= htmlspecialchars($course) ?></p>
          <p><strong>Section:</strong> <?= htmlspecialchars($section) ?></p>
          <p><strong>Status:</strong> <?= htmlspecialchars($status) ?></p>
        </div>
      </div>

      <!-- Grade Chart Overview -->
      <div class="card">
        <div class="card-header">
          <h2 class="card-title"><i class="fas fa-chart-bar"></i> Grade Chart</h2>
        </div>
        <div class="card-body grade-chart-container">
          <canvas id="gradeChart"></canvas>
        </div>
      </div>

      <!-- Subjects Overview -->
      <div class="card">
        <div class="card-header">
          <h2 class="card-title"><i class="fas fa-book"></i> Subjects Overview</h2>
        </div>
        <div class="card-body">
          <?php if (count($subjects)): ?>
            <ul class="subject-list">
              <?php foreach ($subjects as $sub): ?>
                <li>
                  <strong><?= htmlspecialchars($sub['Subj_Code']) ?>:</strong>
                  <?= htmlspecialchars($sub['Subj_Description']) ?>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php else: ?>
            <p>No subjects enrolled yet.</p>
          <?php endif; ?>
        </div>
      </div>

    </div>
    <?php endif; ?>
  </main>
</div>

<footer>
  <div class="footer-content">
    &copy; <?= date('Y') ?> Student Grading System. All rights reserved.
  </div>
</footer>

<script>
function updateTime() {
  const now = new Date();
  document.getElementById('current-time').textContent = now.toLocaleTimeString('en-US', {
    hour: 'numeric', minute: 'numeric', hour12: true
  });
}
setInterval(updateTime, 1000);
updateTime();
</script>

<?php if ($enrolled): ?>
<script>
const labels = <?= json_encode(array_column($grade_chart_data, 'subject')) ?>;
const data   = <?= json_encode(array_column($grade_chart_data, 'final')) ?>;

const ctx = document.getElementById('gradeChart').getContext('2d');
new Chart(ctx, {
  type: 'bar',
  data: {
    labels: labels,
    datasets: [{
      label: 'Final Grade per Subject',
      data: data,
      backgroundColor: '#1a3a5f',
      borderColor: '#0d2438',
      borderWidth: 1
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: { display: false }
    },
    scales: {
      y: {
        beginAtZero: true,
        max: 100
      }
    }
  }
});
</script>
<?php endif; ?>
</body>
</html>
