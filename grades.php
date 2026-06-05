<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: auth.php");
    exit();
}

$student_id = $_SESSION['student_id'];

$grades = [];
$sql = "
SELECT 
    s.Subj_Code,
    s.Subj_Description,
    e.Prelim,
    e.Midterm,
    e.PreFinal,
    e.Final,
    e.Remarks
FROM enrollment e
JOIN subject s ON e.subID = s.sub_ID
WHERE e.StudentID = ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $grades[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Grades</title>
    <link rel="stylesheet" href="dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --success: #38a169;
            --danger: #e53e3e;
        }
        body {
            margin: 0;
            padding-bottom: 80px;
            min-height: 100vh;
            position: relative;
        }
        .grades-container {
            background: white;
            border-radius: var(--radius);
            padding: 20px;
            box-shadow: var(--shadow);
            overflow-x: auto;
        }
        .grades-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        .grades-table th, .grades-table td {
            padding: 12px 15px;
            text-align: center;
            border-bottom: 1px solid var(--gray);
        }
        .grades-table th {
            background-color: var(--primary);
            color: white;
            font-weight: 600;
        }
        .grades-table tr:hover {
            background-color: rgba(26, 58, 95, 0.05);
        }
        .grade-pass {
            color: var(--success);
            font-weight: 600;
        }
        .grade-fail {
            color: var(--danger);
            font-weight: 600;
        }
        footer {
            background: var(--primary-dark);
            color: white;
            padding: 12px;
            text-align: center;
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
        }
    </style>
</head>
<body>
<header>
    <div class="logo">
        <div class="logo-icon"><i class="fas fa-graduation-cap"></i></div>
        <div class="logo-text">Student <span>Grading</span> System</div>
    </div>
    <div class="nav-menu">
        <a href="dashboard.php" class="nav-item"><i class="fas fa-home"></i> Dashboard</a>
        <a href="grades.php" class="nav-item active"><i class="fas fa-chart-bar"></i> Grades</a>
        <a href="subjects.php" class="nav-item"><i class="fas fa-book"></i> Subjects</a>
        <a href="profile.php" class="nav-item"><i class="fas fa-user"></i> Profile</a>
        <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</header>

<main style="padding: 20px;">
    <h1><i class="fas fa-chart-bar"></i> My Grades</h1>

    <div class="grades-container">
        <table class="grades-table">
            <thead>
                <tr>
                    <th>Subject Code</th>
                    <th>Subject Name</th>
                    <th>Prelim</th>
                    <th>Midterm</th>
                    <th>Pre-Final</th>
                    <th>Final</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($grades as $grade): ?>
                <tr>
                    <td><?= htmlspecialchars($grade['Subj_Code']) ?></td>
                    <td><?= htmlspecialchars($grade['Subj_Description']) ?></td>
                    <td><?= htmlspecialchars($grade['Prelim']) ?></td>
                    <td><?= htmlspecialchars($grade['Midterm']) ?></td>
                    <td><?= htmlspecialchars($grade['PreFinal']) ?></td>
                    <td><?= htmlspecialchars($grade['Final']) ?></td>
                    <td class="<?= ($grade['Remarks'] === 'Passed') ? 'grade-pass' : 'grade-fail' ?>">
                        <?= htmlspecialchars($grade['Remarks'] ?? '-') ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($grades)): ?>
                <tr><td colspan="7">No grades available.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>

<footer>
  &copy; <?= date('Y') ?> Student Grading System. All rights reserved.
</footer>
</body>
</html>
