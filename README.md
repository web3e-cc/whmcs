# Web3e Crypto Payments for WHMCS

WHMCS payment gateway module for the **Web3e** crypto gateway (hosted checkout + signed IPN).

> **Scaffold stub.** The SDK (`web3e/crypto-gateway-php`) and the WooCommerce reference are the
> template; this module follows the same 4-step shape (settings → create invoice → redirect → verify IPN).

## Target layout

WHMCS gateway modules are two files dropped into the WHMCS install:

```
modules/gateways/
  web3e.php                 # _config() settings + _link() → create invoice, redirect to checkout_url
  callback/
    web3e.php               # IPN endpoint: verify Webhook-Signature, then addInvoicePayment()
lib/                        # vendored web3e/crypto-gateway-php (bin/sync-sdk.sh)
```

## Integration points

- `web3e_config()` — module name + fields: API base URL, API key (public id), API secret, webhook secret.
- `web3e_link($params)` — call `Client::createInvoice()` with `order_id = $params['invoiceid']`, then
  render a "Pay with crypto" button linking to `checkout_url`.
- `callback/web3e.php` — read the raw body + `Webhook-Id`/`Webhook-Signature`, verify with
  `WebhookVerifier`, then on `credited`/`overpaid` call `addInvoicePayment()` (idempotent via WHMCS
  `checkCbTransID`), and `logTransaction()`.

## Notes

- Bundle the SDK (no Composer assumption on the WHMCS host) — copy `crypto-gateway-php/src` into `lib/`.
- License: MIT (WHMCS modules are not bound by GPL like WordPress.org).
