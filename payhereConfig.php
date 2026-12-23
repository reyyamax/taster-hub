<?php
/*
 * PayHere configuration.
 *
 * Keep this file server-side. Do NOT paste these values into JavaScript,
 * screenshots, GitHub, or a public chat.
 *
 * For production, place this file outside the public web root if your
 * hosting setup allows it, then update the require path in PHP files.
 */
return array(
    /* true for a PayHere Sandbox account; false only for approved Live credentials. */
    "sandbox" => true,

    /* Use credentials from the SAME PayHere Sandbox/Live account. */
    "merchant_id" => "1225693",
    "merchant_secret" => "Mjg4ODg4MzgyMjE3MjQ1MzM0OTUxNDYxNzczMTQzNTM3NzEwMzA3",

    /*
     * The full, PUBLIC HTTPS URL to this project, including its folder.
     * Examples:
     *   https://example.com/newp
     *   https://your-public-tunnel.example/newp
     *
     * Do not use localhost here. PayHere must be able to reach notify.php.
     */
    "public_base_url" => "https://YOUR-PUBLIC-HTTPS-DOMAIN/newp"
);