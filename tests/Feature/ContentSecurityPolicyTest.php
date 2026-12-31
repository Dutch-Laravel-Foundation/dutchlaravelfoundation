<?php

declare(strict_types=1);
use App\ContentSecurityPolicy;
use Illuminate\Foundation\Vite;
use Spatie\Csp\Policy;

test('public pages use built assets and an enforced policy while a dev server is running', function () {
    $vite = $this->app->make(Vite::class);

    expect($vite->hotFile())->not->toBe(public_path('hot'));
    expect($vite->isRunningHot())->toBeFalse();
    expect(config('csp.enabled_while_hot_reloading'))->toBeFalse();

    $response = $this->get('/');
    $manifest = json_decode((string) file_get_contents(public_path('build/manifest.json')), true, flags: JSON_THROW_ON_ERROR);

    $response->assertOk()->assertHeader('Content-Security-Policy');

    foreach (['resources/css/fonts.css', 'resources/css/tailwind.css', 'resources/js/app.tsx'] as $entry) {
        $response->assertSee('/build/'.$manifest[$entry]['file'], escape: false);
    }

    $response->assertDontSee('/@vite/client', escape: false);
});
test('public html responses use an enforced content security policy', function () {
    $response = $this->get('/');

    $response->assertOk();
    $response->assertHeader('Content-Security-Policy');
    $response->assertHeaderMissing('Content-Security-Policy-Report-Only');

    $policy = (string) $response->headers->get('Content-Security-Policy');

    foreach ([
        "base-uri 'self'",
        "connect-src 'self'",
        "default-src 'self'",
        "font-src 'self' data:",
        "form-action 'self'",
        'frame-src https://challenges.cloudflare.com',
        "frame-ancestors 'self'",
        "img-src 'self' data: blob:",
        "object-src 'none'",
        "script-src 'self'",
        "style-src 'self'",
        "style-src 'self' https://dlf.vragen.ai",
        "style-src-attr 'unsafe-inline'",
        'upgrade-insecure-requests',
    ] as $directive) {
        $this->assertStringContainsString($directive, $policy);
    }

    $this->assertStringNotContainsString("'unsafe-eval'", $policy);
    $this->assertStringNotContainsString(' *', $policy);
});
test('public html renders the site background before javascript runs', function () {
    $response = $this->get('/');

    $response->assertOk()->assertSee(
        '<body class="dlf-site font-sans leading-normal bg-white text-primary-text">',
        escape: false,
    );

    expect((string) $response->getContent())->toMatch('/<link rel="stylesheet" href="[^"]*tailwind[^"]*\.css"/');
});
test('public policy allows only the verified third party integrations', function () {
    $policy = (string) $this->get('/')->headers->get('Content-Security-Policy');

    foreach ([
        'https://www.googletagmanager.com',
        'https://www.google-analytics.com',
        'https://cdn.leadinfo.net',
        'https://cdn.ldnfrpl.com',
        'https://api.leadinfo.com',
        'https://collector.leadinfo.net',
        'https://snap.licdn.com',
        'https://*.ads.linkedin.com',
        'https://challenges.cloudflare.com',
        'https://app.vragen.ai',
        'https://dlf.vragen.ai',
        'https://www.youtube.com',
        'https://i.ytimg.com',
        'https://player.vimeo.com',
        'https://open.spotify.com',
    ] as $origin) {
        $this->assertStringContainsString($origin, $policy);
    }
});
test('inline scripts and styles use the response nonce', function () {
    $response = $this->get('/');
    $policy = (string) $response->headers->get('Content-Security-Policy');

    expect($policy)->toMatch("/script-src[^;]*'nonce-([^']+)'/");
    preg_match("/script-src[^;]*'nonce-([^']+)'/", $policy, $matches);

    $nonce = $matches[1];
    $content = (string) $response->getContent();

    $this->assertStringContainsString(
        "<script type=\"application/ld+json\" nonce=\"{$nonce}\"",
        $content,
    );
    expect($content)->toMatch('/<script(?=[^>]*nonce="'.preg_quote($nonce, '/').'"|[^>]*\bsrc=)[^>]*>/');

    preg_match_all(
        '/<style\b[^>]*>|<script\b(?![^>]*\bsrc=)[^>]*>/',
        $content,
        $tags,
    );

    foreach ($tags[0] as $tag) {
        if (preg_match('/\btype=(["\'])application\/json\1/i', $tag)) {
            continue;
        }

        $this->assertStringContainsString("nonce=\"{$nonce}\"", $tag);
    }
});
test('hot reloaded fonts use an independent stylesheet and allowed origin', function () {
    config(['csp.enabled_while_hot_reloading' => true, 'inertia.ssr.enabled' => false]);

    $vite = $this->app->make(Vite::class);
    $originalHotFile = $vite->hotFile();
    $temporaryHotFile = tempnam(sys_get_temp_dir(), 'dlf-vite-hot-');

    $this->assertNotFalse($temporaryHotFile);
    file_put_contents($temporaryHotFile, 'https://vite.example.test:5174');
    $vite->useHotFile($temporaryHotFile);

    try {
        $policy = (string) $this->get('/')->headers->get('Content-Security-Policy');

        $this->assertStringContainsString(
            "font-src 'self' data: https://vite.example.test:5174",
            $policy,
        );
        $this->assertStringNotContainsString(
            '@import "./fonts.css";',
            (string) file_get_contents(resource_path('css/tailwind.css')),
        );
        $this->assertStringContainsString(
            "'resources/css/fonts.css'",
            (string) file_get_contents(resource_path('views/app.blade.php')),
        );
        $this->assertStringNotContainsString(
            'import "../css/fonts.css";',
            (string) file_get_contents(resource_path('js/app.tsx')),
        );
    } finally {
        $vite->useHotFile($originalHotFile);
        unlink($temporaryHotFile);
    }
});
test('control panel responses are not modified by the public policy', function () {
    $this->get('/cp')
        ->assertHeaderMissing('Content-Security-Policy')
        ->assertHeaderMissing('Content-Security-Policy-Report-Only');
});
test('operator dictation endpoints are allowed only in local development', function () {
    foreach (['local' => true, 'production' => false] as $environment => $allowed) {
        $this->app->instance('env', $environment);
        $policy = new Policy;
        $this->app->make(ContentSecurityPolicy::class)->configure($policy);
        $contents = $policy->getContents();

        foreach (['dictate', 'dictate-stop'] as $path) {
            if ($allowed) {
                $this->assertStringContainsString('http://127.0.0.1:12321/'.$path, $contents);
            } else {
                $this->assertStringNotContainsString('http://127.0.0.1:12321/'.$path, $contents);
            }
        }
    }
});
