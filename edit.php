<?php
// edit.php - edits an existing entry by index (idx)
header('Content-Type: application/json');
$dataFile = __DIR__ . '/data.json';
if(!file_exists($dataFile)){
    echo json_encode(['success'=>false,'error'=>'Data file missing']);
    exit;
}
$idx = isset($_POST['idx']) ? intval($_POST['idx']) : -1;
$product = isset($_POST['product']) ? trim($_POST['product']) : '';
$quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 0;
$price = isset($_POST['price']) ? floatval($_POST['price']) : 0.0;

if($product === ''){
    echo json_encode(['success'=>false,'error'=>'Product name required']);
    exit;
}

$fp = fopen($dataFile, 'c+');
if(!$fp){
    echo json_encode(['success'=>false,'error'=>'Cannot open data file']);
    exit;
}
flock($fp, LOCK_EX);
$contents = stream_get_contents($fp);
$data = json_decode($contents, true);
if(!is_array($data)){
    $data = [];
}
if($idx < 0 || $idx >= count($data)){
    flock($fp, LOCK_UN);
    fclose($fp);
    echo json_encode(['success'=>false,'error'=>'Invalid index']);
    exit;
}
// Update fields but preserve datetime
$data[$idx]['product'] = $product;
$data[$idx]['quantity'] = $quantity;
$data[$idx]['price'] = $price;
// Save
ftruncate($fp, 0);
rewind($fp);
fwrite($fp, json_encode($data, JSON_PRETTY_PRINT));
fflush($fp);
flock($fp, LOCK_UN);
fclose($fp);

echo json_encode(['success'=>true]);
?>