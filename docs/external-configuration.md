# External configuration (set in the hosting environment, never in git)

Values below are variable **names** only. Put real values in Render's
environment settings (or a local `.env` that is not committed).

## Google sign-in (OAuth 2.0)

Uses Laravel Socialite's server-side authorization-code flow.

1. Google Cloud Console → APIs & Services → Credentials → OAuth client ID,
   type **Web application**.
2. Authorized redirect URI: `https://<your-domain>/auth/google/callback`
   (local: `http://127.0.0.1:8000/auth/google/callback`).
3. OAuth consent screen: scopes `openid`, `email`, `profile`; add test users
   while the app is in Testing mode.
4. Environment: `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`,
   `GOOGLE_REDIRECT_URI` (must equal the URI above exactly).

Security as implemented: Socialite validates the OAuth `state`; the profile is
fetched from Google with the access token over TLS (so client-side ID-token
signature/nonce checks do not apply to this flow); `email_verified` must be
true; an existing account's Google subject cannot be replaced; Google intent
cannot change an existing role; Google passwords are never received.

## Email (one-time codes)

`MAIL_MAILER=smtp` (or another real transport), `MAIL_HOST`, `MAIL_PORT`,
`MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME`, `MAIL_FROM_ADDRESS`,
`MAIL_FROM_NAME`. The `log` mailer is treated as **unavailable**: registration
shows a delivery error instead of pretending a code was sent.

Code rules (`AccountVerificationService`): expires after 5 minutes, 5 attempts,
60-second resend cooldown, single use, a resend invalidates the previous code.

## SMS (Rider mobile codes and shipment notices, optional)

OTP: `SMS_DRIVER`, `SMS_API_URL`, `SMS_API_TOKEN`, `SMS_SENDER`.
Shipment notices: `TRANSACTIONAL_SMS_ENABLED`, `TRANSACTIONAL_SMS_DRIVER`,
`TRANSACTIONAL_SMS_ENDPOINT`, `TRANSACTIONAL_SMS_API_KEY`. With the null
driver, SMS cannot be selected and never reports false delivery.

## Storage

See `docs/deployment-migration-plan.md` §5: persistent disk at
`/var/www/html/storage/app/public` (and private files), `APP_URL` set to the
public `https://` origin.

## Must stay disabled

`config/suki_wallet.php` `checkout_enabled=false` (COD-only checkout).
`SHOPPING_ASSISTANT_ENABLED` defaults to false; enabling it sends chat text to
the configured AI provider and must be disclosed in the Privacy Policy.
