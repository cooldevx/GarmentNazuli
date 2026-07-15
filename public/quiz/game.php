<?php
/**
 * Quiz Mini Game — Subway Surfers Style
 * Hanya mendukung multiple_choice dan true_false
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/StudentMiddleware.php';
require_once APP_PATH . '/models/Quiz.php';
require_once APP_PATH . '/models/Question.php';

StudentMiddleware::check();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$quiz = Quiz::find($id);

if (!$quiz || !$quiz['is_published']) {
    setFlash('danger', 'Kuis tidak ditemukan atau belum tersedia.');
    redirect('/public/quiz/history.php');
}

$user = currentUser();
$attemptCount = Quiz::getAttemptCount($id, $user['id']);
$maxAttempts = $quiz['max_attempts'] ?? 3;

if (Quiz::hasPassed($id, $user['id'])) {
    setFlash('success', 'Selamat! Anda telah lulus kuis ini.');
    redirect('/public/quiz/history.php');
}

if ($maxAttempts > 0 && $attemptCount >= $maxAttempts) {
    setFlash('danger', "Anda telah mencapai batas maksimal percobaan ($maxAttempts kali).");
    redirect('/public/quiz/history.php');
}

$allQuestions = Question::byQuiz($id);
// Filter hanya multiple_choice dan true_false
$questions = array_values(array_filter($allQuestions, function($q) {
    return in_array($q['question_type'], ['multiple_choice', 'true_false']);
}));

if (empty($questions)) {
    setFlash('warning', 'Kuis ini belum memiliki soal yang kompatibel dengan mode game.');
    redirect('/public/quiz/history.php');
}

// Encode questions for JS
$questionsJson = json_encode(array_map(function($q) {
    $opts = [];
    if ($q['question_type'] === 'true_false') {
        $opts = [
            ['key' => 'A', 'text' => 'BENAR'],
            ['key' => 'B', 'text' => 'SALAH'],
        ];
    } else {
        foreach (['A','B','C','D'] as $k) {
            $col = 'option_' . strtolower($k);
            if (!empty($q[$col])) {
                $opts[] = ['key' => $k, 'text' => $q[$col]];
            }
        }
    }
    return [
        'id'      => $q['id'],
        'text'    => $q['question_text'],
        'type'    => $q['question_type'],
        'options' => $opts,
        'points'  => intval($q['points'] ?? 10),
        'correct' => strtoupper($q['correct_answer'] ?? ''),
    ];
}, $questions));

$csrfToken = csrfToken();
$appUrl    = APP_URL;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
<title>🎮 <?= htmlspecialchars($quiz['title']) ?> — Mini Game</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@700;800;900&family=Inter:wght@400;600&display=swap" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  html, body { width: 100%; height: 100%; overflow: hidden; background: #0d0d1a; font-family: 'Nunito', sans-serif; }

  #game-canvas { display: block; position: fixed; top: 0; left: 0; width: 100%; height: 100%; }

  /* ───── HUD Overlay ───── */
  #hud {
    position: fixed; top: 0; left: 0; width: 100%; pointer-events: none;
    z-index: 10; padding: 14px 20px;
    display: flex; align-items: center; gap: 16px;
    background: linear-gradient(to bottom, rgba(0,0,0,0.6) 0%, transparent 100%);
  }
  #hud-score {
    background: rgba(255,220,0,0.15); border: 2px solid #ffdc00;
    border-radius: 50px; padding: 6px 18px;
    font-size: 20px; font-weight: 900; color: #ffdc00;
    display: flex; align-items: center; gap: 6px;
    text-shadow: 0 2px 8px rgba(0,0,0,0.5);
  }

  #hud-progress {
    margin-left: auto; background: rgba(255,255,255,0.15);
    border-radius: 50px; padding: 6px 16px;
    font-size: 14px; font-weight: 700; color: #fff;
    display: flex; align-items: center; gap: 6px;
  }
  #hud-progress-bar-wrap {
    width: 80px; height: 8px; background: rgba(255,255,255,0.2);
    border-radius: 10px; overflow: hidden;
  }
  #hud-progress-bar { height: 100%; background: #6cf; border-radius: 10px; transition: width 0.5s; }
  
  #hud-timer {
    position: absolute; left: 50%; transform: translateX(-50%);
    background: rgba(0, 0, 0, 0.7); border: 2px solid #38bdf8;
    border-radius: 50px; padding: 6px 20px;
    font-size: 18px; font-weight: 900; color: #fff;
    text-shadow: 0 2px 4px rgba(0,0,0,0.8);
    display: flex; align-items: center; gap: 8px;
    transition: all 0.3s;
  }
  #hud-timer.urgent { border-color: #ff4466; color: #ff4466; animation: pulse 0.5s infinite; }

  @keyframes pulse { 0% { transform: translateX(-50%) scale(1); } 50% { transform: translateX(-50%) scale(1.1); } 100% { transform: translateX(-50%) scale(1); } }

  /* ───── Question Banner ───── */
  #question-banner {
    position: fixed; top: 70px; left: 50%; transform: translateX(-50%);
    z-index: 11; max-width: 760px; width: calc(100% - 32px);
    background: rgba(10, 10, 30, 0.88); backdrop-filter: blur(12px);
    border: 2px solid rgba(108, 204, 255, 0.5); border-radius: 16px;
    padding: 16px 24px; text-align: center;
    transition: opacity 0.3s, transform 0.3s;
    pointer-events: none;
  }
  #question-banner.hidden { opacity: 0; transform: translateX(-50%) translateY(-20px); }
  #question-tag {
    display: inline-block; background: #6cf; color: #000;
    font-size: 11px; font-weight: 800; letter-spacing: 1px;
    padding: 3px 10px; border-radius: 50px; margin-bottom: 8px; text-transform: uppercase;
  }
  #question-text {
    font-size: clamp(14px, 2.5vw, 19px); font-weight: 700; color: #fff; line-height: 1.4;
    font-family: 'Inter', sans-serif;
  }

  /* ───── Screens ───── */
  .screen {
    position: fixed; inset: 0; z-index: 20;
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    padding: 24px; text-align: center;
    transition: opacity 0.4s, visibility 0.4s;
  }
  .screen.hidden { opacity: 0; visibility: hidden; pointer-events: none; }

  /* Start Screen */
  #screen-start { background: linear-gradient(135deg, #0d0d2b 0%, #1a0a3a 50%, #0a1a35 100%); }
  .start-game-icon { font-size: 80px; margin-bottom: 16px; animation: float 3s ease-in-out infinite; }
  @keyframes float { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-16px)} }
  .start-title { font-size: clamp(22px,5vw,40px); font-weight: 900; color: #fff; margin-bottom: 8px;
    text-shadow: 0 0 30px rgba(108,204,255,0.5); }
  .start-quiz-name { font-size: clamp(14px,2.5vw,20px); color: #6cf; margin-bottom: 6px; font-weight: 700; }
  .start-meta { color: rgba(255,255,255,0.5); font-size: 14px; margin-bottom: 32px; }
  .start-meta span { margin: 0 8px; }
  .btn-start {
    background: linear-gradient(135deg, #6cf 0%, #38bdf8 100%);
    color: #000; font-size: 20px; font-weight: 900; padding: 16px 48px;
    border: none; border-radius: 50px; cursor: pointer;
    box-shadow: 0 8px 32px rgba(56,189,248,0.5);
    transition: transform 0.2s, box-shadow 0.2s; font-family: 'Nunito', sans-serif;
    letter-spacing: 0.5px;
  }
  .btn-start:hover { transform: scale(1.06); box-shadow: 0 12px 40px rgba(56,189,248,0.7); }
  .btn-start:active { transform: scale(0.97); }
  .start-tips { margin-top: 24px; color: rgba(255,255,255,0.4); font-size: 13px; }
  .start-tips .key {
    display: inline-block; background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2);
    border-radius: 6px; padding: 3px 8px; font-family: monospace; font-size: 12px;
  }

  /* Countdown */
  #screen-countdown { background: transparent; pointer-events: none; z-index: 19; }
  #countdown-num {
    font-size: clamp(80px,18vw,160px); font-weight: 900; color: #fff;
    text-shadow: 0 0 60px rgba(108,204,255,0.8), 0 0 120px rgba(108,204,255,0.4);
    animation: countPop 1s ease-out;
  }
  @keyframes countPop {
    0% { transform: scale(2); opacity: 0; }
    40% { transform: scale(0.95); opacity: 1; }
    80% { transform: scale(1.05); }
    100% { transform: scale(1); opacity: 1; }
  }

  /* Feedback */
  #screen-feedback { background: transparent; pointer-events: none; z-index: 18; }
  #feedback-emoji { font-size: 100px; animation: feedbackPop 0.5s cubic-bezier(0.34,1.56,0.64,1); }
  @keyframes feedbackPop { 0%{transform:scale(0) rotate(-10deg)} 100%{transform:scale(1) rotate(0)} }
  #feedback-text { font-size: clamp(24px,5vw,48px); font-weight: 900; color: #fff;
    text-shadow: 0 4px 20px rgba(0,0,0,0.5); margin-top: 12px; }
  #feedback-points { font-size: 24px; font-weight: 800; color: #ffdc00; margin-top: 8px;
    text-shadow: 0 0 20px rgba(255,220,0,0.5); }

  /* Game Over / Complete */
  #screen-end { background: linear-gradient(135deg, #0d0d2b 0%, #1a0a3a 60%, #0a1a35 100%); }
  .end-grade {
    font-size: clamp(60px,12vw,100px); font-weight: 900;
    background: linear-gradient(135deg, #ffdc00, #ff9900);
    -webkit-background-clip: text; -webkit-text-fill-color: transparent;
    text-shadow: none; margin-bottom: 8px;
    animation: gradeIn 0.8s cubic-bezier(0.34,1.56,0.64,1);
  }
  @keyframes gradeIn { 0%{transform:scale(0)} 100%{transform:scale(1)} }
  .end-title { font-size: clamp(20px,4vw,36px); font-weight: 900; color: #fff; margin-bottom: 4px; }
  .end-subtitle { color: rgba(255,255,255,0.6); font-size: 15px; margin-bottom: 28px; }
  .end-stats {
    display: flex; gap: 20px; justify-content: center; flex-wrap: wrap; margin-bottom: 28px;
  }
  .end-stat {
    background: rgba(255,255,255,0.07); border: 1px solid rgba(255,255,255,0.15);
    border-radius: 16px; padding: 16px 24px; min-width: 100px;
  }
  .end-stat-val { font-size: 28px; font-weight: 900; color: #fff; }
  .end-stat-lbl { font-size: 12px; color: rgba(255,255,255,0.5); font-weight: 600; margin-top: 4px; }
  .end-stars { font-size: 40px; margin-bottom: 24px; letter-spacing: 6px; }
  .end-btns { display: flex; gap: 12px; flex-wrap: wrap; justify-content: center; }
  .btn-end {
    font-family: 'Nunito', sans-serif; font-size: 16px; font-weight: 800;
    padding: 13px 32px; border-radius: 50px; cursor: pointer;
    border: none; transition: transform 0.2s, box-shadow 0.2s;
  }
  .btn-end:hover { transform: scale(1.05); }
  .btn-primary-end {
    background: linear-gradient(135deg, #6cf, #38bdf8);
    color: #000; box-shadow: 0 6px 24px rgba(56,189,248,0.5);
  }
  .btn-secondary-end {
    background: rgba(255,255,255,0.1); color: #fff;
    border: 1px solid rgba(255,255,255,0.2);
  }

  /* Particles overlay */
  #particles { position: fixed; inset: 0; pointer-events: none; z-index: 15; overflow: hidden; }
  .particle {
    position: absolute; border-radius: 50%;
    animation: particleFly 1.2s ease-out forwards;
  }
  @keyframes particleFly {
    0% { transform: translate(0,0) scale(1); opacity: 1; }
    100% { transform: translate(var(--tx), var(--ty)) scale(0); opacity: 0; }
  }

  /* Touch hints */
  #touch-hint {
    position: fixed; bottom: 24px; left: 50%; transform: translateX(-50%);
    z-index: 12; display: flex; gap: 12px; pointer-events: none;
    transition: opacity 0.5s;
  }
  .touch-btn {
    width: 56px; height: 56px; background: rgba(255,255,255,0.15);
    border: 2px solid rgba(255,255,255,0.3); border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 22px; backdrop-filter: blur(8px);
    pointer-events: all; cursor: pointer;
    transition: background 0.2s, transform 0.1s; user-select: none;
  }
  .touch-btn:active { background: rgba(255,255,255,0.3); transform: scale(0.9); }
  #touch-hint.hidden { opacity: 0; pointer-events: none; }
</style>
</head>
<body>

<!-- Canvas -->
<canvas id="game-canvas"></canvas>

<!-- HUD -->
<div id="hud">
  <div id="hud-score">🏆 <span id="score-val">0</span></div>

    
  <div id="hud-timer" class="hidden"></div>

  <div id="hud-progress">
    <span id="q-progress">0/<?= count($questions) ?></span>
    <div id="hud-progress-bar-wrap"><div id="hud-progress-bar" style="width:0%"></div></div>
  </div>
</div>

<!-- Question Banner -->
<div id="question-banner" class="hidden">
  <div id="question-tag">Pertanyaan</div>
  <div id="question-text"></div>
</div>

<!-- Particles -->
<div id="particles"></div>

<!-- Touch Controls -->
<div id="touch-hint" class="hidden">
  <div class="touch-btn" id="btn-left" title="Kiri">←</div>
  <div class="touch-btn" id="btn-right" title="Kanan">→</div>
</div>

<!-- ─── Screens ─── -->
<div class="screen" id="screen-start">
  <div class="start-game-icon">🎮</div>
  <div class="start-title">Kuis Mini Game</div>
  <div class="start-quiz-name"><?= htmlspecialchars($quiz['title']) ?></div>
  <div class="start-meta">
    <span>📚 <?= count($questions) ?> soal</span>
    <?php if ($quiz['time_limit']): ?>
    <span>⏱ <?= $quiz['time_limit'] ?> menit</span>
    <?php endif; ?>
  </div>
  <button class="btn-start" id="btn-start-game">▶ Mulai Bermain!</button>
  <div class="start-tips">
    Kendalikan karakter: <span class="key">←</span> <span class="key">→</span>
    atau klik pada jalur jawaban
  </div>
</div>

<div class="screen hidden" id="screen-countdown">
  <div id="countdown-num">3</div>
</div>

<div class="screen hidden" id="screen-feedback">
  <div id="feedback-emoji"></div>
  <div id="feedback-text"></div>
  <div id="feedback-points"></div>
</div>

<div class="screen hidden" id="screen-end">
  <div class="end-grade" id="end-grade">S</div>
  <div class="end-title" id="end-title">Selamat, Kamu Hebat!</div>
  <div class="end-subtitle" id="end-subtitle">Kuis selesai</div>
  <div class="end-stars" id="end-stars">⭐⭐⭐</div>
  <div class="end-stats">
    <div class="end-stat">
      <div class="end-stat-val" id="end-score">0</div>
      <div class="end-stat-lbl">Skor</div>
    </div>
    <div class="end-stat">
      <div class="end-stat-val" id="end-correct">0</div>
      <div class="end-stat-lbl">Benar</div>
    </div>
    <div class="end-stat">
      <div class="end-stat-val" id="end-wrong">0</div>
      <div class="end-stat-lbl">Salah</div>
    </div>
    <div class="end-stat">
      <div class="end-stat-val" id="end-pct">0%</div>
      <div class="end-stat-lbl">Akurasi</div>
    </div>
  </div>
  <div class="end-btns">
    <button class="btn-end btn-primary-end" id="btn-finish">Lihat Hasil Detail</button>
    <button class="btn-end btn-secondary-end" id="btn-home">Kembali ke Kuis</button>
  </div>
</div>

<script>
// ══════════════════════════════════════════
//  DATA FROM PHP
// ══════════════════════════════════════════
const QUIZ_ID    = <?= $id ?>;
const CSRF_TOKEN = <?= json_encode($csrfToken) ?>;
const APP_URL    = <?= json_encode($appUrl) ?>;
const TIME_LIMIT = <?= $quiz['time_limit'] ? intval($quiz['time_limit']) * 60 : 'null' ?>;

const READING_TIME_SEC = <?= intval($quiz['game_reading_time'] ?? 5) ?>;
const ANSWER_TIME_SEC  = <?= intval($quiz['game_answer_time'] ?? 10) ?>;

const QUESTIONS = <?= $questionsJson ?>;

// ══════════════════════════════════════════
//  CANVAS SETUP
// ══════════════════════════════════════════
const canvas = document.getElementById('game-canvas');
const ctx    = canvas.getContext('2d');

function resize() {
  canvas.width  = window.innerWidth;
  canvas.height = window.innerHeight;
}
resize();
window.addEventListener('resize', resize);

// ══════════════════════════════════════════
//  GAME STATE
// ══════════════════════════════════════════
const STATE = {
  IDLE: 'idle', COUNTDOWN: 'countdown',
  READING: 'reading', RUNNING: 'running', 
  ANSWERING: 'answering', RESOLVING: 'resolving',
  FEEDBACK: 'feedback', COMPLETE: 'complete', GAME_OVER: 'gameover'
};

let state       = STATE.IDLE;
let score       = 0;
let qIndex      = 0;
let answers     = [];   // {question_id, user_answer, is_correct, points, earned_points}
let resultId    = null;
let phaseInterval = null;

// Background scroll offsets
let bgScrollY   = 0;
let bgScrollY2  = 0;
let cloudX      = 0;
let roadScrollY = 0;

// Character
const CHAR = {
  lane: 1,        // 0=left, 1=center, 2=right
  targetLane: 1,
  x: 0,
  y: 0,
  animFrame: 0,
  animTimer: 0,
  fallAnim: 0,    // >0 = falling
  celebrateAnim: 0,
};

// Gates (answer panels)
const GATES = [];
let gatesActive = false;
let gatesSpeed  = 0;

// Flash overlay
let flashAlpha  = 0;
let flashColor  = '#00ff88';

// Clouds
const CLOUDS = Array.from({length: 6}, (_, i) => ({
  x: Math.random() * 2000, y: 40 + Math.random() * 120,
  w: 80 + Math.random() * 120, speed: 0.3 + Math.random() * 0.3,
  alpha: 0.4 + Math.random() * 0.3,
}));

// Trees/buildings on sides
const SIDE_ITEMS = Array.from({length: 12}, (_, i) => ({
  side: i % 2, // 0=left, 1=right
  y: (i / 12) * 3000,
  h: 40 + Math.random() * 80,
  color: ['#1a4a1a','#155215','#0f3b0f','#2d5a1b'][Math.floor(Math.random()*4)],
}));

// Time
let timeLeft    = TIME_LIMIT;
let timerActive = false;
let lastTime    = 0;
let raf         = null;

// ══════════════════════════════════════════
//  LANE GEOMETRY
// ══════════════════════════════════════════
function getRoadGeometry() {
  const W = canvas.width, H = canvas.height;
  const vpX = W / 2;
  const vpY = H * 0.32;
  const roadBotW = W * 0.82;
  const roadBotY = H * 0.92;
  return { vpX, vpY, roadBotW, roadBotY, W, H };
}

// Get lane center X at a given Y (perspective interpolation)
function laneXAtY(laneIdx, numLanes, yFraction) {
  const { vpX, vpY, roadBotW, roadBotY, H } = getRoadGeometry();
  const y = vpY + yFraction * (roadBotY - vpY);
  const halfW = (roadBotW / 2) * yFraction;
  let positions = [vpX];
  if (numLanes === 2) {
    positions = [vpX - halfW * 0.35, vpX + halfW * 0.35];
  } else if (numLanes === 4) {
    positions = [vpX - halfW * 0.65, vpX - halfW * 0.22, vpX + halfW * 0.22, vpX + halfW * 0.65];
  } else {
    positions = [vpX - halfW * 0.55, vpX, vpX + halfW * 0.55];
  }
  return positions[laneIdx] ?? vpX;
}

function characterYPx() {
  const { vpY, roadBotY } = getRoadGeometry();
  return vpY + 0.80 * (roadBotY - vpY);
}

// ══════════════════════════════════════════
//  DRAWING FUNCTIONS
// ══════════════════════════════════════════

function drawSky() {
  const { H, W } = getRoadGeometry();
  const grad = ctx.createLinearGradient(0, 0, 0, H * 0.6);
  grad.addColorStop(0, '#1a2a6c');
  grad.addColorStop(0.4, '#2d6a8a');
  grad.addColorStop(1, '#4aa3c4');
  ctx.fillStyle = grad;
  ctx.fillRect(0, 0, W, H * 0.6);
}

function drawClouds() {
  const { W, H } = getRoadGeometry();
  CLOUDS.forEach(c => {
    ctx.save();
    ctx.globalAlpha = c.alpha;
    ctx.fillStyle = '#e8f4ff';
    // Fluffy cloud shape
    const x = (c.x + cloudX * c.speed) % (W + 300) - 150;
    ctx.beginPath();
    ctx.arc(x,       c.y,      c.w * 0.4, 0, Math.PI*2);
    ctx.arc(x+c.w*0.3, c.y-8, c.w * 0.35, 0, Math.PI*2);
    ctx.arc(x+c.w*0.6, c.y,   c.w * 0.3,  0, Math.PI*2);
    ctx.fill();
    ctx.restore();
  });
}

function drawRoad() {
  const { vpX, vpY, roadBotW, roadBotY, W, H } = getRoadGeometry();

  // Grass sides
  const grad = ctx.createLinearGradient(0, vpY, 0, H);
  grad.addColorStop(0, '#2d7a1e');
  grad.addColorStop(1, '#1a4a10');
  ctx.fillStyle = grad;
  ctx.fillRect(0, vpY, W, H - vpY);

  // Road trapezoid
  const roadGrad = ctx.createLinearGradient(0, vpY, 0, roadBotY);
  roadGrad.addColorStop(0, '#3a3a3a');
  roadGrad.addColorStop(1, '#2a2a2a');
  ctx.beginPath();
  ctx.moveTo(vpX - 2, vpY);
  ctx.lineTo(vpX + 2, vpY);
  ctx.lineTo(vpX + roadBotW/2, roadBotY);
  ctx.lineTo(vpX - roadBotW/2, roadBotY);
  ctx.closePath();
  ctx.fillStyle = roadGrad;
  ctx.fill();

  // Road edge stripes (white)
  const drawEdge = (sign) => {
    ctx.beginPath();
    ctx.moveTo(vpX + sign * 2, vpY);
    ctx.lineTo(vpX + sign * (roadBotW/2), roadBotY);
    ctx.strokeStyle = '#fff';
    ctx.lineWidth = 4;
    ctx.setLineDash([]);
    ctx.stroke();
  };
  drawEdge(-1); drawEdge(1);

  // Lane dashes (scrolling)
  const numLanes = getCurrentQuestion() ? getCurrentQuestion().options.length : 3;
  for (let l = 0; l < numLanes - 1; l++) {
    const dashCount = 20;
    for (let d = 0; d < dashCount; d++) {
      const frac = ((d / dashCount) + (roadScrollY % 1000) / 1000) % 1;
      const y = vpY + frac * (roadBotY - vpY);
      const x = laneXAtY(l, numLanes, frac) * 0.5 + laneXAtY(l+1, numLanes, frac) * 0.5;
      const w = Math.max(2, frac * 3);
      const h = Math.max(8, frac * 22);
      ctx.fillStyle = 'rgba(255,255,255,0.5)';
      ctx.fillRect(x - w/2, y - h/2, w, h);
    }
  }

  // Side trees / buildings
  SIDE_ITEMS.forEach(item => {
    const scrolledY = ((item.y + bgScrollY) % (H + 400)) - 200;
    const frac = (scrolledY - vpY) / (roadBotY - vpY);
    if (frac < 0 || frac > 1.2) return;
    const scale = 0.3 + frac * 0.7;
    const x = item.side === 0
      ? vpX - roadBotW/2 * frac - 20 * scale
      : vpX + roadBotW/2 * frac + 20 * scale;
    const treeH = item.h * scale;
    const treeW = 18 * scale;

    // Trunk
    ctx.fillStyle = '#6b3a1f';
    ctx.fillRect(x - treeW*0.2, scrolledY - treeH*0.4, treeW*0.4, treeH*0.4);
    // Foliage
    ctx.fillStyle = item.color;
    ctx.beginPath();
    ctx.arc(x, scrolledY - treeH*0.5, treeW*0.8, 0, Math.PI*2);
    ctx.fill();
  });
}

// Gate colors per option
const GATE_COLORS = [
  { bg: 'rgba(56,189,248,0.88)', border: '#38bdf8', text: '#fff' }, // A - blue
  { bg: 'rgba(34,197,94,0.88)',  border: '#22c55e', text: '#fff' }, // B - green
  { bg: 'rgba(251,146,60,0.88)', border: '#fb923c', text: '#fff' }, // C - orange
  { bg: 'rgba(217,70,239,0.88)', border: '#d946ef', text: '#fff' }, // D - purple
];

function drawGates() {
  const { vpX, vpY, roadBotW, roadBotY, H } = getRoadGeometry();
  const q = getCurrentQuestion();
  if (!q) return;
  const numLanes = q.options.length;

  GATES.forEach((gate, i) => {
    if (gate.dead) return;
    const frac = Math.max(0, Math.min(1, gate.yFrac));
    const x = laneXAtY(gate.laneIdx, numLanes, frac);
    const y = vpY + frac * (roadBotY - vpY);

    // Scale with perspective
    const scale = 0.15 + frac * 0.85;
    const gW = Math.max(40, (numLanes === 4 ? 95 : (numLanes === 2 ? 160 : 130)) * scale);
    const gH = Math.max(30, 90 * scale);
    const col = GATE_COLORS[i % GATE_COLORS.length];
    const radius = 12 * scale;

    // Glow effect
    ctx.save();
    ctx.shadowColor = col.border;
    ctx.shadowBlur  = 20 * scale;

    // Background
    ctx.beginPath();
    roundRect(ctx, x - gW/2, y - gH/2, gW, gH, radius);
    ctx.fillStyle = col.bg;
    ctx.fill();

    // Border
    ctx.strokeStyle = col.border;
    ctx.lineWidth = 3 * scale;
    ctx.stroke();
    ctx.restore();

    // Key badge (A/B/C/D)
    const badgeR = Math.max(8, 14 * scale);
    ctx.beginPath();
    ctx.arc(x - gW/2 + badgeR + 4*scale, y, badgeR, 0, Math.PI*2);
    ctx.fillStyle = 'rgba(0,0,0,0.3)';
    ctx.fill();
    ctx.fillStyle = '#fff';
    ctx.font = `${Math.max(8, 12*scale)}px 'Nunito'`;
    ctx.fontWeight = '900';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText(gate.key, x - gW/2 + badgeR + 4*scale, y);

    // Answer text
    const fontSize = Math.max(9, Math.min(18, 14 * scale));
    ctx.fillStyle = col.text;
    ctx.font = `bold ${fontSize}px 'Nunito', sans-serif`;
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    const maxTextW = gW - badgeR*2 - 12*scale;
    const words = gate.text.split(' ');
    let lines = [];
    let line = '';
    words.forEach(w => {
      const test = line ? line + ' ' + w : w;
      if (ctx.measureText(test).width > maxTextW && line) {
        lines.push(line); line = w;
      } else { line = test; }
    });
    if (line) lines.push(line);
    const lineH = fontSize * 1.2;
    const totalH = lines.length * lineH;
    lines.forEach((ln, li) => {
      ctx.fillText(ln, x + badgeR*0.5, y - totalH/2 + li*lineH + lineH/2, maxTextW);
    });
  });
}

function drawCharacter() {
  const { H, W, vpX, vpY, roadBotW, roadBotY } = getRoadGeometry();
  const q = getCurrentQuestion();
  const numLanes = q ? q.options.length : 3;

  // Smooth lane movement
  const targetX = laneXAtY(CHAR.targetLane, numLanes, 0.80);
  CHAR.x += (targetX - CHAR.x) * 0.18;
  CHAR.lane = CHAR.targetLane;

  const cy = characterYPx();
  const scale = 1.0;
  const cH = 56 * scale;
  const cW = 32 * scale;

  ctx.save();
  ctx.translate(CHAR.x, cy);

  if (CHAR.celebrateAnim > 0) {
    ctx.rotate(Math.sin(CHAR.celebrateAnim * 0.5) * 0.15);
  }
  if (CHAR.fallAnim > 0) {
    ctx.rotate(CHAR.fallAnim * 0.08);
    ctx.translate(0, CHAR.fallAnim * 2);
  }

  // Shadow
  ctx.beginPath();
  ctx.ellipse(0, cH/2 + 4, cW*0.6, 8, 0, 0, Math.PI*2);
  ctx.fillStyle = 'rgba(0,0,0,0.3)';
  ctx.fill();

  // Body
  const bodyGrad = ctx.createLinearGradient(-cW/2, -cH/2, cW/2, cH/2);
  bodyGrad.addColorStop(0, '#6cf');
  bodyGrad.addColorStop(1, '#38bdf8');
  ctx.fillStyle = bodyGrad;
  // Torso
  ctx.beginPath();
  roundRect(ctx, -cW/2 + 4, -cH/2 + 16, cW - 8, cH * 0.45, 6);
  ctx.fill();

  // Head
  ctx.fillStyle = '#ffd6a5';
  ctx.beginPath();
  ctx.arc(0, -cH/2 + 8, 13, 0, Math.PI*2);
  ctx.fill();
  // Hair
  ctx.fillStyle = '#3a1a00';
  ctx.beginPath();
  ctx.arc(0, -cH/2 + 4, 10, Math.PI, Math.PI*2);
  ctx.fill();
  // Eyes
  ctx.fillStyle = '#333';
  ctx.beginPath();
  ctx.arc(-4, -cH/2 + 8, 2.5, 0, Math.PI*2);
  ctx.arc( 4, -cH/2 + 8, 2.5, 0, Math.PI*2);
  ctx.fill();

  // Running legs (animated)
  CHAR.animTimer += 0.18;
  const legSwing = Math.sin(CHAR.animTimer) * (CHAR.fallAnim > 0 ? 0 : 22);
  ctx.strokeStyle = '#38bdf8';
  ctx.lineWidth = 7;
  ctx.lineCap = 'round';
  // Left leg
  ctx.beginPath();
  ctx.moveTo(-6, cH/2 - 20);
  ctx.lineTo(-8 + legSwing * 0.3, cH/2 + 2);
  ctx.stroke();
  // Right leg
  ctx.beginPath();
  ctx.moveTo(6, cH/2 - 20);
  ctx.lineTo(8 - legSwing * 0.3, cH/2 + 2);
  ctx.stroke();

  // Arms
  ctx.strokeStyle = '#6cf';
  ctx.lineWidth = 6;
  ctx.beginPath();
  ctx.moveTo(-cW/2 + 4, -cH/2 + 22);
  ctx.lineTo(-cW/2 - 8, -cH/2 + 38 + Math.sin(CHAR.animTimer + 1) * 8);
  ctx.stroke();
  ctx.beginPath();
  ctx.moveTo(cW/2 - 4, -cH/2 + 22);
  ctx.lineTo(cW/2 + 8, -cH/2 + 38 - Math.sin(CHAR.animTimer + 1) * 8);
  ctx.stroke();

  // Celebrate particle burst
  if (CHAR.celebrateAnim > 0) {
    CHAR.celebrateAnim--;
    const sparkR = (50 - CHAR.celebrateAnim) * 1.5;
    for (let a = 0; a < 8; a++) {
      const angle = (a / 8) * Math.PI * 2;
      const px = Math.cos(angle) * sparkR;
      const py = Math.sin(angle) * sparkR;
      ctx.beginPath();
      ctx.arc(px, py, 4, 0, Math.PI*2);
      ctx.fillStyle = ['#ffdc00','#6cf','#ff4466','#44ff88'][a%4];
      ctx.fill();
    }
  }

  ctx.restore();
}

function drawFlash() {
  if (flashAlpha <= 0) return;
  ctx.fillStyle = flashColor.replace(')', `,${flashAlpha})`).replace('rgb','rgba');
  ctx.fillRect(0, 0, canvas.width, canvas.height);
  flashAlpha = Math.max(0, flashAlpha - 0.04);
}

// ══════════════════════════════════════════
//  HELPER: roundRect
// ══════════════════════════════════════════
function roundRect(ctx, x, y, w, h, r) {
  if (w < 2*r) r = w/2;
  if (h < 2*r) r = h/2;
  ctx.beginPath();
  ctx.moveTo(x+r, y);
  ctx.arcTo(x+w, y, x+w, y+h, r);
  ctx.arcTo(x+w, y+h, x, y+h, r);
  ctx.arcTo(x, y+h, x, y, r);
  ctx.arcTo(x, y, x+w, y, r);
  ctx.closePath();
}

// ══════════════════════════════════════════
//  GAME LOGIC
// ══════════════════════════════════════════
function getCurrentQuestion() {
  return QUESTIONS[qIndex] ?? null;
}

function spawnGates() {
  GATES.length = 0;
  const q = getCurrentQuestion();
  if (!q) return;
  q.options.forEach((opt, i) => {
    GATES.push({
      laneIdx: i,
      key: opt.key,
      text: opt.text,
      yFrac: -0.1,   // start offscreen
      dead: false,
    });
  });
  gatesActive = true;
  gatesSpeed  = 0.0012;
}

function processAnswer(gateIdx) {
  if (!gatesActive) return;
  gatesActive = false;
  if (phaseInterval) { clearInterval(phaseInterval); updateTimerText(null, null); }
  const q = getCurrentQuestion();
  if (!q) return;
  const gate = GATES[gateIdx];
  if (!gate) return;
  const chosen = gate.key;
  const correct = q.correct;
  const isRight = chosen === correct;

  const earned = isRight ? q.points : 0;
  if (isRight) score += earned;

  answers.push({
    question_id: q.id,
    user_answer: chosen,
    is_correct: isRight,
    points: q.points,
    earned_points: earned,
  });

  if (isRight) {
    flashAlpha = 0.35;
    flashColor = 'rgb(0,255,120)';
    CHAR.celebrateAnim = 50;
    showFeedback(true, earned);
  } else {
    flashAlpha = 0.4;
    flashColor = 'rgb(255,40,40)';
    CHAR.fallAnim = 30;
    showFeedback(false, 0);
  }

  updateHUD();
  spawnParticles(isRight);

  setTimeout(() => {
    CHAR.fallAnim = 0;
    hideFeedback();
    qIndex++;
    if (qIndex >= QUESTIONS.length) {
      endGame();
    } else {
      startNextQuestion();
    }
  }, 1600);
}

function updateTimerText(label, sec) {
  const el = document.getElementById('hud-timer');
  if (sec === null) {
    el.classList.add('hidden');
    el.classList.remove('urgent');
  } else {
    el.classList.remove('hidden');
    if (sec <= 3) el.classList.add('urgent'); else el.classList.remove('urgent');
    el.innerHTML = `⏳ Waktu ${label}: ${sec}s`;
  }
}

function startNextQuestion() {
  updateHUD();
  showQuestion();
  state = STATE.READING;
  gatesActive = false; // no gates during reading
  
  let timeLeft = READING_TIME_SEC;
  updateTimerText('Membaca', timeLeft);
  
  if (phaseInterval) clearInterval(phaseInterval);
  phaseInterval = setInterval(() => {
    timeLeft--;
    if (timeLeft <= 0) {
      clearInterval(phaseInterval);
      updateTimerText(null, null);
      state = STATE.RUNNING;
      spawnGates();
    } else {
      updateTimerText('Membaca', timeLeft);
    }
  }, 1000);
}

function updateHUD() {
  document.getElementById('score-val').textContent = score;
  const total = QUESTIONS.length;
  document.getElementById('q-progress').textContent = `${Math.min(qIndex, total)}/${total}`;
  const pct = Math.min(qIndex / total * 100, 100);
  document.getElementById('hud-progress-bar').style.width = pct + '%';
}



function showQuestion() {
  const q = getCurrentQuestion();
  if (!q) return;
  document.getElementById('question-tag').textContent = `Soal ${qIndex + 1} dari ${QUESTIONS.length}`;
  document.getElementById('question-text').textContent = q.text;
  document.getElementById('question-banner').classList.remove('hidden');
}

function hideQuestion() {
  document.getElementById('question-banner').classList.add('hidden');
}

function showFeedback(correct, pts) {
  const el = document.getElementById('screen-feedback');
  el.classList.remove('hidden');
  document.getElementById('feedback-emoji').textContent = correct ? '🎉' : '💔';
  document.getElementById('feedback-text').textContent  = correct ? 'Benar!' : 'Salah!';
  document.getElementById('feedback-points').textContent = correct ? `+${pts} poin` : '';
}

function hideFeedback() {
  document.getElementById('screen-feedback').classList.add('hidden');
}

function spawnParticles(correct) {
  const container = document.getElementById('particles');
  container.innerHTML = '';
  const colors = correct
    ? ['#ffdc00','#22c55e','#38bdf8','#ff9900']
    : ['#ff4466','#ff9900','#ff6666'];
  for (let i = 0; i < 20; i++) {
    const p = document.createElement('div');
    p.className = 'particle';
    const size = 6 + Math.random() * 10;
    const tx = (Math.random() - 0.5) * 300;
    const ty = (Math.random() - 1.2) * 280;
    p.style.cssText = `
      width:${size}px; height:${size}px;
      background:${colors[Math.floor(Math.random()*colors.length)]};
      left:${40 + Math.random()*20}%; top:${40 + Math.random()*20}%;
      --tx:${tx}px; --ty:${ty}px;
      animation-duration:${0.8 + Math.random()*0.6}s;
    `;
    container.appendChild(p);
  }
  setTimeout(() => { container.innerHTML = ''; }, 1500);
}

// ══════════════════════════════════════════
//  GAME LOOP
// ══════════════════════════════════════════
function gameLoop(ts) {
  raf = requestAnimationFrame(gameLoop);
  const dt = lastTime ? Math.min(ts - lastTime, 50) : 16;
  lastTime = ts;

  // Background scroll
  const isPausedState = (state === STATE.ANSWERING || state === STATE.COUNTDOWN);
  const bgSpeedMultiplier = isPausedState ? 0.2 : 1.0;
  
  if (state !== STATE.IDLE && state !== STATE.COMPLETE && state !== STATE.GAME_OVER) {
    const speed = 1.8 * bgSpeedMultiplier;
    bgScrollY   = (bgScrollY  + speed * 1.0) % 3000;
    bgScrollY2  = (bgScrollY2 + speed * 0.4) % 3000;
    cloudX      = (cloudX     - speed * 0.2);
    roadScrollY = (roadScrollY + speed * 2.5);

    // Move gates
    if (gatesActive && state !== STATE.ANSWERING) {
      let currentGatesSpeed = gatesSpeed;
      if (state === STATE.RESOLVING) currentGatesSpeed *= 3; // speed up after answer freeze
      
      GATES.forEach(g => {
        if (!g.dead) g.yFrac += currentGatesSpeed * dt;
      });
      // Check if closest gate passed character (yFrac >= 0.82)
      const activeGates = GATES.filter(g => !g.dead);
      const closest = activeGates.reduce((m, g) => g.yFrac > m.yFrac ? g : m, {yFrac: -99});
      
      if (state === STATE.RUNNING && closest.yFrac >= 0.65) {
        // Reached answer line, freeze!
        state = STATE.ANSWERING;
        let timeLeft = ANSWER_TIME_SEC;
        updateTimerText('Menjawab', timeLeft);
        if (phaseInterval) clearInterval(phaseInterval);
        phaseInterval = setInterval(() => {
            timeLeft--;
            if (timeLeft <= 0) {
                clearInterval(phaseInterval);
                updateTimerText(null, null);
                state = STATE.RESOLVING;
            } else {
                updateTimerText('Menjawab', timeLeft);
            }
        }, 1000);
      }
      else if (state === STATE.RESOLVING && closest.yFrac >= 0.82) {
        // Character auto-selects the lane they're on
        const q = getCurrentQuestion();
        const numLanes = q ? q.options.length : 3;
        // Find which gate is in character's lane
        const charLaneGate = GATES.findIndex(g => !g.dead && g.laneIdx === CHAR.targetLane);
        if (charLaneGate !== -1) {
          GATES.forEach(g => g.dead = true);
          processAnswer(charLaneGate);
        }
      }
    }
  }

  // Draw
  ctx.clearRect(0, 0, canvas.width, canvas.height);
  drawSky();
  drawClouds();
  drawRoad();
  if (state !== STATE.IDLE && state !== STATE.COUNTDOWN) {
    drawGates();
    drawCharacter();
  }
  drawFlash();
}

// ══════════════════════════════════════════
//  COUNTDOWN & START
// ══════════════════════════════════════════
function startCountdown() {
  showScreen('screen-countdown');
  let count = 3;
  const el = document.getElementById('countdown-num');
  el.textContent = count;

  const tick = setInterval(() => {
    count--;
    if (count > 0) {
      el.textContent = count;
      el.style.animation = 'none';
      el.offsetHeight; // reflow
      el.style.animation = 'countPop 1s ease-out';
    } else if (count === 0) {
      el.textContent = 'GO!';
      el.style.color = '#22c55e';
      el.style.textShadow = '0 0 60px rgba(34,197,94,0.8)';
    } else {
      clearInterval(tick);
      hideScreen('screen-countdown');
      beginPlaying();
    }
  }, 1000);
}

function beginPlaying() {
  state = STATE.RUNNING;
  qIndex = 0;
  score  = 0;
  answers = [];
  CHAR.lane = 1; CHAR.targetLane = 1;
  CHAR.x = laneXAtY(1, 3, 0.80);
  updateHUD();
  showTouchHint();
  startNextQuestion();
}

// ══════════════════════════════════════════
//  END GAME
// ══════════════════════════════════════════
function endGame() {
  state = STATE.COMPLETE;
  if (phaseInterval) { clearInterval(phaseInterval); updateTimerText(null, null); }
  hideQuestion();
  hideFeedback();
  GATES.forEach(g => g.dead = true);

  const total   = QUESTIONS.length;
  const correct = answers.filter(a => a.is_correct).length;
  const wrong   = answers.length - correct;
  const pct     = total > 0 ? Math.round(correct / total * 100) : 0;
  const finalScore = pct;

  // Grade
  let grade = 'F', stars = '☆☆☆';
  if      (pct >= 90) { grade = 'S'; stars = '⭐⭐⭐'; }
  else if (pct >= 80) { grade = 'A'; stars = '⭐⭐⭐'; }
  else if (pct >= 70) { grade = 'B'; stars = '⭐⭐☆'; }
  else if (pct >= 50) { grade = 'C'; stars = '⭐☆☆'; }

  const passed = pct >= (<?= intval($quiz['passing_score'] ?? 70) ?>);

  document.getElementById('end-grade').textContent   = grade;
  document.getElementById('end-title').textContent   = passed ? 'Selamat, Kamu Hebat! 🎉' : 'Tetap Semangat! 💪';
  document.getElementById('end-subtitle').textContent = passed ? 'Kamu lulus kuis ini!' : 'Coba lagi untuk hasil lebih baik.';
  document.getElementById('end-stars').textContent   = stars;
  document.getElementById('end-score').textContent   = score;
  document.getElementById('end-correct').textContent = correct;
  document.getElementById('end-wrong').textContent   = wrong;
  document.getElementById('end-pct').textContent     = pct + '%';

  showScreen('screen-end');
  hideTouchHint();
  submitResult(finalScore, correct, wrong);
}

// ══════════════════════════════════════════
//  SUBMIT TO SERVER
// ══════════════════════════════════════════
async function submitResult(score, correct, wrong) {
  try {
    const resp = await fetch('<?= $appUrl ?>/public/quiz/game_submit.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        quiz_id:    QUIZ_ID,
        csrf_token: CSRF_TOKEN,
        score:      score,
        correct:    correct,
        wrong:      wrong,
        total:      QUESTIONS.length,
        answers:    answers,
      }),
    });
    const data = await resp.json();
    if (data.result_id) {
      resultId = data.result_id;
      document.getElementById('btn-finish').addEventListener('click', () => {
        window.location.href = '<?= $appUrl ?>/public/quiz/result.php?id=' + resultId + '&game=1';
      }, {once: true});
    }
  } catch(e) {
    console.warn('Submit failed', e);
  }
}

