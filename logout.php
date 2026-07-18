<?php
require_once __DIR__ . '/includes/auth.php';
siprima_session_start();
$_SESSION = [];
session_destroy();
$root_dir = str_replace('\\', '/', dirname(__FILE__));
$doc_root = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']), '/');
$base     = str_replace($doc_root, '', $root_dir);
header('Location: ' . rtrim($base, '/') . '/index.php');
exit;
