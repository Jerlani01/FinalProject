<?php
include "auth_check.php";
include("connect.php");

$user_id = $_SESSION["user_id"];
// Load or create a progress record for this user

$stmt = $conn->prepare("SELECT * FROM user_progress WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // New user — insert a fresh progress row with placeholder weekly bar chart values
    // The placeholder numbers just make the chart look populated on first visit
    $stmt = $conn->prepare("INSERT INTO user_progress
        (user_id, daily_streak, total_points, lessons_done,
         weekly_mon, weekly_tue, weekly_wed, weekly_thu, weekly_fri, last_login_date)
        VALUES (?, 0, 0, 0, 65, 45, 15, 55, 80, CURDATE())");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $progress = [
        'daily_streak' => 0,
        'total_points' => 0,
        'lessons_done' => 0,
        'weekly' => [65, 45, 15, 55, 80],
        'last_login_date' => date('Y-m-d')
    ];
} else {
    // Pull the existing record and cast everything to int to avoid type issues in PHP
    $row = $result->fetch_assoc();
    $progress = [
        'daily_streak' => (int)$row['daily_streak'],
        'total_points' => (int)$row['total_points'],
        'lessons_done' => (int)$row['lessons_done'],
        'weekly' => [
            (int)$row['weekly_mon'],
            (int)$row['weekly_tue'],
            (int)$row['weekly_wed'],
            (int)$row['weekly_thu'],
            (int)$row['weekly_fri']
        ],
        'last_login_date' => $row['last_login_date'] ?? null
    ];
}
// Store in session so other pages can read it without another DB query
$_SESSION['user_progress'] = $progress;

$today = date('Y-m-d');

// Only increment the streak if this is the first visit today
// The session flag stops it firing again on page refresh
// Only count a login if the page loaded normally — not as a side effect of
// adding a goal, deleting something, or completing a quiz
$shouldUpdateStreak = !isset($_GET['add_goal']) &&
                      !isset($_POST['add_goal']) &&
                      !isset($_GET['delete_goal']) &&
                      !isset($_GET['toggle_bookmark']) &&
                      !isset($_GET['complete_lesson']) &&
                      empty($_SESSION['streak_updated_today']);

