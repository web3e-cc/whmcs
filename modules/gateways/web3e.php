<?php
/**
 * Web3e Crypto Payments — WHMCS payment gateway module.
 *
 * A third-party (redirect) gateway: at pay time it creates a hosted-checkout invoice via the Web3e
 * API and renders a "Pay with crypto" button to the checkout_url. Settlement is confirmed by the
 * signed IPN handled in callback/web3e.php.
 *
 * @package Web3e\WHMCS
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

use Web3e\Gateway\Client;
use Web3e\Gateway\GatewayException;

require_once __DIR__ . '/web3e/lib/Web3e/Gateway/GatewayException.php';
require_once __DIR__ . '/web3e/lib/Web3e/Gateway/Signer.php';
require_once __DIR__ . '/web3e/lib/Web3e/Gateway/Client.php';
require_once __DIR__ . '/web3e/lib/Web3e/Gateway/WebhookVerifier.php';

/**
 * Module metadata.
 *
 * @return array
 */
function web3e_MetaData()
{
    return [
        'DisplayName' => 'Web3e Crypto Payments',
        'APIVersion' => '1.1',
        'DisableLocalCreditCardInput' => true,
        'TokenisedStorage' => false,
    ];
}

/**
 * Admin settings shown at Setup > Payments > Payment Gateways.
 *
 * @return array
 */
function web3e_config()
{
    return [
        'FriendlyName' => [
            'Type' => 'System',
            'Value' => 'Web3e Crypto Payments',
        ],
        'apiBase' => [
            'FriendlyName' => 'API Base URL',
            'Type' => 'text',
            'Size' => '40',
            'Default' => 'https://api.web3e.cc',
        ],
        'publicId' => [
            'FriendlyName' => 'API Key (public id)',
            'Type' => 'text',
            'Size' => '40',
        ],
        'apiSecret' => [
            'FriendlyName' => 'API Secret',
            'Type' => 'password',
            'Size' => '40',
        ],
        'webhookSecret' => [
            'FriendlyName' => 'Webhook Secret',
            'Type' => 'password',
            'Size' => '40',
            'Description' => 'Set the IPN endpoint in your Web3e dashboard to: '
                . '&lt;systemurl&gt;/modules/gateways/callback/web3e.php',
        ],
    ];
}

/**
 * Render the payment button on the invoice. Called on invoice view; a stable idempotency key keeps a
 * re-render from minting a second invoice.
 *
 * @param array $params
 * @return string
 */
function web3e_link($params)
{
    $callbackUrl = rtrim($params['systemurl'], '/') . '/modules/gateways/callback/web3e.php';

    try {
        $client = new Client($params['publicId'], $params['apiSecret'], $params['apiBase']);
        $invoice = $client->createInvoice(
            [
                'order_id' => (string) $params['invoiceid'],
                'order_amount' => (string) $params['amount'],
                'order_currency' => $params['currency'],
                'order_description' => 'Invoice #' . $params['invoiceid'],
                'success_url' => $params['returnurl'],
                'cancel_url' => $params['returnurl'],
                'callback_url' => $callbackUrl,
                'buyer_email' => isset($params['clientdetails']['email']) ? $params['clientdetails']['email'] : '',
            ],
            'whmcs-' . $params['invoiceid']
        );
    } catch (GatewayException $e) {
        return '<p style="color:#c0392b">Web3e: ' . htmlspecialchars($e->getMessage()) . '</p>';
    }

    if (empty($invoice['checkout_url'])) {
        return '<p style="color:#c0392b">Web3e: no checkout URL returned.</p>';
    }

    $url = htmlspecialchars($invoice['checkout_url']);
    $label = htmlspecialchars(!empty($params['langpaynow']) ? $params['langpaynow'] : 'Pay with crypto');

    return '<a href="' . $url . '" class="btn btn-primary">' . $label . '</a>';
}
