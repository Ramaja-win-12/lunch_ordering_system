<?php
header('Content-Type: application/json; charset=utf-8');

// simple endpoint to accept JSON { title, message } and append to announcements.json
$input = file_get_contents('php://input');
if (!$input) {
    http_response_code(400);
    echo json_encode(['error' => 'No input']);
    exit;
}

$data = json_decode($input, true);
if (!is_array($data) || empty($data['title']) || empty($data['message'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid payload']);
    exit;
}

$title = trim($data['title']);
$message = trim($data['message']);

$annFile = __DIR__ . DIRECTORY_SEPARATOR . 'announcements.json';
$announcements = [];
if (file_exists($annFile)) {
    $content = file_get_contents($annFile);
    $decoded = json_decode($content, true);
    if (is_array($decoded)) $announcements = $decoded;
}

$today = new DateTimeImmutable();
$expire = $today->modify('+8 days')->format('Y-m-d');
$new = [
    'title' => $title,
    'message' => $message,
    'date' => $today->format('Y-m-d'),
    'expire' => $expire
];

$announcements[] = $new;

if (file_put_contents($annFile, json_encode($announcements, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX) === false) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to write file']);
    exit;
}

echo json_encode(['ok' => true, 'announcement' => $new]);
exit;
?>