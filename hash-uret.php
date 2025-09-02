<?php
$password = 'Havaradar35';
$hash = password_hash($password, PASSWORD_DEFAULT);
echo "Hash: " . $hash; 