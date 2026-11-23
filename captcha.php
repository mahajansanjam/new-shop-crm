<?php
// Start session to store the captcha phrase
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generate a clean random 5-character alphanumeric code
$chars = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
$captcha_code = '';
$length = 5;
for ($i = 0; $i < $length; $i++) {
    $captcha_code .= $chars[random_int(0, strlen($chars) - 1)];
}

// Store in session
$_SESSION['captcha_code'] = $captcha_code;

// Image dimensions
$width = 140;
$height = 42;

// Check GD extension
if (function_exists('imagecreatetruecolor')) {
    $image = imagecreatetruecolor($width, $height);

    // Background color (clean light slate)
    $bg_color = imagecolorallocate($image, 244, 247, 251);
    imagefilledrectangle($image, 0, 0, $width, $height, $bg_color);

    // Subtle noise lines
    for ($i = 0; $i < 4; $i++) {
        $line_color = imagecolorallocate($image, random_int(180, 220), random_int(190, 230), random_int(200, 240));
        imageline($image, random_int(0, $width), random_int(0, $height), random_int(0, $width), random_int(0, $height), $line_color);
    }

    // Subtle noise dots
    for ($i = 0; $i < 60; $i++) {
        $dot_color = imagecolorallocate($image, random_int(150, 200), random_int(160, 210), random_int(180, 220));
        imagesetpixel($image, random_int(0, $width), random_int(0, $height), $dot_color);
    }

    // Draw characters with slight vertical variations
    $x = 18;
    for ($i = 0; $i < strlen($captcha_code); $i++) {
        $text_color = imagecolorallocate($image, random_int(20, 70), random_int(40, 100), random_int(120, 200));
        $y = random_int(10, 16);
        imagechar($image, 5, $x, $y, $captcha_code[$i], $text_color);
        $x += 22;
    }

    // Set headers and output PNG
    header('Content-Type: image/png');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    imagepng($image);
    imagedestroy($image);
    exit;
} else {
    // Fallback if GD is disabled
    header('Content-Type: text/plain');
    echo $captcha_code;
    exit;
}
?>