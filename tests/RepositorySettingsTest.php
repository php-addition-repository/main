<?php

declare(strict_types=1);

namespace Par\Main\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Runs a copy of bin/repository-settings with a fake gh that stores the repository in a file, so these tests cannot
 * reach GitHub.
 */
final class RepositorySettingsTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/par-settings-' . bin2hex(random_bytes(8));
        mkdir($this->root . '/bin', 0777, true);
        mkdir($this->root . '/.github');
        copy(dirname(__DIR__) . '/bin/repository-settings', $this->root . '/bin/repository-settings');
        chmod($this->root . '/bin/repository-settings', 0755);
        $this->writeSettings(['description' => 'New', 'has_wiki' => true]);
        $this->writeJson('live.json', ['name' => 'comparison', 'description' => 'Old', 'has_wiki' => true, 'has_issues' => true]);
        $this->writeFakeGh('jq -s ".[0] * .[1]" live.json - > new.json && mv new.json live.json');
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->root));
    }

    public function testCheckReportsDifferencesWithoutChangingAnything(): void
    {
        [$status, $output] = $this->runCommand('check', 'comparison');

        self::assertSame(1, $status);
        self::assertSame("has_issues: true -> false\ndescription: \"Old\" -> \"New\"", $output);
        self::assertSame('Old', $this->live()['description']);
    }

    public function testApplyChangesOnlyTheDifferences(): void
    {
        [$status, $output] = $this->runCommand('apply', 'comparison');

        self::assertSame(0, $status, $output);
        self::assertEquals(
            ['name' => 'comparison', 'description' => 'New', 'has_wiki' => true, 'has_issues' => false],
            $this->live(),
        );
        self::assertSame(0, $this->runCommand('check', 'comparison')[0]);
    }

    public function testApplyFailsWhenGitHubIgnoresASetting(): void
    {
        $this->writeFakeGh('cat > /dev/null');

        $this->assertFailsWith('did not apply every setting', 'apply', 'comparison');
    }

    public function testRefusesSettingsThatAreNotManaged(): void
    {
        $this->writeSettings(['private' => true]);

        $this->assertFailsWith('cannot be managed here: private', 'apply', 'comparison');
    }

    public function testRefusesUnlistedRepositories(): void
    {
        $this->assertFailsWith('types has no settings', 'apply', 'types');
    }

    public function testRefusesSettingsThatGitHubDoesNotReport(): void
    {
        $this->writeSettings(['homepage' => 'https://example.com']);

        $this->assertFailsWith('does not report: homepage', 'apply', 'comparison');
    }

    private function assertFailsWith(string $message, string ...$arguments): void
    {
        $before = $this->live();
        [$status, $output] = $this->runCommand(...$arguments);

        self::assertSame(1, $status);
        self::assertStringContainsString($message, $output);
        self::assertSame($before, $this->live());
    }

    /**
     * @return array{int, string}
     */
    private function runCommand(string ...$arguments): array
    {
        $command = 'PATH=' . escapeshellarg($this->root . '/fake') . ':"$PATH" '
            . implode(' ', array_map(escapeshellarg(...), [$this->root . '/bin/repository-settings', ...$arguments]));
        exec($command . ' 2>&1', $lines, $status);

        return [$status, implode("\n", $lines)];
    }

    private function writeFakeGh(string $patch): void
    {
        if (!is_dir($this->root . '/fake')) {
            mkdir($this->root . '/fake');
        }

        $script = <<<BASH
            #!/usr/bin/env bash
            set -euo pipefail
            case "$*" in
                'api repos/php-addition-repository/comparison') cat live.json ;;
                'api --method PATCH repos/php-addition-repository/comparison --input - --silent') $patch ;;
                *) echo "unexpected: $*" >&2; exit 1 ;;
            esac
            BASH;
        file_put_contents($this->root . '/fake/gh', $script);
        chmod($this->root . '/fake/gh', 0755);
    }

    /**
     * @param array<string, mixed> $comparison
     */
    private function writeSettings(array $comparison): void
    {
        $this->writeJson('.github/repository-settings.json', [
            'defaults' => ['has_issues' => false, 'has_wiki' => false],
            'repositories' => ['comparison' => $comparison],
        ]);
    }

    /**
     * @param array<string, mixed> $value
     */
    private function writeJson(string $file, array $value): void
    {
        file_put_contents($this->root . '/' . $file, json_encode($value, JSON_THROW_ON_ERROR));
    }

    /**
     * @return array<mixed>
     */
    private function live(): array
    {
        $live = json_decode((string) file_get_contents($this->root . '/live.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($live);

        return $live;
    }
}