if ($shouldUpdateStreak && (!isset($progress['last_login_date']) || $progress['last_login_date'] !== $today)) {

    $new_streak = $progress['daily_streak'] + 1;

    $stmt = $conn->prepare("UPDATE user_progress
        SET daily_streak = ?,
            last_login_date = CURDATE()
        WHERE user_id = ?");
    $stmt->bind_param("ii", $new_streak, $user_id);
    $stmt->execute();

    $progress['daily_streak'] = $new_streak;
    $progress['last_login_date'] = $today;
    // Set a session flag so the streak doesn't increase again on refresh
    $_SESSION['user_progress'] = $progress;
    $_SESSION['streak_updated_today'] = true;
}

// Safety net — if the session flag is still set from yesterday, clear it
if (isset($_SESSION['streak_updated_today']) && date('Y-m-d') !== $today) {
    unset($_SESSION['streak_updated_today']);
}

// Load the user's study goals from the database
$stmt = $conn->prepare("SELECT id, goal_text FROM user_goals WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$goalsResult = $stmt->get_result();
$study_goals = [];
while ($row = $goalsResult->fetch_assoc()) {
    $study_goals[] = ['id' => $row['id'], 'text' => $row['goal_text']];
}

// Load bookmarked topics so the dashboard can highlight them
$stmt = $conn->prepare("SELECT topic FROM user_bookmarks WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$bookmarksResult = $stmt->get_result();
$bookmarked = [];
while ($row = $bookmarksResult->fetch_assoc()) {
    $bookmarked[] = $row['topic'];
}

// Called when a quiz redirects back with ?add_points=N
// LEAST(100, ...) stops the weekly bar going over 100%
if (isset($_GET['add_points']) && is_numeric($_GET['add_points'])) {
    $add = (int)$_GET['add_points'];
    $stmt = $conn->prepare("UPDATE user_progress
        SET total_points = total_points + ?,
            lessons_done = lessons_done + 1,
            daily_streak = daily_streak + 1,
            weekly_fri = LEAST(100, weekly_fri + 15),
            last_updated = NOW()
        WHERE user_id = ?");
    $stmt->bind_param("ii", $add, $user_id);
    $stmt->execute();
    header("Location: Dashboard2.php");
    exit;
}

// Add a new study goal — trim it so blank spaces don't pass the empty check
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_goal'])) {
    $new_goal = trim($_POST['new_goal'] ?? '');
    if ($new_goal !== '') {
        $stmt = $conn->prepare("INSERT INTO user_goals (user_id, goal_text) VALUES (?, ?)");
        $stmt->bind_param("is", $user_id, $new_goal);
        $stmt->execute();
    }
    header("Location: Dashboard2.php");
    exit;
}

// Delete a goal by ID — AND user_id = ? makes sure you can only delete your own
if (isset($_GET['delete_goal']) && is_numeric($_GET['delete_goal'])) {
    $goal_id = (int)$_GET['delete_goal'];
    $stmt = $conn->prepare("DELETE FROM user_goals WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $goal_id, $user_id);
    $stmt->execute();
    header("Location: Dashboard2.php");
    exit;
}

// Toggle bookmark — check if it already exists, then delete or insert accordingly
// INSERT IGNORE prevents a duplicate if the user somehow clicks twice before the page reloads
if (isset($_GET['toggle_bookmark'])) {
    $topic = trim($_GET['toggle_bookmark']);
    $stmt = $conn->prepare("SELECT id FROM user_bookmarks WHERE user_id = ? AND topic = ?");
    $stmt->bind_param("is", $user_id, $topic);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $stmt = $conn->prepare("DELETE FROM user_bookmarks WHERE user_id = ? AND topic = ?");
    } else {
        $stmt = $conn->prepare("INSERT IGNORE INTO user_bookmarks (user_id, topic) VALUES (?, ?)");
    }
    $stmt->bind_param("is", $user_id, $topic);
    $stmt->execute();
    header("Location: Dashboard2.php");
    exit;
}

// Finishing a quiz redirects here with ?complete_lesson=1 — award 25 points
if (isset($_GET['complete_lesson'])) {
    $stmt = $conn->prepare("UPDATE user_progress
        SET total_points = total_points + 25,
            lessons_done = lessons_done + 1,
            last_updated = NOW()
        WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    header("Location: Dashboard2.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>XUEN Dashboard</title>

  <style>

    :root {
      --bg: #1a1a1a;
      --card: #2a2a2a;
      --accent: #00d4ff;
      --text: #e0e0e0;
      --gray: #888;
      --gold: #facc15;
    }

    * { margin:0; padding:0; box-sizing:border-box; }

    body { font-family:system-ui,-apple-system,sans-serif; background:var(--bg); color:var(--text); min-height:100vh; }

    .app { display:flex; min-height:100vh; }

    .sidebar { width:240px; background:#111; padding:24px 16px; border-right:1px solid #333; flex-shrink:0; display:flex; flex-direction:column; }
    .logo { font-size:28px; font-weight:bold; color:var(--accent); margin-bottom:40px; text-align:center; }
    .nav { display:flex; flex-direction:column; gap:12px; flex:1; }
    .nav-item { display:flex; align-items:center; gap:12px; padding:12px 16px; color:var(--gray); text-decoration:none; border-radius:10px; transition:all 0.2s; }
    .nav-item:hover, .nav-item.active { background:#2a2a2a; color:white; }
    .nav-item i { width:24px; text-align:center; }
    .sidebar-bottom { margin-top:auto; padding-top:32px; }

    .main { flex:1; padding:32px; max-width:1400px; margin:0 auto; width:100%; }

    .analytics {
      background: var(--card);
      border-radius: 16px;
      padding: 24px;
      margin-bottom: 32px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.4);
    }

    .analytics h3 { color: var(--accent); margin-bottom: 20px; }

    .analytics-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
      gap: 20px;
    }

    .analytic-item {
      background: #333;
      border-radius: 12px;
      padding: 20px;
      text-align: center;
    }

    .analytic-value {
      font-size: 32px;
      font-weight: bold;
      color: var(--accent);
      margin-bottom: 6px;
    }

    .analytic-label {
      color: var(--gray);
      font-size: 14px;
    }

    .reminder-banner {
      background: #1f2a44;
      border: 2px solid var(--accent);
      border-radius: 16px;
      padding: 20px 24px;
      margin-bottom: 32px;
      display: none;
      align-items: center;
      justify-content: space-between;
      gap: 20px;
      box-shadow: 0 4px 20px rgba(0, 212, 255, 0.15);
    }

    .reminder-banner.show {
      display: flex;
    }

    .reminder-content {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .reminder-icon {
      font-size: 28px;
      color: var(--accent);
    }

    .reminder-text {
      font-size: 17px;
      color: white;
    }

    .reminder-text strong {
      color: var(--accent);
    }

    .reminder-action {
      background: var(--accent);
      color: black;
      border: none;
      padding: 12px 28px;
      border-radius: 12px;
      font-weight: bold;
      cursor: pointer;
      white-space: nowrap;
      transition: all 0.2s;
    }

    .reminder-action:hover {
      background: #00b3d9;
      transform: translateY(-2px);
    }

    .content-grid {
      display:grid;
      grid-template-columns:2fr 1fr;
      gap:24px;
      margin-bottom:40px;
    }
    @media (max-width:1024px) { .content-grid { grid-template-columns:1fr; } }

    .weekly, .up-next, .goals, .best-topics {
      background:var(--card);
      border-radius:16px;
      padding:24px;
      box-shadow:0 4px 20px rgba(0,0,0,0.4);
    }

    .weekly h2, .up-next h3 { margin-bottom:20px; font-size:20px; }

    .bar-chart {
      height:180px;
      display:flex;
      align-items:flex-end;
      justify-content:space-between;
      gap:16px;
      padding:0 20px 40px;
      position:relative;
    }
    .bar {
      flex:1;
      background:#444;
      border-radius:8px 8px 0 0;
      position:relative;
      transition:all 0.3s ease;
      cursor:pointer;
    }
    .bar:hover { background:var(--accent); }
    .bar .percentage {
      position:absolute;
      top:-28px;
      left:50%;
      transform:translateX(-50%);
      background:rgba(0,212,255,0.95);
      color:black;
      font-size:13px;
      font-weight:bold;
      padding:4px 10px;
      border-radius:6px;
      white-space:nowrap;
      opacity:0;
      transition:opacity 0.2s;
      pointer-events:none;
    }
    .bar:hover .percentage { opacity:1; }
    .bar span {
      position:absolute;
      bottom:-24px;
      left:50%;
      transform:translateX(-50%);
      font-size:13px;
      color:var(--gray);
    }

    .start-btn {
      display:block;
      width:100%;
      background:var(--accent);
      color:black;
      border:none;
      padding:14px 28px;
      border-radius:12px;
      font-weight:bold;
      cursor:pointer;
      margin-top:16px;
      text-align:center;
      text-decoration:none;
      transition:all 0.2s;
    }
    .start-btn:hover { background:#00b3d9; transform:translateY(-2px); }

    .bottom-grid {
      display:grid;
      grid-template-columns:1fr 1fr;
      gap:24px;
    }
    @media (max-width:768px) {
      .bottom-grid { grid-template-columns:1fr; }
    }

    .add-goal-form { margin:20px 0 24px; display:flex; gap:12px; flex-wrap:wrap; }
    .add-goal-input { flex:1; min-width:220px; padding:12px 16px; background:#2a2a2f; border:1px solid #444; border-radius:10px; color:white; font-size:15px; }
    .add-goal-btn { padding:12px 24px; background:var(--accent); color:black; border:none; border-radius:10px; font-weight:bold; cursor:pointer; white-space:nowrap; transition:all 0.2s; }
    .add-goal-btn:hover { background:#00b3d9; transform:translateY(-1px); }

    .goals-list { display:flex; flex-direction:column; gap:10px; }
    .goal-item { padding:12px 16px; background:#2a2a2f; border-radius:10px; border:1px solid #444; font-size:15px; display:flex; justify-content:space-between; align-items:center; }
    .goal-item a { color:#ff4d4d; font-size:22px; font-weight:bold; text-decoration:none; padding:0 8px; line-height:1; cursor:pointer; opacity:0.8; transition:all 0.2s; }
    .goal-item a:hover { opacity:1; color:#ff3333; transform:scale(1.3); }

    .no-goals, .no-results, .no-bookmarks {
      padding:16px;
      background:#333;
      border-radius:12px;
      text-align:center;
      color:var(--gray);
      font-style:italic;
    }

    .topic-search {
      width:100%;
      padding:12px 16px;
      background:#2a2a2f;
      border:1px solid #444;
      border-radius:10px;
      color:white;
      font-size:15px;
      margin-bottom:20px;
    }

    .topics-list {
      display:flex;
      flex-direction:column;
      gap:10px;
      max-height:260px;
      overflow-y:auto;
      padding-right:6px;
    }

    .topic-item {
      padding:12px 16px;
      background:#2a2a2f;
      border-radius:10px;
      border:1px solid #444;
      font-size:15px;
      display:flex;
      justify-content:space-between;
      align-items:center;
      transition:all 0.2s;
    }
    .topic-item.bookmarked { background:#3a2a00; border-color:var(--gold); }
    .topic-item:hover { background:#333; border-color:var(--accent); transform:translateX(4px); }

    .bookmark-btn {
      background:none;
      border:none;
      font-size:20px;
      cursor:pointer;
      padding:0 8px;
      color:var(--gray);
      transition:all 0.2s;
    }
    .bookmark-btn.bookmarked { color:var(--gold); }
    .bookmark-btn:hover { transform:scale(1.2); }

    .bookmarked-section {
      margin-top:28px;
      padding-top:20px;
      border-top:1px solid #444;
    }
    .bookmarked-section h3 {
      font-size:17px;
      color:var(--accent);
      margin-bottom:12px;
    }
    .bookmarked-list {
      display:flex;
      flex-direction:column;
      gap:8px;
      max-height:180px;
      overflow-y:auto;
    }
    .bookmarked-item {
      padding:10px 14px;
      background:#3a2a00;
      border-radius:8px;
      border:1px solid var(--gold);
      font-size:14px;
      color:white;
    }
  </style>
</head>
<body>

<div class="app">
  <aside class="sidebar">
    <div class="logo">XUEN</div>
    <nav class="nav">
      <a href="Dashboard2.php" class="nav-item active"><i class="fas fa-th-large"></i> Dashboard</a>
      <a href="Curriculum.php" class="nav-item"><i class="fas fa-book"></i>Curriculum</a>
      <a href="Flashcards.php" class="nav-item"><i class="fas fa-clone"></i> Flashcards</a>
      <a href="Math_Defense.php" class="nav-item"><i class="fas fa-shield-alt"></i> Math Defense</a>
      <a href="Workspace.php" class="nav-item"><i class="fas fa-tasks"></i> Workspace</a>
      <a href="Profile.php" class="nav-item"><i class="fas fa-user"></i> Profile</a>
    </nav>

    <div class="sidebar-bottom">
      <a href="Support.php" class="nav-item"><i class="fas fa-question-circle"></i> Support</a>
      <a href="Index.php" class="nav-item"><i class="fas fa-sign-out-alt"></i> Log out</a>
    </div>
  </aside>

  <main class="main">

    <!-- Progress Analytics -->
    <div class="analytics">
      <h3>Progress Analytics</h3>
      <div class="analytics-grid">
        <div class="analytic-item">
          <div class="analytic-value"><?= $_SESSION['user_progress']['daily_streak'] ?> 🔥</div>
          <div class="analytic-label">Current Streak</div>
        </div>
        <div class="analytic-item">
          <div class="analytic-value"><?= $_SESSION['user_progress']['total_points'] ?></div>
          <div class="analytic-label">Total Points</div>
        </div>
        <div class="analytic-item">
          <div class="analytic-value"><?= $_SESSION['user_progress']['lessons_done'] ?></div>
          <div class="analytic-label">Lessons Completed</div>
        </div>
        <div class="analytic-item">
          <div class="analytic-value"><?= round(array_sum($_SESSION['user_progress']['weekly']) / 5) ?>%</div>
          <div class="analytic-label">Avg. Weekly Activity</div>
        </div>
      </div>
    </div>

    <!-- Reminder Banner -->
    <div id="reminderBanner" class="reminder-banner">
      <div class="reminder-content">
        <div class="reminder-icon">🔔</div>
        <div class="reminder-text">
          You have <strong id="reminderCount">0</strong> pending items!<br>
          <span style="font-size:14px; color:var(--gray);">Don't forget your <strong>Study Goals</strong> or <strong>Bookmarked Topics</strong></span>
        </div>
      </div>
      <a href="#" onclick="scrollToPending(); return false;" class="reminder-action">Check Now</a>
    </div>

    <!-- Weekly + Up Next -->
    <div class="content-grid">
      <div class="weekly">
        <h2>Weekly Activity</h2>
        <div class="bar-chart">
          <?php
          // Build the bar chart from the weekly activity values stored in the session
          // Each value is a percentage (0-100) that sets the bar height via inline CSS
          $weekly = $_SESSION['user_progress']['weekly'];
          $days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];
          for ($i = 0; $i < 5; $i++):
            $percent = $weekly[$i];
          ?>
            <div class="bar" style="height: <?= $percent ?>%;">
              <div class="percentage"><?= $percent ?>%</div>
              <span><?= $days[$i] ?></span>
            </div>
          <?php endfor; ?>
        </div>
      </div>

      <div class="up-next">
        <h3>Up Next</h3>
        <div class="lesson-box">
          <div style="font-weight:bold; margin-bottom:4px;">Geometry</div>
          <div style="color:var(--accent); margin-bottom:8px;">Properties of Triangles</div>
          <div style="color:var(--gray); font-size:14px; line-height:1.5;">
            Explore the different types of triangles and the Pythagorean theorem.
          </div>
          <div style="margin:12px 0; color:var(--gray); font-size:14px;">
            15 min • Intermediate
          </div>
          <a href="quiz.php?topic=Properties%20of%20Triangles" class="start-btn">Start Lesson</a>
        </div>
      </div>
    </div>

    <!-- Bottom Grid -->
    <div class="bottom-grid">
      <div class="goals">
        <h2>Study Goals</h2>

        <form method="post" class="add-goal-form">
          <input
            type="text"
            name="new_goal"
            class="add-goal-input"
            placeholder="e.g. Finish Chapter 5 by Friday"
            maxlength="120"
            required
          >
          <button type="submit" name="add_goal" class="add-goal-btn">Add Goal</button>
        </form>

        <div class="goals-list">
          <?php if (empty($study_goals)): ?>
            <div class="no-goals">No goals added yet...</div>
          <?php else: ?>
            <?php foreach ($study_goals as $goal): ?>
              <div class="goal-item">
                <span><?= htmlspecialchars($goal['text']) ?></span>
                <a
                  href="?delete_goal=<?= $goal['id'] ?>"
                  onclick="return confirm('Delete goal: \"<?= addslashes(htmlspecialchars($goal['text'])) ?>\" ?');"
                  title="Delete this goal"
                >×</a>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <div class="best-topics">
        <h2>Best Topics</h2>

        <input
          type="text"
          id="topicSearch"
          class="topic-search"
          placeholder="Search topics (e.g. algebra, geometry...)"
          autocomplete="off"
        >

        <div id="topicsList" class="topics-list"></div>

        <div id="noResults" class="no-results">
          No matching topics found...
        </div>

        <div class="bookmarked-section">
          <h3>Bookmarked Topics</h3>
          <div id="bookmarkedList" class="bookmarked-list"></div>
          <div id="noBookmarks" class="no-bookmarks">
            No bookmarks yet
          </div>
        </div>
      </div>
    </div>

  </main>
</div>

<script>
// Full list of topics available across the curriculum
// These are filtered client-side when the user types in the search box
const allTopics = [
  "Introduction to Linear Equations",
  "Properties of Triangles",
  "Pythagorean Theorem",
  "Quadratic Equations",
  "Exponents and Radicals",
  "Functions and Graphs",
  "Trigonometric Ratios",
  "Circle Theorems",
  "Limits and Continuity",
  "Derivatives Basics",
  "Integrals Introduction",
  "Probability and Statistics",
  "Vectors and Matrices",
  "Complex Numbers",
  "Sequences and Series",
  "Coordinate Geometry",
  "Inequalities",
  "Polynomials",
  "Logarithms",
  "Conic Sections",
  "Basic Algebra",
  "Geometry Proofs",
  "Trigonometry Identities",
  "Calculus Applications",
  "Statistics Distributions"
];

// Redirect to toggle the bookmark — the PHP at the top handles the actual DB change
function toggleBookmark(topic) {
  window.location.href = `?toggle_bookmark=${encodeURIComponent(topic)}`;
}

function getCurrentFilteredTopics() {
  const search = document.getElementById('topicSearch').value.toLowerCase().trim();
  return allTopics.filter(t => t.toLowerCase().includes(search));
}

// Build the topics list from whatever array is passed in
// PHP injects the user's current bookmarks as a JSON array so JS can highlight them
function renderTopics(topics) {
  const list = document.getElementById('topicsList');
  const noResults = document.getElementById('noResults');
  list.innerHTML = '';

  if (topics.length === 0) {
    noResults.style.display = 'block';
    return;
  }
  noResults.style.display = 'none';

  const currentBookmarks = <?= json_encode($bookmarked) ?>;

  topics.forEach(topic => {
    const item = document.createElement('div');
    item.className = 'topic-item';
    if (currentBookmarks.includes(topic)) item.classList.add('bookmarked');

    const text = document.createElement('span');
    text.textContent = topic;
    item.appendChild(text);

    // Star button — filled if bookmarked, empty if not
    const btn = document.createElement('button');
    btn.className = 'bookmark-btn';
    btn.innerHTML = currentBookmarks.includes(topic) ? '★' : '☆';
    btn.onclick = (e) => {
      e.stopPropagation(); // stop the click bubbling up to the parent item
      toggleBookmark(topic);
    };
    item.appendChild(btn);

    list.appendChild(item);
  });
}

function renderBookmarked() {
  const list = document.getElementById('bookmarkedList');
  const noBookmarks = document.getElementById('noBookmarks');
  list.innerHTML = '';

  const currentBookmarks = <?= json_encode($bookmarked) ?>;

  if (currentBookmarks.length === 0) {
    noBookmarks.style.display = 'block';
    return;
  }
  noBookmarks.style.display = 'none';

  currentBookmarks.forEach(topic => {
    const item = document.createElement('div');
    item.className = 'bookmarked-item';
    item.textContent = topic;
    list.appendChild(item);
  });
}

function filterTopics() {
  renderTopics(getCurrentFilteredTopics());
}

// Show the reminder banner if the user has any goals or bookmarks waiting
// The counts come from PHP so they reflect what's actually in the database
function updateReminder() {
  const goalsCount = <?= count($study_goals) ?>;
  const bookmarksCount = <?= count($bookmarked) ?>;
  const total = goalsCount + bookmarksCount;

  const banner = document.getElementById('reminderBanner');
  const countEl = document.getElementById('reminderCount');

  if (total > 0) {
    banner.classList.add('show');
    countEl.textContent = total;
  } else {
    banner.classList.remove('show');
  }
}

function scrollToPending() {
  document.querySelector('.goals').scrollIntoView({ behavior: 'smooth', block: 'start' });
}

window.addEventListener('load', () => {
  // Show 10 random topics on first load so it doesn't look the same every time
  const shuffled = [...allTopics].sort(() => 0.5 - Math.random());
  const random10 = shuffled.slice(0, 10);
  renderTopics(random10);
  renderBookmarked();
  updateReminder();
});

// Filter the topics list as the user types — no submit button needed
document.getElementById('topicSearch').addEventListener('input', filterTopics);
</script>

</body>
</html>