<?php
include 'auth_check.php';
include 'connect.php';

$user_id = $_SESSION['user_id'];

// This file doubles as the score submission endpoint
// When the game ends, JS sends a POST here with the score data
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_score'])) {
    $score = max(0, (int)($_POST['score'] ?? 0));
    $wave  = max(0, (int)($_POST['wave']  ?? 0));
    $won   = !empty($_POST['won']) ? 1 : 0;

    // Losing still earns half points — felt fairer than earning nothing
    $points_earned = $won ? $score : (int)($score / 2);

    $stmt = $conn->prepare(
        "UPDATE user_progress
            SET total_points = total_points + ?,
                last_updated = NOW()
          WHERE user_id = ?"
    );
    $stmt->bind_param("ii", $points_earned, $user_id);
    $stmt->execute();
    $stmt->close();

    try {
        $stmt = $conn->prepare(
            "INSERT INTO game_history (user_id, game_type, score, waves_completed, won, played_at)
             VALUES (?, 'math_defense', ?, ?, ?, NOW())"
        );
        if ($stmt) {
            $stmt->bind_param("iiii", $user_id, $score, $wave, $won);
            $stmt->execute();
            $stmt->close();
        }
    } catch (Throwable $e) {
    }

    echo json_encode(['success' => true, 'points_earned' => $points_earned]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>XUEN – Math Defense</title>

  <style>
    :root {
      --bg: #1a1a1a;
      --card: #222226;
      --accent: #00d4ff;
      --purple: #a855f7;
      --gold: #facc15;
      --danger: #ef4444;
      --success: #22c55e;
      --gray: #888;
      --border: #333;
    }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: system-ui, -apple-system, sans-serif; background: var(--bg); color: #e0e0e0; min-height: 100vh; }
    .app { display: flex; min-height: 100vh; }

    .sidebar {
      width: 240px; background: #111; padding: 24px 16px;
      border-right: 1px solid var(--border); flex-shrink: 0;
      display: flex; flex-direction: column;
    }
    .logo { font-size: 28px; font-weight: bold; color: var(--accent); margin-bottom: 48px; text-align: center; letter-spacing: 2px; }
    .nav { display: flex; flex-direction: column; gap: 12px; flex: 1; }
    .nav-item {
      display: flex; align-items: center; gap: 12px;
      padding: 12px 16px; color: var(--gray); text-decoration: none;
      border-radius: 10px; transition: all 0.2s;
    }
    .nav-item:hover, .nav-item.active { background: #2a2a2a; color: white; }
    .nav-item i { width: 24px; text-align: center; }
    .sidebar-bottom { margin-top: auto; padding-top: 32px; }

    .main { flex: 1; padding: 28px; display: flex; gap: 24px; }

    .game-col { flex: 1; min-width: 0; display: flex; flex-direction: column; }
    .side-col { width: 340px; display: flex; flex-direction: column; gap: 16px; }

    .hud {
      display: flex; justify-content: space-between; align-items: center;
      padding: 14px 20px; background: var(--card);
      border: 1px solid var(--border); border-radius: 12px; margin-bottom: 12px;
      font-size: 15px;
    }
    .hud span { color: var(--gray); margin-right: 4px; }
    .hud strong { font-size: 18px; }

    #gameCanvas {
      width: 100%; aspect-ratio: 16 / 9;
      max-height: calc(100vh - 220px);
      background: #0f1419; border-radius: 12px;
      border: 1px solid var(--border); display: block; cursor: crosshair;
      object-fit: contain;
    }

    .controls {
      display: grid; grid-template-columns: repeat(4, 1fr);
      gap: 10px; margin-top: 14px;
    }
    .ctrl-btn {
      padding: 14px 10px; border: 1px solid var(--border); background: var(--card);
      color: white; border-radius: 10px; cursor: pointer; font-weight: 600;
      font-size: 14px; transition: all 0.15s;
    }
    .ctrl-btn:hover { background: #2a2a2f; }
    .ctrl-btn.selected { border-color: var(--accent); box-shadow: 0 0 0 2px rgba(0,212,255,0.25); }
    .ctrl-btn.start { background: var(--success); color: black; border-color: var(--success); }
    .ctrl-btn.start:hover { background: #16a34a; }
    .ctrl-btn .cost { display: block; color: var(--gold); font-size: 12px; margin-top: 2px; }

    .tip {
      margin-top: 10px; color: var(--gray); font-size: 13px; text-align: center;
    }

    .card-box {
      background: var(--card); border: 1px solid var(--border);
      border-radius: 12px; padding: 18px;
    }
    .card-title {
      display: flex; justify-content: space-between; align-items: center;
      margin-bottom: 12px; font-size: 15px; color: var(--purple); font-weight: 600;
    }
    .streak-badge {
      background: #4c1d95; color: white; padding: 3px 10px;
      border-radius: 999px; font-size: 12px;
    }
    .question {
      font-size: 28px; font-weight: bold; text-align: center;
      margin: 18px 0; color: white;
    }
    .options { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
    .option-btn {
      padding: 16px; background: #4c1d95; border: none;
      border-radius: 10px; color: white; font-size: 18px; font-weight: 600;
      cursor: pointer; transition: all 0.15s;
    }
    .option-btn:hover { background: #6d28d9; }
    .option-btn.correct { background: var(--success); color: black; }
    .option-btn.wrong   { background: var(--danger); }

    .info-card {
      background: var(--card); border: 1px solid var(--border);
      border-radius: 12px; padding: 14px; font-size: 13px;
    }
    .info-card h4 { color: var(--accent); margin-bottom: 8px; font-size: 14px; }
    .info-row { display: flex; justify-content: space-between; padding: 4px 0; color: var(--gray); }
    .info-row strong { color: white; }

    .overlay {
      position: fixed; inset: 0; background: rgba(0,0,0,0.85);
      display: none; align-items: center; justify-content: center; z-index: 100;
    }
    .overlay.show { display: flex; }
    .overlay-card {
      background: var(--card); padding: 40px; border-radius: 16px;
      text-align: center; max-width: 420px; border: 1px solid var(--border);
    }
    .overlay-card h2 { font-size: 36px; margin-bottom: 16px; }
    .overlay-card .result-won  { color: var(--success); }
    .overlay-card .result-lost { color: var(--danger); }
    .overlay-card p { color: var(--gray); margin-bottom: 20px; line-height: 1.5; }
    .overlay-card .big-score {
      font-size: 48px; color: var(--accent); font-weight: bold; margin: 16px 0;
    }
    .overlay-card button {
      background: var(--accent); color: black; border: none;
      padding: 14px 32px; border-radius: 10px; font-weight: bold;
      cursor: pointer; margin: 4px;
    }
    .overlay-card a {
      display: inline-block; background: #333; color: white; text-decoration: none;
      padding: 14px 32px; border-radius: 10px; font-weight: bold; margin: 4px;
    }

    @media (max-width: 1100px) {
      .main { flex-direction: column; }
      .side-col { width: 100%; }
    }
  </style>
</head>
<body>

<div class="app">
  <aside class="sidebar">
    <div class="logo">XUEN</div>
    <nav class="nav">
      <a href="Dashboard2.php"  class="nav-item"><i class="fas fa-th-large"></i> Dashboard</a>
      <a href="Curriculum.php"  class="nav-item"><i class="fas fa-book"></i> Curriculum</a>
      <a href="Flashcards.php"  class="nav-item"><i class="fas fa-clone"></i> Flashcards</a>
      <a href="Math_Defense.php" class="nav-item active"><i class="fas fa-shield-alt"></i> Math Defense</a>
      <a href="Workspace.php"   class="nav-item"><i class="fas fa-tasks"></i> Workspace</a>
      <a href="Profile.php"     class="nav-item"><i class="fas fa-user"></i> Profile</a>
    </nav>
    <div class="sidebar-bottom">
      <a href="Support.php" class="nav-item"><i class="fas fa-question-circle"></i> Support</a>
      <a href="Index.php"   class="nav-item"><i class="fas fa-sign-out-alt"></i> Log out</a>
    </div>
  </aside>

  <main class="main">
    <div class="game-col">
      <div class="hud">
        <div><span>Wave</span> <strong id="waveNum">1</strong>/10</div>
        <div><span>Lives</span> <strong id="lives" style="color:var(--danger)">20</strong></div>
        <div><span>Cash</span> <strong id="cash" style="color:var(--gold)">100</strong></div>
        <div><span>Score</span> <strong id="score">0</strong></div>
      </div>

      <canvas id="gameCanvas" width="1280" height="720"></canvas>

      <div class="controls">
        <button class="ctrl-btn" id="towerBlaster">
          <i class="fas fa-bullseye"></i> Blaster
          <span class="cost">✦ 50</span>
        </button>
        <button class="ctrl-btn" id="towerRailgun">
          <i class="fas fa-bolt"></i> Railgun
          <span class="cost">✦ 120</span>
        </button>
        <button class="ctrl-btn" id="towerCryo">
          <i class="fas fa-snowflake"></i> Cryo-Beam
          <span class="cost">✦ 80</span>
        </button>
        <button class="ctrl-btn start" id="startWave">
          <i class="fas fa-play"></i> Start Wave
        </button>
      </div>

      <div class="tip">
        <i class="fas fa-info-circle"></i>
        Select a tower then click an open area (not on the path) to place. Answer math correctly to earn cash.
      </div>
    </div>

    <div class="side-col">
      <div class="card-box">
        <div class="card-title">
          <span><i class="fas fa-bolt"></i> Quick Math</span>
          <span class="streak-badge" id="streakDisplay">Streak: 0</span>
        </div>
        <div class="question" id="question">7 × 8 = ?</div>
        <div class="options" id="options"></div>
      </div>

      <div class="info-card">
        <h4>Rewards</h4>
        <div class="info-row">Correct answer <strong>+10 ✦</strong></div>
        <div class="info-row">Streak of 3 <strong>+5 bonus</strong></div>
        <div class="info-row">Enemy killed <strong>+5 ✦</strong></div>
        <div class="info-row">Wave complete <strong>+30+ ✦</strong></div>
      </div>

      <div class="info-card">
        <h4>Towers</h4>
        <div class="info-row">Blaster — fast, low damage</div>
        <div class="info-row">Railgun — long range, heavy damage</div>
        <div class="info-row">Cryo-Beam — slows enemies 50%</div>
      </div>
    </div>
  </main>
</div>

<!-- Game Over Overlay -->
<div class="overlay" id="overlay">
  <div class="overlay-card">
    <h2 id="overlayTitle">GAME OVER</h2>
    <p id="overlayMessage">You survived 3 waves.</p>
    <div class="big-score" id="overlayScore">0</div>
    <p id="pointsEarned" style="color: var(--accent);">+0 points added to your profile</p>
    <button onclick="location.reload()">Play Again</button>
    <a href="Dashboard2.php">Back to Dashboard</a>
  </div>
</div>

<script>
const canvas = document.getElementById('gameCanvas');
const ctx = canvas.getContext('2d');
const W = canvas.width, H = canvas.height; // 1280 x 720

// The path enemies follow — 10 waypoints that form a snaking route across the map
// Enemies walk in order from index 0 to the last point, then they breach the base
const path = [
  {x: 0,   y: 120},
  {x: 280, y: 120},
  {x: 280, y: 350},
  {x: 620, y: 350},
  {x: 620, y: 150},
  {x: 980, y: 150},
  {x: 980, y: 560},
  {x: 450, y: 560},
  {x: 450, y: 420},
  {x: 1280,y: 420}
];

// Tower stats — cost, range (pixels), damage per hit, fire rate (frames between shots)
// Cryo has the 'slow' property which halves an enemy's speed for 45 frames on hit
const towerTypes = {
  blaster: {cost: 50,  range: 110, damage: 10, fireRate: 40, color: '#00d4ff', name: 'Blaster'},
  railgun: {cost: 120, range: 190, damage: 35, fireRate: 95, color: '#a855f7', name: 'Railgun'},
  cryo:    {cost: 80,  range: 95,  damage: 4,  fireRate: 28, color: '#60a5fa', name: 'Cryo',    slow: 0.5}
};

// Everything that changes during a game lives in this one object
// Makes it easy to reset — just replace state with default values
const state = {
  wave: 1, lives: 20, cash: 100, score: 0, streak: 0,
  enemies: [], towers: [], projectiles: [],
  waveActive: false, waveQueue: [], spawnTimer: 0,
  selectedTower: null, answer: 0, gameOver: false,
  particles: []
};

// Shortest distance from point p to a line segment (a → b)
// Clamps the projection so we don't measure past the ends of the segment
function distToSeg(p, a, b) {
  const dx = b.x - a.x, dy = b.y - a.y;
  const len2 = dx*dx + dy*dy;
  if (len2 === 0) return Math.hypot(p.x - a.x, p.y - a.y);
  const t = Math.max(0, Math.min(1, ((p.x-a.x)*dx + (p.y-a.y)*dy) / len2));
  const px = a.x + t*dx, py = a.y + t*dy;
  return Math.hypot(p.x - px, p.y - py);
}
// Returns true if the point is too close to the enemy path
// Used to stop towers being placed where enemies walk
function onPath(p, margin = 32) {
  for (let i = 0; i < path.length - 1; i++) {
    if (distToSeg(p, path[i], path[i+1]) < margin) return true;
  }
  return false;
}
// Returns true if the point is too close to an already placed tower
// Stops you stacking two towers on top of each other
function overlapsTower(p, r = 24) {
  return state.towers.some(t => Math.hypot(t.x - p.x, t.y - p.y) < r);
}

// Create a new enemy and spawn it at the start of the path
// baseSpeed is kept separately so Cryo can halve speed without losing the original value
function makeEnemy(hp, speed) {
  return {
    x: path[0].x, y: path[0].y,
    hp, maxHp: hp, speed, baseSpeed: speed,
    seg: 0,   // which path segment the enemy is currently on
    slowT: 0, // countdown timer for the Cryo slow effect
    dead: false
  };
}
// Triggered when the player clicks Start Wave
// Calculates how many enemies to send and how tough they are based on the current wave
function startWave() {
  if (state.waveActive || state.gameOver) return;
  const n   = 5 + state.wave * 2;  // more enemies each wave
  const hp  = 30 + state.wave * 18; // enemies get tankier each wave
  const sp  = 0.7 + state.wave * 0.09; // and a bit faster too
  state.waveQueue = [];
  for (let i = 0; i < n; i++) state.waveQueue.push({hp, speed: sp});
  state.waveActive = true;
  state.spawnTimer = 0;
  document.getElementById('startWave').style.opacity = '0.5'; // grey it out until the wave ends
}
// Move an enemy one step along the path, applying slow if hit by Cryo-Beam
function moveEnemy(e) {
  if (e.seg >= path.length - 1) return;
  const target = path[e.seg + 1];
  const dx = target.x - e.x, dy = target.y - e.y;
  const d = Math.hypot(dx, dy);
  const sp = e.slowT > 0 ? e.baseSpeed * 0.5 : e.baseSpeed;
  if (d < sp) {
    e.seg++;
  } else {
    e.x += (dx / d) * sp;
    e.y += (dy / d) * sp;
  }
  if (e.slowT > 0) e.slowT--;
}

// Target the enemy furthest along the path within this tower's range
function fireTower(t) {
  if (t.cooldown > 0) { t.cooldown--; return; }
  let target = null, bestSeg = -1;
  for (const e of state.enemies) {
    if (e.hp <= 0) continue;
    const d = Math.hypot(e.x - t.x, e.y - t.y);
    if (d < t.range && e.seg > bestSeg) { bestSeg = e.seg; target = e; }
  }
  if (!target) return;
  state.projectiles.push({
    x: t.x, y: t.y, target,
    damage: t.damage, color: t.color, slow: t.slow || 0
  });
  t.cooldown = t.fireRate;
}

// Move a projectile towards its target and deal damage on contact
function updateProjectile(p) {
  if (!p.target || p.target.hp <= 0) return true;
  const dx = p.target.x - p.x, dy = p.target.y - p.y;
  const d = Math.hypot(dx, dy);
  if (d < 8) {
    p.target.hp -= p.damage;
    if (p.slow) p.target.slowT = 45;
    if (p.target.hp <= 0 && !p.target.dead) {
      p.target.dead = true;
      state.cash  += 5;
      state.score += 10;
      spawnParticles(p.target.x, p.target.y, p.color);
    }
    return true;
  }
  p.x += (dx / d) * 7;
  p.y += (dy / d) * 7;
  return false;
}

// Burst of 8 small particles when an enemy dies — purely visual, no gameplay effect
function spawnParticles(x, y, color) {
  for (let i = 0; i < 8; i++) {
    state.particles.push({
      x, y,
      vx: (Math.random() - 0.5) * 4,
      vy: (Math.random() - 0.5) * 4,
      life: 20, color // life counts down each frame and fades the alpha out
    });
  }
}

// Redraws the entire canvas every frame
// Background → path → tower previews → towers → enemies → projectiles → particles
function draw() {
  ctx.clearRect(0, 0, W, H);

  // Dark background with a subtle grid
  ctx.fillStyle = '#0f1419';
  ctx.fillRect(0, 0, W, H);
  ctx.strokeStyle = '#1a2230';
  ctx.lineWidth = 1;
  for (let x = 0; x < W; x += 40) {
    ctx.beginPath(); ctx.moveTo(x, 0); ctx.lineTo(x, H); ctx.stroke();
  }
  for (let y = 0; y < H; y += 40) {
    ctx.beginPath(); ctx.moveTo(0, y); ctx.lineTo(W, y); ctx.stroke();
  }

  // Draw the path in two passes — thick fill first, then a dashed centre line on top
  ctx.strokeStyle = '#2a3444';
  ctx.lineWidth = 52;
  ctx.lineCap = 'round';
  ctx.lineJoin = 'round';
  ctx.beginPath();
  ctx.moveTo(path[0].x, path[0].y);
  for (let i = 1; i < path.length; i++) ctx.lineTo(path[i].x, path[i].y);
  ctx.stroke();

  ctx.strokeStyle = '#3a4a60';
  ctx.lineWidth = 2;
  ctx.setLineDash([10, 8]);
  ctx.beginPath();
  ctx.moveTo(path[0].x, path[0].y);
  for (let i = 1; i < path.length; i++) ctx.lineTo(path[i].x, path[i].y);
  ctx.stroke();
  ctx.setLineDash([]);

  // Show a range preview circle and tower dot while the player is hovering
  // Green = valid spot, red = can't place here (on path, overlapping, or not enough cash)
  if (state.selectedTower && state.mouseX !== undefined) {
    const type = towerTypes[state.selectedTower];
    const valid = !onPath({x: state.mouseX, y: state.mouseY}) &&
                  !overlapsTower({x: state.mouseX, y: state.mouseY}) &&
                  state.cash >= type.cost;
    ctx.fillStyle = valid ? type.color + '40' : '#ef444440'; // 40 = 25% opacity hex
    ctx.beginPath();
    ctx.arc(state.mouseX, state.mouseY, type.range, 0, Math.PI * 2);
    ctx.fill();
    ctx.fillStyle = valid ? type.color : '#ef4444';
    ctx.beginPath();
    ctx.arc(state.mouseX, state.mouseY, 14, 0, Math.PI * 2);
    ctx.fill();
  }

  for (const t of state.towers) {
    ctx.fillStyle = t.color;
    ctx.beginPath();
    ctx.arc(t.x, t.y, 14, 0, Math.PI * 2);
    ctx.fill();
    ctx.strokeStyle = '#000';
    ctx.lineWidth = 2;
    ctx.stroke();
  }

  // Draw each enemy — blue tint when slowed, red when normal
  // HP bar above each enemy shrinks as they take damage
  for (const e of state.enemies) {
    if (e.hp <= 0) continue;
    ctx.fillStyle = e.slowT > 0 ? '#60a5fa' : '#ef4444';
    ctx.beginPath();
    ctx.arc(e.x, e.y, 12, 0, Math.PI * 2);
    ctx.fill();
    ctx.strokeStyle = '#000';
    ctx.lineWidth = 2;
    ctx.stroke();
    const barW = 26;
    ctx.fillStyle = '#2a2a2a';
    ctx.fillRect(e.x - barW/2, e.y - 22, barW, 4);
    ctx.fillStyle = '#22c55e';
    ctx.fillRect(e.x - barW/2, e.y - 22, barW * (e.hp / e.maxHp), 4);
  }

  for (const p of state.projectiles) {
    ctx.fillStyle = p.color;
    ctx.beginPath();
    ctx.arc(p.x, p.y, 5, 0, Math.PI * 2);
    ctx.fill();
  }

  for (const p of state.particles) {
    ctx.fillStyle = p.color;
    ctx.globalAlpha = p.life / 20;
    ctx.beginPath();
    ctx.arc(p.x, p.y, 3, 0, Math.PI * 2);
    ctx.fill();
  }
  ctx.globalAlpha = 1;
}

// Main game loop — runs every frame (60fps via setInterval)
// Order: spawn → move → tower fire → projectiles → particles → wave clear check → draw
function update() {
  if (state.gameOver) return;

  // Drip enemies out of the queue every 35 frames (~half a second gap between spawns)
  if (state.waveActive) {
    state.spawnTimer++;
    if (state.waveQueue.length > 0 && state.spawnTimer > 35) {
      const spec = state.waveQueue.shift();
      state.enemies.push(makeEnemy(spec.hp, spec.speed));
      state.spawnTimer = 0;
    }
  }

  // Move each enemy and check if it reached the end of the path
  for (const e of state.enemies) {
    moveEnemy(e);
    if (e.seg >= path.length - 1 && e.hp > 0) {
      e.hp = 0; e.dead = true;
      state.lives--;
      if (state.lives <= 0) { endGame(false); return; }
    }
  }
  state.enemies = state.enemies.filter(e => e.hp > 0); // remove dead enemies

  for (const t of state.towers) fireTower(t);

  state.projectiles = state.projectiles.filter(p => !updateProjectile(p));

  // Animate particles and remove any that have faded out
  for (const p of state.particles) { p.x += p.vx; p.y += p.vy; p.life--; }
  state.particles = state.particles.filter(p => p.life > 0);

  // Wave complete — give bonus cash and either start next wave or end the game
  if (state.waveActive && state.waveQueue.length === 0 && state.enemies.length === 0) {
    state.waveActive = false;
    const bonus = 30 + state.wave * 5;
    state.cash += bonus;
    if (state.wave >= 10) { endGame(true); return; }
    state.wave++;
    document.getElementById('startWave').style.opacity = '1';
  }

  draw();
  updateUI();
}

function updateUI() {
  document.getElementById('waveNum').textContent = state.wave;
  document.getElementById('lives').textContent   = state.lives;
  document.getElementById('cash').textContent    = state.cash;
  document.getElementById('score').textContent   = state.score;
  document.getElementById('streakDisplay').textContent = 'Streak: ' + state.streak;
}

// Called when the player wins or loses — shows result overlay and saves score to DB
function endGame(won) {
  state.gameOver = true;
  const overlay = document.getElementById('overlay');
  const title = document.getElementById('overlayTitle');
  const msg = document.getElementById('overlayMessage');
  const sc = document.getElementById('overlayScore');
  const pe = document.getElementById('pointsEarned');

  if (won) {
    title.textContent = 'VICTORY!';
    title.className = 'result-won';
    msg.textContent = 'You defended all 10 waves. Your grades are safe.';
  } else {
    title.textContent = 'GAME OVER';
    title.className = 'result-lost';
    msg.textContent = 'The enemies breached your defenses at wave ' + state.wave + '.';
  }
  sc.textContent = state.score;

  const body = new URLSearchParams();
  body.append('submit_score', '1');
  body.append('score', state.score);
  body.append('wave', state.wave);
  body.append('won', won ? '1' : '0');

  // Submit the score asynchronously so the overlay can show right away
  fetch('Math_Defense.php', { method: 'POST', body })
    .then(r => r.json())
    .then(d => {
      if (d && d.success) {
        pe.textContent = '+' + d.points_earned + ' points added to your profile';
      }
    })
    .catch(() => { pe.textContent = ''; });

  overlay.classList.add('show');
}

canvas.addEventListener('mousemove', (ev) => {
  const rect = canvas.getBoundingClientRect();
  state.mouseX = (ev.clientX - rect.left) * (W / rect.width);
  state.mouseY = (ev.clientY - rect.top)  * (H / rect.height);
});
canvas.addEventListener('mouseleave', () => {
  state.mouseX = undefined; state.mouseY = undefined;
});

// Place a tower when the player clicks the canvas
// The coordinates need scaling because the canvas CSS size != the internal resolution
canvas.addEventListener('click', (ev) => {
  if (state.gameOver || !state.selectedTower) return;
  const rect = canvas.getBoundingClientRect();
  const x = (ev.clientX - rect.left) * (W / rect.width);
  const y = (ev.clientY - rect.top)  * (H / rect.height);
  const pos = {x, y};
  if (onPath(pos) || overlapsTower(pos)) return; // can't place here
  const type = towerTypes[state.selectedTower];
  if (state.cash < type.cost) return; // can't afford it
  state.cash -= type.cost;
  state.towers.push({...type, x, y, cooldown: 0});
  updateUI();
});

// Clicking a tower button selects it — clicking the same one again deselects it
function bindTowerBtn(btnId, key) {
  document.getElementById(btnId).addEventListener('click', () => {
    state.selectedTower = (state.selectedTower === key) ? null : key;
    ['towerBlaster', 'towerRailgun', 'towerCryo'].forEach(id =>
      document.getElementById(id).classList.remove('selected')
    );
    if (state.selectedTower) document.getElementById(btnId).classList.add('selected');
  });
}
bindTowerBtn('towerBlaster', 'blaster');
bindTowerBtn('towerRailgun', 'railgun');
bindTowerBtn('towerCryo',    'cryo');

document.getElementById('startWave').addEventListener('click', startWave);

// Generate a new multiplication question with 4 options (1 correct, 3 wrong)
// Wrong answers are close to the real answer so it's not too easy to guess
function newQuestion() {
  const a = 2 + Math.floor(Math.random() * 11); // 2–12
  const b = 2 + Math.floor(Math.random() * 11);
  state.answer = a * b;
  document.getElementById('question').textContent = a + ' × ' + b + ' = ?';

  const opts = [state.answer];
  while (opts.length < 4) {
    const w = state.answer + Math.floor(Math.random() * 21) - 10; // within ±10 of correct
    if (w > 0 && !opts.includes(w)) opts.push(w);
  }
  opts.sort(() => Math.random() - 0.5); // shuffle so correct isn't always first

  const box = document.getElementById('options');
  box.innerHTML = '';
  opts.forEach(v => {
    const btn = document.createElement('button');
    btn.className = 'option-btn';
    btn.textContent = v;
    btn.onclick = () => answerQuestion(v, btn);
    box.appendChild(btn);
  });
}

// Called when the player picks an answer
// Lock all buttons immediately so they can't click twice while the next question loads
function answerQuestion(selected, btn) {
  if (state.gameOver) return;
  const allBtns = document.querySelectorAll('.option-btn');
  allBtns.forEach(b => b.style.pointerEvents = 'none');

  if (selected === state.answer) {
    btn.classList.add('correct');
    state.cash   += 10;
    state.streak += 1;
    state.score  += 2;
    if (state.streak % 3 === 0) state.cash += 5; // bonus for keeping a streak going
  } else {
    btn.classList.add('wrong');
    allBtns.forEach(b => {
      if (parseInt(b.textContent) === state.answer) b.classList.add('correct'); // show the right answer
    });
    state.streak = 0; // reset streak on a wrong answer
  }
  updateUI();
  setTimeout(newQuestion, 650); // short pause before loading the next question
}
newQuestion();

updateUI();
// Run the game loop at 60fps
setInterval(update, 1000 / 60);
</script>

</body>
</html>