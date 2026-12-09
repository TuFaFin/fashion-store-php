<?php
require_once __DIR__ . '/config/app.php';
unset($_SESSION['user_id']);
set_flash('success', 'Đã đăng xuất khỏi hệ thống.');
redirect('index.php');
