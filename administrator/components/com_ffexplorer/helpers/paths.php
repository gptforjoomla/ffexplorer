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
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_ROOT_UNAVAILABLE');
        }
    }

    public static function configured()
    {
        return self::fromSetting(ComponentHelper::getParams('com_ffexplorer')->get('root_folder', ''));
    }

    public static function fromSetting($setting)
    {
        if (!is_string($setting)) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_INVALID_ROOT');
        }

        $site = new self(JPATH_ROOT);
        $setting = str_replace('\\', '/', trim($setting));

        if ($setting === '') {
            return $site;
        }

        if (substr($setting, 0, 2) === '//') {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_ROOT_LOCAL');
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
                    throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_ROOT_OUTSIDE');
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
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_ROOT_NOT_FOLDER');
        }

        if (is_link($root) || !$scope->samePath($root, $scope->root)) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_ROOT_LINK');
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
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_INVALID_PATH');
        }

        $relativePath = trim($relativePath, '/');

        if ($relativePath === '') {
            if ($allowRoot) {
                return $this->root;
            }

            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_PATH_BELOW_ROOT');
        }

        $path = $this->root;
        foreach (explode('/', $relativePath) as $name) {
            $path = $this->child($path, $name);

            if (!file_exists($path)) {
                throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_PATH_NOT_FOUND');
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
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_LINKED_PATH');
        }

        if (is_file($path) && (stat($path)['nlink'] ?? 0) > 1) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_HARD_LINK');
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
                    throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_UNSUPPORTED_ENTRY');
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
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_INVALID_NAME');
        }

        if (DIRECTORY_SEPARATOR === '\\' && (rtrim($name, ' .') !== $name
            || preg_match('/^(?:CON|PRN|AUX|NUL|COM[1-9¹²³]|LPT[1-9¹²³])(?:\.|$)/iu', $name)
            || strpbrk($name, '<>"|?*') !== false)) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_INVALID_NAME');
        }
    }

    private function samePath($left, $right)
    {
        return DIRECTORY_SEPARATOR === '\\' ? strcasecmp($left, $right) === 0 : $left === $right;
    }
}
