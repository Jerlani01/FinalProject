<?php
include "auth_check.php";
include("connect.php");

// Get the topic from the URL — defaults to linear equations if none is specified
$topic = isset($_GET['topic']) ? trim($_GET['topic']) : "Introduction to Linear Equations";

// Quiz bank — 10 questions per topic with 4 options each
$quizzes = [
    "Introduction to Linear Equations" => [
        ["question" => "What does the variable 'x' represent in 2x + 3 = 7?", 
         "options" => ["A constant", "An unknown value", "The result", "The coefficient"], 
         "answer" => 1, "explanation" => "x is the unknown value we solve for."],

        ["question" => "Solve for x: 3x = 12", 
         "options" => ["x = 3", "x = 4", "x = 6", "x = 12"], 
         "answer" => 1, "explanation" => "Divide both sides by 3: x = 4."],

        ["question" => "Which is a linear equation?", 
         "options" => ["x² + 2x = 5", "2x + 3 = 7", "x³ = 8", "sin(x) = 0"], 
         "answer" => 1, "explanation" => "Linear equations have variables to the power of 1 only."],

        ["question" => "Solve: 5x - 10 = 20", 
         "options" => ["x = 5", "x = 6", "x = 30", "x = 2"], 
         "answer" => 1, "explanation" => "Add 10 → 5x = 30 → x = 6."],

        ["question" => "What is the slope in y = 3x + 2?", 
         "options" => ["2", "3", "5", "1"], 
         "answer" => 1, "explanation" => "The coefficient of x is the slope (m = 3)."],

        ["question" => "Solve for x: 4(x + 2) = 20", 
         "options" => ["x = 2", "x = 3", "x = 4", "x = 5"], 
         "answer" => 1, "explanation" => "Expand → 4x + 8 = 20 → 4x = 12 → x = 3."],

        ["question" => "What is the y-intercept of y = 2x - 5?", 
         "options" => ["-5", "2", "0", "5"], 
         "answer" => 0, "explanation" => "The constant term is the y-intercept (b = -5)."],

        ["question" => "Which equation represents a horizontal line?", 
         "options" => ["y = 5", "x = 5", "y = 2x", "x + y = 5"], 
         "answer" => 0, "explanation" => "y = constant is a horizontal line."],

        ["question" => "Solve: 2x + 3y = 12 when y = 2", 
         "options" => ["x = 2", "x = 3", "x = 4", "x = 6"], 
         "answer" => 1, "explanation" => "2x + 6 = 12 → 2x = 6 → x = 3."],

        ["question" => "What is the standard form of a linear equation?", 
         "options" => ["y = mx + b", "ax + by + c = 0", "x² + y² = r²", "y = ax² + bx + c"], 
         "answer" => 1, "explanation" => "ax + by + c = 0 is the standard form."]
    ],

    "Properties of Triangles" => [
        ["question" => "What is the sum of interior angles in any triangle?", 
         "options" => ["90°", "180°", "270°", "360°"], 
         "answer" => 1, "explanation" => "The angle sum property states it is always 180°."],

        ["question" => "In a right-angled triangle, the longest side is called?", 
         "options" => ["Adjacent", "Opposite", "Hypotenuse", "Base"], 
         "answer" => 2, "explanation" => "The hypotenuse is opposite the right angle."],

        ["question" => "Pythagorean Theorem: a² + b² = ?", 
         "options" => ["c", "c²", "a + b", "ab"], 
         "answer" => 1, "explanation" => "a² + b2 = c² where c is the hypotenuse."],

        ["question" => "A triangle with all sides equal is called?", 
         "options" => ["Scalene", "Isosceles", "Equilateral", "Right"], 
         "answer" => 2, "explanation" => "Equilateral triangles have three equal sides."],

        ["question" => "How many sides are equal in an isosceles triangle?", 
         "options" => ["All three", "Exactly two", "None", "One"], 
         "answer" => 1, "explanation" => "Isosceles triangles have exactly two equal sides."],

        ["question" => "The side opposite the right angle is called?", 
         "options" => ["Leg", "Hypotenuse", "Base", "Altitude"], 
         "answer" => 1, "explanation" => "It is the hypotenuse."],

        ["question" => "What type of triangle has one angle greater than 90°?", 
         "options" => ["Acute", "Right", "Obtuse", "Equilateral"], 
         "answer" => 2, "explanation" => "Obtuse triangles have one obtuse angle."],

        ["question" => "The sum of any two sides must be ___ the third side.", 
         "options" => ["Greater than", "Less than", "Equal to", "Double"], 
         "answer" => 0, "explanation" => "Triangle inequality theorem."],

        ["question" => "In an equilateral triangle, each angle is?", 
         "options" => ["45°", "60°", "90°", "120°"], 
         "answer" => 1, "explanation" => "All angles are 60°."],

        ["question" => "Which theorem relates sides in a right triangle?", 
         "options" => ["Pythagorean Theorem", "Triangle Sum Theorem", "Midpoint Theorem", "Angle Bisector Theorem"], 
         "answer" => 0, "explanation" => "Pythagorean Theorem is a² + b² = c²."]
    ],

    "Understanding Limits" => [
        ["question" => "What does lim (x→a) f(x) describe?", 
         "options" => ["Value at x=a", "Value f(x) approaches as x nears a", "Derivative at a", "Integral"], 
         "answer" => 1, "explanation" => "It describes the behavior as x approaches a."],

        ["question" => "lim (x→0) (sin x / x) equals?", 
         "options" => ["0", "1", "∞", "undefined"], 
         "answer" => 1, "explanation" => "This is a standard limit equal to 1."],

        ["question" => "For continuity at x=a, lim (x→a) f(x) must equal?", 
         "options" => ["0", "f(a)", "∞", "f'(a)"], 
         "answer" => 1, "explanation" => "The limit must equal the function value."],

        ["question" => "lim (x→∞) (1/x) equals?", 
         "options" => ["0", "1", "∞", "-1"], 
         "answer" => 0, "explanation" => "As x grows large, 1/x approaches 0."],

        ["question" => "If lim (x→a) f(x) does not exist, the function is:", 
         "options" => ["Continuous", "Discontinuous", "Differentiable", "Linear"], 
         "answer" => 1, "explanation" => "The function is discontinuous at that point."],

        ["question" => "lim (x→0) (1 - cos x)/x² equals?", 
         "options" => ["0", "1/2", "1", "2"], 
         "answer" => 1, "explanation" => "This is a standard limit = 1/2."],

        ["question" => "A function is continuous if the left and right limits are:", 
         "options" => ["Different", "Equal", "Infinite", "Zero"], 
         "answer" => 1, "explanation" => "Both sides must approach the same value."],

        ["question" => "lim (x→∞) (5x² + 3x)/x² equals?", 
         "options" => ["0", "3", "5", "8"], 
         "answer" => 2, "explanation" => "Divide by x² → limit is 5."],

        ["question" => "What is an indeterminate form?", 
         "options" => ["5/2", "0/0", "7", "∞"], 
         "answer" => 1, "explanation" => "0/0 is a common indeterminate form."],

        ["question" => "The limit concept is fundamental to which branch of mathematics?", 
         "options" => ["Algebra", "Geometry", "Calculus", "Statistics"], 
         "answer" => 2, "explanation" => "Limits are the foundation of calculus."]
    ]
];

