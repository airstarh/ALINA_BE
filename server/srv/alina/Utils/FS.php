<?php

namespace alina\Utils;

use ErrorException;
use Exception;
use FilesystemIterator;
use Throwable;

class FS
{
    /**
     * Creates a Directory by chained path.
     * If path does not exist, creates the path too.
     * PHP mkdir() cannot create a subdirectory if upper directory does not exist.
     */
    public static function mkChainedDirIfNotExists($fullPath)
    {
        $fullPath  = static::normalizePath($fullPath);
        $pathParts = explode(DIRECTORY_SEPARATOR, $fullPath);
        //Sys::fDebug($pathParts);
        $chain              = [];
        $state_NIX_ABS_PATH = false;

        foreach ($pathParts as $i => $dir) {
            if ($i === 0 && empty($dir)) {
                $state_NIX_ABS_PATH = true;
            }

            if (empty($dir)) {
                continue;
            }
            $chain[]   = $dir;
            $chainPath = implode(DIRECTORY_SEPARATOR, $chain);

            if ($state_NIX_ABS_PATH) {
                $chainPath = DIRECTORY_SEPARATOR . $chainPath;
            }

            if (! is_dir($chainPath)) {
                mkdir($chainPath);
            }
        }

        if (! is_dir($fullPath)) {
            mkdir($fullPath, 0777, true);
        }
    }

    /**
     * Path adaptation for Windows AND (*nix OR Mac).
     * Normalize path string for various path separators.
     */
    public static function normalizePath($path)
    {
        $path = str_replace('\\', DIRECTORY_SEPARATOR, $path);
        $path = str_replace('/', DIRECTORY_SEPARATOR, $path);

        return $path;
    }

    /**
     * Remove even not empty directories.
     * PHP rmdir() cannot delete not empty directory.
     * ToDO: needs test
     */
    public static function rmDirCompletely(string $path): void
    {
        if (! file_exists($path) && ! is_link($path)) {
            return;
        }

        if (is_link($path)) {
            if (DIRECTORY_SEPARATOR === '\\' && is_dir($path)) {
                @rmdir($path);
            }
            else {
                @unlink($path);
            }

            return;
        }

        if (! is_dir($path)) {
            @unlink($path);

            return;
        }

        try {
            $items = new FilesystemIterator($path, FilesystemIterator::SKIP_DOTS);
        }
        catch (Throwable) {
            return;
        }

        foreach ($items as $item) {
            $itemPath = $item->getPathname();
            clearstatcache(true, $itemPath);

            if ($item->isLink()) {
                if (DIRECTORY_SEPARATOR === '\\' && is_dir($itemPath)) {
                    @rmdir($itemPath);
                }
                else {
                    @unlink($itemPath);
                }
            }
            elseif ($item->isDir()) {
                static::rmDirCompletely($itemPath);
            }
            else {
                @unlink($itemPath);
            }
        }

        @rmdir($path);
    }

    /**
     * Check if file exists in a directory.
     * If yes: add microtime suffix to file name until name becomes unique.
     * @return string file name.
     */
    public static function unifyFileName($dir, $fileName)
    {
        $dir            = static::normalizePath($dir);
        $uniqueFileName = $fileName;
        $repeat         = true;

        do {
            $dirFile = $dir . DIRECTORY_SEPARATOR . $uniqueFileName;

            if (file_exists($dirFile)) {
                // Build suffix
                [$usec, $sec] = explode(" ", microtime());
                $suffix       = $sec;
                $suffix .= '-';
                $suffix .= str_replace(['.', ','], '', $usec);
                // Build new file name
                $fileParts   = pathinfo($fileName);
                $newFileName = '';
                $newFileName .= $fileParts['filename'];
                $newFileName .= '-';
                $newFileName .= $suffix;
                $newFileName .= (isset($fileParts['extension'])) ? '.' . $fileParts['extension'] : '';
                $uniqueFileName = $newFileName;
            }
            else {
                $repeat = false;
            }
        }
        while ($repeat);

        return $uniqueFileName;
    }

    /**
     * Retrieve file extension in upper case
     * or empty string '';
     */
    public static function fileEXT($filePath)
    {
        $extension = pathinfo($filePath, PATHINFO_EXTENSION);

        return strtolower($extension);
    }

    /**
     * Whether a file name is safe to keep as a raw file system name.
     * The check follows the strictest common denominator (Windows):
     * \ / : * ? " < > | , control characters, and trailing dot or space
     * are not portable, while Linux only forbids "/" and control characters.
     */
    public static function isFileNameSafe($fileName)
    {
        if (! is_string($fileName) || $fileName === '') {
            return false;
        }

        if (strpbrk($fileName, '\\/:*?"<>|') !== false) {
            return false;
        }

        if (preg_match('/[\x00-\x1F]/', $fileName) === 1) {
            return false;
        }

        return ! preg_match('/[. ]$/D', $fileName);
    }