// ══════════════════════════════════════════
//  INPUT CONTROLS
// ══════════════════════════════════════════
function moveLane(dir) {
  if (state !== STATE.RUNNING && state !== STATE.ANSWERING) return;
  if (!gatesActive) return;
  const q = getCurrentQuestion();
  const numLanes = q ? q.options.length : 3;
  CHAR.targetLane = Math.max(0, Math.min(numLanes - 1, CHAR.targetLane + dir));
}

document.addEventListener('keydown', e => {
  if (e.key === 'ArrowLeft'  || e.key === 'a' || e.key === 'A') { e.preventDefault(); moveLane(-1); }
  if (e.key === 'ArrowRight' || e.key === 'd' || e.key === 'D') { e.preventDefault(); moveLane(1); }
});

// Touch: tap canvas lane to move there
canvas.addEventListener('click', e => {
  if (!gatesActive) return;
  const rect = canvas.getBoundingClientRect();
  const tx = (e.clientX - rect.left) * (canvas.width / rect.width);
  const q = getCurrentQuestion();
  if (!q) return;
  const numLanes = q.options.length;
  // Find nearest gate to click
  let nearest = -1, nearestDist = Infinity;
  GATES.forEach((gate, i) => {
    if (gate.dead) return;
    const gx = laneXAtY(gate.laneIdx, numLanes, gate.yFrac);
    const dist = Math.abs(gx - tx);
    if (dist < nearestDist) { nearestDist = dist; nearest = gate.laneIdx; }
  });
  if (nearest !== -1) CHAR.targetLane = nearest;
});

