<?php
// save.php - appends a new entry to data.json
header('Content-Type: application/json');

$dataFile = __DIR__ . '/data.json';
// Read current data
if(!file_exists($dataFile)){
    file_put_contents($dataFile, json_encode([]));
}

$payload = array(
    'product' => isset($_POST['product']) ? trim($_POST['product']) : '',
    'quantity' => isset($_POST['quantity']) ? trim($_POST['quantity']) : '0',
    'price' => isset($_POST['price']) ? trim($_POST['price']) : '0'
);

if($payload['product'] === ''){
    echo json_encode(['success'=>false,'error'=>'Product name required']);
    exit;
}

$entry = array(
    'product' => $payload['product'],
    'quantity' => (int)$payload['quantity'],
    'price' => (float)$payload['price'],
    'datetime' => date('Y-m-d H:i:s')
);

// Append with file locking
$fp = fopen($dataFile, 'c+');
if(!$fp){
    echo json_encode(['success'=>false,'error'=>'Cannot open data file']);
    exit;
}
flock($fp, LOCK_EX);
$contents = stream_get_contents($fp);
$data = [];
if($contents){
    $data = json_decode($contents, true);
    if(!is_array($data)) $data = [];
}
$data[] = $entry;
// Rewind and truncate then write
ftruncate($fp, 0);
rewind($fp);
fwrite($fp, json_encode($data, JSON_PRETTY_PRINT));
fflush($fp);
flock($fp, LOCK_UN);
fclose($fp);

echo json_encode(['success'=>true]);
?>