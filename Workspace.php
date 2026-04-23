<?php
include 'auth_check.php';
include 'connect.php';

$user_id = $_SESSION['user_id'];

// All POST actions are handled here at the top before any HTML is output
// After each action we redirect back to this page so refreshing doesn't resubmit the form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Trim whitespace so blank entries don't get saved
    if (isset($_POST['add_todo'])) {
        $text = trim($_POST['todo_text'] ?? '');
        if ($text !== '') {
            $stmt = $conn->prepare("INSERT INTO workspace_todos (user_id, text) VALUES (?, ?)");
            $stmt->bind_param("is", $user_id, $text);
            $stmt->execute();
        }
        header("Location: Workspace.php");
        exit;
    }

    // Flip the done/not-done status without needing to read the current value first
    if (isset($_POST['toggle_todo'])) {
        $id = (int)$_POST['todo_id'];
        // AND user_id makes sure users can only toggle their own items
        $stmt = $conn->prepare("UPDATE workspace_todos SET done = NOT done WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $id, $user_id);
        $stmt->execute();
        header("Location: Workspace.php");
        exit;
    }

    // Cast to int so there's no risk of a non-numeric value getting into the query
    if (isset($_POST['delete_todo'])) {
        $id = (int)$_POST['todo_id'];
        $stmt = $conn->prepare("DELETE FROM workspace_todos WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $id, $user_id);
        $stmt->execute();
        header("Location: Workspace.php");
        exit;
    }

    // Both fields are required — don't save if either is empty
    if (isset($_POST['add_assignment'])) {
        $name = trim($_POST['assignment_name'] ?? '');
        $due  = trim($_POST['due_date'] ?? '');
        if ($name !== '' && $due !== '') {
            $stmt = $conn->prepare("INSERT INTO workspace_assignments (user_id, name, due_date) VALUES (?, ?, ?)");
            $stmt->bind_param("iss", $user_id, $name, $due);
            $stmt->execute();
        }
        header("Location: Workspace.php");
        exit;
    }

    // Completing an assignment just deletes it — no separate completed state needed
    if (isset($_POST['complete_assignment'])) {
        $id = (int)$_POST['assignment_id'];
        $stmt = $conn->prepare("DELETE FROM workspace_assignments WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $id, $user_id);
        $stmt->execute();
        header("Location: Workspace.php");
        exit;
    }

    if (isset($_POST['add_reminder'])) {
        $text = trim($_POST['reminder_text'] ?? '');
        if ($text !== '') {
            $stmt = $conn->prepare("INSERT INTO workspace_reminders (user_id, text) VALUES (?, ?)");
            $stmt->bind_param("is", $user_id, $text);
            $stmt->execute();
        }
        header("Location: Workspace.php");
        exit;
    }

    if (isset($_POST['delete_reminder'])) {
        $id = (int)$_POST['reminder_id'];
        // AND user_id = ? on every delete prevents one user removing another user's data
        $stmt = $conn->prepare("DELETE FROM workspace_reminders WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $id, $user_id);
        $stmt->execute();
        header("Location: Workspace.php");
        exit;
    }

    // Insert or update notes — user_id is the primary key so only one note record per user
    if (isset($_POST['save_notes'])) {
        $content = $_POST['notes_content'] ?? '';
        $stmt = $conn->prepare("INSERT INTO workspace_notes (user_id, content) VALUES (?, ?)
                                ON DUPLICATE KEY UPDATE content = ?, updated_at = NOW()");
        $stmt->bind_param("iss", $user_id, $content, $content);
        $stmt->execute();
        header("Location: Workspace.php");
        exit;
    }

    if (isset($_POST['add_habit'])) {
        $name = trim($_POST['habit_name'] ?? '');
        if ($name !== '') {
            $stmt = $conn->prepare("INSERT INTO workspace_habits (user_id, habit_name) VALUES (?, ?)");
            $stmt->bind_param("is", $user_id, $name);
            $stmt->execute();
        }
        header("Location: Workspace.php");
        exit;
    }

    if (isset($_POST['delete_habit'])) {
        $id = (int)$_POST['habit_id'];
        $stmt = $conn->prepare("DELETE FROM workspace_habits WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $id, $user_id);
        $stmt->execute();
        header("Location: Workspace.php");
        exit;
    }
}

// Pull all the user's data from the DB so it's ready when the page renders
// Newest items first for todos, reminders and habits — soonest due first for assignments
$todos = [];
$stmt = $conn->prepare("SELECT id, text, done FROM workspace_todos WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $todos[] = $row;
}

// Ordered by due_date ASC so the most urgent assignment is always at the top
$assignments = [];
$stmt = $conn->prepare("SELECT id, name, due_date FROM workspace_assignments WHERE user_id = ? ORDER BY due_date ASC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $assignments[] = $row;
}

$reminders = [];
$stmt = $conn->prepare("SELECT id, text FROM workspace_reminders WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $reminders[] = $row;
}

// Notes uses a single record per user rather than a list
$notes_content = '';
$stmt = $conn->prepare("SELECT content FROM workspace_notes WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $notes_content = $result->fetch_assoc()['content'];
}

$habits = [];
$stmt = $conn->prepare("SELECT id, habit_name FROM workspace_habits WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $habits[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>XUEN – Workspace</title>

  <style>
    :root {
      --bg: #1a1a1a;
      --card: #222226;
      --accent: #00d4ff;
      --text: #e0e0e0;
      --gray: #888;
      --border: #333;
      --green: #22c55e;
    }

    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
      font-family: system-ui, -apple-system, sans-serif;
      background: var(--bg);
      color: var(--text);
      min-height: 100vh;
    }

    .app { display: flex; min-height: 100vh; }

    .sidebar {
      width: 240px;
      background: #111;
      padding: 24px 16px;
      border-right: 1px solid var(--border);
      flex-shrink: 0;
      display: flex;
      flex-direction: column;
    }

    .logo { font-size: 28px; font-weight: bold; color: var(--accent); margin-bottom: 48px; text-align: center; }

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

    .nav-item i { width: 24px; text-align: center; }

    .sidebar-bottom { margin-top: auto; padding-top: 32px; }

    .main {
      flex: 1;
      padding: 32px;
      display: grid;
      grid-template-columns: 2fr 1fr;
      gap: 28px;
    }

    .card {
      background: var(--card);
      border-radius: 16px;
      padding: 24px;
      border: 1px solid var(--border);
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
      margin-bottom: 24px;
    }

    h1 { font-size: 32px; margin-bottom: 6px; }
    .subtitle { color: var(--gray); margin-bottom: 32px; font-size: 15px; }

    .input-group {
      display: flex;
      gap: 12px;
      margin-bottom: 20px;
    }
    .input-group input, .input-group input[type="date"] {
      flex: 1;
      background: #1a1a1a;
      border: 1px solid var(--border);
      padding: 14px 16px;
      border-radius: 10px;
      color: white;
      font-size: 15px;
    }
    .input-group button {
      background: var(--accent);
      color: black;
      border: none;
      padding: 0 28px;
      border-radius: 10px;
      cursor: pointer;
      font-weight: 600;
      transition: background 0.2s;
    }
    .input-group button:hover { background: #00b3d9; }

    .list-item {
      display: flex;
      align-items: center;
      padding: 14px 16px;
      background: #1e1e24;
      border-radius: 10px;
      margin-bottom: 8px;
    }
    .list-item input[type="checkbox"] {
      margin-right: 14px;
      accent-color: var(--accent);
      transform: scale(1.1);
    }
    .list-item.completed { opacity: 0.6; text-decoration: line-through; }
    .delete-btn {
      margin-left: auto;
      color: #ef4444;
      cursor: pointer;
      font-size: 20px;
      font-weight: bold;
      background: none;
      border: none;
      padding: 0 8px;
    }

    .pomodoro { text-align: center; }
    .timer {
      font-size: 68px;
      font-weight: bold;
      color: var(--accent);
      margin: 20px 0;
      letter-spacing: 2px;
    }
    .pomodoro-buttons {
      display: flex;
      justify-content: center;
      gap: 12px;
      margin-bottom: 16px;
    }
    .pomodoro-buttons button {
      padding: 12px 28px;
      border: none;
      border-radius: 10px;
      cursor: pointer;
      font-weight: 600;
      transition: all 0.2s;
    }
    .start-btn { background: var(--green); color: black; }
    .pause-btn { background: #f59e0b; color: black; }
    .reset-btn { background: #4b5563; color: white; }
    .mode-btn {
      background: var(--accent);
      color: black;
      padding: 10px 20px;
      border-radius: 10px;
      font-weight: 600;
      margin-bottom: 12px;
      border: none;
      cursor: pointer;
    }

    .calendar-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 18px;
    }
    .calendar-grid {
      display: grid;
      grid-template-columns: repeat(7, 1fr);
      gap: 6px;
      text-align: center;
    }
    .calendar-day-header {
      font-weight: bold;
      color: var(--gray);
      padding: 8px 0;
    }
    .calendar-day {
      padding: 12px 6px;
      border-radius: 8px;
      cursor: pointer;
      font-size: 14px;
    }
    .calendar-day:hover { background: #2a2a2f; }
    .calendar-day.today { background: var(--accent); color: black; font-weight: bold; }

    .assignment-item {
      display: flex;
      align-items: center;
      padding: 14px 16px;
      background: #1e1e24;
      border-radius: 10px;
      margin-bottom: 8px;
    }
    .assignment-item.near-due { border-left: 4px solid var(--accent); }

    textarea {
      width: 100%;
      height: 180px;
      background: #1a1a1a;
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 16px;
      color: white;
      font-size: 15px;
    }

    .habit-grid {
      display: grid;
      grid-template-columns: repeat(7, 1fr);
      gap: 8px;
      margin-top: 12px;
    }
    .habit-day {
      text-align: center;
      padding: 10px 4px;
      border-radius: 8px;
      background: #1e1e24;
      font-size: 13px;
    }
    .habit-day.completed { background: var(--green); color: black; }

    .habit-item {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 8px 12px;
      background: #1e1e24;
      border-radius: 8px;
      margin-bottom: 8px;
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
      <a href="Workspace.php" class="nav-item active"><i class="fas fa-tasks"></i> Workspace</a>
      <a href="Profile.php" class="nav-item"><i class="fas fa-user"></i> Profile</a>
    </nav>

    <div class="sidebar-bottom">
      <a href="Support.php" class="nav-item"><i class="fas fa-question-circle"></i> Support</a>
      <a href="Index.php" class="nav-item"><i class="fas fa-sign-out-alt"></i> Log out</a>
    </div>
  </aside>

  <main class="main">

    <!-- Left Column -->
    <div>
      <h1>Workspace</h1>
      <p class="subtitle">Organize your study session</p>

      <!-- To-Do List -->
      <div class="card">
        <h2 style="margin-bottom:20px;"><i class="fas fa-list-check"></i> To-Do List</h2>
        <form method="post" class="input-group">
          <input type="text" name="todo_text" placeholder="Add a new task..." required>
          <button type="submit" name="add_todo">Add</button>
        </form>
        <div>
          <?php if (empty($todos)): ?>
            <p style="color:var(--gray); text-align:center; padding:20px;">No tasks yet...</p>
          <?php else: ?>
            <?php foreach ($todos as $todo): ?>
              <div class="list-item <?= $todo['done'] ? 'completed' : '' ?>">
                <form method="post" style="display:contents;">
                  <input type="hidden" name="todo_id" value="<?= $todo['id'] ?>">
                  <input type="checkbox" <?= $todo['done'] ? 'checked' : '' ?> onchange="this.form.submit()">
                  <input type="hidden" name="toggle_todo" value="1">
                </form>
                <?php /* htmlspecialchars stops someone injecting HTML through their todo text */ ?>
                <span><?= htmlspecialchars($todo['text']) ?></span>
                <form method="post" style="display:contents;">
                  <input type="hidden" name="todo_id" value="<?= $todo['id'] ?>">
                  <button type="submit" name="delete_todo" class="delete-btn">×</button>
                </form>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <!-- Assignments -->
      <div class="card">
        <h2 style="margin-bottom:20px;"><i class="fas fa-calendar-check"></i> Assignments</h2>
        <form method="post" class="input-group">
          <input type="text" name="assignment_name" placeholder="Assignment name..." required>
          <input type="date" name="due_date" required>
          <button type="submit" name="add_assignment">Add</button>
        </form>
        <div>
          <?php if (empty($assignments)): ?>
            <p style="color:var(--gray); text-align:center; padding:20px;">No assignments...</p>
          <?php else: ?>
            <?php
            $today = new DateTime();
            foreach ($assignments as $assignment):
              $due = new DateTime($assignment['due_date']);
              $diff = $today->diff($due)->days;
              // Highlight in cyan if the due date is within the next 7 days
              $nearDue = $diff <= 7 && $due >= $today;
            ?>
              <div class="assignment-item <?= $nearDue ? 'near-due' : '' ?>">
                <form method="post" style="display:contents;">
                  <input type="hidden" name="assignment_id" value="<?= $assignment['id'] ?>">
                  <input type="checkbox" onchange="this.form.submit()" style="margin-right:12px;">
                  <input type="hidden" name="complete_assignment" value="1">
                </form>
                <span><?= htmlspecialchars($assignment['name']) ?></span>
                <span style="margin-left:auto; color:<?= $nearDue ? 'var(--accent)' : 'var(--gray)' ?>;">
                  <?= $assignment['due_date'] ?>
                </span>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <!-- Notes -->
      <div class="card">
        <h2 style="margin-bottom:20px;"><i class="fas fa-sticky-note"></i> Quick Notes</h2>
        <form method="post">
          <textarea name="notes_content" placeholder="Jot down ideas, formulas, reminders..."><?= htmlspecialchars($notes_content) ?></textarea>
          <button type="submit" name="save_notes" style="margin-top:12px; width:100%; padding:12px; background:var(--accent); color:black; border:none; border-radius:10px; font-weight:600; cursor:pointer;">Save Notes</button>
        </form>
      </div>
    </div>

    <!-- Right Column -->
    <div>
      <!-- Pomodoro Timer -->
      <div class="card pomodoro">
        <h2 style="margin-bottom:16px;"><i class="fas fa-clock"></i> Pomodoro Timer</h2>
        <button class="mode-btn" id="modeBtn" onclick="toggleMode()">Work Mode (25 min)</button>
        <div class="timer" id="timer">25:00</div>
        <div class="pomodoro-buttons">
          <button class="start-btn" onclick="startPomodoro()">Start</button>
          <button class="pause-btn" onclick="pausePomodoro()">Pause</button>
          <button class="reset-btn" onclick="resetPomodoro()">Reset</button>
        </div>
        <p style="margin-top:12px; color:var(--gray);">Sessions completed: <span id="sessionCount">0</span></p>
      </div>

      <!-- Habit Tracker -->
      <div class="card">
        <h2 style="margin-bottom:16px;"><i class="fas fa-chart-line"></i> Habit Tracker</h2>
        <form method="post" class="input-group">
          <input type="text" name="habit_name" placeholder="New habit (e.g. Review Algebra)" required>
          <button type="submit" name="add_habit">Add</button>
        </form>
        <div>
          <?php if (empty($habits)): ?>
            <p style="color:var(--gray); text-align:center; padding:20px;">No habits tracked...</p>
          <?php else: ?>
            <?php foreach ($habits as $habit): ?>
              <div class="habit-item">
                <span><?= htmlspecialchars($habit['habit_name']) ?></span>
                <form method="post" style="display:contents;">
                  <input type="hidden" name="habit_id" value="<?= $habit['id'] ?>">
                  <button type="submit" name="delete_habit" class="delete-btn">×</button>
                </form>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <!-- Reminders -->
      <div class="card">
        <h2 style="margin-bottom:20px;"><i class="fas fa-bell"></i> Reminders</h2>
        <form method="post" class="input-group">
          <input type="text" name="reminder_text" placeholder="New reminder..." required>
          <button type="submit" name="add_reminder">Add</button>
        </form>
        <div>
          <?php if (empty($reminders)): ?>
            <p style="color:var(--gray); text-align:center; padding:10px;">No reminders...</p>
          <?php else: ?>
            <?php foreach ($reminders as $reminder): ?>
              <div class="list-item">
                <?= htmlspecialchars($reminder['text']) ?>
                <form method="post" style="display:contents;">
                  <input type="hidden" name="reminder_id" value="<?= $reminder['id'] ?>">
                  <button type="submit" name="delete_reminder" class="delete-btn">×</button>
                </form>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <!-- Calendar -->
      <div class="card">
        <div class="calendar-header">
          <button onclick="prevMonth()" style="background:none;border:none;color:var(--accent);font-size:20px;cursor:pointer;">←</button>
          <h3 id="monthYear" style="color:var(--accent);"></h3>
          <button onclick="nextMonth()" style="background:none;border:none;color:var(--accent);font-size:20px;cursor:pointer;">→</button>
        </div>
        <div class="calendar-grid" id="calendarGrid"></div>
      </div>

    </div>

  </main>
</div>

<script>
// Pomodoro timer — all client-side, intentionally doesn't save to the DB
// The timer resets when you leave the page anyway so there's nothing worth persisting
let timeLeft = 25 * 60; // seconds
let isRunning = false;
let timerInterval = null;
let isWorkMode = true;
let sessions = 0;

function updateTimerDisplay() {
  const min = Math.floor(timeLeft / 60);
  const sec = timeLeft % 60;
  document.getElementById('timer').textContent = `${min}:${sec < 10 ? '0' : ''}${sec}`;
}

// Switch between the 25-minute work block and the 5-minute break
function toggleMode() {
  isWorkMode = !isWorkMode;
  timeLeft = isWorkMode ? 25 * 60 : 5 * 60;
  document.getElementById('modeBtn').textContent = isWorkMode ? "Work Mode (25 min)" : "Break Mode (5 min)";
  updateTimerDisplay();
}

// Guard against clicking Start twice and running two intervals at once
function startPomodoro() {
  if (isRunning) return;
  isRunning = true;
  timerInterval = setInterval(() => {
    timeLeft--;
    updateTimerDisplay();
    if (timeLeft <= 0) {
      clearInterval(timerInterval);
      isRunning = false;
      sessions++;
      document.getElementById('sessionCount').textContent = sessions;
      alert(isWorkMode ? "Work session complete! Take a short break." : "Break time over. Back to studying!");
      toggleMode(); // automatically flip to the other mode when the timer runs out
    }
  }, 1000);
}

function pausePomodoro() {
  clearInterval(timerInterval);
  isRunning = false;
}

function resetPomodoro() {
  clearInterval(timerInterval);
  isRunning = false;
  timeLeft = isWorkMode ? 25 * 60 : 5 * 60;
  updateTimerDisplay();
}

// Calendar is purely visual — just shows the current month and highlights today
// currentDate tracks which month is being displayed as the user navigates back and forward
let currentDate = new Date();
function renderCalendar() {
  const monthYear = document.getElementById('monthYear');
  const grid = document.getElementById('calendarGrid');
  monthYear.textContent = currentDate.toLocaleString('default', { month: 'long', year: 'numeric' });
  grid.innerHTML = ''; // clear before rebuilding

  // Day headers row
  const days = ['S','M','T','W','T','F','S'];
  days.forEach(d => {
    const header = document.createElement('div');
    header.className = 'calendar-day-header';
    header.textContent = d;
    grid.appendChild(header);
  });

  // Add empty cells before the first day so the grid starts on the right weekday
  const firstDay = new Date(currentDate.getFullYear(), currentDate.getMonth(), 1).getDay();
  const daysInMonth = new Date(currentDate.getFullYear(), currentDate.getMonth() + 1, 0).getDate();

  for (let i = 0; i < firstDay; i++) grid.appendChild(document.createElement('div'));

  for (let day = 1; day <= daysInMonth; day++) {
    const cell = document.createElement('div');
    cell.className = 'calendar-day';
    cell.textContent = day;
    // Highlight today's date
    if (day === new Date().getDate() &&
        currentDate.getMonth() === new Date().getMonth() &&
        currentDate.getFullYear() === new Date().getFullYear()) {
      cell.classList.add('today');
    }
    grid.appendChild(cell);
  }
}
function prevMonth() { currentDate.setMonth(currentDate.getMonth() - 1); renderCalendar(); }
function nextMonth() { currentDate.setMonth(currentDate.getMonth() + 1); renderCalendar(); }

// Kick everything off once the page is ready
window.onload = () => {
  renderCalendar();
  updateTimerDisplay();
};
</script>

</body>
</html>