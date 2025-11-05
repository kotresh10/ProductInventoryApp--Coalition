<?php
// load.php - returns the JSON data array
header('Content-Type: application/json');
$dataFile = __DIR__ . '/data.json';
if(!file_exists($dataFile)){
    file_put_contents($dataFile, json_encode([]));
}
$contents = file_get_contents($dataFile);
if(!$contents) $contents = '[]';
echo $contents;
?>