<?php
session_start();
include("connect.php");

// Initialize goals array in session if not set
if (!isset($_SESSION['study_goals'])) {
    $_SESSION['study_goals'] = [];
}

//Handle adding a new goal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_goal'])) {
    $new_goal = trim($_POST['new_goal'] ?? '');
    if ($new_goal !== '' && !in_array($new_goal, $_SESSION['study_goals'])) {
        $_SESSION['study_goals'][] = $new_goal;
    }
    //Redirect to self to prevent form resubmission on refresh
    header("Location: Dashboard2.php");
    exit;
}

//Handle deleting a specific goal
if (isset($_GET['delete_goal']) && is_numeric($_GET['delete_goal'])) {
    $index = (int)$_GET['delete_goal'];
    if (isset($_SESSION['study_goals'][$index])) {
        unset($_SESSION['study_goals'][$index]);
        // Re-index array to avoid gaps
        $_SESSION['study_goals'] = array_values($_SESSION['study_goals']);
    }
    //Redirect to refresh page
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
      border-right: 1px solid #333;
      flex-shrink: 0;
    }

    .logo {
      font-size: 28px;
      font-weight: bold;
      color: var(--accent);
      margin-bottom: 40px;
      text-align: center;
    }

    .nav {
      display: flex;
      flex-direction: column;
      gap: 16px;
    }

    .nav-item {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 12px 16px;
      color: var(--gray);
      text-decoration: none;
      border-radius: 8px;
      transition: all 0.2s;
    }

    .nav-item:hover,
    .nav-item.active {
      background: #333;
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
      padding: 32px;
      max-width: 1400px;
      margin: 0 auto;
      width: 100%;
    }

    .stats {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 20px;
      margin-bottom: 32px;
    }

    .card {
      background: var(--card);
      border-radius: 16px;
      padding: 24px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.4);
      text-align: center;
    }

    .card-value {
      font-size: 36px;
      font-weight: bold;
      margin: 8px 0;
      color: var(--accent);
    }

    .card-label {
      color: var(--gray);
      font-size: 15px;
    }

    .card i {
      font-size: 32px;
      color: var(--accent);
      margin-bottom: 8px;
    }

    .content-grid {
      display: grid;
      grid-template-columns: 2fr 1fr;
      gap: 24px;
      margin-bottom: 40px;
    }

    @media (max-width: 1024px) {
      .content-grid {
        grid-template-columns: 1fr;
      }
    }

    .weekly {
      background: var(--card);
      border-radius: 16px;
      padding: 24px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.4);
    }

    .weekly h2 {
      margin-bottom: 20px;
      font-size: 20px;
    }

    .bar-chart {
      height: 240px;
      display: flex;
      align-items: flex-end;
      justify-content: space-between;
      gap: 12px;
      padding: 0 10px;
    }

    .bar {
      flex: 1;
      background: #444;
      border-radius: 8px 8px 0 0;
      position: relative;
      transition: all 0.3s;
    }

    .bar:hover {
      background: var(--accent);
    }

    .bar span {
      position: absolute;
      bottom: -28px;
      left: 50%;
      transform: translateX(-50%);
      font-size: 13px;
      color: var(--gray);
    }

    .bar-mon { height: 65%; }
    .bar-tue { height: 45%; }
    .bar-wed { height: 15%; }
    .bar-thu { height: 55%; }
    .bar-fri { height: 80%; }

    .up-next {
      background: var(--card);
      border-radius: 16px;
      padding: 24px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.4);
    }

    .up-next h3 {
      color: var(--accent);
      margin-bottom: 12px;
    }

    .lesson-box {
      background: #333;
      border-radius: 12px;
      padding: 20px;
      margin-top: 16px;
    }

    .start-btn {
      background: var(--accent);
      color: black;
      border: none;
      padding: 14px 28px;
      border-radius: 12px;
      font-weight: bold;
      cursor: pointer;
      margin-top: 16px;
      width: 100%;
      font-size: 16px;
    }

    .bottom-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 24px;
    }

    @media (max-width: 768px) {
      .bottom-grid {
        grid-template-columns: 1fr;
      }
    }

    .goals, .best-topics {
      background: var(--card);
      border-radius: 16px;
      padding: 24px;
      min-height: 160px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.4);
    }

    .reminder-banner {
      display: none;
      margin-bottom: 32px;
      padding: 18px 24px;
      background: rgba(0, 212, 255, 0.08);
      border: 2px solid var(--accent);
      border-radius: 16px;
      color: white;
      font-size: 17px;
      font-weight: 500;
      box-shadow: 0 4px 20px rgba(0, 212, 255, 0.2);
      animation: pulse 2.5s infinite;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 16px;
    }

    .reminder-banner.show {
      display: flex;
    }

    @keyframes pulse {
      0% { box-shadow: 0 0 0 0 rgba(0, 212, 255, 0.5); }
      70% { box-shadow: 0 0 0 14px rgba(0, 212, 255, 0); }
      100% { box-shadow: 0 0 0 0 rgba(0, 212, 255, 0); }
    }

    .reminder-content {
      display: flex;
      align-items: center;
      gap: 16px;
    }

    .reminder-icon {
      font-size: 32px;
      color: var(--accent);
    }

    .reminder-text strong {
      color: var(--accent);
    }

    .reminder-action {
      padding: 10px 22px;
      background: var(--accent);
      color: black;
      border: none;
      border-radius: 10px;
      font-weight: bold;
      cursor: pointer;
      white-space: nowrap;
      transition: all 0.2s;
    }

    .reminder-action:hover {
      background: #00b3d9;
      transform: translateY(-1px);
    }

    .add-goal-form {
      margin: 20px 0 24px;
      display: flex;
      gap: 12px;
      flex-wrap: wrap;
    }

    .add-goal-input {
      flex: 1;
      min-width: 220px;
      padding: 12px 16px;
      background: #2a2a2f;
      border: 1px solid #444;
      border-radius: 10px;
      color: white;
      font-size: 15px;
    }

    .add-goal-input::placeholder {
      color: var(--gray);
    }

    .add-goal-btn {
      padding: 12px 24px;
      background: var(--accent);
      color: black;
      border: none;
      border-radius: 10px;
      font-weight: bold;
      cursor: pointer;
      white-space: nowrap;
      transition: all 0.2s;
    }

    .add-goal-btn:hover {
      background: #00b3d9;
      transform: translateY(-1px);
    }

    .goals-list {
      display: flex;
      flex-direction: column;
      gap: 10px;
    }

    .goal-item {
      padding: 12px 16px;
      background: #2a2a2f;
      border-radius: 10px;
      border: 1px solid #444;
      font-size: 15px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .goal-item a {
      color: #ff4d4d;
      font-size: 22px;
      font-weight: bold;
      text-decoration: none;
      padding: 0 8px;
      line-height: 1;
      cursor: pointer;
      opacity: 0.8;
      transition: all 0.2s;
    }

    .goal-item a:hover {
      opacity: 1;
      color: #ff3333;
      transform: scale(1.3);
    }

    .no-goals {
      padding: 16px;
      background: #333;
      border-radius: 12px;
      text-align: center;
      color: var(--gray);
      font-style: italic;
    }

    .topic-search {
      width: 100%;
      padding: 12px 16px;
      background: #2a2a2f;
      border: 1px solid #444;
      border-radius: 10px;
      color: white;
      font-size: 15px;
      margin-bottom: 20px;
    }

    .topic-search::placeholder {
      color: var(--gray);
    }

    .topics-list {
      display: flex;
      flex-direction: column;
      gap: 10px;
      max-height: 260px;
      overflow-y: auto;
      padding-right: 6px;
    }

    .topic-item {
      padding: 12px 16px;
      background: #2a2a2f;
      border-radius: 10px;
      border: 1px solid #444;
      font-size: 15px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      transition: all 0.2s;
    }

    .topic-item.bookmarked {
      background: #3a2a00;
      border-color: var(--gold);
    }

    .topic-item:hover {
      background: #333;
      border-color: var(--accent);
      transform: translateX(4px);
    }

    .bookmark-btn {
      background: none;
      border: none;
      font-size: 20px;
      cursor: pointer;
      padding: 0 8px;
      color: var(--gray);
      transition: all 0.2s;
    }

    .bookmark-btn.bookmarked {
      color: var(--gold);
    }

    .bookmark-btn:hover {
      transform: scale(1.2);
    }

    .no-results {
      padding: 16px;
      background: #333;
      border-radius: 12px;
      text-align: center;
      color: var(--gray);
      font-style: italic;
      display: none;
    }

    .bookmarked-section {
      margin-top: 28px;
      padding-top: 20px;
      border-top: 1px solid #444;
    }

    .bookmarked-section h3 {
      font-size: 17px;
      color: var(--accent);
      margin-bottom: 12px;
    }

    .bookmarked-list {
      display: flex;
      flex-direction: column;
      gap: 8px;
      max-height: 180px;
      overflow-y: auto;
    }

    .bookmarked-item {
      padding: 10px 14px;
      background: #3a2a00;
      border-radius: 8px;
      border: 1px solid var(--gold);
      font-size: 14px;
      color: white;
    }

    .no-bookmarks {
      padding: 12px;
      background: #333;
      border-radius: 10px;
      text-align: center;
      color: var(--gray);
      font-style: italic;
    }

    .topics-list::-webkit-scrollbar,
    .bookmarked-list::-webkit-scrollbar {
      width: 6px;
    }

    .topics-list::-webkit-scrollbar-track,
    .bookmarked-list::-webkit-scrollbar-track {
      background: #222;
    }

    .topics-list::-webkit-scrollbar-thumb,
    .bookmarked-list::-webkit-scrollbar-thumb {
      background: var(--accent);
      border-radius: 3px;
    }
  </style>
</head>
<body>

<div class="app">
  <aside class="sidebar">
    <div class="logo">XUEN</div>
    <nav class="nav">
      <a href="Dashboard2.php" class="nav-item active"><i class="fas fa-th-large"></i> Dashboard</a>
      <a href="Curriculum 2.html" class="nav-item"><i class="fas fa-book"></i>Curriculum</a>
      <a href="Flashcards 2.html" class="nav-item"><i class="fas fa-clone"></i> Flashcards</a>
      <a href="Math Defense.html" class="nav-item"><i class="fas fa-shield-alt"></i> Math Defense</a>
      <a href="Profile 2.html" class="nav-item"><i class="fas fa-user"></i> Profile</a>
    </nav>

    <div class="sidebar-bottom">
      <a href="Support.html" class="nav-item"><i class="fas fa-question-circle"></i> Support</a>
      <a href="Index.php" class="nav-item"><i class="fas fa-sign-out-alt"></i> Log out</a>
    </div>
  </aside>

  <!-- Main content -->
  <main class="main">

    <div class="stats">
      <div class="card">
        <i class="fas fa-fire"></i>
        <div class="card-value">4 Days</div>
        <div class="card-label">Daily Streak</div>
      </div>
      <div class="card">
        <i class="fas fa-medal"></i>
        <div class="card-value">225</div>
        <div class="card-label">Total Points</div>
      </div>
      <div class="card">
        <i class="fas fa-book-open"></i>
        <div class="card-value">8</div>
        <div class="card-label">Lessons Done</div>
      </div>
    </div>

    <div id="reminderBanner" class="reminder-banner">
      <div class="reminder-content">
        <div class="reminder-text">
          You have <strong id="reminderCount">0</strong> pending items!<br>
          <span style="font-size:14px; color:var(--gray);">
            Don't forget your <strong>Study Goals</strong> or <strong>Bookmarked Topics</strong>
          </span>
        </div>
      </div>
      <button class="reminder-action" onclick="scrollToPending()">Check Now</button>
    </div>

    <div class="content-grid">
      <div class="weekly">
        <h2>Weekly Activity</h2>
        <div class="bar-chart">
          <div class="bar bar-mon"><span>Mon</span></div>
          <div class="bar bar-tue"><span>Tue</span></div>
          <div class="bar bar-wed"><span>Wed</span></div>
          <div class="bar bar-thu"><span>Thu</span></div>
          <div class="bar bar-fri"><span>Fri</span></div>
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
          <button class="start-btn">Start Lesson</button>
        </div>
      </div>
    </div>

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
          <?php if (empty($_SESSION['study_goals'])): ?>
            <div class="no-goals">No goals added yet...</div>
          <?php else: ?>
            <?php foreach ($_SESSION['study_goals'] as $index => $goal): ?>
              <div class="goal-item">
                <span><?= htmlspecialchars($goal) ?></span>
                <a 
                  href="?delete_goal=<?= $index ?>" 
                  onclick="return confirm('Delete goal: \"<?= addslashes(htmlspecialchars($goal)) ?>\" ?');"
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
//Predefined topics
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

//Loads bookmarks
let bookmarked = JSON.parse(localStorage.getItem('xuen_bookmarked_topics')) || [];

//Saves bookmarks
function saveBookmarks() {
  localStorage.setItem('xuen_bookmarked_topics', JSON.stringify(bookmarked));
}

//Checks bookmark status
function isBookmarked(topic) {
  return bookmarked.includes(topic);
}

//Toggle bookmark
function toggleBookmark(topic) {
  if (isBookmarked(topic)) {
    bookmarked = bookmarked.filter(t => t !== topic);
  } else {
    bookmarked.push(topic);
  }
  saveBookmarks();
  renderTopics(getCurrentFilteredTopics());
  renderBookmarked();
  updateReminder();
}

//Current filtered topics
function getCurrentFilteredTopics() {
  const search = document.getElementById('topicSearch').value.toLowerCase().trim();
  return allTopics.filter(t => t.toLowerCase().includes(search));
}

//Creates main topics list
function renderTopics(topics) {
  const list = document.getElementById('topicsList');
  const noResults = document.getElementById('noResults');
  
  list.innerHTML = '';
  
  if (topics.length === 0) {
    noResults.style.display = 'block';
    return;
  }
  
  noResults.style.display = 'none';
  
  topics.forEach(topic => {
    const item = document.createElement('div');
    item.className = 'topic-item';
    if (isBookmarked(topic)) item.classList.add('bookmarked');

    const text = document.createElement('span');
    text.textContent = topic;
    item.appendChild(text);

    const btn = document.createElement('button');
    btn.className = 'bookmark-btn';
    btn.innerHTML = isBookmarked(topic) ? '★' : '☆';
    if (isBookmarked(topic)) btn.classList.add('bookmarked');
    btn.onclick = (e) => {
      e.stopPropagation();
      toggleBookmark(topic);
    };
    item.appendChild(btn);

    list.appendChild(item);
  });
}

//Creates bookmarked list bottom of the page
function renderBookmarked() {
  const list = document.getElementById('bookmarkedList');
  const noBookmarks = document.getElementById('noBookmarks');
  
  list.innerHTML = '';
  
  if (bookmarked.length === 0) {
    noBookmarks.style.display = 'block';
    return;
  }
  
  noBookmarks.style.display = 'none';
  
  bookmarked.forEach(topic => {
    const item = document.createElement('div');
    item.className = 'bookmarked-item';
    item.textContent = topic;
    list.appendChild(item);
  });
}

//Filters topics
function filterTopics() {
  renderTopics(getCurrentFilteredTopics());
}

//Updates reminder at top of page
function updateReminder() {
  const goalsCount = <?php echo count($_SESSION['study_goals'] ?? []); ?>;
  const bookmarksCount = bookmarked.length;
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

//Scroll to see goals
function scrollToPending() {
  document.querySelector('.goals').scrollIntoView({ behavior: 'smooth', block: 'start' });
}

//Loads random topics into the list
window.addEventListener('load', () => {
  const shuffled = [...allTopics].sort(() => 0.5 - Math.random());
  const random10 = shuffled.slice(0, 10);
  renderTopics(random10);
  renderBookmarked();
  updateReminder();
});

//Letter inputted by user returns topics with that letter
document.getElementById('topicSearch').addEventListener('input', filterTopics);
</script>

</body>
</html>