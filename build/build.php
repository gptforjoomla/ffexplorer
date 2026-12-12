<?php

$component = dirname(__DIR__) . '/administrator/components/com_ffexplorer';
$language = dirname(__DIR__) . '/administrator/language/en-GB';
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
        'admin/ffexplorer.php' => "$component/ffexplorer.php",
        'admin/controller.php' => "$component/controller.php",
        'admin/access.xml' => "$component/access.xml",
        'admin/config.xml' => "$component/config.xml",
        'admin/language/en-GB.com_ffexplorer.ini' => "$language/en-GB.com_ffexplorer.ini",
        'admin/language/en-GB.com_ffexplorer.sys.ini' => "$language/en-GB.com_ffexplorer.sys.ini",
    );

    foreach (array('controllers', 'helpers', 'views', 'assets/explorer/dist', 'assets/monaco') as $directory) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator("$component/$directory", FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            $relative = substr($file->getPathname(), strlen($component) + 1);
            $files['admin/' . str_replace('\\', '/', $relative)] = $file->getPathname();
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
