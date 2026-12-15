<?php

declare(strict_types=1);

use App\Content\Community\CommunityRepository;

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
    $response = inertiaVisit('/stagebank');

    $response->assertOk();

    $items = $response->json('props.community.items');

    expect($items)->toBeArray();

    $ux = array_find($items, static fn (array $item): bool => $item['slug'] === 'ux');

    expect($ux)->toBeArray();
    expect($ux['member']['logo']['url'])->toBe(expectedUxLogoUrl());
});
test('internship detail renders the member logo', function () {
    inertiaVisit('/stagebank/ux')
        ->assertOk()
        ->assertJsonPath('props.community.member.logo.url', expectedUxLogoUrl());
});

function expectedUxLogoUrl(): string
{
    $member = parseFrontMatter(base_path('content/collections/members/ux.md'));
    $url = '/assets/uploads/members/'.$member['logo'];

    expect(public_path($url))->toBeFile();

    return $url;
}
