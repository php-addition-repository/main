<?php

declare(strict_types=1);

namespace Par\Main\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Runs bin/prepare-release in a disposable workspace with two small packages, without contacting Packagist.
 */
final class PrepareReleaseTest extends TestCase
{
    private const string CHANGELOG = <<<'MARKDOWN'
        # Changelog

        ## [Unreleased]

        ### Added

        - Something new.

        ## [0.1.0] - 2026-12-31

        ### Added

        - Something.

        [Unreleased]: https://github.com/php-addition-repository/main/compare/comparison/v0.1.0...main
        [0.1.0]: https://github.com/php-addition-repository/main/tree/comparison/v0.1.0/packages/comparison

        MARKDOWN;

    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/par-release-' . bin2hex(random_bytes(8));

        $this->write('packages/comparison/composer.json', '{"name": "par/comparison"}');
        $this->write('packages/comparison/CHANGELOG.md', self::CHANGELOG);
        $this->requireComparisonInTypes('^0.1 || ^0.2');
        $this->write('packages/types/CHANGELOG.md', self::CHANGELOG);
        $this->write('website/comparison/sorting.md', "# Sorting {since=unreleased}\n\n## Old {since=0.1.0}\n");
        $this->write('website/types/result.md', "# Result {since=unreleased}\n");
        $this->write('composer.json', <<<'JSON'
            {
              "require-dev": {
                "par/comparison": "^0.1",
                "par/types": "^0.1"
              },
              "repositories": [
                {
                  "type": "path",
                  "url": "packages/*",
                  "options": {
                    "versions": {
                      "par/comparison": "0.1.0",
                      "par/types": "0.1.0"
                    }
                  }
                },
                {"packagist.org": false}
              ]
            }

            JSON);
        [$status, $output] = $this->execute(['composer', 'update', '--no-interaction']);
        self::assertSame(0, $status, $output);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->root));
    }

    public function testItPreparesEveryFileOfTheRelease(): void
    {
        $composer = $this->read('composer.json');
        $before = date('Y-m-d');
        [$status, $output] = $this->prepare('comparison', '0.2.0');
        self::assertSame(0, $status, $output);

        $changelog = $this->read('packages/comparison/CHANGELOG.md');
        $date = str_contains($changelog, $before) ? $before : date('Y-m-d');
        $url = 'https://github.com/php-addition-repository/main';
        self::assertSame(
            strtr(self::CHANGELOG, [
                "## [Unreleased]\n" => "## [Unreleased]\n\n## [0.2.0] - $date\n",
                "[Unreleased]: $url/compare/comparison/v0.1.0...main" =>
                    "[Unreleased]: $url/compare/comparison/v0.2.0...main\n"
                    . "[0.2.0]: $url/tree/comparison/v0.2.0/packages/comparison",
            ]),
            $changelog
        );
        self::assertSame(
            strtr($composer, [
                '"par/comparison": "^0.1"' => '"par/comparison": "^0.2"',
                '"par/comparison": "0.1.0"' => '"par/comparison": "0.2.0"',
            ]),
            $this->read('composer.json')
        );
        self::assertSame(
            "# Sorting {since=0.2.0}\n\n## Old {since=0.1.0}\n",
            $this->read('website/comparison/sorting.md')
        );

        // The other package is not released.
        self::assertSame("# Result {since=unreleased}\n", $this->read('website/types/result.md'));
        self::assertSame(self::CHANGELOG, $this->read('packages/types/CHANGELOG.md'));

        [$status, $output] = $this->execute(['composer', 'validate', '--no-check-publish', '--no-interaction']);
        self::assertSame(0, $status, $output);
        [, $output] = $this->execute(['composer', 'show', 'par/comparison', '--no-interaction']);
        self::assertMatchesRegularExpression('/^versions : \* 0\.2\.0$/m', $output);
    }

    public function testItChangesNothingWhenAnotherPackageDoesNotAllowTheVersion(): void
    {
        $this->requireComparisonInTypes('^0.1');

        $this->assertRefused('adding "types <version>"', 'comparison', '0.2.0');
    }

    public function testItPreparesSeveralPackagesThatRequireEachOther(): void
    {
        $this->requireComparisonInTypes('^0.1');

        [$status, $output] = $this->prepare('types', '0.2.0', 'comparison', '0.2.0');

        self::assertSame(0, $status, $output);
        self::assertStringContainsString('  Release types 0.2.0 and comparison 0.2.0', $output);
        self::assertStringContainsString('"par/comparison":"^0.2"', $this->read('packages/types/composer.json'));
        $changelog = $this->read('packages/types/CHANGELOG.md');
        self::assertStringContainsString(
            "- Something new.\n\n### Changed\n\n- Requires `par/comparison` 0.2.\n\n## [0.1.0]",
            $changelog
        );
        self::assertStringContainsString('## [0.2.0] - ', $changelog);
        self::assertStringContainsString('## [0.2.0] - ', $this->read('packages/comparison/CHANGELOG.md'));
        self::assertSame("# Result {since=0.2.0}\n", $this->read('website/types/result.md'));
        [$status, $output] = $this->execute(['composer', 'validate', '--no-check-publish', '--no-interaction']);
        self::assertSame(0, $status, $output);
    }

    #[DataProvider('provideUnreleasedSections')]
    public function testItAddsTheNewRequirementToTheChangelog(string $unreleased, string $expected): void
    {
        $this->requireComparisonInTypes('^0.1');
        $this->write(
            'packages/types/CHANGELOG.md',
            str_replace("### Added\n\n- Something new.\n", $unreleased, self::CHANGELOG)
        );

        [$status, $output] = $this->prepare('comparison', '0.2.0', 'types', '0.2.0');

        self::assertSame(0, $status, $output);
        self::assertMatchesRegularExpression(
            '/^## \[0\.2\.0\] - \S+\n\n' . preg_quote($expected, '/') . '\n## \[0\.1\.0\]/m',
            $this->read('packages/types/CHANGELOG.md')
        );
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideUnreleasedSections(): iterable
    {
        $line = "- Requires `par/comparison` 0.2.\n";

        yield 'no other changes' => ['', "### Changed\n\n$line"];
        yield 'other changed line' => [
            "### Changed\n\n- One.\n\n### Fixed\n\n- Two.\n",
            "### Changed\n\n- One.\n$line\n### Fixed\n\n- Two.\n",
        ];
        yield 'later heading' => ["### Fixed\n\n- Two.\n", "### Changed\n\n$line\n### Fixed\n\n- Two.\n"];
    }

    public function testItReportsPackagesThatMayBeForgotten(): void
    {
        [$status, $output] = $this->prepare('types', '0.2.0');

        self::assertSame(0, $status, $output);
        self::assertStringContainsString('par/comparison has unreleased changes', $output);
    }

    public function testItReportsAPublishedPackageThatDoesNotAllowTheVersion(): void
    {
        $this->requireComparisonInTypes('^0.1');
        foreach ([['init', '--quiet'], ['add', 'packages'], ['commit', '--quiet', '-m', 'x'], ['tag', 'types/v0.1.0']] as $command) {
            [$status, $output] = $this->execute(
                ['git', '-c', 'user.name=Test', '-c', 'user.email=test@example.com', ...$command]
            );
            self::assertSame(0, $status, $output);
        }
        $this->requireComparisonInTypes('^0.2');

        [$status, $output] = $this->prepare('comparison', '0.2.0');

        self::assertSame(0, $status, $output);
        self::assertStringContainsString('Release par/types as well', $output);
    }

    #[DataProvider('provideInvalidReleases')]
    public function testItRefusesAnInvalidRelease(string $message, string $package, string $version): void
    {
        $this->assertRefused($message, $package, $version);
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function provideInvalidReleases(): iterable
    {
        yield 'unknown package' => ['unknown package', 'unknown', '0.2.0'];
        yield 'path as package' => ['unknown package', '../packages/comparison', '0.2.0'];
        yield 'tag as version' => ['not a version', 'comparison', 'v0.2.0'];
        yield 'prerelease' => ['not a version', 'comparison', '0.2.0-beta.1'];
        yield 'released version' => ['not newer than 0.1.0', 'comparison', '0.1.0'];
        yield 'older version' => ['not newer than 0.1.0', 'comparison', '0.0.9'];
    }

    public function testItRefusesAReleaseWithoutChanges(): void
    {
        $this->write('packages/comparison/CHANGELOG.md', str_replace('- Something new.', '', self::CHANGELOG));

        $this->assertRefused('no unreleased changes', 'comparison', '0.2.0');
    }

    private function requireComparisonInTypes(string $constraint): void
    {
        $this->write(
            'packages/types/composer.json',
            json_encode(['name' => 'par/types', 'require' => ['par/comparison' => $constraint]], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)
        );
    }

    public function testItRefusesAPackageThatIsListedTwice(): void
    {
        [$status, $output] = $this->prepare('comparison', '0.2.0', 'comparison', '0.3.0');

        self::assertSame(1, $status);
        self::assertStringContainsString('listed twice', $output);
    }

    private function assertRefused(string $message, string $package, string $version): void
    {
        $files = [
            'composer.json',
            'composer.lock',
            'packages/comparison/CHANGELOG.md',
            'website/comparison/sorting.md',
        ];
        $before = array_map($this->read(...), $files);

        [$status, $output] = $this->prepare($package, $version);

        self::assertSame(1, $status, $output);
        self::assertStringContainsString($message, $output);
        self::assertSame($before, array_map($this->read(...), $files));
    }

    /**
     * @return array{int, string}
     */
    private function prepare(string ...$arguments): array
    {
        return $this->execute([PHP_BINARY, dirname(__DIR__) . '/bin/prepare-release', ...array_values($arguments)]);
    }

    private function write(string $file, string $contents): void
    {
        $path = $this->root . '/' . $file;
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }
        file_put_contents($path, $contents);
    }

    private function read(string $file): string
    {
        return (string) file_get_contents($this->root . '/' . $file);
    }

    /**
     * @param list<string> $command
     *
     * @return array{int, string}
     */
    private function execute(array $command): array
    {
        $output = tmpfile();
        self::assertIsResource($output);
        $process = proc_open($command, [1 => $output, 2 => $output], $pipes, $this->root);
        self::assertIsResource($process);
        $status = proc_close($process);
        rewind($output);

        return [$status, trim((string) stream_get_contents($output))];
    }
}
