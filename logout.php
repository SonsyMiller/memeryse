<?php
require_once 'includes/config.php';
require_once 'includes/functions_user.php';
logoutUser();
header('Location: login.php');
exit;
