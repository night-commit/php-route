<?php

namespace NightCommit\PHP\Route;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

class FileInspector
{
    public static int $inspectionLimit = 5;

    public static function getFileFullNamespace(SplFileInfo $file): ?string
    {
        $fobj = $file->openFile();

        for ($i = 0; $i < self::$inspectionLimit; $i++) {
            if (preg_match("/^namespace\s+(.+?);/", $fobj->fgets(), $matches)) {
                unset($fobj);
                return trim($matches[1]) .
                    "\\" .
                    rtrim($file->getFilename(), ".php");
            }
        }

        return null;
    }
    /**
     * @param string $path
     *
     * @return ?string[]
     */
    public static function getClasses(string $path): array
    {
        $classes = [];

        $dir = new RecursiveDirectoryIterator(
            $path,
            \FilesystemIterator::SKIP_DOTS,
        );
        $iter = new RecursiveIteratorIterator($dir);

        /** @var \SplFileInfo */
        foreach ($iter as $file) {
            // echo $file->getFilename() . ":" . $file->getMTime() . "\n";
            ($class = self::getFileFullNamespace($file)) === null ?:
            $classes[] = $class;
        }

        return $classes;
    }


}
