<?php
session_start();
if (isset($_SESSION['student_id'])) {
    header("Location: dashboard.php");
    exit();
}
require_once 'db.php';

$loginError      = '';
$registerSuccess = false;
$registerError   = '';
$activeTab       = 'login';
$regData         = ['student_id'=>'','name'=>''];

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action==='login') {
        $student_id = $_POST['student_id'];
        $password   = $_POST['password'];

        if (!preg_match('/^\d{4}-\d{2}$/',$student_id)) {
            $loginError = "Invalid Student ID format. Use 1234-56 format.";
        } else {
            $stmt = $conn->prepare("SELECT * FROM student WHERE Student_ID=?");
            $stmt->bind_param("s",$student_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result && $result->num_rows===1) {
                $user = $result->fetch_assoc();
                if ($user['status'] !== 'Active') {
                    $loginError = "Account is not available. Please contact admin.";
                } elseif ($password === $user['password']) {
                    $_SESSION['student_id'] = $user['Student_ID'];
                    $_SESSION['name']       = $user['Name'];
                    header("Location: dashboard.php");
                    exit;
                } else {
                    $loginError = "Incorrect password.";
                }
            } else {
                $loginError = "Student ID not found.";
            }
            $stmt->close();
        }
    }

    elseif ($action==='register') {
        $student_id = $_POST['reg_student_id'];
        $name       = $_POST['reg_name'];
        $password   = $_POST['reg_password'];
        $agree      = $_POST['agree'] ?? '';
        $regData    = ['student_id'=>$student_id,'name'=>$name];
        $errors     = [];

        if (!preg_match('/^\d{4}-\d{2}$/',$student_id)) {
            $errors[] = "Invalid Student ID format. Use 1234-56 format.";
        }
        if (!$agree) {
            $errors[] = "You must agree to the Terms & Conditions.";
        }
        if (!ctype_digit($password)) {
            $errors[] = "Password must contain numbers only.";
        } elseif (strlen($password) < 3) {
            $errors[] = "Password must be at least 3 digits.";
        }
        if (strlen(trim($name)) < 3) {
            $errors[] = "Name must be at least 3 characters.";
        }

        if (empty($errors)) {
            $check = $conn->prepare("SELECT 1 FROM student WHERE Student_ID=?");
            $check->bind_param("s",$student_id);
            $check->execute();
            $res = $check->get_result();
            if ($res->num_rows) {
                $errors[] = "Student ID is already registered.";
            } else {
                $insert = $conn->prepare("INSERT INTO student (Student_ID, Name, password, status) VALUES (?, ?, ?, 'Not Available')");
                $insert->bind_param("sss",$student_id,$name,$password);
                if ($insert->execute()) {
                    $registerSuccess = true;
                    $activeTab       = 'register';
                    $regData         = ['student_id'=>'','name'=>''];
                } else {
                    $errors[] = "Registration failed. Try again.";
                }
                $insert->close();
            }
            $check->close();
        }

        if ($errors) {
            $registerError = implode("<br>",$errors);
            $activeTab     = 'register';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Student Grading System | Auth</title>
  <link rel="stylesheet" href="auth.css"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
  <style>
    .input-group {
      position: relative;
    }
    .toggle-password {
      position: absolute;
      right: 15px;
      top: 50%;
      transform: translateY(-50%);
      cursor: pointer;
      color: #888;
    }
  </style>
</head>
<body>

<div class="container">
  <div class="header">
    <h1>Student Grading Portal</h1>
    <p>Access your grades and information</p>
  </div>

  <div class="content">
    <div class="form-container">
      <div class="tabs">
        <div class="tab <?= $activeTab==='login'?'active':''?>" data-tab="login">Login</div>
        <div class="tab <?= $activeTab==='register'?'active':''?>" data-tab="register">Register</div>
      </div>

      <!-- LOGIN -->
      <div class="form <?= $activeTab==='login'?'active':''?>" id="login-form">
        <h2>Student Login</h2>
        <?php if($loginError):?>
        <div class="message error"><i class="fas fa-exclamation-circle"></i><div><?= $loginError ?></div></div>
        <?php endif;?>
        <form method="post" id="login-form-element">
          <input type="hidden" name="action" value="login"/>
          <div class="input-group">
            <i class="fas fa-user input-icon"></i>
            <input type="text" name="student_id" placeholder="1234-56" pattern="\d{4}-\d{2}" required/>
          </div>
          <div class="input-group">
            <i class="fas fa-lock input-icon"></i>
            <input type="password" name="password" id="login-password" placeholder="Password" required/>
            <span class="toggle-password" onclick="togglePassword('login-password', this)"><i class="fas fa-eye"></i></span>
          </div>
          <button type="submit" class="btn">Login</button>
        </form>
      </div>

      <!-- REGISTER -->
      <div class="form <?= $activeTab==='register'?'active':''?>" id="register-form">
        <h2>Student Registration</h2>
        <?php if($registerSuccess):?>
        <div class="message success"><i class="fas fa-check-circle"></i><div><strong>Registration successful!</strong><br/>Wait for the approval to login.</div></div>
        <?php elseif($registerError):?>
        <div class="message error"><i class="fas fa-exclamation-circle"></i><div><?= $registerError ?></div></div>
        <?php endif;?>
        <form method="post" id="register-form-element">
          <input type="hidden" name="action" value="register"/>
          <div class="input-group">
            <i class="fas fa-id-card input-icon"></i>
            <input type="text" name="reg_student_id" placeholder="1234-56" pattern="\d{4}-\d{2}" value="<?=htmlspecialchars($regData['student_id'])?>" required/>
          </div>
          <div class="input-group">
            <i class="fas fa-user input-icon"></i>
            <input type="text" name="reg_name" placeholder="Full Name" pattern=".{3,}" title="Name must be at least 3 characters" value="<?= htmlspecialchars($regData['name']) ?>" required />
          </div>
          <div class="input-group">
            <i class="fas fa-lock input-icon"></i>
            <input type="password" name="reg_password" id="reg_password" placeholder="Password (min. 3 chars)" minlength="3" required />
            <span class="toggle-password" onclick="togglePassword('reg_password', this)"><i class="fas fa-eye"></i></span>
          </div>
          <label class="checkbox">
            <input type="checkbox" name="agree" id="privacy-checkbox"/>
            I agree to the <a href="#" onclick="showModal('termsModal',event)">Terms &amp; Conditions</a>.
          </label>
          <button type="button" class="btn" onclick="confirmRegister()">Create Account</button>
        </form>
      </div>
    </div>

    <div class="illustration">
      <img src="images/grades.png" alt="Student Grading System"/>
      <h3>Student Grading System</h3>
      <p>Login to access your grades</p>
      <p>New students can register to create an account.</p>
    </div>
  </div>
</div>

<!-- CONFIRM REGISTRATION MODAL -->
<div class="modal" id="confirmModal">
  <div class="modal-content">
    <h3>Confirm Registration</h3>
    <p>Do you want to create an account?</p>
    <div class="modal-buttons">
      <button class="btn btn-secondary"
              onclick="closeModal('confirmModal')">Cancel</button>
      <button class="btn" onclick="submitRegistration()">Confirm</button>
    </div>
  </div>
</div>

<!-- TERMS & CONDITIONS MODAL -->
<div class="modal" id="termsModal">
  <div class="modal-content large-modal">
    <h3>Terms and Conditions</h3>
    <p>Welcome to the Student Grading System, operated by Lyceum of Alabang. By registering for an account, you confirm that you have read, understood, and agree to be bound by these Terms and Conditions. Please read them carefully before proceeding.</p>
    <ol>
      <li><strong>Acceptance of Terms</strong><br/>
        By creating an account on the Student Grading System, you agree to comply with these Terms and Conditions and our Privacy Policy. If you do not agree to these terms, please do not register or use our services.</li>
      <li><strong>Eligibility</strong><br/>
        Registration is open only to individuals who are at least 19 years old. By registering, you warrant that you meet this minimum age requirement.</li>
      <li><strong>Account Registration</strong><br/>
        When registering, you must provide accurate, current, and complete information as prompted by the registration form, including your full name and a valid email address. You are responsible for safeguarding your login credentials and for all activities that occur under your account. Immediately notify us of any unauthorized use of your account.</li>
      <li><strong>User Responsibilities</strong><br/>
        You agree to use the Student Grading System responsibly and lawfully. You shall not:
        <ul>
          <li>Use your account for any illegal activities or to transmit harmful content.</li>
          <li>Share your account credentials with others or attempt unauthorized access.</li>
          <li>Interfere with the operation or security of the system.</li>
        </ul>
      </li>
      <li><strong>Termination</strong><br/>
        We reserve the right, at our sole discretion, to suspend or terminate your account for violations of these Terms, misconduct, or when required by law. Termination may be immediate and without prior notice.</li>
      <li><strong>Intellectual Property</strong><br/>
        All content, design, software, and materials provided by the Student Grading System are the intellectual property of Lyceum of Alabang or its licensors. No content may be copied, redistributed, or used without express written permission.</li>
      <li><strong>Limitation of Liability</strong><br/>
        To the maximum extent permitted by law, Lyceum of Alabang shall not be liable for any direct, indirect, incidental, consequential, or punitive damages arising from your use or inability to use the system.</li>
      <li><strong>Changes to Terms</strong><br/>
        We may revise these Terms and Conditions periodically. Updated versions will be posted on this page with the "Last Updated" date. Your continued use after changes become effective signifies your acceptance.</li>
      <li><strong>Governing Law</strong><br/>
        These Terms are governed by and construed in accordance with the laws of the Republic of the Philippines. Any disputes will be subject to the exclusive jurisdiction of the courts located in Muntinlupa City.</li>
      <li><strong>Contact Information</strong><br/>
        If you have any questions or concerns regarding these Terms, please contact our support team at support@lyceum-alabang.edu.ph or call +63 2 8873 4567.</li>
    </ol>
    <button class="btn" onclick="closeModal('termsModal')">I Understand</button>
  </div>
</div>

<div class="modal" id="privacyAlertModal">
  <div class="modal-content">
    <h3>Notice</h3>
    <p>Please agree to the Terms & Conditions before registering.</p>
    <div class="modal-buttons">
      <button class="btn" onclick="closeModal('privacyAlertModal')">Okay</button>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', ()=>{
  document.querySelectorAll('.tab').forEach(tab=>{
    tab.addEventListener('click', ()=>{
      document.querySelectorAll('.tab, .form').forEach(el=>el.classList.remove('active'));
      tab.classList.add('active');
      document.getElementById(tab.dataset.tab+'-form').classList.add('active');
      document.querySelectorAll('.message').forEach(m=>m.remove());
    });
  });
});

function confirmRegister() {
  const checkbox = document.getElementById('privacy-checkbox');
  if (!checkbox.checked) {
    showModal('privacyAlertModal');
    return;
  }
  showModal('confirmModal');
}

function submitRegistration() {
  document.getElementById('register-form-element').submit();
}

function showModal(id, e) {
  if (e) e.preventDefault();
  document.body.style.overflow = 'hidden';
  document.getElementById(id).style.display = 'flex';
}

function closeModal(id) {
  document.body.style.overflow = '';
  document.getElementById(id).style.display = 'none';
}

function togglePassword(id, iconSpan) {
  const input = document.getElementById(id);
  const icon = iconSpan.querySelector('i');
  input.type = input.type === 'password' ? 'text' : 'password';
  icon.classList.toggle('fa-eye');
  icon.classList.toggle('fa-eye-slash');
}
</script>
</body>
</html>
