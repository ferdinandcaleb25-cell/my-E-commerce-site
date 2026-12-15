<?php
$raw = file_get_contents('php://input');
if (!valid_signature($raw, $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '')) { http_response_code(401); exit('Bad signature'); }
$event = json_decode($raw, true);
if (($event['event'] ?? '') === 'charge.success') confirm_payment((string)($event['data']['reference'] ?? '')); // an error returns 500, so Paystack retries
echo 'OK';
