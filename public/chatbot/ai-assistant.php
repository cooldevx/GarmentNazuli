<?php
/**
 * Chatbot iframe page for AI assistant widget
 */
require_once dirname(dirname(__DIR__)) . '/app/config/app.php';
require_once APP_PATH . '/middleware/AuthMiddleware.php';

AuthMiddleware::check();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asisten AI</title>
    <link rel="stylesheet" href="<?= ASSET_URL ?>/css/custom.css">
    <style>
        body {
            margin: 0;
            font-family: Inter, sans-serif;
            background: var(--bg-secondary);
            color: var(--text-primary);
        }
        .frame-card {
            padding: 16px;
            height: 100vh;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .frame-title {
            font-weight: 700;
            color: var(--primary-700);
        }
        .frame-body {
            flex: 1;
            border: 1px solid var(--border-light);
            border-radius: var(--radius-md);
            padding: 12px;
            background: var(--bg-card);
            overflow-y: auto;
        }
    </style>
</head>
<body>
    <div class="frame-card">
        <div class="frame-title">Asisten Nazuli</div>
        <div class="frame-body">
            <p style="margin: 0 0 12px;">Halo! Saya siap membantu Anda memahami modul, kuis, dan pola tata busana.</p>
            <p style="margin: 0;">Coba tanyakan seperti: “cara menggunakan modul”, “cara menghitung pola”, atau “apa itu streak”.</p>
        </div>
    </div>
</body>
</html>
