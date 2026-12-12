<?php

defined('_JEXEC') or die('Restricted access');

require_once __DIR__ . '/paths.php';

final class FfexplorerArchiveExtractor
{
    private int $writtenBytes = 0;
    private int $archiveEntries = 0;
    private int $outputEntries = 0;

    public function __construct(
        private readonly FfexplorerPaths $staging,
        private readonly int $maxBytes,
        private readonly int $maxEntries
    ) {
    }

    public function extract(string $source): void
    {
        $extension = strtolower(pathinfo($source, PATHINFO_EXTENSION));
        if ($extension === 'zip') {
            $this->extractZip($source);
            return;
        }

        $name = pathinfo($source, PATHINFO_FILENAME);
        $signature = match ($extension) {
            'tgz', 'gz', 'gzip' => "\x1f\x8b\x08",
            'tbz2', 'bz2', 'bzip2' => 'BZh',
            default => null,
        };
        if ($signature !== null && @file_get_contents($source, false, null, 0, 3) !== $signature) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_ARCHIVE_EXTRACT');
        }

        $input = match ($extension) {
            'tar' => @fopen($source, 'rb'),
            'tgz', 'gz', 'gzip' => function_exists('gzopen') ? @gzopen($source, 'rb') : false,
            'tbz2', 'bz2', 'bzip2' => function_exists('bzopen') ? @bzopen($source, 'r') : false,
            default => false,
        };

