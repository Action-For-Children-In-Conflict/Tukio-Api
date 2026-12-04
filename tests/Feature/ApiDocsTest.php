<?php

test('/docs route redirects to /docs/index.html', function () {
    $response = $this->get('/docs');

    $response->assertRedirect('/docs/index.html');
});

test('public docs index file exists and contains expected content', function () {
    $docsPath = public_path('docs/index.html');

    expect(file_exists($docsPath))->toBeTrue();

    $content = file_get_contents($docsPath);
    expect($content)->toContain('Tukio REST API');
    expect($content)->toContain('/api/auth/register');
    expect($content)->toContain('/api/auth/login');
    expect($content)->toContain('/api/auth/forgot-password');
    expect($content)->toContain('/api/auth/reset-password');
    expect($content)->toContain('Vue 3');
    expect($content)->toContain('Postman');
    expect($content)->toContain('http://tukio.test');
    expect($content)->toContain('/api/locations');
    expect($content)->toContain('/api/locations/options');
    expect($content)->toContain('sub_locations');
    expect($content)->toContain('/api/schools');
    expect($content)->toContain('is_partner');
    expect($content)->toContain('SchoolSeeder');
    expect($content)->toContain('/api/girls');
    expect($content)->toContain('unique_code');
    expect($content)->toContain('GirlSeeder');
    expect($content)->toContain('Consent Forms');
    expect($content)->toContain('/api/consent-forms');
    expect($content)->toContain('download_url');
    expect($content)->toContain('ConsentFormSeeder');
    expect($content)->toContain('Dashboard Statistics');
    expect($content)->toContain('/api/dashboard/statistics');
    expect($content)->toContain('type=all');
});

test('postman collection JSON file exists and is valid JSON', function () {
    $collectionPath = public_path('docs/tukio-postman-collection.json');

    expect(file_exists($collectionPath))->toBeTrue();

    $json = json_decode((string) file_get_contents($collectionPath), true);
    expect($json)->toBeArray()
        ->and($json['info']['name'])->toBe('Tukio REST API (Laravel Herd)')
        ->and($json['item'])->not->toBeEmpty()
        ->and(collect($json['item'])->pluck('name'))->toContain('4. Locations')
        ->and(collect($json['item'])->pluck('name'))->toContain('5. Schools')
        ->and(collect($json['item'])->pluck('name'))->toContain('6. Girls (Beneficiaries)')
        ->and(collect($json['item'])->pluck('name'))->toContain('7. Dashboard Statistics')
        ->and(collect($json['item'])->pluck('name'))->toContain('8. Consent Forms');
});