document.getElementById('btn-left').addEventListener('click', () => moveLane(-1));
document.getElementById('btn-right').addEventListener('click', () => moveLane(1));

// ══════════════════════════════════════════
//  SCREEN HELPERS
// ══════════════════════════════════════════
function showScreen(id) { document.getElementById(id).classList.remove('hidden'); }
function hideScreen(id) { document.getElementById(id).classList.add('hidden'); }
function showTouchHint() {
  const hint = document.getElementById('touch-hint');
  hint.classList.remove('hidden');
}
function hideTouchHint() {
  document.getElementById('touch-hint').classList.add('hidden');
}

// ══════════════════════════════════════════
//  INIT
// ══════════════════════════════════════════
CHAR.x = canvas.width / 2;

document.getElementById('btn-start-game').addEventListener('click', () => {
  hideScreen('screen-start');
  state = STATE.COUNTDOWN;
  startCountdown();
});

document.getElementById('btn-home').addEventListener('click', () => {
  window.location.href = '<?= $appUrl ?>/public/quiz/history.php';
});

// Fallback btn-finish if no resultId yet
document.getElementById('btn-finish').addEventListener('click', () => {
  if (!resultId) {
    window.location.href = '<?= $appUrl ?>/public/quiz/history.php';
  }
});

// Start render loop
requestAnimationFrame(gameLoop);
</script>
</body>
</html>
