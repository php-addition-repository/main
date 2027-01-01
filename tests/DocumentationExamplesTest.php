<?php

declare(strict_types=1);

namespace Par\Main\Tests;

use FilesystemIterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Runs the examples of the documentation website. Each `// => output` comment must match a line of the real output.
 */
final class DocumentationExamplesTest extends TestCase
{
    private const string DIRECTORY = __DIR__ . '/../website/examples';

    #[DataProvider('examples')]
    public function testExamplePrintsTheDocumentedOutput(string $file): void
    {
        preg_match_all('~// => (.+)$~m', (string) file_get_contents($file), $matches);
        self::assertNotEmpty($matches[1], 'The example documents no output.');

        // Without php.ini, so that extensions such as Xdebug do not change the output of var_dump().
        $command = [
            PHP_BINARY,
            '-n',
            '-d',
            'display_errors=1',
            '-d',
            'error_reporting=-1',
            '-d',
            'auto_prepend_file=' . dirname(__DIR__) . '/vendor/autoload.php',
            $file,
        ];
        exec(implode(' ', array_map(escapeshellarg(...), $command)) . ' 2>&1', $output, $exitCode);

        self::assertSame($matches[1], $output);
        self::assertSame(0, $exitCode);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function examples(): iterable
    {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(self::DIRECTORY, FilesystemIterator::SKIP_DOTS)
        );

        /** @var SplFileInfo $file */
        foreach ($files as $file) {
            yield substr($file->getPathname(), strlen(self::DIRECTORY) + 1) => [$file->getPathname()];
        }
    }
}
