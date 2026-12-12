<?php

use Joomla\CMS\Component\ComponentHelper;

defined('_JEXEC') or die('Restricted access');

require_once __DIR__ . '/requestexception.php';

final class FfexplorerPaths
{
    private $root;

    public function __construct($root)
    {
        $this->root = realpath($root);

        if ($this->root === false) {
            throw new FfexplorerRequestException('The file manager root is unavailable.');
        }
    }

    public static function configured()
    {
        return self::fromSetting(ComponentHelper::getParams('com_ffexplorer')->get('root_folder', ''));
    }

    public static function fromSetting($setting)
    {
        if (!is_string($setting)) {
            throw new FfexplorerRequestException('Invalid File Manager root.');
        }

        $site = new self(JPATH_ROOT);
        $setting = str_replace('\\', '/', trim($setting));

        if ($setting === '') {
            return $site;
        }

        if (substr($setting, 0, 2) === '//') {
            throw new FfexplorerRequestException('Select a folder on the local filesystem.');
        }

        $windows = DIRECTORY_SEPARATOR === '\\';
        $absolute = $windows ? preg_match('/^[A-Za-z]:\//', $setting) : $setting[0] === '/';
        $path = $absolute ? $setting : str_replace('\\', '/', $site->root) . '/' . ltrim($setting, '/');
        $volume = $windows ? substr($path, 0, 3) : '/';
        $parts = array();

        foreach (explode('/', substr($path, strlen($volume))) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }

            if ($part === '..') {
                if (!$parts) {
                    throw new FfexplorerRequestException('The root folder is outside the filesystem.');
                }
                array_pop($parts);
                continue;
            }

            self::validateName($part);
            $parts[] = $part;
        }

        $root = str_replace('/', DIRECTORY_SEPARATOR, $volume . implode('/', $parts));
        $scope = new self($root);

        if (!is_dir($scope->root)) {
            throw new FfexplorerRequestException('The File Manager root must be a folder.');
        }

        if (is_link($root) || !$scope->samePath($root, $scope->root)) {
            throw new FfexplorerRequestException('Select the actual folder rather than a linked path.');
        }

        return $scope;
    }

    public function identifier($secret)
    {
        return hash_hmac('sha256', $this->root, $secret);
    }

    public function label()
    {
        return basename($this->root) ?: 'root';
    }

    public function existing($relativePath, $allowRoot = false)
    {
        $relativePath = str_replace('\\', '/', $relativePath);

        if (substr($relativePath, 0, 2) === '//') {
            throw new FfexplorerRequestException('Invalid root-relative path.');
        }

        $relativePath = trim($relativePath, '/');

        if ($relativePath === '') {
            if ($allowRoot) {
                return $this->root;
            }

            throw new FfexplorerRequestException('This operation requires a path below the File Manager root.');
        }

        $path = $this->root;
        foreach (explode('/', $relativePath) as $name) {
            $path = $this->child($path, $name);

            if (!file_exists($path)) {
                throw new FfexplorerRequestException('Path does not exist.');
            }
        }

        return $path;
    }

    public function child($parent, $name)
    {
        self::validateName($name);

        $path = rtrim($parent, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $name;
        clearstatcache(true, $path);
        $resolved = realpath($path);

        if (is_link($path) || ($resolved !== false && !$this->samePath($path, $resolved))) {
            throw new FfexplorerRequestException('Linked paths are outside the file manager scope.');
        }

        if (is_file($path) && (stat($path)['nlink'] ?? 0) > 1) {
            throw new FfexplorerRequestException('Files with multiple hard links are outside the file manager scope.');
        }

        return $path;
    }

    public function relative($path)
    {
        return '\\' . str_replace(DIRECTORY_SEPARATOR, '\\', ltrim(substr($path, strlen($this->root)), DIRECTORY_SEPARATOR));
    }

    public function children($directory, $skipUnsupported = false)
    {
        foreach (new FilesystemIterator($directory) as $entry) {
            try {
                $path = $this->child($directory, $entry->getFilename());

                if (!is_file($path) && !is_dir($path)) {
                    throw new FfexplorerRequestException('Unsupported filesystem entry.');
                }

                yield $path;
            } catch (FfexplorerRequestException $error) {
                if (!$skipUnsupported) {
                    throw $error;
                }
            }
        }
    }

    public function tree($directory)
    {
        foreach ($this->children($directory) as $path) {
            yield $path;

            if (is_dir($path)) {
                yield from $this->tree($path);
            }
        }
    }

    private static function validateName($name)
    {
        if ($name === '' || $name === '.' || $name === '..' || strpbrk($name, "/\\:") !== false
            || preg_match('/[\x00-\x1F\x7F]/', $name)) {
            throw new FfexplorerRequestException('Invalid file or folder name.');
        }

        if (DIRECTORY_SEPARATOR === '\\' && (rtrim($name, ' .') !== $name
            || preg_match('/^(?:CON|PRN|AUX|NUL|COM[1-9¹²³]|LPT[1-9¹²³])(?:\.|$)/iu', $name)
            || strpbrk($name, '<>"|?*') !== false)) {
            throw new FfexplorerRequestException('Invalid file or folder name.');
        }
    }

    private function samePath($left, $right)
    {
        return DIRECTORY_SEPARATOR === '\\' ? strcasecmp($left, $right) === 0 : $left === $right;
    }
}
