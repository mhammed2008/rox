<?php
$files = [
    'public/assets/image.png',
    'public/assets/7d9fd892a409b362dc965a3aece1d56ababffe34.jpg',
    'public/assets/eead2a674e66fefc506676598e1d719f6cc5f075.jpg',
    'public/assets/image copy.png'
];

foreach ($files as $f) {
    if (file_exists($f)) {
        $s = getimagesize($f);
        echo $f . ': ' . $s[0] . 'x' . $s[1] . "\n";
    } else {
        echo $f . ': NOT FOUND' . "\n";
    }
}
