<?php
// Protect this page — redirect to login if not authenticated
include "auth_check.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>XUEN – Flashcards</title>
  
  <style>
    :root {
      --bg: #1a1a1a;
      --card: #222226;
      --accent: #00d4ff;
      --gray: #888;
      --border: #333;
      --correct: #22c55e;
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: system-ui, -apple-system, sans-serif;
      background: var(--bg);
      color: #e0e0e0;
      min-height: 100vh;
    }

    .app {
      display: flex;
      min-height: 100vh;
    }

    /* Sidebar */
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
      display: flex;
      flex-direction: column;
      align-items: center;
    }

    h1 {
      font-size: 32px;
      margin-bottom: 8px;
      color: white;
      text-align: center;
    }

    .subtitle {
      color: var(--gray);
      font-size: 17px;
      margin-bottom: 48px;
      text-align: center;
    }

    /* Flashcard */
    .flashcard-container {
      perspective: 1200px;
      width: 100%;
      max-width: 680px;
      height: 420px;
      margin-bottom: 40px;
    }

    .flashcard {
      width: 100%;
      height: 100%;
      position: relative;
      transition: transform 0.8s cubic-bezier(0.25, 0.46, 0.45, 0.94);
      transform-style: preserve-3d;
      cursor: pointer;
      border-radius: 20px;
      box-shadow: 0 15px 35px rgba(0, 0, 0, 0.6);
    }

    .flashcard.flipped {
      transform: rotateY(180deg);
    }

    .card-face {
      position: absolute;
      width: 100%;
      height: 100%;
      backface-visibility: hidden;
      background: #1e1e24;
      border-radius: 20px;
      border: 1px solid var(--border);
      padding: 40px 50px;
      display: flex;
      flex-direction: column;
    }

    .card-front {
      background: linear-gradient(135deg, #1e1e24, #252530);
    }

    .card-back {
      transform: rotateY(180deg);
      background: linear-gradient(135deg, #252530, #1e1e24);
    }

    .card-label {
      color: var(--accent);
      font-size: 18px;
      font-weight: 500;
      margin-bottom: 20px;
      text-transform: uppercase;
      letter-spacing: 2px;
    }

    .card-content {
      font-size: 26px;
      line-height: 1.6;
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      text-align: center;
    }

    /* Navigation & Score */
    .navigation {
      display: flex;
      align-items: center;
      gap: 40px;
      margin-bottom: 20px;
    }

    .nav-btn {
      width: 60px;
      height: 60px;
      border-radius: 50%;
      background: #2a2a2a;
      border: 1px solid var(--border);
      color: var(--gray);
      font-size: 26px;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: all 0.2s;
    }

    .nav-btn:hover {
      background: var(--accent);
      color: black;
    }

    .progress {
      font-size: 18px;
      color: var(--gray);
      min-width: 80px;
      text-align: center;
    }

    .progress strong {
      color: var(--accent);
    }

    .score {
      font-size: 18px;
      color: var(--correct);
      font-weight: bold;
      margin-top: 10px;
    }

    /* Answer buttons */
    .answer-buttons {
      display: flex;
      gap: 16px;
      margin-top: 20px;
    }

    .answer-btn {
      padding: 12px 24px;
      border: none;
      border-radius: 10px;
      font-weight: bold;
      cursor: pointer;
      flex: 1;
    }

    .btn-correct {
      background: #22c55e;
      color: black;
    }

    .btn-wrong {
      background: #ef4444;
      color: white;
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
      <a href="Flashcards.php" class="nav-item active"><i class="fas fa-clone"></i> Flashcards</a>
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

    <h1>Flashcards</h1>
    <div class="subtitle">Master key concepts through repetition.</div>

    <div class="flashcard-container">
      <div class="flashcard" id="flashcard">

        <!-- Front - Question -->
        <div class="card-face card-front">
          <div class="card-label">QUESTION</div>
          <div class="card-content" id="questionText"></div>
        </div>

        <!-- Back - Answer -->
        <div class="card-face card-back">
          <div class="card-label">ANSWER</div>
          <div class="card-content" id="answerText"></div>
        </div>

      </div>
    </div>

    <div class="navigation">
      <div class="nav-btn" id="prevBtn"><i class="fas fa-chevron-left"></i></div>
      <div class="progress"><strong id="currentNum">1</strong>/10</div>
      <div class="nav-btn" id="nextBtn"><i class="fas fa-chevron-right"></i></div>
    </div>

    <div class="score" id="scoreDisplay">Correct: 0 / 10</div>

    <!-- Answer feedback buttons (shown only after flip) -->
    <div class="answer-buttons" id="answerButtons" style="display: none;">
      <button class="answer-btn btn-correct" id="correctBtn">I Got It Right</button>
      <button class="answer-btn btn-wrong" id="wrongBtn">I Got It Wrong</button>
    </div>

  </main>
</div>

<script>
// 10 Flashcards
// Flashcard data — each item has a question and formatted answer
const flashcards = [
  { question: "Slope-Intercept Form", answer: "y = mx + b<br><br>• m = slope (rate of change)<br>• b = y-intercept (where line crosses y-axis)" },
  { question: "What is the Pythagorean Theorem?", answer: "In a right triangle:<br>a² + b² = c²<br><br>Where c is the hypotenuse." },
  { question: "What is a linear equation?", answer: "An equation where the highest power of the variable is 1.<br>Example: 2x + 3 = 7" },
  { question: "Solve for x: 3x + 6 = 18", answer: "x = 4<br><br>Subtract 6 → 3x = 12 → Divide by 3." },
  { question: "What is the sum of interior angles in any triangle?", answer: "180°<br><br>Triangle Angle Sum Theorem." },
  { question: "What does 'lim' mean in calculus?", answer: "Limit — the value a function approaches as the input gets closer to a point." },
  { question: "In a right triangle, the longest side is called?", answer: "Hypotenuse" },
  { question: "What is the slope of the line y = 4x - 7?", answer: "4<br><br>The coefficient of x is the slope." },
  { question: "What is an equilateral triangle?", answer: "A triangle with all three sides equal (and all angles 60°)." },
  { question: "lim (x→0) (sin x / x) equals?", answer: "1<br><br>This is a famous standard limit." }
];

let currentIndex = 0;
let correctCount = 0;

const flashcard = document.getElementById('flashcard');
const questionText = document.getElementById('questionText');
const answerText = document.getElementById('answerText');
const currentNum = document.getElementById('currentNum');
const scoreDisplay = document.getElementById('scoreDisplay');
const answerButtons = document.getElementById('answerButtons');

// Load a card by index and reset the flip state
function loadCard(index) {
  const card = flashcards[index];
  questionText.innerHTML = card.question;
  answerText.innerHTML = card.answer;
  currentNum.textContent = index + 1;
  flashcard.classList.remove('flipped');
  answerButtons.style.display = 'none';
}

// Flip the card when clicked and show the answer buttons
flashcard.addEventListener('click', () => {
  flashcard.classList.toggle('flipped');
  if (flashcard.classList.contains('flipped')) {
    answerButtons.style.display = 'flex';
  }
});

// Mark as correct
document.getElementById('correctBtn').addEventListener('click', () => {
  correctCount++;
  scoreDisplay.textContent = `Correct: ${correctCount} / 10`;
  nextCard();
});

// Mark as wrong
document.getElementById('wrongBtn').addEventListener('click', () => {
  nextCard();
});

function nextCard() {
  currentIndex = (currentIndex + 1) % flashcards.length;
  loadCard(currentIndex);
}

// Navigation buttons
document.getElementById('prevBtn').addEventListener('click', () => {
  currentIndex = (currentIndex - 1 + flashcards.length) % flashcards.length;
  loadCard(currentIndex);
});

document.getElementById('nextBtn').addEventListener('click', () => {
  currentIndex = (currentIndex + 1) % flashcards.length;
  loadCard(currentIndex);
});

// Initial load
loadCard(currentIndex);
</script>

</body>
</html>