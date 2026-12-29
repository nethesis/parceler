<?php

use App\Actions\GetNetifydLicenseAction;
use App\Exceptions\NetifydLicenseException;
use App\NetifydLicenseType;
use App\Services\NetifydLicenseRepository;
use Illuminate\Support\Facades\Cache;
use Mockery\MockInterface;

use function Pest\Laravel\partialMock;
use function Pest\Laravel\travelTo;

function netifydLicense(int $expiresInDays, string $serial = 'SERIAL'): array
{
    return [
        'issued_to' => NetifydLicenseType::COMMUNITY->label(),
        'serial' => $serial,
        'expire_at' => ['unix' => now()->addDays($expiresInDays)->unix()],
        'netify-proc-aggregator' => [],
        'netify-proc-flow-actions' => [],
    ];
}

function licenseWithoutEntitlements(): array
{
    return array_diff_key(netifydLicense(6, 'OLD'), ['netify-proc-flow-actions' => []]);
}

beforeEach(function () {
    travelTo(new DateTime('2026-12-15 10:00'));
});

it('returns the cached license without calling netifyd', function () {
    $license = netifydLicense(1);
    Cache::put(NetifydLicenseType::COMMUNITY->cacheLabel(), $license);
    partialMock(NetifydLicenseRepository::class, function (MockInterface $mock) {
        $mock->shouldNotReceive('listLicenses');
    });

    expect(app(GetNetifydLicenseAction::class)->handle(NetifydLicenseType::COMMUNITY))->toBe($license);
});

it('replaces a cached license that is no longer good', function (array $cached) {
    $license = netifydLicense(6);
    Cache::put(NetifydLicenseType::COMMUNITY->cacheLabel(), $cached);
    partialMock(NetifydLicenseRepository::class, function (MockInterface $mock) use ($license) {
        $mock->expects('listLicenses')->andReturn([$license]);
    });

    expect(app(GetNetifydLicenseAction::class)->handle(NetifydLicenseType::COMMUNITY))->toBe($license);

    expect(Cache::get(NetifydLicenseType::COMMUNITY->cacheLabel()))->toBe($license);
})->with([
    'expired' => fn () => netifydLicense(0, 'OLD'),
    'entitlements changed' => fn () => licenseWithoutEntitlements(),
]);

it('picks the license of the type and caches it for an hour', function () {
    $license = netifydLicense(4);
    partialMock(NetifydLicenseRepository::class, function (MockInterface $mock) use ($license) {
        $mock->expects('listLicenses')->andReturn([['issued_to' => 'Another product'], $license]);
    });

    expect(app(GetNetifydLicenseAction::class)->handle(NetifydLicenseType::COMMUNITY))->toBe($license);

    expect(Cache::get(NetifydLicenseType::COMMUNITY->cacheLabel()))->toBe($license);
    travelTo(now()->addHour()->addSecond());
    expect(Cache::get(NetifydLicenseType::COMMUNITY->cacheLabel()))->toBeNull();
});

it('creates the license when netifyd does not have it', function () {
    $license = netifydLicense(6);
    partialMock(NetifydLicenseRepository::class, function (MockInterface $mock) use ($license) {
        $mock->expects('listLicenses')->andReturn([]);
        $mock->expects('createLicense')->with(NetifydLicenseType::COMMUNITY)->andReturn($license);
    });

    expect(app(GetNetifydLicenseAction::class)->handle(NetifydLicenseType::COMMUNITY))->toBe($license);
});

it('recreates the license when its entitlements changed', function () {
    $license = netifydLicense(6);
    partialMock(NetifydLicenseRepository::class, function (MockInterface $mock) use ($license) {
        $mock->expects('listLicenses')->andReturn([licenseWithoutEntitlements()]);
        $mock->expects('deleteLicense')->with('OLD');
        $mock->expects('createLicense')->with(NetifydLicenseType::COMMUNITY)->andReturn($license);
    });

    expect(app(GetNetifydLicenseAction::class)->handle(NetifydLicenseType::COMMUNITY))->toBe($license);
});

it('throws when the license cannot be recreated', function () {
    partialMock(NetifydLicenseRepository::class, function (MockInterface $mock) {
        $mock->expects('listLicenses')->andReturn([licenseWithoutEntitlements()]);
        $mock->expects('deleteLicense')->andThrow(new NetifydLicenseException('Cannot delete'));
    });

    expect(fn () => app(GetNetifydLicenseAction::class)->handle(NetifydLicenseType::COMMUNITY))
        ->toThrow(NetifydLicenseException::class, 'Could not refresh license due to entitlements change: Cannot delete');
});

it('renews a license halfway through its duration', function () {
    $renewed = netifydLicense(6, 'RENEWED');
    partialMock(NetifydLicenseRepository::class, function (MockInterface $mock) use ($renewed) {
        $mock->expects('listLicenses')->andReturn([netifydLicense(3)]);
        $mock->expects('renewLicense')->with(NetifydLicenseType::COMMUNITY, 'SERIAL')->andReturn($renewed);
    });

    expect(app(GetNetifydLicenseAction::class)->handle(NetifydLicenseType::COMMUNITY))->toBe($renewed);

    expect(Cache::get(NetifydLicenseType::COMMUNITY->cacheLabel()))->toBe($renewed);
});

it('returns a license still valid when it cannot be renewed', function () {
    $license = netifydLicense(1);
    partialMock(NetifydLicenseRepository::class, function (MockInterface $mock) use ($license) {
        $mock->expects('listLicenses')->andReturn([$license]);
        $mock->expects('renewLicense')->andThrow(new NetifydLicenseException('Cannot renew'));
    });

    expect(app(GetNetifydLicenseAction::class)->handle(NetifydLicenseType::COMMUNITY))->toBe($license);
});

it('throws when an expired license cannot be renewed', function () {
    partialMock(NetifydLicenseRepository::class, function (MockInterface $mock) {
        $mock->expects('listLicenses')->andReturn([netifydLicense(0)]);
        $mock->expects('renewLicense')->andThrow(new NetifydLicenseException('Cannot renew'));
    });

    expect(fn () => app(GetNetifydLicenseAction::class)->handle(NetifydLicenseType::COMMUNITY))
        ->toThrow(NetifydLicenseException::class, 'License has expired and could not be renewed');

    expect(Cache::get(NetifydLicenseType::COMMUNITY->cacheLabel()))->toBeNull();
});
