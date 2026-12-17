<?php
require __DIR__ . '/includes/lib.php';
$_SESSION = [];
session_destroy();
redirect('login.php');
