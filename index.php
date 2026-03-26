<?php
require 'config.php';
if(!isLoggedIn()) { header('Location: login.php'); exit; }
if(isAdmin()) { header('Location: admin_dashboard.php'); exit; }
header('Location: pos.php');
exit;
?>