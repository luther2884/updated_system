<?php
/**
 * Create Sample Profile Photos
 * This script creates placeholder profile photos for demo purposes
 */

$uploadsDir = __DIR__ . '/../uploads/admins/';

// Create uploads directory if it doesn't exist
if (!is_dir($uploadsDir)) {
    mkdir($uploadsDir, 0755, true);
}

// Sample admin data with photo filenames
$sampleAdmins = [
    [
        'name' => 'John Reyes',
        'filename' => 'john_reyes.jpg',
        'badge' => 'PNP-2025-0911'
    ],
    [
        'name' => 'Maria Santos',
        'filename' => 'maria_santos.jpg',
        'badge' => 'PNP-2025-0912'
    ],
    [
        'name' => 'Carlos Mendoza',
        'filename' => 'carlos_mendoza.jpg',
        'badge' => 'PNP-2025-0913'
    ]
];

echo "Creating sample profile photos...\n";

foreach ($sampleAdmins as $admin) {
    $filePath = $uploadsDir . $admin['filename'];
    
    // Create a simple colored square as placeholder
    $image = imagecreate(200, 200);
    
    // Set background color based on name hash
    $colors = [
        imagecolorallocate($image, 52, 152, 219), // Blue
        imagecolorallocate($image, 46, 204, 113), // Green
        imagecolorallocate($image, 155, 89, 182), // Purple
        imagecolorallocate($image, 241, 196, 15), // Yellow
        imagecolorallocate($image, 230, 126, 34), // Orange
        imagecolorallocate($image, 231, 76, 60)   // Red
    ];
    
    $colorIndex = crc32($admin['name']) % count($colors);
    $bgColor = $colors[$colorIndex];
    
    // Fill background
    imagefill($image, 0, 0, $bgColor);
    
    // Add text
    $textColor = imagecolorallocate($image, 255, 255, 255);
    $fontSize = 4;
    
    // Add initials
    $initials = '';
    $nameParts = explode(' ', $admin['name']);
    foreach ($nameParts as $part) {
        $initials .= strtoupper(substr($part, 0, 1));
    }
    
    // Calculate text position (centered)
    $textWidth = imagefontwidth($fontSize) * strlen($initials);
    $textHeight = imagefontheight($fontSize);
    $x = (200 - $textWidth) / 2;
    $y = (200 - $textHeight) / 2;
    
    imagestring($image, $fontSize, $x, $y, $initials, $textColor);
    
    // Save image
    if (imagejpeg($image, $filePath, 90)) {
        echo "✓ Created {$admin['filename']} for {$admin['name']} ({$admin['badge']})\n";
    } else {
        echo "✗ Failed to create {$admin['filename']}\n";
    }
    
    imagedestroy($image);
}

echo "\nSample profile photos created successfully!\n";
echo "Photos are saved in: {$uploadsDir}\n";
?>