    public static function mkFileIfNotExists($path)
    {
        $path = static::normalizePath($path);

        if (! file_exists($path)) {
            $pathInfo = pathinfo($path);
            $dir      = $pathInfo['dirname'];
            static::mkChainedDirIfNotExists($dir);

            if (false === file_put_contents($path, null)) {
                throw new Exception("Unable to create file {$pathInfo}");
            }
        }

        return realpath($path);
    }

    /**
     * @see buildClassNameFromBlocks
     */
    public static function buildPathFromBlocks()
    {
        $args   = func_get_args();
        $blocks = [];

        foreach ($args as $block) {
            if (is_array($block)) {
                $blocks = array_merge($blocks, $block);
            }
            else {
                $blocks[] = $block;
            }
        }
        $pp = [];

        foreach ($blocks as $i => $block) {
            $b = static::normalizePath($block);

            #####
            if ($i === 0) {
                $b = rtrim($b, DIRECTORY_SEPARATOR);
            }
            else {
                $b = trim($b, DIRECTORY_SEPARATOR);
            }

            #####
            if (empty($b)) {
                continue;
            }
            $pp[] = $b;
        }
        $path = implode(DIRECTORY_SEPARATOR, $pp);

        return $path;
    }

    public static function giveFile($realPath)
    {
        if (! file_exists($realPath)) {
            http_response_code(404);
            echo '';
            AlinaExit(__FUNCTION__);
        }

        $pathInfo = pathinfo($realPath);
        $fileSize = filesize($realPath);
        $ext      = $pathInfo['extension'];
        $baseName = $pathInfo['basename'];
        $mimeType = 'application/octet-stream';
        header('Content-Description: File Transfer');
        header('Content-Type: ' . $mimeType);
        header('Content-Disposition: attachment; filename="' . $baseName . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . $fileSize);
        readfile($realPath);
        AlinaExit(__FUNCTION__);
    }

    public static function getCleanFileName($path)
    {
        $res = pathinfo($path, PATHINFO_FILENAME);

        if (empty($res)) {
            $res = false;
        }

        return $res;
    }

    public static function getExtension($path)
    {
        $res = pathinfo($path, PATHINFO_EXTENSION);

        if (empty($res)) {
            $res = false;
        }

        return $res;
    }

    public static function countFilesInDir($dir)
    {
        $dir = rtrim($dir, DIRECTORY_SEPARATOR);
        $dir = rtrim($dir, '/');
        $dir = rtrim($dir, '\\');
        $dir = $dir . DIRECTORY_SEPARATOR . '*';
        $res = count(glob($dir));

        return $res;
    }

    public static function dirToRelativeUrlList($scan, $pathToRemove = null)
    {
        $log  = [];
        $scan = realpath($scan) . DIRECTORY_SEPARATOR . '*';

        if (empty($pathToRemove)) {
            $pathToRemove = $_SERVER['DOCUMENT_ROOT'];
        } //TODO: Adapt for CLI!!
        $pathToRemove = realpath($pathToRemove);
        $list         = glob($scan);

        foreach ($list as $index => $item) {
            $source      = $item;
            $link        = $item;
            $header      = $item;
            $description = '';

            if (is_file($item)) {
                #####
                $link = $item;
                $link = str_replace($pathToRemove, '', $link);
                $link = str_replace('\\', '/', $link);
                #####
                $source = $item;
                $source = str_replace('\\', '/', $source);
                #####
                $header      = basename($link);
                $description = '';
                #####
                $content = file_get_contents($item);

                if (preg_match("'<h1>(.*?)</h1>'si", $content, $match)) {
                    $header = $match[1];
                }

                if (preg_match("'<section>(.*?)</section>'si", $content, $match)) {
                    $description = $match[1];
                }
                $log[$index] = [
                    'source'      => $source,
                    'link'        => $link,
                    'header'      => $header,
                    'description' => $description,
                ];
            }
            #####
        }

        return $log;
    }

