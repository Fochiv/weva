<?php
declare(strict_types=1);

// Copy to password-reset.local.php and set a callable after choosing a delivery method.
// The callable receives (string $destination, string $resetUrl) and must return true on success.
return [
    'sender' => null,
];
