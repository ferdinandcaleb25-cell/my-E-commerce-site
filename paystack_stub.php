<?php
/* TEST ONLY: stands in for api.paystack.co on your own computer. */
$dir = sys_get_temp_dir() . '/studenthub-stub';
@mkdir($dir);
if ($_SERVER['REQUEST_URI'] === '/transaction/initialize') {
    $b = json_decode(file_get_contents('php://input'), true);
    file_put_contents("$dir/{$b['reference']}", $b['amount']);
    echo json_encode(['status' => true, 'data' => ['authorization_url' => 'https://checkout.test/' . $b['reference']]]);
} else {
    $ref = basename($_SERVER['REQUEST_URI']);
    $amount = (int)@file_get_contents("$dir/$ref");
    echo json_encode(['status' => true, 'data' => ['status' => 'success', 'amount' => $amount, 'currency' => 'NGN']]);
}
