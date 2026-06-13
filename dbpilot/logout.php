<?php
require_once __DIR__ . '/lib/auth.php';
doLogout();
header('Location: login.php');
exit;
