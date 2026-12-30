<?php

declare(strict_types=1);

use App\Content\Community\CommunityRepository;
use Illuminate\Support\Facades\Storage;
use Statamic\Facades\Entry;

test('stagebank overview uses updated filter heading', function () {
    $response = inertiaVisit('/stagebank');

    $response->assertOk()
        ->assertJsonPath('component', 'Community/InternshipsIndex')
        ->assertJsonStructure(['props' => ['community' => ['items', 'filters']]]);

    $page = file_get_contents(resource_path('js/pages/Community/InternshipsIndex.tsx'));

    $this->assertNotFalse($page);
    $this->assertStringContainsString('title="Wij helpen je zoeken!"', $page);
    $this->assertStringNotContainsString('Kunnen wij je helpen zoeken?', $page);
});
test('internship detail uses updated apply button label', function () {
    $response = inertiaVisit('/stagebank/qlic');

    $response->assertOk()
        ->assertJsonPath('component', 'Community/InternshipsShow')
        ->assertJsonPath('props.community.applyUrl', 'https://www.qlic.nl/vacatures/stage-backend-developer/');

    $page = file_get_contents(resource_path('js/pages/Community/InternshipsShow.tsx'));

    $this->assertNotFalse($page);
    $this->assertStringContainsString('Bekijk stage vacatures', $page);
    $this->assertStringNotContainsString('Solliciteren', $page);
});
test('internship detail merges company information into the header', function () {
    $repository = $this->createStub(CommunityRepository::class);
    $repository->method('findInternshipByUri')->willReturn([
        'id' => 'internship-test',
        'title' => 'Test internship',
        'member' => [
            'id' => 'member-test',
            'title' => 'Test Agency',
            'website' => 'agency.example.test',
            'city' => 'Teststad',
            'internship_contact_name' => 'Testcontact',
        ],
    ]);
    $this->app->instance(CommunityRepository::class, $repository);

    $response = inertiaVisit('/stagebank/test-internship');

    $response->assertOk()
        ->assertJsonPath('component', 'Community/InternshipsShow')
        ->assertJsonPath('props.community.member.website', 'agency.example.test')
        ->assertJsonPath('props.community.member.city', 'Teststad')
        ->assertJsonPath('props.community.member.internshipContact.name', 'Testcontact');

    $page = file_get_contents(resource_path('js/pages/Community/InternshipsShow.tsx'));

    $this->assertNotFalse($page);
    $this->assertStringContainsString('Stage contactpersoon', $page);
    $this->assertStringNotContainsString('Stagebedrijf', $page);
});
test('internship tiles do not render duplicate company name line', function () {
    $component = file_get_contents(resource_path('js/components/community-react/DirectoryCards.tsx'));

    $this->assertNotFalse($component);
    $internshipCard = strstr($component, 'export function InternshipCard');

    expect($internshipCard)->toBeString();
    $this->assertStringContainsString('{internship.title}', $internshipCard);
    $this->assertStringNotContainsString('dlf-member-card__name">{member.title}', $internshipCard);
});
test('stagebank overview renders member logos', function () {
    createInternshipsWithSyntheticLogos();

    $response = inertiaVisit('/stagebank');

    $response->assertOk();

    $items = $response->json('props.community.items');

    expect($items)->toBeArray();

    $internships = array_column($items, null, 'slug');

    expect($internships['test-internship-alpha']['member']['slug'])->toBe('test-agency-alpha')
        ->and($internships['test-internship-alpha']['member']['logo']['url'])->toBe('/assets/uploads/members/test-logo-alpha.svg')
        ->and($internships['test-internship-beta']['member']['slug'])->toBe('test-agency-beta')
        ->and($internships['test-internship-beta']['member']['logo']['url'])->toBe('/assets/uploads/members/test-logo-beta.svg');
});
test('internship detail renders the member logo', function (string $name) {
    createInternshipsWithSyntheticLogos();

    inertiaVisit("/stagebank/test-internship-{$name}")
        ->assertOk()
        ->assertJsonPath('props.community.member.slug', "test-agency-{$name}")
        ->assertJsonPath('props.community.member.logo.url', "/assets/uploads/members/test-logo-{$name}.svg");
})->with(['alpha', 'beta']);

/**
 * Two members with different logos, so a logo mapped to the wrong member fails.
 * Editors can change the logos in `content/`, so the tests do not depend on them.
 */
function createInternshipsWithSyntheticLogos(): void
{
    config([
        'cache.stores.response_cache_testing' => ['driver' => 'array'],
        'responsecache.cache.store' => 'response_cache_testing',
    ]);

    // The isolated copy is deleted after the test, and the logos with it.
    config(['filesystems.disks.members.root' => useIsolatedContent().'/uploads/members']);
    Storage::forgetDisk('members');

    // Statamic caches the file list of the disk, so add every logo before saving entries.
    foreach (['alpha', 'beta'] as $name) {
        Storage::disk('members')->put(
            "test-logo-{$name}.svg",
            '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="10"/>',
        );
    }

    foreach (['alpha', 'beta'] as $name) {
        $member = Entry::make()
            ->collection('members')
            ->slug("test-agency-{$name}")
            ->data(['title' => "Test Agency {$name}", 'logo' => "test-logo-{$name}.svg"]);
        $member->save();

        Entry::make()
            ->collection('internships')
            ->slug("test-internship-{$name}")
            ->data(['title' => "Test internship {$name}", 'member' => $member->id()])
            ->save();
    }
}
