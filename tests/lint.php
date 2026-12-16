<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$count = 0;
foreach (['src', 'tests', 'examples'] as $directory) {
    $path = $root . DIRECTORY_SEPARATOR . $directory;
    if (!is_dir($path)) {
        continue;
    }
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if (!$file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }
        try {
            token_get_all((string) file_get_contents($file->getPathname()), TOKEN_PARSE);
            $count++;
        } catch (ParseError $error) {
            fwrite(STDERR, $file->getPathname() . ': ' . $error->getMessage() . PHP_EOL);
            exit(1);
        }
    }
}

fwrite(STDOUT, 'PHP syntax OK for ' . $count . " files.\n");