// Get questions for selected topic
$questions = $quizzes[$topic] ?? $quizzes["Introduction to Linear Equations"];
$totalQuestions = count($questions);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>XUEN Quiz - <?= htmlspecialchars($topic) ?></title>
  
  <style>
    :root {
      --bg: #1a1a1a;
      --card: #222226;
      --accent: #00d4ff;
      --gray: #888;
      --correct: #22c55e;
      --incorrect: #ef4444;
    }

    * { margin:0; padding:0; box-sizing:border-box; }

    body {
      font-family: system-ui, sans-serif;
      background: var(--bg);
      color: #e0e0e0;
      min-height: 100vh;
    }

    .app { display: flex; min-height: 100vh; }

    .sidebar {
      width: 240px;
      background: #111;
      padding: 24px 16px;
      border-right: 1px solid #333;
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
      max-width: 900px;
      margin: 0 auto;
    }

    h1 { font-size: 32px; margin-bottom: 8px; color: white; }
    .subtitle { color: var(--gray); margin-bottom: 40px; }

    .quiz-card {
      background: var(--card);
      border-radius: 16px;
      padding: 32px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.4);
    }

    .progress { text-align: center; margin-bottom: 24px; color: var(--accent); font-weight: bold; }
    .question { font-size: 22px; margin-bottom: 28px; line-height: 1.4; }

    .options { display: flex; flex-direction: column; gap: 12px; }

    .option {
      padding: 16px;
      background: #2a2a2f;
      border: 1px solid #444;
      border-radius: 10px;
      cursor: pointer;
      transition: all 0.2s;
    }

    .option:hover { background: #333; border-color: var(--accent); }
    .option.correct { background: rgba(34,197,94,0.2); border-color: var(--correct); }
    .option.incorrect { background: rgba(239,68,68,0.2); border-color: var(--incorrect); }

    .feedback {
      margin-top: 24px;
      padding: 16px;
      border-radius: 10px;
      font-size: 15px;
    }

    .feedback.correct { background: rgba(34,197,94,0.1); color: var(--correct); }
    .feedback.incorrect { background: rgba(239,68,68,0.1); color: var(--incorrect); }

    .btn {
      margin-top: 24px;
      padding: 14px 32px;
      background: var(--accent);
      color: black;
      border: none;
      border-radius: 10px;
      font-weight: bold;
      cursor: pointer;
    }

    .start-btn {
      background: var(--accent);
      color: black;
      border: none;
      padding: 16px 40px;
      border-radius: 12px;
      font-weight: bold;
      cursor: pointer;
      text-decoration: none;
      display: inline-block;
      transition: all 0.2s;
    }

    .start-btn:hover {
      background: #00b3d9;
      transform: translateY(-2px);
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
      <a href="#" class="nav-item active"><i class="fas fa-clone"></i> Quiz</a>
      <a href="Math_Defense.php" class="nav-item"><i class="fas fa-shield-alt"></i> Math Defense</a>
      <a href="Workspace.php" class="nav-item"><i class="fas fa-tasks"></i> Workspace</a>
      <a href="Profile.php" class="nav-item"><i class="fas fa-user"></i> Profile</a>
    </nav>

    <div class="sidebar-bottom">
      <a href="Support.php" class="nav-item"><i class="fas fa-question-circle"></i> Support</a>
      <a href="Index.php" class="nav-item"><i class="fas fa-sign-out-alt"></i> Log out</a>
    </div>
  </aside>

  <!-- Main Quiz Content -->
  <main class="main">
    <h1><?= htmlspecialchars($topic) ?></h1>
    <p class="subtitle">Test your understanding with this 10-question quiz</p>

    <div class="quiz-card">
      <div class="progress">Question <span id="currentQ">1</span> of <?= $totalQuestions ?></div>
      
      <div class="question" id="questionText"></div>
      <div class="options" id="options"></div>
      <div id="feedback" class="feedback" style="display:none;"></div>
      <button id="nextBtn" class="btn" style="display:none;">Next Question</button>
    </div>
  </main>
</div>

<script>
const questions = <?= json_encode($questions) ?>;
let currentQuestion = 0;
let score = 0;

// Render the current question and answer options
function loadQuestion() {
  const q = questions[currentQuestion];
  
  document.getElementById('currentQ').textContent = currentQuestion + 1;
  document.getElementById('questionText').textContent = q.question;

  const optionsDiv = document.getElementById('options');
  optionsDiv.innerHTML = '';

  q.options.forEach((option, index) => {
    const div = document.createElement('div');
    div.className = 'option';
    div.textContent = option;
    div.onclick = () => selectAnswer(index);
    optionsDiv.appendChild(div);
  });

  document.getElementById('feedback').style.display = 'none';
  document.getElementById('nextBtn').style.display = 'none';
}

// Called when the user picks an answer
// Highlights correct/incorrect options and shows the explanation
function selectAnswer(selectedIndex) {
  const q = questions[currentQuestion];
  const options = document.querySelectorAll('.option');

  options.forEach((opt, i) => {
    opt.style.pointerEvents = 'none';
    if (i === q.answer) opt.classList.add('correct');
    if (i === selectedIndex && i !== q.answer) opt.classList.add('incorrect');
  });

  const feedback = document.getElementById('feedback');
  if (selectedIndex === q.answer) {
    score++;
    feedback.className = 'feedback correct';
    feedback.innerHTML = `Correct! ${q.explanation}`;
  } else {
    feedback.className = 'feedback incorrect';
    feedback.innerHTML = `Incorrect. ${q.explanation}`;
  }
  feedback.style.display = 'block';
  document.getElementById('nextBtn').style.display = 'block';
}

document.getElementById('nextBtn').onclick = () => {
  currentQuestion++;
  if (currentQuestion < questions.length) {
    loadQuestion();
  } else {
    document.querySelector('.quiz-card').innerHTML = `
      <div style="max-width: 520px; margin: 60px auto; background: #222226; border-radius: 16px; padding: 50px 40px; text-align: center; box-shadow: 0 8px 32px rgba(0,0,0,0.6);">

  <h2 style="color: #00d4ff; font-size: 32px; margin-bottom: 16px;">Quiz Complete!</h2>
  
  <p style="font-size: 42px; font-weight: bold; margin: 20px 0; color: #00d4ff;">
    Your score: <strong>${score} / ${questions.length}</strong>
  </p>
  
  <p style="font-size: 18px; color: #888; margin-bottom: 40px; line-height: 1.5;">
    ${score === questions.length 
      ? "Excellent! You mastered this topic." 
      : "Good effort! Keep practicing."}
  </p>

  <!-- Button styled exactly like "Start Lesson" on dashboard -->
  <a href="Dashboard2.php?complete_lesson=1" 
     class="start-btn" 
     style="display: inline-block; width: auto; min-width: 280px; padding: 16px 40px; font-size: 18px; font-weight: bold;">
    Finish & Return to Dashboard
  </a>

</div>
    `;
  }
};

loadQuestion();
</script>

</body>
</html>