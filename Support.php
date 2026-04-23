<?php
// Protect the support page — users must be logged in to access it
include "auth_check.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>XUEN – Support</title>
  
  <style>
    :root {
      --bg: #1a1a1a;
      --card: #222226;
      --card-hover: #2a2a2f;
      --accent: #00d4ff;
      --accent-dark: #00a0c7;
      --text: #e0e0e0;
      --gray: #888;
      --border: #333;
      --input-bg: #2a2a2f;
      --input-border: #444;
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
      max-width: 1100px;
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
      margin-bottom: 12px;
    }

    .intro {
      margin-bottom: 48px;
      max-width: 700px;
    }

    .content-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 32px;
    }

    @media (max-width: 992px) {
      .content-grid {
        grid-template-columns: 1fr;
      }
    }

    .contact-form-card {
      background: var(--card);
      border-radius: 16px;
      padding: 32px;
      border: 1px solid var(--border);
    }

    .form-group {
      margin-bottom: 24px;
    }

    label {
      display: block;
      margin-bottom: 8px;
      font-size: 15px;
      color: var(--gray);
      font-weight: 500;
    }

    input, textarea {
      width: 100%;
      padding: 14px 16px;
      background: var(--input-bg);
      border: 1px solid var(--input-border);
      border-radius: 10px;
      color: white;
      font-size: 16px;
      transition: all 0.2s;
      resize: vertical;
    }

    input:focus, textarea:focus {
      outline: none;
      border-color: var(--accent);
      box-shadow: 0 0 0 3px rgba(0, 212, 255, 0.15);
    }

    textarea {
      min-height: 140px;
    }

    .submit-btn {
      width: 100%;
      padding: 16px;
      background: var(--accent);
      color: #000;
      border: none;
      border-radius: 10px;
      font-size: 16px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.25s;
    }

    .submit-btn:hover {
      background: var(--accent-dark);
      transform: translateY(-1px);
    }

    .info-cards {
      display: flex;
      flex-direction: column;
      gap: 24px;
    }

    .info-card {
      background: var(--card);
      border-radius: 16px;
      padding: 24px;
      border: 1px solid var(--border);
      display: flex;
      align-items: flex-start;
      gap: 16px;
    }

    .info-icon {
      font-size: 32px;
      color: var(--accent);
      flex-shrink: 0;
      margin-top: 4px;
    }

    .info-content h3 {
      font-size: 19px;
      margin-bottom: 8px;
      color: white;
    }

    .info-content p {
      color: var(--gray);
      font-size: 15px;
      line-height: 1.5;
    }

    .faq-section {
      margin-top: 48px;
      background: var(--card);
      border-radius: 16px;
      padding: 32px;
      border: 1px solid var(--border);
    }

    .faq-section h2 {
      font-size: 22px;
      margin-bottom: 24px;
      color: var(--accent);
    }

    .faq-item {
      border-bottom: 1px solid var(--border);
      padding: 16px 0;
    }

    .faq-item:last-child {
      border-bottom: none;
    }

    .faq-question {
      display: flex;
      justify-content: space-between;
      align-items: center;
      cursor: pointer;
      font-size: 17px;
      font-weight: 500;
    }

    .faq-answer {
      margin-top: 12px;
      color: var(--gray);
      font-size: 15px;
      line-height: 1.5;
      max-height: 0;
      overflow: hidden;
      transition: max-height 0.3s ease;
    }

    .faq-item.active .faq-answer {
      max-height: 200px;
    }

    @media (max-width: 768px) {
      .main {
        padding: 32px 20px;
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
      <a href="Profile.php" class="nav-item"><i class="fas fa-user"></i> Profile</a>
    </nav>

    <div class="sidebar-bottom">
      <a href="Support.php" class="nav-item active"><i class="fas fa-question-circle"></i> Support</a>
      <a href="Index.php" class="nav-item"><i class="fas fa-sign-out-alt"></i> Log out</a>
    </div>
  </aside>

  <!-- Main content -->
  <main class="main">

    <h1>Contact & Support</h1>
    <p class="subtitle">Need help with your learning journey? Have feedback or suggestions?</p>
    <p class="intro">We'd love to hear from you.</p>

    <div class="content-grid">

      <div class="contact-form-card">
        <h2 style="margin-bottom: 24px;">Get in Touch</h2>

        <div class="form-group">
          <label>First Name</label>
          <input type="text" placeholder="First Name" />
        </div>

        <div class="form-group">
          <label>Last Name</label>
          <input type="text" placeholder="Last Name" />
        </div>

        <div class="form-group">
          <label>Email</label>
          <input type="email" placeholder="you@example.com" />
        </div>

        <div class="form-group">
          <label>Message</label>
          <textarea placeholder="How can we help you today?"></textarea>
        </div>

        <button class="submit-btn">Send Message</button>
      </div>

      <div class="info-cards">

        <div class="info-card">
          <div class="info-icon">
            <i class="fas fa-envelope"></i>
          </div>
          <div class="info-content">
            <h3>Email Us</h3>
            <p>support@xuen.com</p>
            <p style="margin-top: 4px;">Typical response time: 2 hours</p>
          </div>
        </div>

        <div class="info-card">
          <div class="info-icon">
            <i class="fas fa-comment-dots"></i>
          </div>
          <div class="info-content">
            <h3>Live Chat</h3>
            <p>Available Mon–Fri, 9am – 5pm EST</p>
          </div>
        </div>

        <div class="faq-section">
          <h2>FAQ</h2>

          <div class="faq-item">
            <div class="faq-question">
              How do I reset my progress?
              <i class="fas fa-chevron-down"></i>
            </div>
            <div class="faq-answer">
              Go to your Profile → Account Settings → Reset section. Click "Reset Data" and confirm. Note: This action is permanent and deletes all progress, points, and streaks.
            </div>
          </div>

          <div class="faq-item">
            <div class="faq-question">
              Can I use XUEN offline?
              <i class="fas fa-chevron-down"></i>
            </div>
            <div class="faq-answer">
              Currently, core features (lessons, flashcards, etc.) require an internet connection. Some downloaded flashcards may be viewable offline in future updates — stay tuned!
            </div>
          </div>
        </div>
      </div>
    </div>

  </main>

</div>

<script>
  // Toggle FAQ answers open and closed when the question is clicked
document.querySelectorAll('.faq-question').forEach(q => {
    q.addEventListener('click', () => {
      const item = q.parentElement;
      item.classList.toggle('active');
    });
  });
</script>

</body>
</html>