<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Statamic\Facades\Entry;

it('uses isolated in-memory services regardless of local credentials', function () {
    expect(app()->environment())->toBe('testing');
    expect(config('app.name'))->toBe('Dutch Laravel Foundation');
    expect(config('database.default'))->toBe('sqlite');
    expect(config('database.connections.sqlite.database'))->toBe(':memory:');
    expect(config('database.connections.sqlite.url'))->toBeEmpty();
    expect(DB::connection()->getPdo()->query('PRAGMA database_list')->fetchAll(PDO::FETCH_ASSOC)[0]['file'])->toBe('');
    expect(config('cache.default'))->toBe('array');
    expect(config('mail.default'))->toBe('array');
    expect(config('queue.default'))->toBe('sync');
    expect(config('session.driver'))->toBe('array');
    expect(config('responsecache.enabled'))->toBeFalse();
    expect(config('inertia.ssr.enabled'))->toBeFalse();
});

it('renders HTML without dispatching page data to an inherited SSR endpoint', function () {
    Http::preventStrayRequests();
    config()->set('inertia.ssr.url', 'https://inherited-ssr.example.test');

    $this->get('/')->assertOk();

    Http::assertNothingSent();
});

it('writes Statamic content to a private copy instead of the shared content tree', function () {
    config([
        'cache.stores.response_cache_testing' => ['driver' => 'array'],
        'responsecache.cache.store' => 'response_cache_testing',
    ]);

    $isolated = useIsolatedContent();

    $entry = Entry::make()
        ->collection('members')
        ->slug('workspace-isolation-probe')
        ->data(['title' => 'Workspace isolation probe']);
    $entry->save();

    expect($entry->path())->toStartWith($isolated.'/collections/members/')
        ->and($entry->path())->toBeFile()
        ->and(base_path('content/collections/members/workspace-isolation-probe.md'))->not->toBeFile()
        ->and(Entry::find($entry->id())?->slug())->toBe('workspace-isolation-probe');
});
