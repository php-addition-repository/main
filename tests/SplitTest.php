<?php

declare(strict_types=1);

namespace Par\Main\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Runs bin/split against disposable local repositories. Every remote is a directory below the test's own temporary
 * directory, so these tests cannot reach the live split repositories.
 */
final class SplitTest extends TestCase
{
    private string $root;

    private string $monorepo;

    private string $remote;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/par-split-' . bin2hex(random_bytes(8));
        $this->monorepo = $this->root . '/monorepo';

        mkdir($this->monorepo . '/packages/comparison', 0777, true);
        $this->git($this->monorepo, 'init', '--quiet', '--initial-branch=main');
        $this->commitFile('packages/comparison/composer.json', '{}');
        $this->commitFile('README.md', 'Workspace');
        $this->commitFile('packages/comparison/one.txt', 'one');

        $this->remote = $this->createRemote('comparison');
        $this->protectRemote(false, []);
    }

    protected function tearDown(): void
    {
        $this->execute($this->root, ['rm', '-rf', $this->root]);
    }

    public function testUpdatePublishesOnlyThePackage(): void
    {
        $this->assertSplitSucceeds('update', 'comparison');

        self::assertSame("composer.json\none.txt", $this->git($this->remote, 'ls-tree', '--name-only', 'main'));
        self::assertSame('2', $this->git($this->remote, 'rev-list', '--count', 'main'));
    }

    public function testUpdateFastForwardsAcrossMerges(): void
    {
        $this->assertSplitSucceeds('update', 'comparison');
        $first = $this->remoteHead();

        $this->git($this->monorepo, 'checkout', '--quiet', '-b', 'feature');
        $this->commitFile('packages/comparison/two.txt', 'two');
        $this->git($this->monorepo, 'checkout', '--quiet', 'main');
        $this->commitFile('packages/comparison/three.txt', 'three');
        $this->git($this->monorepo, 'merge', '--quiet', '--no-ff', '--no-edit', 'feature');
        $this->assertSplitSucceeds('update', 'comparison');

        self::assertNotSame($first, $this->remoteHead());
        $this->git($this->remote, 'merge-base', '--is-ancestor', $first, 'main');
        self::assertSame('two', $this->git($this->remote, 'show', 'main:two.txt'));
    }

    public function testUpdateFromAnOlderCommitChangesNothing(): void
    {
        $this->commitFile('packages/comparison/two.txt', 'two');
        $this->assertSplitSucceeds('update', 'comparison');
        $head = $this->remoteHead();

        $this->git($this->monorepo, 'checkout', '--quiet', 'HEAD~1');
        $this->assertSplitSucceeds('update', 'comparison');

        self::assertSame($head, $this->remoteHead());
    }

    public function testUpdateRefusesToReplaceExistingHistory(): void
    {
        $old = $this->createExistingHistory();

        $this->assertSplitFails('commits that are not in the split', 'update', 'comparison');

        self::assertSame($old, $this->remoteHead());
    }

    public function testCheckReportsTheStateWithoutChangingAnything(): void
    {
        $old = $this->createExistingHistory();
        $before = $this->git($this->remote, 'for-each-ref');

        $output = $this->assertSplitSucceeds('check', 'comparison');

        self::assertStringContainsString('Remote: ' . $old, $output);
        self::assertStringContainsString('State:  diverged', $output);
        self::assertSame($before, $this->git($this->remote, 'for-each-ref'));
    }

    public function testMigrateKeepsTheOldHeadAndTags(): void
    {
        $old = $this->createExistingHistory();
        $this->git($this->remote, 'tag', 'v0.0.1', $old);

        $this->assertSplitSucceeds('migrate', 'comparison', $old);

        self::assertSame('one', $this->git($this->remote, 'show', 'main:one.txt'));
        self::assertSame($old, $this->git($this->remote, 'rev-parse', 'backup/main-' . $old));
        self::assertSame($old, $this->git($this->remote, 'rev-parse', 'v0.0.1'));

        $this->commitFile('packages/comparison/two.txt', 'two');
        $this->assertSplitSucceeds('update', 'comparison');
        self::assertSame('two', $this->git($this->remote, 'show', 'main:two.txt'));
    }

    public function testMigrateRequiresTheCurrentHeadAsAuthorization(): void
    {
        $old = $this->createExistingHistory();
        $before = $this->git($this->remote, 'for-each-ref');

        $this->assertSplitFails('Usage:', 'migrate', 'comparison');
        $this->assertSplitFails('full commit id', 'migrate', 'comparison', substr($old, 0, 7));
        $this->assertSplitFails('not at the authorized', 'migrate', 'comparison', str_repeat('0', 40));

        self::assertSame($before, $this->git($this->remote, 'for-each-ref'));
    }

    public function testMigrateStopsWhenTheBranchIsProtected(): void
    {
        $old = $this->createExistingHistory();
        $before = $this->git($this->remote, 'for-each-ref');

        $this->protectRemote(true, []);
        $this->assertSplitFails('is protected', 'migrate', 'comparison', $old);
        $this->protectRemote(false, [['type' => 'non_fast_forward']]);
        $this->assertSplitFails('is protected', 'migrate', 'comparison', $old);

        self::assertSame($before, $this->git($this->remote, 'for-each-ref'));
    }

    public function testMigrateStopsWhenTheProtectionIsUnknown(): void
    {
        $old = $this->createExistingHistory();
        $this->execute($this->root, ['rm', '-rf', $this->root . '/api']);

        $this->assertSplitFails('cannot check the branch protection', 'migrate', 'comparison', $old);

        self::assertSame($old, $this->remoteHead());
    }

    public function testMigrateStoresNoBackupWhenTheServerRefusesTheReplacement(): void
    {
        $old = $this->createExistingHistory();
        $before = $this->git($this->remote, 'for-each-ref');
        $this->git($this->remote, 'config', 'receive.denyNonFastForwards', 'true');

        $this->assertSplitFails('nothing was changed', 'migrate', 'comparison', $old);

        self::assertSame($before, $this->git($this->remote, 'for-each-ref'));
    }

    public function testMigrateStopsWhenTheBackupNameIsTaken(): void
    {
        $old = $this->createExistingHistory();
        $other = $this->git($this->remote, 'commit-tree', '-m', 'Other', $old . '^{tree}');
        $this->git($this->remote, 'branch', 'backup/main-' . $old, $other);

        $this->assertSplitFails('already exists with another commit', 'migrate', 'comparison', $old);

        self::assertSame($old, $this->remoteHead());
    }

    public function testMigrateIsRefusedWhenAnUpdateIsEnough(): void
    {
        $this->assertSplitSucceeds('update', 'comparison');
        $head = $this->remoteHead();
        $this->commitFile('packages/comparison/two.txt', 'two');

        $this->assertSplitFails('no migration is needed', 'migrate', 'comparison', $head);

        self::assertSame($head, $this->remoteHead());
    }

    public function testRollbackRestoresTheOldHeadAndBlocksUpdates(): void
    {
        $old = $this->createExistingHistory();
        $this->assertSplitSucceeds('migrate', 'comparison', $old);
        $migrated = $this->remoteHead();

        $this->assertSplitFails('is not a backup branch', 'rollback', 'comparison', $migrated, 'main');
        $this->assertSplitFails('does not exist', 'rollback', 'comparison', $migrated, 'backup/none');
        $this->assertSplitFails('not at the authorized', 'rollback', 'comparison', $old, 'backup/main-' . $old);
        self::assertSame($migrated, $this->remoteHead());

        $this->assertSplitSucceeds('rollback', 'comparison', $migrated, 'backup/main-' . $old);

        self::assertSame($old, $this->remoteHead());
        self::assertSame($migrated, $this->git($this->remote, 'rev-parse', 'backup/main-' . $migrated));
        $this->assertSplitFails('commits that are not in the split', 'update', 'comparison');

        $this->assertSplitSucceeds('migrate', 'comparison', $old);
        self::assertSame($migrated, $this->remoteHead());
    }

    public function testReleaseTranslatesTheTagOfOnePackage(): void
    {
        mkdir($this->monorepo . '/packages/types');
        $this->commitFile('packages/types/composer.json', '{}');
        $this->git($this->monorepo, 'tag', 'types/v3.0.0');
        $this->tagRelease('0.1.0');
        $this->assertSplitSucceeds('update', 'comparison');
        $released = $this->remoteHead();
        $this->commitFile('packages/comparison/two.txt', 'two');
        $this->assertSplitSucceeds('update', 'comparison');
        $head = $this->remoteHead();

        $this->assertSplitSucceeds('release', 'comparison', 'comparison/v0.1.0');

        self::assertSame('v0.1.0', $this->git($this->remote, 'tag'));
        self::assertSame($released, $this->git($this->remote, 'rev-parse', 'v0.1.0'));
        self::assertSame($head, $this->remoteHead());
        self::assertStringContainsString(
            'already released',
            $this->assertSplitSucceeds('release', 'comparison', 'comparison/v0.1.0'),
        );
    }

    public function testReleaseAlsoPublishesCommitsThatWereNotSplitYet(): void
    {
        $this->assertSplitSucceeds('update', 'comparison');
        $this->tagRelease('1.0.0-rc.1');

        $this->assertSplitSucceeds('release', 'comparison', 'comparison/v1.0.0-rc.1');

        self::assertSame($this->remoteHead(), $this->git($this->remote, 'rev-parse', 'v1.0.0-rc.1'));
    }

    public function testReleaseNeverReplacesATag(): void
    {
        $this->assertSplitSucceeds('update', 'comparison');
        $this->git($this->remote, 'tag', 'v0.1.0', 'main');
        $this->tagRelease('0.1.0');
        $before = $this->git($this->remote, 'for-each-ref');

        $this->assertSplitFails('already exists', 'release', 'comparison', 'comparison/v0.1.0');

        self::assertSame($before, $this->git($this->remote, 'for-each-ref'));
    }

    public function testReleaseRefusesUnrelatedHistory(): void
    {
        $this->createExistingHistory();
        $this->tagRelease('0.1.0');
        $before = $this->git($this->remote, 'for-each-ref');

        $this->assertSplitFails('commits that are not in the split', 'release', 'comparison', 'comparison/v0.1.0');

        self::assertSame($before, $this->git($this->remote, 'for-each-ref'));
    }

    public function testReleaseRejectsUnsuitableTags(): void
    {
        $this->git($this->monorepo, 'tag', 'comparison/v0.1.0');
        $this->assertSplitFails('has no changelog', 'release', 'comparison', 'comparison/v0.1.0');
        $this->tagRelease('0.2.0');
        $this->git($this->monorepo, 'tag', 'comparison/v0.3.0');
        $this->assertSplitFails('no section for 0.3.0', 'release', 'comparison', 'comparison/v0.3.0');

        $this->assertSplitFails('Usage:', 'release', 'comparison');
        $this->assertSplitFails('does not exist', 'release', 'comparison', 'comparison/v9.0.0');
        foreach (['v0.2.0', 'types/v0.2.0', 'comparison/0.2.0', 'comparison/v0.2', 'comparison/v0.02.0', 'comparison/v0.2.0-dev'] as $tag) {
            $this->assertSplitFails('is not a release tag', 'release', 'comparison', $tag);
        }

        $this->git($this->monorepo, 'checkout', '--quiet', '-b', 'feature');
        $this->tagRelease('0.4.0');
        $this->git($this->monorepo, 'checkout', '--quiet', 'main');
        $this->assertSplitFails('is not on main', 'release', 'comparison', 'comparison/v0.4.0');

        self::assertSame('', $this->git($this->remote, 'for-each-ref'));
    }

    public function testConsumerInstallsTheReleasedPackage(): void
    {
        $this->addRealPackage('comparison');
        $this->tagRelease('0.1.0');
        $this->assertSplitSucceeds('release', 'comparison', 'comparison/v0.1.0');

        [$status, $output] = $this->installInConsumer('par/comparison', [$this->remote]);
        self::assertSame(0, $status, $output);

        self::assertSame(
            ['v0.1.0', ['par/comparison'], true, false, false],
            $this->runInConsumer(<<<'PHP'
                Composer\InstalledVersions::getPrettyVersion('par/comparison'),
                array_values(array_diff(Composer\InstalledVersions::getInstalledPackages(), ['__root__'])),
                Par\Comparison\Values::equals(1, 1),
                Par\Comparison\Values::equals(1, '1'),
                class_exists('Par\Comparison\Tests\ValuesTest'),
                PHP),
        );
    }

    public function testConsumerOfTypesNeedsAReleaseOfComparison(): void
    {
        $types = $this->createRemote('types');
        $this->addRealPackage('comparison');
        $this->addRealPackage('types');
        $this->tagRelease('0.1.0', 'types');
        $this->assertSplitSucceeds('update', 'comparison');
        $this->assertSplitSucceeds('release', 'types', 'types/v0.1.0');

        [$status, $output] = $this->installInConsumer('par/types', [$this->remote, $types]);
        self::assertNotSame(0, $status, $output);
        self::assertStringContainsString('par/types v0.1.0 requires par/comparison ^0.2', $output);

        $this->tagRelease('0.2.0');
        $this->assertSplitSucceeds('release', 'comparison', 'comparison/v0.2.0');

        [$status, $output] = $this->installInConsumer('par/types', [$this->remote, $types]);
        self::assertSame(0, $status, $output);
        self::assertEqualsCanonicalizing(
            ['par/comparison', 'par/types'],
            $this->runInConsumer(
                "...array_diff(Composer\\InstalledVersions::getInstalledPackages(), ['__root__'])",
            ),
        );
        self::assertSame(
            [true, false, false],
            $this->runInConsumer(<<<'PHP'
                Par\Types\Optional::fromNullable(1)->equals(Par\Types\Optional::fromNullable(1)),
                Par\Types\Optional::fromNullable(1)->equals(Par\Types\Optional::fromNullable('1')),
                class_exists('Par\Types\Tests\OptionalTest'),
                PHP),
        );
    }

    public function testRejectsUnknownPackagesAndShallowClones(): void
    {
        $this->assertSplitFails('unknown package', 'update', 'missing');
        $this->assertSplitFails('unknown package', 'update', '../comparison');

        $shallow = $this->root . '/shallow';
        $this->git($this->root, 'clone', '--quiet', '--depth=1', 'file://' . $this->monorepo, $shallow);
        $this->monorepo = $shallow;
        $this->assertSplitFails('shallow', 'update', 'comparison');
    }

    private function commitFile(string $path, string $contents): void
    {
        file_put_contents($this->monorepo . '/' . $path, $contents);
        $this->git($this->monorepo, 'add', $path);
        $this->git($this->monorepo, 'commit', '--quiet', '-m', 'Add ' . $path);
    }

    private function createRemote(string $package): string
    {
        $remote = $this->root . '/remotes/' . $package . '.git';
        mkdir($remote, 0777, true);
        $this->git($remote, 'init', '--quiet', '--bare', '--initial-branch=main');

        return $remote;
    }

    private function addRealPackage(string $package): void
    {
        $source = dirname(__DIR__) . '/packages/' . $package;
        [$status, $output] = $this->execute($this->root, ['cp', '-R', $source, $this->monorepo . '/packages']);
        self::assertSame(0, $status, $output);
        $this->git($this->monorepo, 'add', '--all');
        $this->git($this->monorepo, 'commit', '--quiet', '-m', 'Add the real ' . $package);
    }

    private function tagRelease(string $version, string $package = 'comparison'): void
    {
        $this->commitFile("packages/$package/CHANGELOG.md", "# Changelog\n\n## [$version] - 2027-01-31\n");
        $this->git($this->monorepo, 'tag', "$package/v$version");
    }

    /**
     * Installs a package in a new Composer project that only knows the given split repositories.
     *
     * @param list<string> $remotes
     *
     * @return array{int, string}
     */
    private function installInConsumer(string $package, array $remotes): array
    {
        $consumer = $this->root . '/consumer';
        $this->execute($this->root, ['rm', '-rf', $consumer]);
        mkdir($consumer);
        $repositories = array_map(static fn (string $url): array => ['type' => 'vcs', 'url' => $url], $remotes);
        file_put_contents($consumer . '/composer.json', json_encode([
            'repositories' => [...$repositories, ['packagist.org' => false]],
            'require' => [$package => '^0.1'],
        ], JSON_THROW_ON_ERROR));

        return $this->execute($consumer, ['composer', 'install', '--no-interaction']);
    }

    /**
     * Evaluates a list of PHP expressions in the consumer project.
     */
    private function runInConsumer(string $expressions): mixed
    {
        file_put_contents(
            $this->root . '/consumer/run.php',
            "<?php\nrequire 'vendor/autoload.php';\necho json_encode([\n$expressions\n]);\n",
        );
        [$status, $output] = $this->execute($this->root . '/consumer', [PHP_BINARY, 'run.php']);
        self::assertSame(0, $status, $output);

        return json_decode($output, true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Gives the split repository a history that is unrelated to the monorepo.
     */
    private function createExistingHistory(): string
    {
        $tree = $this->git($this->remote, 'hash-object', '-t', 'tree', '-w', '/dev/null');
        $commit = $this->git($this->remote, 'commit-tree', '-m', 'Old package', $tree);
        $this->git($this->remote, 'update-ref', 'refs/heads/main', $commit);

        return $commit;
    }

    /**
     * Writes the GitHub API responses that bin/split reads.
     *
     * @param list<array{type: string}> $rules
     */
    private function protectRemote(bool $protected, array $rules): void
    {
        $responses = ['branches' => ['protected' => $protected], 'rules/branches' => $rules];
        foreach ($responses as $path => $response) {
            $directory = $this->root . '/api/comparison/' . $path;
            if (!is_dir($directory)) {
                mkdir($directory, 0777, true);
            }
            file_put_contents($directory . '/main', json_encode($response, JSON_THROW_ON_ERROR));
        }
    }

    private function remoteHead(): string
    {
        return $this->git($this->remote, 'rev-parse', 'main');
    }

    private function assertSplitSucceeds(string ...$arguments): string
    {
        [$status, $output] = $this->execute($this->monorepo, [dirname(__DIR__) . '/bin/split', ...array_values($arguments)]);
        self::assertSame(0, $status, $output);

        return $output;
    }

    private function assertSplitFails(string $message, string ...$arguments): void
    {
        [$status, $output] = $this->execute($this->monorepo, [dirname(__DIR__) . '/bin/split', ...array_values($arguments)]);
        self::assertNotSame(0, $status, $output);
        self::assertStringContainsString($message, $output);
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
            'PATH' => (string) getenv('PATH'),
            'HOME' => $this->root,
            'GIT_CONFIG_NOSYSTEM' => '1',
            'GIT_AUTHOR_NAME' => 'Test',
            'GIT_AUTHOR_EMAIL' => 'test@example.com',
            'GIT_COMMITTER_NAME' => 'Test',
            'GIT_COMMITTER_EMAIL' => 'test@example.com',
            'SPLIT_REMOTE_BASE' => $this->root . '/remotes',
            'SPLIT_API_BASE' => 'file://' . $this->root . '/api',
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
