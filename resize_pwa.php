<?php
function resizeImage($sourcePath, $targetPath, $newWidth, $newHeight) {
    if (!file_exists($sourcePath)) {
        echo "Source file not found: $sourcePath\n";
        return false;
    }
    list($origW, $origH) = getimagesize($sourcePath);
    $srcImage = imagecreatefrompng($sourcePath);
    if (!$srcImage) {
        echo "Could not read source: $sourcePath\n";
        return false;
    }
    
    $destImage = imagecreatetruecolor($newWidth, $newHeight);
    
    // Preserve transparency
    imagealphablending($destImage, false);
    imagesavealpha($destImage, true);
    $transparent = imagecolorallocatealpha($destImage, 255, 255, 255, 127);
    imagefilledrectangle($destImage, 0, 0, $newWidth, $newHeight, $transparent);
    
    imagecopyresampled($destImage, $srcImage, 0, 0, 0, 0, $newWidth, $newHeight, $origW, $origH);
    
    imagepng($destImage, $targetPath);
    imagedestroy($srcImage);
    imagedestroy($destImage);
    echo "Resized to {$newWidth}x{$newHeight}: $targetPath\n";
    return true;
}

$baseDir = 'c:/laragon/www/autopost/assets/img/pwa';
resizeImage("$baseDir/icon-192.png", "$baseDir/icon-192.png", 192, 192);
resizeImage("$baseDir/icon-512.png", "$baseDir/icon-512.png", 512, 512);

// For screenshot, crop or resize to exact 1280x720
list($origW, $origH) = getimagesize("$baseDir/screenshot-1.png");
$srcThumb = imagecreatefrompng("$baseDir/screenshot-1.png");
$destImage = imagecreatetruecolor(1280, 720);
imagecopyresampled($destImage, $srcThumb, 0, 0, 0, 0, 1280, 720, $origW, $origH);
imagepng($destImage, "$baseDir/screenshot-1.png");
echo "Resized screenshot to 1280x720: $baseDir/screenshot-1.png\n";

?>
