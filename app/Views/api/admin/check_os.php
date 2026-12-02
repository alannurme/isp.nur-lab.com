<?php
header('Content-Type: application/json');
$os = PHP_OS;
$is_windows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';
$has_sshpass = false;

if (!$is_windows) {
    $check = shell_exec("which sshpass");
    $has_sshpass = !empty($check);
}

echo json_encode([
    'os' => $os,
    'is_windows' => $is_windows,
    'has_sshpass' => $has_sshpass,
    'php_user' => exec('whoami')
]);
