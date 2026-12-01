<?php

declare(strict_types=1);

test('the public MCP endpoint challenges guests and advertises the Statamic sign-in flow', function () {
    $endpoint = url('/mcp/statamic');
    $metadata = url('/.well-known/oauth-protected-resource/mcp/statamic');

    $this->postJson($endpoint, ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])
        ->assertUnauthorized()
        ->assertHeader('WWW-Authenticate', 'Bearer realm="mcp", resource_metadata="'.$metadata.'"');

    $this->getJson($metadata)->assertOk()
        ->assertJsonPath('resource', $endpoint)
        ->assertJsonPath('authorization_servers.0', url('/'));

    $this->getJson('/.well-known/oauth-authorization-server')->assertOk()
        ->assertJsonPath('authorization_endpoint', url('/'.config('statamic.cp.route').'/mcp/oauth/authorize'))
        ->assertJsonPath('code_challenge_methods_supported.0', 'S256');
});
