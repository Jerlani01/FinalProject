<?php
include "auth_check.php";
include("connect.php");

$user_id = $_SESSION["user_id"];

// Fetch the user's name and email to display in the profile header
$stmt = $conn->prepare("SELECT firstName, lastName, email FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$userResult = $stmt->get_result();

if ($userResult->num_rows > 0) {
    $userRow = $userResult->fetch_assoc();
    $display_name  = $userRow['firstName'] . ' ' . $userRow['lastName'];
    $display_email = $userRow['email'];
} else {
    $display_name  = 'Student User';
    $display_email = '';
}
$stmt->close();

// Load the user's stats — score, lessons completed, and streak
$stmt = $conn->prepare("SELECT total_points, lessons_done, daily_streak FROM user_progress WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $total_score = (int)$row['total_points'];
    $lessons_done = (int)$row['lessons_done'];
    $current_streak = (int)$row['daily_streak'];
} else {
    // No record yet means this user hasn't played or studied anything
    $total_score = 0;
    $lessons_done = 0;
    $current_streak = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>XUEN – Profile</title>
  
  <style>
    :root {
      --bg: #1a1a1a;
      --card: #222226;
      --card-hover: #2a2a2f;
      --accent: #00d4ff;
      --text: #e0e0e0;
      --gray: #888;
      --border: #333;
      --danger: #ff4d4d;
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: system-ui, -apple-system, sans-serif;
      background: var(--bg);
      color: var(--text);
      min-height: 100vh;
    }

    .app {
      display: flex;
      min-height: 100vh;
    }

    .sidebar {
      width: 240px;
      background: #111;
      padding: 24px 16px;
      border-right: 1px solid var(--border);
      flex-shrink: 0;
      display: flex;
      flex-direction: column;
    }

    .logo {
      font-size: 28px;
      font-weight: bold;
      color: var(--accent);
      margin-bottom: 48px;
      text-align: center;
      letter-spacing: 2px;
    }

    .nav {
      display: flex;
      flex-direction: column;
      gap: 12px;
      flex: 1;
    }

    .nav-item {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 12px 16px;
      color: var(--gray);
      text-decoration: none;
      border-radius: 10px;
      transition: all 0.2s;
    }

    .nav-item:hover,
    .nav-item.active {
      background: #2a2a2a;
      color: white;
    }

    .nav-item i {
      width: 24px;
      text-align: center;
    }

    .sidebar-bottom {
      margin-top: auto;
      padding-top: 32px;
    }

    /* Main content */
    .main {
      flex: 1;
      padding: 40px 32px;
      max-width: 1000px;
      margin: 0 auto;
      width: 100%;
    }

    .profile-header {
      display: flex;
      align-items: center;
      gap: 24px;
      margin-bottom: 48px;
      flex-wrap: wrap;
    }

    .avatar {
      width: 120px;
      height: 120px;
      background: #333;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 48px;
      color: var(--accent);
      border: 3px solid var(--accent);
      flex-shrink: 0;
    }

    .user-info h1 {
      font-size: 28px;
      margin-bottom: 6px;
    }

    .user-info p {
      color: var(--gray);
      font-size: 16px;
    }

    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 20px;
      margin-bottom: 48px;
    }

    .stat-card {
      background: var(--card);
      border-radius: 16px;
      padding: 28px 24px;
      text-align: center;
      border: 1px solid var(--border);
    }

    .stat-value {
      font-size: 36px;
      font-weight: bold;
      color: var(--accent);
      margin: 8px 0;
    }

    .stat-label {
      color: var(--gray);
      font-size: 15px;
    }

    .settings-card {
      background: var(--card);
      border-radius: 16px;
      padding: 32px;
      border: 1px solid var(--border);
    }

    .settings-card h2 {
      font-size: 22px;
      color: white;
      margin-bottom: 24px;
    }

    .setting-item {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 16px 0;
      border-bottom: 1px solid var(--border);
    }

    .setting-item:last-child {
      border-bottom: none;
    }

    .setting-info h3 {
      font-size: 17px;
      margin-bottom: 4px;
    }

    .setting-info p {
      color: var(--gray);
      font-size: 14px;
    }

    .toggle-switch {
      position: relative;
      width: 54px;
      height: 28px;
    }

    .toggle-switch input {
      opacity: 0;
      width: 0;
      height: 0;
    }

    .slider {
      position: absolute;
      cursor: pointer;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background-color: #444;
      transition: .4s;
      border-radius: 28px;
    }

    .slider:before {
      position: absolute;
      content: "";
      height: 24px;
      width: 24px;
      left: 2px;
      bottom: 2px;
      background-color: white;
      transition: .4s;
      border-radius: 50%;
    }

    input:checked + .slider {
      background-color: var(--accent);
    }

    input:checked + .slider:before {
      transform: translateX(26px);
    }

    .reset-section {
      margin-top: 40px;
      padding-top: 32px;
      border-top: 1px solid var(--border);
    }

    .reset-section h3 {
      color: var(--danger);
      margin-bottom: 12px;
    }

    .reset-btn {
      background: var(--danger);
      color: white;
      border: none;
      padding: 14px 28px;
      border-radius: 10px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.2s;
    }

    .reset-btn:hover {
      background: #ff3333;
    }

    @media (max-width: 768px) {
      .main {
        padding: 32px 20px;
      }
      .profile-header {
        flex-direction: column;
        text-align: center;
      }
    }
  </style>
</head>
<body>

<div class="app">

  <aside class="sidebar">
    <div class="logo">XUEN</div>

    <nav class="nav">
      <a href="Dashboard2.php" class="nav-item"><i class="fas fa-th-large"></i> Dashboard</a>
      <a href="Curriculum.php" class="nav-item"><i class="fas fa-book"></i> Curriculum</a>
      <a href="Flashcards.php" class="nav-item"><i class="fas fa-clone"></i> Flashcards</a>
      <a href="Math_Defense.php" class="nav-item"><i class="fas fa-shield-alt"></i> Math Defense</a>
      <a href="Workspace.php" class="nav-item"><i class="fas fa-tasks"></i> Workspace</a>
      <a href="Profile.php" class="nav-item active"><i class="fas fa-user"></i> Profile</a>
    </nav>

    <div class="sidebar-bottom">
      <a href="Support.php" class="nav-item"><i class="fas fa-question-circle"></i> Support</a>
      <a href="Index.php" class="nav-item"><i class="fas fa-sign-out-alt"></i> Log out</a>
    </div>
  </aside>

  <!-- Main content -->
  <main class="main">

    <div class="profile-header">
      <div class="avatar">
        <i class="fas fa-user"></i>
      </div>
      <div class="user-info">
        <h1><?= htmlspecialchars($display_name) ?></h1>
        <p><?= htmlspecialchars($display_email) ?></p>
      </div>
    </div>

    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-label">Total Score</div>
        <div class="stat-value"><?= $total_score ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Lessons Done</div>
        <div class="stat-value"><?= $lessons_done ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Current Streak</div>
        <div class="stat-value"><?= $current_streak ?></div>
      </div>
    </div>

    <div class="settings-card">
      <h2>Account Settings</h2>

      <div class="setting-item">
        <div class="setting-info">
          <h3>Email Notifications</h3>
          <p>Receive weekly progress reports</p>
        </div>
        <label class="toggle-switch">
          <input type="checkbox" checked>
          <span class="slider"></span>
        </label>
      </div>

      <div class="setting-item">
        <div class="setting-info">
          <h3>Dark Mode</h3>
          <p>Switch between light and dark themes</p>
        </div>
        <label class="toggle-switch">
          <input type="checkbox" checked>
          <span class="slider"></span>
        </label>
      </div>

      <div class="reset-section">
        <h3>Reset</h3>
        <p style="color: var(--gray); margin-bottom: 16px;">
          Delete all progress and data
        </p>
        <button class="reset-btn">Reset Data</button>
      </div>
    </div>

  </main>

</div>

</body>
</html>