<?php
/**
 * Copy this file to config.local.php and fill in your SMTP credentials.
 * For Gmail, create a 16-character App Password under Google Account > Security.
 */
return [
    "smtp" => [
        "host" => "smtp.gmail.com",
        "port" => 587,
        "encryption" => "tls", // "tls" (STARTTLS on 587) or "ssl" (465)
        "username" => "your-email@gmail.com",
        "password" => "your-app-password",
        "from_email" => "your-email@gmail.com",
        "from_name" => "CampusTrack RJIT",
    ],
];
