<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <title>500 - Server Error</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background: #f8f9fa; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .box { text-align: center; background: #fff; padding: 50px; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,.1); }
        .code { font-size: 72px; font-weight: 800; color: #dc3545; margin: 0; }
        .msg { font-size: 24px; color: #1e2b37; margin: 20px 0; }
        .sub { color: #6c757d; margin-bottom: 30px; }
        .btn { background: #0066cc; color: #fff; padding: 12px 30px; text-decoration: none; border-radius: 8px; }
    </style>
</head>
<body>
    <div class="box">
        <h1 class="code">500</h1>
        <h2 class="msg">Something went wrong</h2>
        <p class="sub">An unexpected error occurred. The incident has been logged.</p>
        <a href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>dashboard" class="btn">Back to Dashboard</a>
    </div>
</body>
</html>
