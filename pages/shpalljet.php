<?php
require_once __DIR__ . '/../includes/config.php';

// Keep the legacy route working while sending visitors to the current search page.
$query = http_build_query(array_intersect_key($_GET, array_flip(['q', 'category', 'city'])));
$target = 'index.php' . ($query !== '' ? '?' . $query : '');
header('Location: ' . $target, true, 302);
exit;
