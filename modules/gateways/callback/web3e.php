<?php
/**
 * Web3e IPN callback for WHMCS. Set this URL as the callback in your Web3e dashboard:
 *   <systemurl>/modules/gateways/callback/web3e.php
 *
 * @package Web3e\WHMCS
 */

use Web3e\Gateway\WebhookVerifier;

require_once __DIR__ . '/../../../init.php';
require_once __DIR__ . '/../../../includes/gatewayfunctions.php';
require_once __DIR__ . '/../../../includes/invoicefunctions.php';

require_once __DIR__ . '/../web3e/lib/Web3e/Gateway/GatewayException.php';
require_once __DIR__ . '/../web3e/lib/Web3e/Gateway/WebhookVerifier.php';

$gatewayModuleName = 'web3e';
$gatewayParams = getGatewayVariables($gatewayModuleName);

if (!$gatewayParams['type']) {
    http_response_code(503);
    die('Module not activated');
}

$raw = file_get_contents('php://input');
$webhookId = isset($_SERVER['HTTP_SM_WEBHOOK_ID']) ? $_SERVER['HTTP_SM_WEBHOOK_ID'] : '';
$signature = isset($_SERVER['HTTP_SM_WEBHOOK_SIGNATURE']) ? $_SERVER['HTTP_SM_WEBHOOK_SIGNATURE'] : '';

$verifier = new WebhookVerifier($gatewayParams['webhookSecret']);
if (!$verifier->verify((string) $raw, $webhookId, $signature)) {
    logTransaction($gatewayParams['name'], $raw, 'Rejected — invalid signature');
    http_response_code(401);
    die('invalid signature');
}

$event = json_decode((string) $raw, true);
$payment = isset($event['payment']) && is_array($event['payment']) ? $event['payment'] : [];
$invoiceId = isset($payment['merchant_order_id']) ? $payment['merchant_order_id'] : null;
$status = isset($payment['status']) ? $payment['status'] : '';
$transId = isset($payment['id']) ? $payment['id'] : '';
$amount = isset($payment['accounting_amount']) && $payment['accounting_amount'] !== ''
    ? $payment['accounting_amount']
    : (isset($payment['order_amount']) ? $payment['order_amount'] : '0');

// Only a credited (or overpaid) payment settles the invoice. Redeliveries are idempotent:
// checkCbTransID() aborts on a transaction id already recorded.
if ($invoiceId !== null && in_array($status, ['credited', 'overpaid'], true)) {
    $invoiceId = checkCbInvoiceID($invoiceId, $gatewayParams['name']);
    checkCbTransID($transId);
    addInvoicePayment($invoiceId, $transId, $amount, 0, $gatewayModuleName);
    logTransaction($gatewayParams['name'], $event, 'Success');
} else {
    // In-flight or non-settling status — log for traceability, no invoice change.
    logTransaction($gatewayParams['name'], $event, 'Info — status ' . $status);
}

http_response_code(200);
echo 'ok';
