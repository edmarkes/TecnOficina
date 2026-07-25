<?php
echo 'REMOTE_ADDR: ' . ($_SERVER['REMOTE_ADDR'] ?? 'NADA') . "\n";
echo 'HTTP_X_FORWARDED_FOR: ' . ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? 'NADA') . "\n";
echo 'HTTP_CLIENT_IP: ' . ($_SERVER['HTTP_CLIENT_IP'] ?? 'NADA') . "\n";
echo 'SERVER_ADDR: ' . ($_SERVER['SERVER_ADDR'] ?? 'NADA') . "\n";
