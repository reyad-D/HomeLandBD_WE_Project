<?php
require '../config.php';
require 'admin_config.php';   // POST requests are CSRF-checked there
if ($_SERVER['REQUEST_METHOD'] === 'POST') admin_end_session('logout');
header('Location: login.php');
exit;
