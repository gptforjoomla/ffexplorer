<?php

$component = dirname(__DIR__) . '/administrator/components/com_ffexplorer';
$language = dirname(__DIR__) . '/administrator/language';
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

    $files = array(
        'ffexplorer.xml' => "$component/ffexplorer.xml",
        'script.php' => "$component/script.php",
        'admin/access.xml' => "$component/access.xml",
        'admin/config.xml' => "$component/config.xml",
        'admin/LICENSE' => dirname(__DIR__) . '/LICENSE',
    );

    $manifest = simplexml_load_file($files['ffexplorer.xml']);
    if ($manifest === false) {
        throw new RuntimeException('Could not read the component manifest.');
    }

    foreach ($manifest->administration->languages->language as $file) {
        $relative = (string) $file;
        $files["admin/language/$relative"] = "$language/$relative";
    }

    $directories = [
        'layouts' => 'admin/layouts',
        'services' => 'admin/services',
        'src' => 'admin/src',
        'tmpl' => 'admin/tmpl',
        'assets/explorer/dist' => 'media/explorer',
    ];
    foreach ($directories as $directory => $archiveDirectory) {
        $source = "$component/$directory";
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            $relative = substr($file->getPathname(), strlen($source) + 1);
            $files[$archiveDirectory . '/' . str_replace('\\', '/', $relative)] = $file->getPathname();
        }
    }

    ksort($files);
    foreach ($files as $entry => $file) {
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
