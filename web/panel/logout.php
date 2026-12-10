<?php
require_once __DIR__ . '/../../core/bootstrap.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$sid = (string) ($_SESSION['rastchat_sid'] ?? '');
if ($sid !== '') {
    $s = Db::one("SELECT user_id FROM {p}sessions WHERE id = ? LIMIT 1", [$sid]);
    $uid = $s ? (int) $s['user_id'] : null;
    Db::run("DELETE FROM {p}sessions WHERE id = ?", [$sid]);
    Audit::log($uid, 'panel_logout', 'user', $uid, 'success');
}
unset($_SESSION['rastchat_sid']);
H::redirect(H::base() . '/web/index.php');
