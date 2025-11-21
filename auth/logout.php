<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/Session.php';

Session::start();
Session::destroy();

header('Location: ../index.php');
exit;
