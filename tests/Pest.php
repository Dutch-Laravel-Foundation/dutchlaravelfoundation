<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;
use Statamic\Facades\Stache;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->in('Feature', 'Unit');

/*
 * Helpers shared by several test files.
 */

function inertiaHeaders(): array
{
    return [
        'Accept' => 'application/json',
        'X-Inertia' => 'true',
        'X-Inertia-Version' => hash_file('xxh128', public_path('build/manifest.json')),
    ];
}

function inertiaVisit(string $uri): TestResponse
{
    return test()->withHeaders(inertiaHeaders())->get($uri);
}

/**
 * Point every Statamic Stache store that reads `content/` at a private copy.
 *
 * Tests that save or delete entries must call this first. Parallel test
 * processes traverse the shared `content/` tree, so a fixture file written
 * there and removed again can vanish mid-traversal in another process.
 */
function useIsolatedContent(): string
{
    $shared = base_path('content');
    $token = getenv('TEST_TOKEN') ?: ($_SERVER['TEST_TOKEN'] ?? '0');
    $isolated = sys_get_temp_dir().'/dlf-content-'.$token.'-'.bin2hex(random_bytes(4));

    File::copyDirectory($shared, $isolated);

    foreach (Stache::stores() as $key => $store) {
        $directory = $store->directory();

        if (! is_string($directory) || ! str_starts_with($directory, $shared.'/')) {
            continue;
        }

        $relocated = $isolated.substr($directory, strlen($shared));
        $store->directory($relocated);
        config()->set("statamic.stache.stores.{$key}.directory", rtrim($relocated, '/'));
    }

    Stache::clear();

    test()->beforeApplicationDestroyed(fn () => File::deleteDirectory($isolated));

    return $isolated;
}

function parseFrontMatter(string $path): array
{
    expect($path)->toBeFile();

    $contents = file_get_contents($path);
    expect($contents)->toBeString();
    expect(preg_match('/^---\R(.*?)\R---/s', $contents, $matches))->toBe(1);

    return Yaml::parse($matches[1]);
}

function parseYaml(string $path): array
{
    expect($path)->toBeFile();

    return Yaml::parseFile($path);
}

function fieldsByHandle(array $node): array
{
    $fields = [];

    foreach ($node as $key => $value) {
        if ($key === 'handle' && is_string($value) && isset($node['field']) && is_array($node['field'])) {
            $fields[$value] = $node['field'];
        }

        if (is_array($value)) {
            $fields = array_merge($fields, fieldsByHandle($value));
        }
    }

    return $fields;
}
