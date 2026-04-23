<?php
// Block access for anyone who isn't logged in
include "auth_check.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>XUEN – Curriculum</title>
  
  <style>
    :root {
      --bg: #1a1a1a;
      --card: #222226;
      --card-hover: #2a2a2f;
      --accent: #00d4ff;
      --text: #e0e0e0;
      --gray: #888;
      --border: #333;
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
      max-width: 1200px;
      margin: 0 auto;
      width: 100%;
    }

    h1 {
      font-size: 32px;
      margin-bottom: 8px;
      color: white;
    }

    .subtitle {
      color: var(--gray);
      font-size: 17px;
      margin-bottom: 40px;
    }

    .section {
      margin-bottom: 48px;
    }

    .section h2 {
      font-size: 22px;
      color: var(--accent);
      margin-bottom: 20px;
      padding-bottom: 8px;
      border-bottom: 1px solid var(--border);
    }

    .topic-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
      gap: 20px;
    }

    .topic-card {
      background: var(--card);
      border-radius: 16px;
      padding: 24px;
      transition: all 0.22s ease;
      cursor: pointer;
      border: 1px solid var(--border);
      text-decoration: none;
      color: inherit;
    }

    .topic-card:hover {
      transform: translateY(-4px);
      background: var(--card-hover);
      box-shadow: 0 12px 32px rgba(0, 0, 0, 0.5);
      border-color: var(--accent);
    }

    .topic-title {
      font-size: 19px;
      font-weight: 600;
      margin-bottom: 10px;
      color: white;
    }

    .topic-desc {
      color: var(--gray);
      font-size: 15px;
      line-height: 1.45;
      margin-bottom: 16px;
    }

    .topic-meta {
      display: flex;
      align-items: center;
      gap: 16px;
      font-size: 14px;
      color: var(--gray);
    }

    .duration {
      display: flex;
      align-items: center;
      gap: 6px;
    }

    @media (max-width: 768px) {
      .main {
        padding: 24px 16px;
      }
      .topic-grid {
        grid-template-columns: 1fr;
      }
      .sidebar {
        width: 220px;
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
      <a href="Curriculum.php" class="nav-item active"><i class="fas fa-book"></i> Curriculum</a>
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

  <!-- Main content -->
  <main class="main">

    <h1>Curriculum</h1>
    <div class="subtitle">Select a topic to start learning.</div>

    <div class="section">
      <h2>Algebra</h2>
      <div class="topic-grid">
        <a href="quiz.php?topic=Introduction%20to%20Linear%20Equations" class="topic-card">
          <div class="topic-title">Introduction to Linear Equations</div>
          <div class="topic-desc">
            Learn how to solve simple linear equations and understand variables.
          </div>
          <div class="topic-meta">
            <div class="duration"><i class="far fa-clock"></i> 10 mins</div>
          </div>
        </a>
      </div>
    </div>

    <div class="section">
      <h2>Geometry</h2>
      <div class="topic-grid">
        <a href="quiz.php?topic=Properties%20of%20Triangles" class="topic-card">
          <div class="topic-title">Properties of Triangles</div>
          <div class="topic-desc">
            Explore the different types of triangles and the Pythagorean Theorem.
          </div>
          <div class="topic-meta">
            <div class="duration"><i class="far fa-clock"></i> 15 mins</div>
          </div>
        </a>
      </div>
    </div>

    <div class="section">
      <h2>Calculus</h2>
      <div class="topic-grid">
        <a href="quiz.php?topic=Understanding%20Limits" class="topic-card">
          <div class="topic-title">Understanding Limits</div>
          <div class="topic-desc">
            The foundation of calculus. What happens as we approach a value?
          </div>
          <div class="topic-meta">
            <div class="duration"><i class="far fa-clock"></i> 20 mins</div>
          </div>
        </a>
      </div>
    </div>

  </main>

</div>

</body>
</html>