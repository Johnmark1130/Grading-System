<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['student_id'])) {
    header("Location: auth.php");
    exit();
}

$student_id = $_SESSION['student_id'];
$name = $_SESSION['name'];
$info = [];
$success = $error = "";

// Fetch student and enrollment info
$sql = "SELECT 
            s.Student_ID, s.Name, s.password, 
            e.course, e.section, e.yearlevel AS year_level, 
            e.student_type, e.Status AS status 
        FROM student s
        LEFT JOIN enrollment e ON s.Student_ID = e.StudentID
        WHERE s.Student_ID = ?
        LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $info = $result->fetch_assoc();
}
$stmt->close();

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $oldpass = $_POST['old_password'] ?? '';
    $newpass = $_POST['new_password'] ?? '';
    $confirmpass = $_POST['confirm_password'] ?? '';

    if ($oldpass !== $info['password']) {
        $error = "Old password is incorrect.";
    } elseif ($newpass !== $confirmpass) {
        $error = "New passwords do not match.";
    } elseif (strlen($newpass) < 3) {
        $error = "Password must be at least 3 characters.";
    } else {
        $stmt = $conn->prepare("UPDATE student SET password = ? WHERE Student_ID = ?");
        $stmt->bind_param("ss", $newpass, $student_id);
        if ($stmt->execute()) {
            $success = "Password updated successfully.";
            $info['password'] = $newpass;
        } else {
            $error = "Failed to update password.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Profile</title>
  <link rel="stylesheet" href="dashboard.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
 .profile-container {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 25px;
}

@media (max-width: 768px) {
  .profile-container {
    grid-template-columns: 1fr;
  }
}

    .profile-section {
      background: white;
      border-radius: var(--radius);
      padding: 20px;
      box-shadow: var(--shadow);
    }
    .profile-section h2 {
      color: var(--primary);
      margin-bottom: 15px;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .info-table {
      width: 100%;
      border-collapse: collapse;
    }
    .info-table th, .info-table td {
      padding: 10px;
      border-bottom: 1px solid var(--gray);
    }
    .info-table th {
      width: 30%;
      color: var(--primary);
    }
    .password-form input {
      padding: 12px 15px;
      border: 1px solid var(--gray);
      border-radius: 6px;
      font-size: 1rem;
      width: 100%;
    }
    .password-form {
      display: flex;
      flex-direction: column;
      gap: 15px;
    }
    .password-form button {
      background: var(--accent);
      color: white;
      border: none;
      padding: 12px 20px;
      border-radius: 6px;
      cursor: pointer;
      font-weight: 600;
      transition: var(--transition);
      width: fit-content;
    }
    .password-form button:hover {
      background: var(--accent-light);
      transform: translateY(-2px);
    }
    .success {
      background: #e6ffed;
      color: #1a3a5f;
      padding: 10px;
      border-left: 5px solid #48bb78;
      margin-bottom: 15px;
    }
    .error {
      background: #ffe5e5;
      color: #5a0b0b;
      padding: 10px;
      border-left: 5px solid #e53e3e;
      margin-bottom: 15px;
    }
    .toggle-password {
      position: absolute;
      right: 12px;
      top: 50%;
      transform: translateY(-50%);
      cursor: pointer;
      color: var(--primary-dark);
    }
    .input-group {
      position: relative;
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

    /* Modal Styling */
    .modal {
      position: fixed;
      display: none;
      top: 0; left: 0; width: 100%; height: 100%;
      background-color: var(--modal-bg);
      justify-content: center;
      align-items: center;
      z-index: 1000;
    }
    .modal-content {
      background: white;
      padding: 30px;
      border-radius: 10px;
      width: 100%;
      max-width: 400px;
      box-shadow: 0 0 20px rgba(0,0,0,0.2);
      text-align: center;
    }
    .modal-content h3 {
      margin-bottom: 15px;
    }
    .modal-buttons {
      display: flex;
      justify-content: center;
      gap: 20px;
      margin-top: 20px;
    }
    .modal-buttons button {
      padding: 10px 18px;
      border-radius: 6px;
      border: none;
      font-weight: bold;
      cursor: pointer;
    }
    .btn-confirm {
      background-color: var(--accent);
      color: white;
    }
    .btn-cancel {
      background-color: var(--gray);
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
    <a href="subjects.php" class="nav-item"><i class="fas fa-book"></i> Subjects</a>
    <a href="profile.php" class="nav-item active"><i class="fas fa-user"></i> Profile</a>
    <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </div>
</header>

<main style="padding: 20px; padding-bottom: 80px;">
  <h1><i class="fas fa-user"></i> My Profile</h1>
  <div class="profile-container">

    <!-- Student Info -->
    <div class="profile-section">
      <h2><i class="fas fa-id-card"></i> Student Overview</h2>
      <?php if ($success): ?><div class="success"><?= $success ?></div><?php endif; ?>
      <?php if ($error): ?><div class="error"><?= $error ?></div><?php endif; ?>
      <table class="info-table">
        <tr><th>Student ID</th><td><?= htmlspecialchars($info['Student_ID'] ?? '-') ?></td></tr>
        <tr><th>Name</th><td><?= htmlspecialchars($info['Name'] ?? '-') ?></td></tr>
        <tr><th>Year Level</th><td><?= htmlspecialchars($info['year_level'] ?? '-') ?></td></tr>
        <tr><th>Student Type</th><td><?= htmlspecialchars($info['student_type'] ?? '-') ?></td></tr>
        <tr><th>Course</th><td><?= htmlspecialchars($info['course'] ?? '-') ?></td></tr>
        <tr><th>Section</th><td><?= htmlspecialchars($info['section'] ?? '-') ?></td></tr>
        <tr><th>Status</th><td><?= htmlspecialchars($info['status'] ?? '-') ?></td></tr>
      </table>
    </div>

    <!-- Password Change -->
    <div class="profile-section">
      <h2><i class="fas fa-key"></i> Change Password</h2>
      <form method="POST" class="password-form" onsubmit="event.preventDefault(); showModal();">
        <input type="hidden" name="change_password" value="1" />

        <div class="input-group">
          <label for="old_password">Old Password</label>
          <input type="password" name="old_password" id="old_password" required>
          <span class="toggle-password" onclick="togglePassword('old_password', this)"><i class="fas fa-eye"></i></span>
        </div>

        <div class="input-group">
          <label for="new_password">New Password</label>
          <input type="password" name="new_password" id="new_password" minlength="3" required>
          <span class="toggle-password" onclick="togglePassword('new_password', this)"><i class="fas fa-eye"></i></span>
        </div>

        <div class="input-group">
          <label for="confirm_password">Confirm New Password</label>
          <input type="password" name="confirm_password" id="confirm_password" minlength="3" required>
          <span class="toggle-password" onclick="togglePassword('confirm_password', this)"><i class="fas fa-eye"></i></span>
        </div>

        <button type="submit">Update Password</button>
      </form>
    </div>
  </div>
</main>

<footer>
  <div>&copy; <?= date('Y') ?> Student Grading System. All rights reserved.</div>
</footer>

<!-- Modal -->
<div class="modal" id="confirmModal">
  <div class="modal-content">
    <h3>Confirm Password Change</h3>
    <p>Are you sure you want to update your password?</p>
    <div class="modal-buttons">
      <button class="btn-cancel" onclick="closeModal()">Cancel</button>
      <button class="btn-confirm" onclick="submitForm()">Confirm</button>
    </div>
  </div>
</div>

<script>
function togglePassword(id, iconSpan) {
  const input = document.getElementById(id);
  const icon = iconSpan.querySelector('i');
  if (input.type === 'password') {
    input.type = 'text';
    icon.classList.replace('fa-eye', 'fa-eye-slash');
  } else {
    input.type = 'password';
    icon.classList.replace('fa-eye-slash', 'fa-eye');
  }
}

function showModal() {
  document.getElementById('confirmModal').style.display = 'flex';
}
function closeModal() {
  document.getElementById('confirmModal').style.display = 'none';
}
function submitForm() {
  closeModal();
  document.querySelector('.password-form').submit();
}
</script>
</body>
</html>
