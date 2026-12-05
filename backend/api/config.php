<?php
// Frontend ko contract address chahiye -> yahan se milta hai
require_once __DIR__ . '/../db.php';
json_out(['contractAddress' => CONTRACT_ADDRESS, 'chainId' => 11155111]);