    public static function dirToClassActionIndex($scan)
    {
        $log  = [];
        $scan = str_replace('\\', '/', $scan);
        $scan = $scan . '/' . '*';
        $list = glob($scan);

        foreach ($list as $index => $item) {
            #####
            # Defaults:
            $source      = $item;
            $header      = $item;
            $description = '';
            $ns          = '';
            $class       = '';
            $ns_class    = '';
            $methodList  = [];
            $url         = [];

            #####
            if (is_file($item)) {
                #####
                #####
                $source = $item;
                $source = str_replace('\\', '/', $source);
                #####
                $header      = basename($item);
                $description = '';
                #####
                $content = file_get_contents($item);

                if (preg_match("'<h1>(.*?)</h1>'si", $content, $match)) {
                    $header = $match[1];
                }

                if (preg_match("'<section>(.*?)</section>'si", $content, $match)) {
                    $description = $match[1];
                }

                if (preg_match("'namespace(.*?);'si", $content, $match)) {
                    $ns = $match[1];
                }

                if (preg_match("'class\s(.*?)[\s\n]'si", $content, $match)) {
                    $class = $match[1];
                }

                #####
                if ($class) {
                    $ns_class   = Resolver::buildClassNameFromBlocks($ns, $class);
                    $methodList = get_class_methods($ns_class);

                    foreach ($methodList as $i => $m) {
                        if (str_starts_with($m, 'action')) {
                            $path  = ltrim($m, 'action');
                            $url[] = "/$class/$path";
                        }
                    }
                }
                #####
                $log[$index] = [
                    'scan'        => $scan,
                    'source'      => $source,
                    'header'      => $header,
                    'description' => $description,
                    'ns'          => $ns,
                    'class'       => $class,
                    'ns_class'    => $ns_class,
                    'methodList'  => $methodList,
                    'url'         => $url,
                ];
            }
            #####
        }

        return $log;
    }

    public static function copySmart($from, $to, $force = false)
    {
        // Validate source path
        if (! file_exists($from)) {
            throw new ErrorException("Source path does not exist: $from");
        }

        if (! is_readable($from)) {
            throw new ErrorException("Source path is not readable: $from");
        }

        // Create destination directory if it doesn't exist
        if (! file_exists($to)) {
            if (! mkdir($to, 0755, true)) {
                throw new ErrorException("Failed to create destination directory: $to");
            }
        }

        // Check if destination is writable
        if (! is_writable($to)) {
            throw new ErrorException("Destination path is not writable: $to");
        }

        // Scan source directory
        $items = scandir($from);

        foreach ($items as $item) {
            // Skip current and parent directory references
            if ($item === '.' || $item === '..') {
                continue;
            }

            $sourcePath = $from . DIRECTORY_SEPARATOR . $item;
            $destPath   = $to . DIRECTORY_SEPARATOR . $item;

            if (is_dir($sourcePath)) {
                // Recursively copy directories
                static::copySmart($sourcePath, $destPath, $force);
            }
            else {
                // Handle files - check modification dates
                if (file_exists($destPath)) {
                    $sourceMtime = filemtime($sourcePath);
                    $destMtime   = filemtime($destPath);

                    // Copy only if source file is older (earlier modification time)
                    if (
                        $force
                        || $sourceMtime > $destMtime
                    ) {
                        if (! copy($sourcePath, $destPath)) {
                            throw new ErrorException("Failed to copy file: $sourcePath to $destPath");
                        }
                    }
                }
                else {
                    // Destination file doesn't exist - copy it
                    if (! copy($sourcePath, $destPath)) {
                        throw new ErrorException("Failed to copy file: $sourcePath to $destPath");
                    }
                }
            }
        }
    }

    public static function cleanupDirectory(string $path, bool $deleteRoot = false, array $neverDelete = ['uploads']): bool
    {
        $path = rtrim($path, '/\\');

        if (! file_exists($path)) {
            trigger_error("Path does not exist: $path", E_USER_WARNING);

            return false;
        }

        if (! is_dir($path)) {
            trigger_error("Path is not a directory: $path", E_USER_WARNING);

            return false;
        }

        $dir = opendir($path);

        if (! $dir) {
            trigger_error("Cannot open directory: $path", E_USER_WARNING);

            return false;
        }

        try {
            while (($item = readdir($dir)) !== false) {
                if (
                    $item    === '.'
                    || $item === '..'
                    || in_array($item, $neverDelete)
                ) {
                    continue;
                }

                $itemPath = $path . DIRECTORY_SEPARATOR . $item;

                if (is_dir($itemPath)) {
                    if (! static::cleanupDirectory($itemPath, true, $neverDelete)) {
                        closedir($dir);

                        return false;
                    }
                }
                else {
                    if (! unlink($itemPath)) {
                        trigger_error("Failed to delete file: $itemPath", E_USER_WARNING);
                        closedir($dir);

                        return false;
                    }
                }
            }

            closedir($dir);

            if ($deleteRoot) {
                return rmdir($path);
            }

            return true;
        }
        catch (Throwable $e) {
            trigger_error("Error during directory cleanup: " . $e->getMessage(), E_USER_WARNING);
            closedir($dir);

            return false;
        }
    }
}
