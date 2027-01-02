<?php

declare(strict_types=1);

namespace Par\Main\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Runs bin/pending-releases and bin/publish-releases against disposable local repositories, with a fake gh command.
 */
final class PublishReleasesTest extends TestCase
{
    private string $root;

    private string $monorepo;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/par-publish-' . bin2hex(random_bytes(8));
        $this->monorepo = $this->root . '/monorepo';
        mkdir($this->monorepo, 0777, true);
        $this->git($this->monorepo, 'init', '--quiet', '--initial-branch=main');

        // In an order that differs from the order of the dependencies.
        $packages = ['types' => ['par/comparison' => '^0.1'], 'comparison' => [], 'clock' => []];
        $this->write('.github/repository-settings.json', ['repositories' => array_map(static fn (): array => [], $packages)]);
        foreach ($packages as $package => $requires) {
            $this->write("packages/$package/composer.json", ['name' => "par/$package", 'require' => (object) $requires]);
            $this->write("packages/$package/CHANGELOG.md", "## [Unreleased]\n\n- Something.\n");
            $this->git($this->root, 'init', '--quiet', '--bare', '--initial-branch=main', "remotes/$package.git");
        }
        $this->commit('Add packages');

        // Logs the commands. Finds no existing release and refuses the tag in the file "refuse".
        $this->write('../bin/gh', <<<'BASH'
            #!/usr/bin/env bash
            [[ $2 == create ]] || exit 1
            printf '%s\n' "$*" >> "$HOME/gh.log"
            [[ ! -f $HOME/refuse || $3 != "$(< "$HOME/refuse")" ]]
            BASH);
        chmod($this->root . '/bin/gh', 0755);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->root));
    }

    public function testNothingIsPendingWithoutANewVersion(): void
    {
        self::assertSame([], $this->pending());
        $this->publish('[]');
        self::assertFileDoesNotExist($this->root . '/gh.log');
    }

    public function testItPublishesInTheOrderOfTheDependencies(): void
    {
        $this->release(['types' => '0.1.0', 'comparison' => '0.1.0']);
        $commit = $this->git($this->monorepo, 'rev-parse', 'HEAD');
        // A later commit does not belong to the release.
        $this->write('packages/comparison/later.txt', 'later');
        $this->commit('Add later');

        self::assertSame(
            [
                ['package' => 'comparison', 'version' => '0.1.0', 'commit' => $commit, 'requires' => []],
                ['package' => 'types', 'version' => '0.1.0', 'commit' => $commit, 'requires' => ['comparison']],
            ],
            $this->pending()
        );
        [$status, $output] = $this->publish();

        self::assertSame(0, $status, $output);
        self::assertSame('v0.1.0', $this->git($this->remote('comparison'), 'tag'));
        self::assertSame('v0.1.0', $this->git($this->remote('types'), 'tag'));
        self::assertSame('', $this->git($this->remote('clock'), 'tag'));
        self::assertStringNotContainsString(
            'later.txt',
            $this->git($this->remote('comparison'), 'ls-tree', '--name-only', 'v0.1.0')
        );
        self::assertSame(
            "release create comparison/v0.1.0 --target $commit --title par/comparison 0.1.0 --notes \n- Something.\n"
            . "release create types/v0.1.0 --target $commit --title par/types 0.1.0 --notes \n- Something.\n",
            file_get_contents($this->root . '/gh.log')
        );

        self::assertSame([], $this->pending());
    }

    public function testItUsesTheMergeCommitOfThePullRequest(): void
    {
        $this->git($this->monorepo, 'checkout', '--quiet', '-b', 'release');
        $this->release(['comparison' => '0.1.0']);
        $this->git($this->monorepo, 'checkout', '--quiet', 'main');
        $this->git($this->monorepo, 'merge', '--quiet', '--no-ff', '--no-edit', 'release');

        self::assertSame($this->git($this->monorepo, 'rev-parse', 'HEAD'), $this->pending()[0]['commit']);
    }

    public function testAFailureStopsOnlyThePackagesThatRequireIt(): void
    {
        $this->release(['types' => '0.1.0', 'comparison' => '0.1.0', 'clock' => '0.1.0']);
        $comparison = $this->remote('comparison');
        $tree = $this->git($comparison, 'hash-object', '-t', 'tree', '-w', '/dev/null');
        $this->git($comparison, 'update-ref', 'refs/heads/main', $this->git($comparison, 'commit-tree', '-m', 'Other', $tree));

        [$status, $output] = $this->publish();

        self::assertSame(1, $status, $output);
        self::assertStringContainsString('Failed to publish comparison 0.1.0', $output);
        self::assertStringContainsString('Skipped types 0.1.0, because comparison was not published', $output);
        self::assertStringContainsString('Published clock 0.1.0', $output);
        self::assertSame('', $this->git($comparison, 'tag'));
        self::assertSame('', $this->git($this->remote('types'), 'tag'));
        self::assertSame('v0.1.0', $this->git($this->remote('clock'), 'tag'));

        // A later run publishes the rest.
        $this->git($comparison, 'update-ref', '-d', 'refs/heads/main');
        self::assertSame(['comparison', 'types'], array_column($this->pending(), 'package'));
        [$status, $output] = $this->publish();
        self::assertSame(0, $status, $output);
        self::assertSame('v0.1.0', $this->git($this->remote('types'), 'tag'));
    }

    public function testItRetriesATagThatIsMissingInThisRepository(): void
    {
        $this->release(['types' => '0.1.0', 'comparison' => '0.1.0']);
        $this->write('../refuse', 'comparison/v0.1.0');

        [$status, $output] = $this->publish();

        self::assertSame(1, $status, $output);
        self::assertStringContainsString('could not create its tag', $output);
        self::assertStringContainsString('Published types 0.1.0', $output);

        unlink($this->root . '/refuse');
        // The next run has a new clone, without the tag that was not stored on GitHub.
        $this->git($this->monorepo, 'tag', '--delete', 'comparison/v0.1.0');
        self::assertSame(['comparison'], array_column($this->pending(), 'package'));
        [$status, $output] = $this->publish();
        self::assertSame(0, $status, $output);
        self::assertStringContainsString('already released', $output);
    }

    public function testItNeverChangesAPublishedVersion(): void
    {
        $this->release(['comparison' => '0.1.0']);
        $this->publish();
        $before = $this->git($this->remote('comparison'), 'for-each-ref', 'refs/tags');
        $this->git($this->monorepo, 'tag', '--delete', 'comparison/v0.1.0');
        $this->write('packages/comparison/CHANGELOG.md', "## [Unreleased]\n");
        $this->commit('Remove the version');
        $this->release(['comparison' => '0.1.0']);

        [$status, $output] = $this->publish();

        self::assertSame(1, $status, $output);
        self::assertStringContainsString('with other contents', $output);
        self::assertSame($before, $this->git($this->remote('comparison'), 'for-each-ref', 'refs/tags'));
    }

    public function testItRefusesARequirementThatIsNotPublished(): void
    {
        $this->release(['types' => '0.1.0']);
        $this->assertPendingFails('types 0.1.0 requires par/comparison ^0.1, but no such version is published');

        $this->release(['comparison' => '0.2.0']);
        $this->assertPendingFails('types 0.1.0 requires par/comparison ^0.1');
    }

    public function testItRefusesAnInvalidVersion(): void
    {
        $this->release(['comparison' => 'v0.1']);

        $this->assertPendingFails('v0.1 in the changelog of comparison is not a version');
    }

    public function testItRefusesAnUnreachableSplitRepository(): void
    {
        exec('rm -rf ' . escapeshellarg($this->remote('clock')));

        $this->assertPendingFails('cannot read');
    }

    /**
     * @param array<string, string> $versions
     */
    private function release(array $versions): void
    {
        foreach ($versions as $package => $version) {
            $this->write(
                "packages/$package/CHANGELOG.md",
                "## [Unreleased]\n\n## [$version] - 2027-01-31\n\n- Something.\n\n[Unreleased]: https://example.com\n"
            );
        }
        $this->commit('Release');
    }

    /**
     * @return list<array{package: string, version: string, commit: string, requires: list<string>}>
     */
    private function pending(): array
    {
        [$status, $output] = $this->execute($this->monorepo, [PHP_BINARY, dirname(__DIR__) . '/bin/pending-releases']);
        self::assertSame(0, $status, $output);

        return json_decode($output, true, flags: JSON_THROW_ON_ERROR);
    }

    private function assertPendingFails(string $message): void
    {
        [$status, $output] = $this->execute($this->monorepo, [PHP_BINARY, dirname(__DIR__) . '/bin/pending-releases']);
        self::assertSame(1, $status, $output);
        self::assertStringContainsString($message, $output);
    }

    /**
     * @return array{int, string}
     */
    private function publish(?string $releases = null): array
    {
        $releases ??= json_encode($this->pending(), JSON_THROW_ON_ERROR);

        return $this->execute($this->monorepo, [dirname(__DIR__) . '/bin/publish-releases', $releases]);
    }

    private function remote(string $package): string
    {
        return $this->root . "/remotes/$package.git";
    }

    /**
     * @param string|array<string, mixed> $contents
     */
    private function write(string $file, string|array $contents): void
    {
        $path = $this->monorepo . '/' . $file;
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }
        file_put_contents($path, is_array($contents) ? json_encode($contents, JSON_THROW_ON_ERROR) : $contents);
    }

    private function commit(string $message): void
    {
        $this->git($this->monorepo, 'add', '--all');
        $this->git($this->monorepo, 'commit', '--quiet', '-m', $message);
    }

    private function git(string $directory, string ...$arguments): string
    {
        [$status, $output] = $this->execute($directory, ['git', ...array_values($arguments)]);
        self::assertSame(0, $status, $output);

        return $output;
    }

    /**
     * @param list<string> $command
     *
     * @return array{int, string}
     */
    private function execute(string $directory, array $command): array
    {
        $environment = [
            'PATH' => $this->root . '/bin:' . getenv('PATH'),
            'HOME' => $this->root,
            'GIT_CONFIG_NOSYSTEM' => '1',
            'GIT_AUTHOR_NAME' => 'Test',
            'GIT_AUTHOR_EMAIL' => 'test@example.com',
            'GIT_COMMITTER_NAME' => 'Test',
            'GIT_COMMITTER_EMAIL' => 'test@example.com',
            'SPLIT_REMOTE_BASE' => $this->root . '/remotes',
        ];
        $output = tmpfile();
        self::assertIsResource($output);
        $process = proc_open($command, [1 => $output, 2 => $output], $pipes, $directory, $environment);
        self::assertIsResource($process);
        $status = proc_close($process);
        rewind($output);

        return [$status, trim((string) stream_get_contents($output))];
    }
}
