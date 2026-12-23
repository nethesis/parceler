<?php

use App\Actions\GetNetifydLicenseAction;
use App\Exceptions\NetifydLicenseException;
use App\NetifydLicenseType;
use App\Services\LicenceVerification;
use Mockery\MockInterface;

use function Pest\Laravel\get;
use function Pest\Laravel\partialMock;
use function Pest\Laravel\withBasicAuth;

it('cannot access enterprise license without credentials', function (string $url) {
    get($url)
        ->assertUnauthorized()
        ->assertHeader('WWW-Authenticate', 'Basic');
})->with([
    '/api/netifyd/enterprise/license',
    '/api/netifyd/community/license',
]);

it('can access free license without credentials', function () {
    partialMock(GetNetifydLicenseAction::class, function (MockInterface $mock) {
        $mock->expects('handle')->with(NetifydLicenseType::COMMUNITY)->andReturn(['serial' => 'COMMUNITY-SERIAL']);
    });

    get('/api/netifyd/license')
        ->assertOk()
        ->assertExactJson(['serial' => 'COMMUNITY-SERIAL']);
});

it('can access enterprise license with credentials', function (string $url) {
    partialMock(LicenceVerification::class, function (MockInterface $mock) {
        $mock->allows(['enterpriseCheck' => true, 'communityCheck' => true]);
    });
    partialMock(GetNetifydLicenseAction::class, function (MockInterface $mock) {
        $mock->expects('handle')->with(NetifydLicenseType::ENTERPRISE)->andReturn(['serial' => 'ENTERPRISE-SERIAL']);
    });

    withBasicAuth('system-id', 'secret')
        ->get($url)
        ->assertOk()
        ->assertExactJson(['serial' => 'ENTERPRISE-SERIAL']);
})->with([
    '/api/netifyd/enterprise/license',
    '/api/netifyd/community/license',
]);

it('returns the message of the action when it fails', function () {
    partialMock(GetNetifydLicenseAction::class, function (MockInterface $mock) {
        $mock->expects('handle')->andThrow(new NetifydLicenseException('Netifyd server error'));
    });

    get('/api/netifyd/license')
        ->assertInternalServerError()
        ->assertExactJson(['message' => 'Netifyd server error']);
});
