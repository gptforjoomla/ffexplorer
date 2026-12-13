<?php

$root = dirname(__DIR__);
$component = 'administrator/components/com_ffexplorer';
$target = __DIR__ . '/ffexplorer.zip';
$temporary = tempnam(__DIR__, 'ffexplorer-');

if ($temporary === false) {
    throw new RuntimeException('Could not create a temporary package.');
}

$zip = new ZipArchive();

try {
    if ($zip->open($temporary, ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Could not open the installation package.');
    }

    $files = [
        'ffexplorer.xml',
        'script.php',
        'LICENSE',
        "$component/access.xml",
        "$component/config.xml",
        "$component/LICENSE",
    ];

    if (simplexml_load_file("$root/ffexplorer.xml") === false) {
        throw new RuntimeException('Could not read the component manifest.');
    }

    $directories = [
        "$component/language",
        "$component/layouts",
        "$component/services",
        "$component/src",
        "$component/tmpl",
        'media/com_ffexplorer/explorer',
    ];
    foreach ($directories as $directory) {
        $source = "$root/$directory";
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            $relative = substr($file->getPathname(), strlen($source) + 1);
            $files[] = $directory . '/' . str_replace('\\', '/', $relative);
        }
    }

    sort($files, SORT_STRING);
    foreach ($files as $entry) {
        $file = "$root/$entry";
        // Check the tracked spelling even on case-insensitive build hosts.
        if (!is_file($file) || !in_array(basename($file), scandir(dirname($file)), true) || !$zip->addFile($file, $entry)) {
            throw new RuntimeException("Could not add $entry to the installation package.");
        }
    }

    if (!$zip->close() || !rename($temporary, $target)) {
        throw new RuntimeException('Could not write the installation package.');
    }
} finally {
    if (is_file($temporary)) {
        unlink($temporary);
    }
}

echo "Built $target\n";
