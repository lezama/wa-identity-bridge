# Consumer integration guide

WA Identity Bridge ships two layers — a signed-URL primitive and an
optional WP_User resolver — that any plugin can pick from. Below: the
two real consumers (Mantia today, WP Carpeta soon) plus what a
third-party would do.

## Minimal bootstrap

In your plugin's main bootstrap (loaded on `plugins_loaded`):

```php
add_action( 'plugins_loaded', function () {
    if ( ! class_exists( 'WA_Identity_Bridge' ) ) {
        // wa-identity-bridge plugin not installed — soft-fail or
        // notice an admin, depending on your dependency model.
        return;
    }
    WA_Identity_Bridge::boot();
}, 5 );
```

Boot order matters: call **before** any code that tries to mint or
verify a link. Priority 5 on `plugins_loaded` puts you before most
consumer init code at the default priority 10.

## Configuration filters

All optional — set BEFORE calling `boot()`:

| Filter | Default | Purpose |
| --- | --- | --- |
| `wa_identity_bridge_role_slug` | `whatsapp_user` | WP role auto-created for WhatsApp identities. |
| `wa_identity_bridge_endpoint` | `wa-auth` | URL path that consumes magic-links. |
| `wa_identity_bridge_default_ttl` | `DAY_IN_SECONDS` | Default token lifetime. |
| `wa_identity_bridge_default_single_use` | `false` | Default replay-rejection behaviour. |
| `wa_identity_bridge_path_whitelist` | `[]` | Internal paths the redemption endpoint is allowed to redirect to. |

## Pattern: Mantia (bot already has the phone)

Mantia signs a link inside its WhatsApp webhook handler and sends the
URL back to the user. Phone comes from the WhatsApp `from` field — no
prompt needed.

```php
$url = WA_Identity_Bridge::sign_link(
    array(
        'phone' => '+59899123456',
        'name'  => 'Pedro',
    ),
    '/pronostico/g/' . $group_token . '/',
    array( 'ttl' => HOUR_IN_SECONDS )
);

// Mantia ships this URL through the WhatsApp Cloud API.
$whatsapp->send_text( $from, "Tu link: $url" );
```

On redemption, the default `wa_identity_bridge_redemption` handler
find-or-creates a WP_User keyed by the phone in the payload, logs them
in, and redirects to the signed `path`. Mantia stays opt-out — no
custom handler.

## Pattern: WP Carpeta (web-initiated, prompt then verify)

WP Carpeta starts on the web: user enters phone, gets a code on
WhatsApp via Carpeta's existing integration with the openclawp + agents-
api outbound channel, then taps a link to confirm. The library handles
the *post-WhatsApp* round-trip; Carpeta still owns the *get-the-phone*
flow.

```php
// 1. User enters phone on a Carpeta web form. Carpeta validates +
//    normalises to E.164. Carpeta calls agents-api to send the user a
//    WhatsApp message with the signed link:
$url = WA_Identity_Bridge::sign_link(
    array(
        'phone'   => $e164,
        'session' => $carpeta_session_token,
    ),
    '/carpeta/onboard/step-2/',
    array(
        'ttl'        => 10 * MINUTE_IN_SECONDS,
        'single_use' => true,
    )
);

// 2. Carpeta wants its own session bookkeeping — attach to redemption
//    at default priority so we pre-empt the default find-or-create:
add_action( 'wa_identity_bridge_redemption', function ( $payload, $path ) {
    $user = WA_Identity_Bridge::resolve_or_create( $payload['phone'] );
    if ( is_wp_error( $user ) ) {
        return; // fall through to default handler.
    }
    WA_Identity_Bridge::login_as( $user->ID );
    carpeta_session_promote( $payload['session'], $user->ID );
}, 10, 2 );
```

## Pattern: Read-only (no WP_User)

A consumer that wants signed URLs without identity — say, a bot that
just wants tamper-proof callbacks — can use the primitive alone:

```php
$callback_url = WA_Identity_Bridge::sign_link(
    array( 'survey_id' => $id, 'q' => 'reschedule' ),
    '/bot/callback/',
    array( 'ttl' => DAY_IN_SECONDS )
);

// On the receiving end, decode the payload yourself; skip login_as.
add_action( 'wa_identity_bridge_redemption', function ( $payload, $path ) {
    if ( '/bot/callback/' !== $path ) {
        return;
    }
    handle_survey_response( $payload['survey_id'], $payload['q'] );
    // Don't call login_as — the default handler will no-op because
    // payload has no 'phone' key.
}, 10, 2 );
```

## Coexistence with vendored copies

During the transition period, Mantia ships an in-tree copy of this
library under `mantia/includes/wa-identity-bridge/`. Both copies are
safe to run side-by-side: each `class-wa-identity-bridge.php` guards
on `class_exists()` and wraps its class declaration in a conditional
so PHP doesn't hoist+redeclare. Whichever require_once fires first
wins; the second no-ops cleanly.

When Mantia ships the version that drops its in-tree copy, the
standalone plugin becomes the sole source.
