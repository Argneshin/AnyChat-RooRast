<?php
/*
RastChat v2 | راست‌چت
RooRast platform | RRast.ir
Team: Argneshin — Maker: DevParsi
*/
require_once __DIR__ . '/../../core/bootstrap.php';

function layout_start(string $title = 'RastChat', array $user = []): void
{
    $base = H::base();
    echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8">';
    echo '<title>' . H::e($title) . '</title>';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<link rel="stylesheet" href="' . H::e($base) . '/web/assets/app.css">';
    echo '</head><body>';
    echo '<nav class="nav"><a class="brand" href="' . H::e($base) . '/web/index.php">راست‌چت | RastChat</a>';
    echo '<a href="' . H::e($base) . '/web/panel/index.php">پنل</a>';
    if ($user) {
        echo '<span style="margin-right:auto;color:var(--warm-gray)">' . H::e((string) ($user['display_name'] ?? $user['username'] ?? '')) . '</span>';
        echo '<a href="' . H::e($base) . '/web/panel/logout.php">خروج</a>';
    }
    echo '</nav>';
    echo '<main class="container">';
}

function layout_end(): void
{
    $footer = H::brand('footer');
    echo '</main>';
    echo '<footer class="footer">' . H::e($footer) . '</footer>';
    echo '</body></html>';
}

function panel_require_login(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $sid = (string) ($_SESSION['rastchat_sid'] ?? '');
    if ($sid === '') {
        H::redirect(H::base() . '/web/panel/login.php');
    }
    $row = Db::one("SELECT * FROM {p}sessions WHERE id = ? AND expires_at > ? LIMIT 1", [$sid, time()]);
    if (!$row) {
        unset($_SESSION['rastchat_sid']);
        H::redirect(H::base() . '/web/panel/login.php');
    }
    $user = Db::one("SELECT * FROM {p}users WHERE id = ? LIMIT 1", [(int) $row['user_id']]);
    if (!$user || !H::isAdmin((int) $user['id'])) {
        H::redirect(H::base() . '/web/panel/login.php');
    }
    return $user;
}
