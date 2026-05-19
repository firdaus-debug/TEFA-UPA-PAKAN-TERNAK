<?php
require_once 'config/auth.php';
session_destroy();
header('Location: /upa/login.php');
exit;
