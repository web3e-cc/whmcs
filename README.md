# Web3e Crypto Payments for WHMCS

Accept USDT and other crypto in **WHMCS** via the Web3e gateway — hosted checkout + signed IPN.
Built on [`web3e/crypto-gateway-php`](https://github.com/web3e-cc/crypto-gateway-php).

## How it works

1. On an invoice, the module calls `POST /invoices` and renders a **Pay with crypto** button to the
   returned `checkout_url` (a stable idempotency key keeps re-renders from minting duplicate invoices).
2. When the payment is credited, Web3e POSTs a **signed** IPN to `callback/web3e.php`.
3. The callback verifies the `Webhook-Signature`, then records the payment with `addInvoicePayment()`
   (idempotent via `checkCbTransID`).

## Install

Copy the module into your WHMCS install:

```
modules/gateways/web3e.php
modules/gateways/web3e/lib/…              # bundled SDK
modules/gateways/callback/web3e.php
```

Or from this repo: run `bin/sync-sdk.sh` to vendor the SDK, then copy `modules/` into your WHMCS root.

## Configure (Setup → Payments → Payment Gateways → Web3e Crypto Payments)

| Field | Value |
|---|---|
| API Base URL | `https://api.web3e.cc` |
| API Key (public id) | `gwk_…` from your Web3e dashboard |
| API Secret | the matching secret |
| Webhook Secret | the IPN signing secret from your dashboard |

Then set the IPN endpoint in your Web3e dashboard to:
`https://YOUR-WHMCS/modules/gateways/callback/web3e.php`

## Develop

```bash
composer install     # pulls web3e/crypto-gateway-php
bin/sync-sdk.sh      # vendors the SDK into modules/gateways/web3e/lib/
```

## License

MIT — see [LICENSE](LICENSE).
