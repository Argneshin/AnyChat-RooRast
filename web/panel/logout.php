<?php
require_once __DIR__ . '/../../core/bootstrap.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$sid = (string) ($_SESSION['rastchat_sid'] ?? '');
if ($sid !== '') {
    Db::run("DELETE FROM {p}sessions WHERE id = ?", [$sid]);
}
unset($_SESSION['rastchat_sid']);
H::redirect(H::base() . '/web/index.php');
