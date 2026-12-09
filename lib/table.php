<?php
/*
به نام خداوند یکتا

سورس چت ناشناس روراست | پروژه تیم ارگنشین
سازنده: DevParsi

https://t.me/DevParsi [سازنده]
https://t.me/Argneshin [تیم]
*/
include '../config.php';
//======================// دسترسی امن //======================//
if (!isset($_GET['key']) || !hash_equals((string) $installKey, (string) $_GET['key'])) {
  http_response_code(403);
  exit('Forbidden');
}
if ($installKey === '' || $installKey === 'ChangeMe') {
  http_response_code(403);
  exit('کلید نصب را در config.php عوض کنید.');
}
//==========================// table creator //==========================//
#-- User --#
mysqli_multi_query($connect, "CREATE TABLE `user` (
  `id` BIGINT(32) PRIMARY KEY,
  `amount` float DEFAULT '0',
  `step` VARCHAR(50) DEFAULT NULL,
  `step2` TEXT DEFAULT NULL,
  `data` TEXT DEFAULT NULL,
  `link` TEXT DEFAULT NULL,
  `name` TEXT DEFAULT NULL,
  `username` TEXT DEFAULT NULL,
  `silent` TEXT DEFAULT 'false',
  `copy` TEXT DEFAULT 'false',
  `create_at` BIGINT DEFAULT NULL,
  `update_at` BIGINT DEFAULT NULL
  ) default charset = utf8mb4;");
#-- Links --#
mysqli_multi_query($connect, "CREATE TABLE `links` (
  `id` BIGINT(32) NOT NULL,
  `link` TEXT NOT NULL,
  `create_at` BIGINT NOT NULL
  ) default charset = utf8mb4;");
#-- Messages --#
mysqli_multi_query($connect, "CREATE TABLE `messages` (
  `id` BIGINT(32) AUTO_INCREMENT PRIMARY KEY,
  `from` BIGINT(32) NOT NULL,
  `to` BIGINT(32) NOT NULL,
  `message` TEXT NOT NULL,
  `attachment` TEXT DEFAULT NULL,
  `attachment_type` TEXT DEFAULT NULL,
  `status` TEXT DEFAULT 'unseen',
  `message_id` TEXT DEFAULT NULL,
  `reply_message` TEXT DEFAULT NULL,
  `time` varchar(155) NOT NULL,
  `date` varchar(155) NOT NULL
  ) default charset = utf8mb4;");
#-- Buy --#
mysqli_multi_query($connect, "CREATE TABLE `buy` (
  `key` BIGINT(32) AUTO_INCREMENT PRIMARY KEY,
  `id` BIGINT(32) NOT NULL,
  `amount` BIGINT(32) NOT NULL,
  `ip` TEXT DEFAULT NULL,
  `time` varchar(155) NOT NULL,
  `date` varchar(155) NOT NULL
  ) default charset = utf8mb4;");
#-- Channels --#
mysqli_multi_query($connect, "CREATE TABLE `channels` (
  `idoruser` varchar(30) PRIMARY KEY,
  `link` varchar(200) NOT NULL
  ) default charset = utf8mb4;");
#-- Admins --#
mysqli_multi_query($connect, "CREATE TABLE `admin` (
  `admin` bigint(40) PRIMARY KEY
  ) default charset = utf8mb4;
  INSERT INTO `admin` (`admin`) VALUES ('$admin')");
#-- Block List --#
mysqli_multi_query($connect, "CREATE TABLE `block` (
  `id` BIGINT(32) NOT NULL
  ) default charset = utf8mb4;");
#-- User Block List --#
mysqli_multi_query($connect, "CREATE TABLE `block_user` (
  `from` BIGINT(32) NOT NULL,
  `to` BIGINT(32) NOT NULL
  ) default charset = utf8mb4;");
#-- User Block List --#
mysqli_multi_query($connect, "CREATE TABLE `settings` (
  `main_menu` TEXT DEFAULT 'on',
  `favorite_user` TEXT DEFAULT 'on',
  `help_support` TEXT DEFAULT 'on',
  `charge_account` TEXT DEFAULT 'on',
  `favorite_link` TEXT DEFAULT 'on',
  `addfunslog` TEXT DEFAULT NULL
  ) default charset = utf8mb4;
  INSERT INTO `settings` () VALUES ();");
#-- Send All --#
mysqli_multi_query($connect, "CREATE TABLE `sendall` (
  `step` VARCHAR(20) DEFAULT NULL,
  `admin` BIGINT(32) DEFAULT NULL,
  `messageid` BIGINT(32) DEFAULT NULL,
	`text` TEXT DEFAULT NULL,
	`chat` VARCHAR(100) DEFAULT NULL,
	`sended` BIGINT(32) DEFAULT '0'
  ) default charset = utf8mb4;
  INSERT INTO `sendall` () VALUES ();");
#-- Gateway --#
mysqli_multi_query($connect, "CREATE TABLE `gateway` (
  `enabled` VARCHAR(10) DEFAULT 'off',
  `api_key` TEXT DEFAULT NULL,
  `webhook_secret` TEXT DEFAULT NULL,
  `base_url` TEXT DEFAULT NULL
  ) default charset = utf8mb4;
  INSERT INTO `gateway` () VALUES ();");
#-- Payments --#
mysqli_multi_query($connect, "CREATE TABLE `payments` (
  `id` BIGINT(32) AUTO_INCREMENT PRIMARY KEY,
  `user_id` BIGINT(32) NOT NULL,
  `amount` BIGINT(32) NOT NULL,
  `total_toman` VARCHAR(32) DEFAULT NULL,
  `token` VARCHAR(64) DEFAULT NULL,
  `status` VARCHAR(20) DEFAULT 'pending',
  `created_at` BIGINT DEFAULT NULL,
  `updated_at` BIGINT DEFAULT NULL,
  KEY `token_idx` (`token`)
  ) default charset = utf8mb4;");
#-- Payment Events --#
mysqli_multi_query($connect, "CREATE TABLE `payment_events` (
  `delivery` VARCHAR(64) PRIMARY KEY,
  `created_at` BIGINT DEFAULT NULL
  ) default charset = utf8mb4;");
//======================// ستون‌های جدید برای نصب‌های قبلی //======================//
while (mysqli_more_results($connect) && mysqli_next_result($connect)) {
}
function addColumnIfMissing($connect, $table, $column, $definition)
{
  $res = mysqli_query($connect, "SHOW COLUMNS FROM `$table` LIKE '$column'");
  if ($res && mysqli_num_rows($res) == 0) {
    mysqli_query($connect, "ALTER TABLE `$table` ADD `$column` $definition");
  }
}
addColumnIfMissing($connect, 'user', 'step2', 'TEXT DEFAULT NULL');
addColumnIfMissing($connect, 'settings', 'addfunslog', 'TEXT DEFAULT NULL');
//========================== // Check connection // ==============================
if ($connect->connect_error) {
  die("خطا در ارتصال به خاطره :" . $connect->connect_error);
}
echo "دیتابیس متصل و نصب شد .";
/*
به نام خداوند یکتا

سورس چت ناشناس روراست | پروژه تیم ارگنشین
سازنده: DevParsi

https://t.me/DevParsi [سازنده]
https://t.me/Argneshin [تیم]
*/