        if ($input === false) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_ARCHIVE_EXTRACT');
        }

        try {
            if (in_array($extension, ['tar', 'tgz', 'tbz2'], true) || str_ends_with(strtolower($name), '.tar')) {
                $this->extractTar($input);
            } else {
                $this->writeFile($this->entryPath($name, false), $input);
            }
        } finally {
            fclose($input);
        }
    }

    private function extractZip(string $source): void
    {
        if (!class_exists(ZipArchive::class)) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_ARCHIVE_ZIP_REQUIRED');
        }

        $zip = new ZipArchive();
        if (@$zip->open($source, ZipArchive::RDONLY) !== true) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_ARCHIVE_EXTRACT');
        }

        try {
            if ($zip->numFiles > $this->maxEntries) {
                throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_EXTRACT_ENTRY_LIMIT');
            }

            for ($index = 0; $index < $zip->numFiles; ++$index) {
                $entry = $zip->statIndex($index, ZipArchive::FL_UNCHANGED);
                if ($entry === false) {
                    throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_ARCHIVE_EXTRACT');
                }

                $mode = 0;
                if ($zip->getExternalAttributesIndex($index, $system, $attributes) && $system === ZipArchive::OPSYS_UNIX) {
                    $mode = ($attributes >> 16) & 0170000;
                    if (!in_array($mode, [0, 0040000, 0100000], true)) {
                        throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_EXTRACT_ENTRY_TYPE');
                    }
                }

                $directory = $mode === 0040000 || str_ends_with(str_replace('\\', '/', $entry['name']), '/');
                $destination = $this->entryPath($entry['name'], $directory);
                if ($directory) {
                    continue;
                }

                $this->checkSize($entry['size']);
                $input = @$zip->getStreamIndex($index);
                if ($input === false) {
                    throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_EXTRACT_COPY');
                }

                try {
                    if ($this->writeFile($destination, $input) !== $entry['size']) {
                        throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_EXTRACT_COPY');
                    }
                } finally {
                    fclose($input);
                }
            }
        } finally {
            $zip->close();
        }
    }

    private function extractTar($input): void
    {
        $global = [];
        $local = [];
        $endBlock = str_repeat("\0", 512);

        while (($header = $this->readTarBytes($input, 512)) !== $endBlock) {
            $this->countEntry($this->archiveEntries);
            $checksum = array_sum(unpack('C*', substr_replace($header, '        ', 148, 8)));
            if ($checksum !== $this->tarNumber(substr($header, 148, 8))) {
                throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_ARCHIVE_EXTRACT');
            }

            $type = $header[156];
            $size = $this->tarNumber(substr($header, 124, 12));
            if (in_array($type, ['g', 'x', 'L'], true)) {
                if ($size > 65536) {
                    throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_EXTRACT_SIZE_LIMIT');
                }

                $metadata = $this->readTarBytes($input, $size);
                $this->readTarBytes($input, (512 - $size % 512) % 512);
                if ($type === 'L') {
                    $local['path'] = rtrim($metadata, "\0");
                } elseif ($type === 'g') {
                    $global = $this->readPax($metadata) + $global;
                } else {
                    $local = $this->readPax($metadata) + $local;
                }
                continue;
            }

            $attributes = $local + $global;
            $local = [];
            $name = substr($header, 0, strcspn($header, "\0", 0, 100));
            if (substr($header, 257, 6) === "ustar\0") {
                $prefix = substr($header, 345, strcspn($header, "\0", 345, 155));
                if ($prefix !== '') {
                    $name = $prefix . '/' . $name;
                }
            }
            $name = $attributes['path'] ?? $name;
            $size = $attributes['size'] ?? $size;

            $directory = $type === '5';
            if (!in_array($type, ["\0", '0', '5', '7'], true) || ($directory && $size !== 0)) {
                throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_EXTRACT_ENTRY_TYPE');
            }

            $destination = $this->entryPath($name, $directory);
            if (!$directory) {
                $this->writeFile($destination, $input, $size);
                $this->readTarBytes($input, (512 - $size % 512) % 512);
            }
        }
    }

    private function readPax(string $data): array
    {
        $attributes = [];
        $offset = 0;
        $size = strlen($data);
        while ($offset < $size) {
            $separator = strpos($data, ' ', $offset);
            $lengthText = $separator === false ? '' : substr($data, $offset, $separator - $offset);
            $length = (int) $lengthText;
            if (!ctype_digit($lengthText) || $length <= $separator - $offset + 2 || $length > $size - $offset
                || $data[$offset + $length - 1] !== "\n") {
                throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_ARCHIVE_EXTRACT');
            }

            $record = substr($data, $separator + 1, $offset + $length - $separator - 2);
            $offset += $length;
            [$key, $value] = array_pad(explode('=', $record, 2), 2, '');
            if ($key === 'path') {
                $attributes['path'] = $value;
            } elseif ($key === 'size') {
                if (!ctype_digit($value)) {
                    throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_ARCHIVE_EXTRACT');
                }
                $attributes['size'] = (int) $value;
            } elseif (str_starts_with($key, 'GNU.sparse.') || $key === 'SCHILY.realsize') {
                throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_EXTRACT_ENTRY_TYPE');
            }
        }

        return $attributes;
    }

    private function tarNumber(string $field): int
    {
        if ((ord($field[0]) & 0x80) !== 0) {
            $number = ord($field[0]) & 0x7f;
            for ($index = 1; $index < strlen($field); ++$index) {
                $byte = ord($field[$index]);
                if ($number > intdiv(PHP_INT_MAX - $byte, 256)) {
                    throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_EXTRACT_SIZE_LIMIT');
                }
                $number = $number * 256 + $byte;
            }

            return $number;
        }

        $field = trim($field, " \0");
        if (!preg_match('/^[0-7]*$/D', $field)) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_ARCHIVE_EXTRACT');
        }

        return (int) min(octdec($field), PHP_INT_MAX);
    }

    private function readTarBytes($input, int $length): string
    {
        $data = '';
        while (strlen($data) < $length) {
            $chunk = @fread($input, $length - strlen($data));
            if ($chunk === false || $chunk === '') {
                throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_ARCHIVE_EXTRACT');
            }
            $data .= $chunk;
        }

        return $data;
    }

    private function entryPath(string $name, bool $directory): string
    {
        $name = str_replace('\\', '/', $name);
        if ($name === '' || $name[0] === '/') {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_INVALID_PATH');
        }

        $parts = array_values(array_filter(explode('/', $name), static fn (string $part): bool => $part !== '' && $part !== '.'));
        $path = $this->staging->existing('', true);
        $leaf = $directory ? null : array_pop($parts);
        foreach ($parts as $part) {
            $path = $this->staging->child($path, $part);
            if (!is_dir($path)) {
                $this->countEntry($this->outputEntries);
                if (file_exists($path) || !@mkdir($path, 0700)) {
                    throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_EXTRACT_DIRECTORY');
                }
            }
        }

        if ($directory) {
            return $path;
        }
        if ($leaf === null) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_INVALID_PATH');
        }

        return $this->staging->child($path, $leaf);
    }

    private function writeFile(string $destination, $input, ?int $length = null): int
    {
        $this->countEntry($this->outputEntries);
        if ($length !== null) {
            $this->checkSize($length);
        }

        $output = @fopen($destination, 'xb');
        if ($output === false) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_EXTRACT_CREATE');
        }

        $copied = 0;
        try {
            while ($length === null || $copied < $length) {
                $bytes = min(65536, $this->maxBytes - $this->writtenBytes + 1, $length === null ? 65536 : $length - $copied);
                $chunk = @fread($input, $bytes);
                if ($chunk === false || ($chunk === '' && ($length !== null || !feof($input)))) {
                    throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_EXTRACT_COPY');
                }
                if ($chunk === '') {
                    break;
                }

                $size = strlen($chunk);
                $this->checkSize($size);
                if (@fwrite($output, $chunk) !== $size) {
                    throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_EXTRACT_COPY');
                }
                $copied += $size;
                $this->writtenBytes += $size;
            }
        } finally {
            fclose($output);
        }

        return $copied;
    }

    private function checkSize(int $size): void
    {
        if ($size < 0 || $size > $this->maxBytes - $this->writtenBytes) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_EXTRACT_SIZE_LIMIT');
        }
    }

    private function countEntry(int &$entries): void
    {
        if ($entries >= $this->maxEntries) {
            throw new FfexplorerRequestException('COM_FFEXPLORER_ERROR_EXTRACT_ENTRY_LIMIT');
        }
        ++$entries;
    }
}
