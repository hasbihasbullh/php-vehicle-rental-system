<?php

session_start();

require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/helpers/Functions.php';
require_once __DIR__ . '/classes/Auth.php';

$db = (new Database())->connect();
$auth = new Auth($db);
$auth->logout();

redirect('login.php');
