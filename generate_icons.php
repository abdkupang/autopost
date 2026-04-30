<?php
$svg192 = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 192 192'><rect fill='#6366f1' width='192' height='192' rx='32'/><text x='96' y='130' text-anchor='middle' font-size='120' fill='white'>⚡</text></svg>";
$svg512 = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 512 512'><rect fill='#6366f1' width='512' height='512' rx='85'/><text x='256' y='360' text-anchor='middle' font-size='320' fill='white'>⚡</text></svg>";

if (!is_dir(__DIR__ . '/assets/img')) {
    mkdir(__DIR__ . '/assets/img', 0777, true);
}

try {
    $im192 = new Imagick();
    $im192->readImageBlob($svg192);
    $im192->setImageFormat('png24');
    $im192->writeImage(__DIR__ . '/assets/img/icon-192.png');
    $im192->clear();
    $im192->destroy();

    $im512 = new Imagick();
    $im512->readImageBlob($svg512);
    $im512->setImageFormat('png24');
    $im512->writeImage(__DIR__ . '/assets/img/icon-512.png');
    $im512->clear();
    $im512->destroy();
    echo "Success: icon-192.png and icon-512.png created.\n";
} catch (Exception $e) {
    if (extension_loaded('gd')) {
        // Fallback to simpler method if Imagick is not installed
        echo "Imagick failed, needs alternative.\n";
    } else {
        echo "GD or Imagick required.\n";
    }
}
