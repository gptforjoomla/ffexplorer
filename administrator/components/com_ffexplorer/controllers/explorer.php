<?php

/**
 * @package     FF Explorer
 * @subpackage  com_ffexplorer
 *
 * @copyright   https://github.com/trananhmanh89/ffexplorer
 * @license     MIT
 */

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;
use Joomla\Filesystem\Path;

defined('_JEXEC') or die('Restricted access');

require_once __DIR__ . '/../helpers/taskcontroller.php';
require_once __DIR__ . '/../helpers/paths.php';
require_once __DIR__ . '/../helpers/archiveextractor.php';

class FfexplorerControllerExplorer extends FfexplorerTaskController
{
    public function explodeFolder()
    {
        $paths = $this->paths();
        $directory = $paths->existing($this->input->getString('path', ''), true);
        $items = array();

        foreach ($paths->children($directory, true) as $path) {
            $items[] = array(
                'path' => $paths->relative($path),
                'name' => basename($path),
                'type' => is_dir($path) ? 'folder' : 'file',
            );
        }

        $this->sendJson($items);
    }

    public function openFile()
    {
        $paths = $this->paths();
        $file = $paths->existing($this->input->getString('path', ''));
        $this->requireFile($file);

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file);

        $textFormats = array(
            'application/javascript',
            'application/json',
            'application/x-empty',
            'application/xml',
            'image/svg+xml',
            'inode/x-empty',
        );
        if ($mime === false || (strpos($mime, 'text/') !== 0 && !in_array($mime, $textFormats, true))) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_FILE_NOT_TEXT');
        }

        $content = file_get_contents($file);
        if ($content === false || !preg_match('//u', $content)) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_FILE_NOT_UTF8');
        }

        $this->response('content', $content);
    }

    public function download()
    {
        $paths = $this->paths();
        $path = $paths->existing($this->input->getString('path', ''));
        $this->requireFile($path);

        $name = basename($path);
        $fallback = preg_replace('/[^a-zA-Z0-9._ -]/', '_', $name);
        $disposition = "attachment; filename=\"$fallback\"; filename*=UTF-8''" . rawurlencode($name);
        $this->streamFile($path, 'application/octet-stream', $disposition, $paths);
    }

    public function previewImage()
    {
        $paths = $this->paths();
        $path = $paths->existing($this->input->getString('path', ''));
        $this->requireFile($path);
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);

        if (!in_array($mime, array('image/jpeg', 'image/png', 'image/gif', 'image/bmp', 'image/webp'), true)) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_IMAGE_PREVIEW');
        }

        $this->streamFile($path, $mime, 'inline');
    }

    private function streamFile($path, $mime, $disposition, ?FfexplorerPaths $downloadPaths = null)
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_FILE_READ');
        }

        if ($downloadPaths !== null) {
            $this->logFileAction($downloadPaths, 'COM_FFEXPLORER_LOG_DOWNLOAD_STARTED', $path);
        }

        if (ob_get_level() > 0) {
            ob_clean();
        }

        header('Content-Type: ' . $mime);
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: ' . $disposition);
        header('Cache-Control: no-store');

        if (fpassthru($handle) === false) {
            FfexplorerLogs::error('File stream failed.');
        }
        fclose($handle);
        $this->app->close();
    }

    public function getPermission()
    {
        $paths = $this->paths();
        $path = $paths->existing($this->input->getString('path', ''));
        $this->response('permission', Path::getPermissions($path));
    }

    public function setPermission()
    {
        $paths = $this->paths(true);
        $path = $paths->existing($this->input->getString('path', ''));
        $mode = $this->input->getString('mode', '');

        if (!preg_match('/^[0-7]{3}$/D', $mode) || !chmod($path, octdec($mode))) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_PERMISSION_WRITE');
        }

        $this->logFileAction($paths, 'COM_FFEXPLORER_LOG_PERMISSIONS_CHANGED', $path);
        $this->response('success', true);
    }

    public function saveContent()
    {
        $paths = $this->paths(true);
        $file = $paths->existing($this->input->getString('path', ''));
        $this->requireFile($file);
        $content = $this->input->get('content', '', 'raw');

        if (!is_string($content) || !File::write($file, $content)) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_FILE_WRITE');
        }

        $this->logFileAction($paths, 'COM_FFEXPLORER_LOG_FILE_SAVED', $file);
        $this->response('success', true);
    }

    public function newFile()
    {
        $paths = $this->paths(true);
        $parent = $this->requestedDirectory($paths, 'path');
        $file = $paths->child($parent, $this->input->getString('name', ''));

        if (file_exists($file)) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_NAME_EXISTS');
        }

        $handle = fopen($file, 'xb');
        if ($handle === false) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_FILE_CREATE');
        }

        fclose($handle);
        $this->logFileAction($paths, 'COM_FFEXPLORER_LOG_FILE_CREATED', $file);
        $this->response('success', true);
    }

    public function newFolder()
    {
        $paths = $this->paths(true);
        $parent = $this->requestedDirectory($paths, 'path');
        $folder = $paths->child($parent, $this->input->getString('name', ''));

        if (file_exists($folder) || !mkdir($folder)) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_FOLDER_CREATE');
        }

        $this->logFileAction($paths, 'COM_FFEXPLORER_LOG_FOLDER_CREATED', $folder);
        $this->response('success', true);
    }

    public function renameFile()
    {
        $this->renameItem(false);
    }

    public function renameFolder()
    {
        $this->renameItem(true);
    }

    protected function renameItem($directory)
    {
        $paths = $this->paths(true);
        $oldPath = $paths->existing($this->input->getString('oldPath', ''));
        if ($directory) {
            $this->requireDirectory($oldPath);
        } else {
            $this->requireFile($oldPath);
        }

        $name = $this->input->getString('newName', '');
        $newPath = $paths->child(dirname($oldPath), $name);

        if (file_exists($newPath) || !rename($oldPath, $newPath)) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_ITEM_RENAME');
        }

        if (is_callable(array(File::class, 'invalidateFileCache'))) {
            File::invalidateFileCache($oldPath);
            File::invalidateFileCache($newPath);
        }
        $this->logFileAction($paths, 'COM_FFEXPLORER_LOG_ITEM_RENAMED', $oldPath, $newPath);
        $this->response('data', array('path' => $paths->relative($newPath), 'name' => $name));
    }

    public function deleteFile()
    {
        $paths = $this->paths(true);
        $path = $paths->existing($this->input->getString('path', ''));
        $this->requireFile($path);

        if (!File::delete($path)) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_FILE_DELETE');
        }

        $this->logFileAction($paths, 'COM_FFEXPLORER_LOG_FILE_DELETED', $path);
        $this->response('success', true);
    }

    public function deleteFolder()
    {
        $paths = $this->paths(true);
        $directory = $paths->existing($this->input->getString('path', ''));
        $this->requireDirectory($directory);

        // Validate the entire subtree before deleting anything.
        $entries = iterator_to_array($paths->tree($directory), false);
        foreach (array_reverse($entries) as $entry) {
            $entry = $paths->existing($paths->relative($entry));
            if (!(is_dir($entry) ? rmdir($entry) : File::delete($entry))) {
                throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_FOLDER_ENTRY_DELETE');
            }
        }

        if (!rmdir($directory)) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_FOLDER_DELETE');
        }

        $this->logFileAction($paths, 'COM_FFEXPLORER_LOG_FOLDER_DELETED', $directory);
        $this->response('success', true);
    }

    public function upload()
    {
        $paths = $this->paths(true);
        $parent = $this->requestedDirectory($paths, 'path');
        $file = $this->input->files->get('file', array(), 'raw');
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_UPLOAD_LIMIT');
        }

        if ($error !== UPLOAD_ERR_OK || !is_string($file['name'] ?? null) || !is_string($file['tmp_name'] ?? null)) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_UPLOAD_RECEIVE');
        }

        $target = $paths->child($parent, $file['name']);
        $reservation = @fopen($target, 'xb');
        if ($reservation === false) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_NAME_EXISTS');
        }

        fclose($reservation);
        try {
            if (!File::upload($file['tmp_name'], $target, false, true)) {
                throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_UPLOAD_MOVE');
            }
        } catch (Throwable $error) {
            unlink($target);
            throw $error;
        }

        $this->logFileAction($paths, 'COM_FFEXPLORER_LOG_FILE_UPLOADED', $target);
        $this->response('success', true);
    }

    public function compress()
    {
        $paths = $this->paths(true);
        $path = $paths->existing($this->input->getString('path', ''));
        $directory = $this->input->get('target', null, 'raw') === null
            ? dirname($path)
            : $this->requestedDirectory($paths, 'target');
        $name = $this->input->get('name', null, 'raw');
        if ($name === null) {
            $name = pathinfo($path, PATHINFO_FILENAME);
        } else {
            if (!is_string($name)) {
                throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_INVALID_NAME');
            }

            $name = trim($name, ' ');
            if (str_ends_with(strtolower($name), '.zip')) {
                $name = rtrim(substr($name, 0, -4), ' ');
            }

            if ($name === '' || $name === '.' || $name === '..') {
                throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_INVALID_NAME');
            }
        }
        $paths->child($directory, $name . '.zip');

        if (!class_exists(ZipArchive::class)) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_ARCHIVE_ZIP_REQUIRED');
        }

        $temporary = @tempnam($directory, '.ffexplorer-zip-');
        try {
            // tempnam can fall back to the system temp directory.
            if ($temporary === false || realpath(dirname($temporary)) !== realpath($directory)) {
                throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_ARCHIVE_DESTINATION');
            }

            $this->writeArchive($paths, $path, $temporary);
            $archive = $this->publishArchive($paths, $directory, $name, $temporary);
        } finally {
            if ($temporary !== false && is_file($temporary)) {
                @unlink($temporary);
            }
        }

        $this->logFileAction($paths, 'COM_FFEXPLORER_LOG_ZIP_CREATED', $path, $archive);
        $this->sendJson(array('success' => true, 'path' => $paths->relative($archive)));
    }

    private function writeArchive(FfexplorerPaths $paths, string $source, string $temporary): void
    {
        $archive = new ZipArchive();
        if (@$archive->open($temporary, ZipArchive::OVERWRITE) !== true) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_ARCHIVE_DESTINATION');
        }

        try {
            $this->addArchiveEntry($archive, $source, basename($source));
            if (is_dir($source)) {
                $offset = strlen(rtrim(dirname($source), DIRECTORY_SEPARATOR)) + 1;
                foreach ($paths->tree($source) as $entry) {
                    // The destination may be inside the source folder.
                    if ($paths->samePath($entry, $temporary)) {
                        continue;
                    }

                    $name = str_replace(DIRECTORY_SEPARATOR, '/', substr($entry, $offset));
                    $this->addArchiveEntry($archive, $entry, $name);
                }
            }
        } catch (Throwable $error) {
            // Discard queued entries when adding them fails before close().
            $archive->unchangeAll();
            @$archive->close();
            throw $error;
        }

        // PHP releases the archive handle even when close() fails.
        if (!@$archive->close()) {
            $status = $archive->status;
            FfexplorerLogs::error(sprintf(
                'ZIP close failed (ZIP error %d, system error %d).',
                $status,
                $archive->statusSys
            ));

            $message = match ($status) {
                ZipArchive::ER_NOENT, ZipArchive::ER_OPEN, ZipArchive::ER_READ, ZipArchive::ER_EOF => 'COM_FFEXPLORER_ERROR_COMPRESS_READ',
                ZipArchive::ER_TMPOPEN, ZipArchive::ER_WRITE, ZipArchive::ER_RENAME => 'COM_FFEXPLORER_ERROR_ARCHIVE_DESTINATION',
                default => 'COM_FFEXPLORER_ERROR_ARCHIVE_CREATE',
            };
            throw new FfexplorerRequestException($message, 500);
        }
    }

    private function addArchiveEntry(ZipArchive $archive, string $entry, string $name): void
    {
        if (is_dir($entry)) {
            if (!$archive->addEmptyDir($name)) {
                throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_ARCHIVE_CREATE');
            }
        } elseif (!is_file($entry) || !is_readable($entry) || !@$archive->addFile($entry, $name)) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_COMPRESS_READ');
        }
    }

    private function publishArchive(FfexplorerPaths $paths, string $directory, string $name, string $temporary): string
    {
        for ($index = 0; $index < 100; ++$index) {
            $suffix = $index === 0 ? '' : '(' . $index . ')';
            $target = $paths->child($directory, $name . $suffix . '.zip');

            if (file_exists($target)) {
                continue;
            }

            $reservation = @fopen($target, 'xb');
            if ($reservation === false) {
                if (file_exists($target)) {
                    continue;
                }
                throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_ARCHIVE_DESTINATION');
            }

            fclose($reservation);
            if (!@rename($temporary, $target)) {
                @unlink($target);
                throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_ARCHIVE_DESTINATION');
            }

            return $target;
        }

        throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_ARCHIVE_NAME');
    }

    public function extract()
    {
        $paths = $this->paths(true);
        $source = $paths->existing($this->input->getString('source', ''));
        $target = $this->requestedDirectory($paths, 'target');
        $this->requireFile($source);

        $params = ComponentHelper::getParams('com_ffexplorer');
        $maxMegabytes = max(1, min(intdiv(PHP_INT_MAX, 1048576), (int) $params->get('extract_max_megabytes', 1024)));
        $maxEntries = max(1, (int) $params->get('extract_max_entries', 10000));

        $workspace = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ffexplorer-' . bin2hex(random_bytes(16));
        if (!mkdir($workspace, 0700)) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_EXTRACT_TEMP_DIR');
        }

        $created = array();
        try {
            $stagedPaths = new FfexplorerPaths($workspace);
            (new FfexplorerArchiveExtractor($stagedPaths, $maxMegabytes * 1048576, $maxEntries))->extract($source);
            $staging = $stagedPaths->existing('', true);
            $destinations = array($staging => $target);

            foreach ($stagedPaths->tree($staging) as $entry) {
                $destination = $paths->child($destinations[dirname($entry)], basename($entry));
                if (file_exists($destination) && (!is_dir($entry) || !is_dir($destination))) {
                    throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_EXTRACT_CONFLICT');
                }

                $destinations[$entry] = $destination;
            }

            unset($destinations[$staging]);
            foreach ($destinations as $entry => $destination) {
                $parent = $paths->existing($paths->relative(dirname($destination)), true);
                $this->requireDirectory($parent);
                $destination = $paths->child($parent, basename($destination));
                if (is_dir($entry)) {
                    if (!is_dir($destination)) {
                        if (!mkdir($destination)) {
                            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_EXTRACT_DIRECTORY');
                        }
                        $created[$destination] = true;
                    }
                    continue;
                }

                $output = @fopen($destination, 'xb');
                if ($output === false) {
                    throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_EXTRACT_CREATE');
                }
                $created[$destination] = false;

                $input = fopen($entry, 'rb');
                $copied = $input !== false ? stream_copy_to_stream($input, $output) : false;

                if ($input !== false) {
                    fclose($input);
                }
                fclose($output);

                if ($copied === false || $copied !== filesize($entry)) {
                    throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_EXTRACT_COPY');
                }
            }
        } catch (Throwable $error) {
            foreach (array_reverse($created, true) as $destination => $isDirectory) {
                $isDirectory ? rmdir($destination) : unlink($destination);
            }
            throw $error;
        } finally {
            Folder::delete($workspace);
        }

        $this->logFileAction($paths, 'COM_FFEXPLORER_LOG_ARCHIVE_EXTRACTED', $source, $target);
        $this->response('success', true);
    }

    private function logFileAction(FfexplorerPaths $paths, string $messageKey, string $path, ?string $destination = null): void
    {
        $metadata = ['path' => str_replace('\\', '/', $paths->relative($path))];
        if ($destination !== null) {
            $metadata['destination'] = str_replace('\\', '/', $paths->relative($destination));
        }

        FfexplorerLogs::action($messageKey, $metadata);
    }

    private function paths($write = false)
    {
        $this->authorize('files', $write);
        $paths = FfexplorerPaths::configured();
        $identifier = $paths->identifier(Factory::getConfig()->get('secret'));

        if (!hash_equals($identifier, $this->input->getString('fileRoot', ''))) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_ROOT_CHANGED', 409);
        }

        return $paths;
    }

    private function requestedDirectory(FfexplorerPaths $paths, $field)
    {
        $relative = $this->input->get($field, '', 'raw');
        if (!is_string($relative) || $relative === '') {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_DESTINATION_REQUIRED');
        }

        $path = $paths->existing($relative, true);
        $this->requireDirectory($path);

        return $path;
    }

    private function requireFile($path)
    {
        if (!is_file($path)) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_FILE_NOT_FOUND');
        }
    }

    private function requireDirectory($path)
    {
        if (!is_dir($path)) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_FOLDER_NOT_FOUND');
        }
    }
}
