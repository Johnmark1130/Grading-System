<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: auth.php");
    exit();
}

$student_id = $_SESSION['student_id'];
$subjects = [];

// Fetch enrolled subjects
$sql = "
    SELECT 
        s.Subj_Code AS subject_code, 
        s.Subj_Description AS subject_name, 
        s.Unit AS units
    FROM enrollment e
    JOIN subject s ON e.subID = s.sub_ID
    WHERE e.StudentID = ?
";

if ($stmt = $conn->prepare($sql)) {
    $stmt->bind_param("s", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $subjects[] = $row;
    }

    $stmt->close();
} else {
    die("Database query failed: " . $conn->error);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Subjects</title>
    <link rel="stylesheet" href="dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            margin: 0;
            padding-bottom: 80px;
            min-height: 100vh;
            position: relative;
        }

        .subjects-container {
            background: white;
            border-radius: var(--radius);
            padding: 20px;
            box-shadow: var(--shadow);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--gray);
        }

        th {
            background-color: var(--primary);
            color: white;
            font-weight: 600;
        }

        tr:hover {
            background-color: rgba(26, 58, 95, 0.05);
        }

        .no-subjects {
            text-align: center;
            padding: 30px;
            color: var(--dark);
            font-style: italic;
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
        <a href="grades.php" class="nav-item"><i class="fas fa-chart-bar"></i> Grades</a>
        <a href="subjects.php" class="nav-item active"><i class="fas fa-book"></i> Subjects</a>
        <a href="profile.php" class="nav-item"><i class="fas fa-user"></i> Profile</a>
        <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</header>

<main style="padding: 20px;">
    <h1><i class="fas fa-book"></i> My Subjects</h1>
    
    <div class="subjects-container">
        <?php if (count($subjects) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Subject Code</th>
                    <th>Subject Name</th>
                    <th>Units</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($subjects as $subject): ?>
                <tr>
                    <td><?= htmlspecialchars($subject['subject_code']) ?></td>
                    <td><?= htmlspecialchars($subject['subject_name']) ?></td>
                    <td><?= htmlspecialchars($subject['units']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
            <p class="no-subjects">No subjects enrolled yet.</p>
        <?php endif; ?>
    </div>
</main>

<footer>
  &copy; <?= date('Y') ?> Student Grading System. All rights reserved.
</footer>
</body>
</html>
