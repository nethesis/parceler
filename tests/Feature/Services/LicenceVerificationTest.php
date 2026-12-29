<?php

use App\Services\LicenceVerification;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\travel;

beforeEach(function () {
    $this->licenceVerification = new LicenceVerification('http://127.0.0.1/enterprise', 'http://127.0.0.1/community', 'http://127.0.0.1/enterprise-my');
    $this->systemId = fake()->uuid();
    $this->secret = fake()->password();
});

describe('enterprise licence verification', function () {
    it('does not ask again for the same credentials', function () {
        Http::fake(['http://127.0.0.1/enterprise' => Http::response()]);

        expect($this->licenceVerification->enterpriseCheck($this->systemId, $this->secret))->toBeTrue()
            ->and($this->licenceVerification->enterpriseCheck($this->systemId, $this->secret))->toBeTrue();

        Http::assertSentCount(1);
        Http::assertSent(function ($request) {
            return $request->hasHeader('Authorization', 'Basic '.base64_encode($this->systemId.':'.$this->secret));
        });
    });

    it('asks again when the secret differs from the verified one', function () {
        Http::fake(['http://127.0.0.1/enterprise' => Http::sequence()->push()->push([], 401)]);
        $this->licenceVerification->enterpriseCheck($this->systemId, $this->secret);

        expect($this->licenceVerification->enterpriseCheck($this->systemId, 'wrong-secret'))->toBeFalse();

        Http::assertSentCount(2);
    });

    it('answers from the cache and asks My again after the response once a day passed', function () {
        $this->withoutDefer();
        Http::fake(['http://127.0.0.1/enterprise' => Http::response()]);
        $this->licenceVerification->enterpriseCheck($this->systemId, $this->secret);
        travel(25)->hours();

        expect($this->licenceVerification->enterpriseCheck($this->systemId, $this->secret))->toBeTrue()
            ->and($this->licenceVerification->enterpriseCheck($this->systemId, $this->secret))->toBeTrue();

        Http::assertSentCount(2);
    });

    it('forgets the machine when My refuses it in the background', function () {
        $this->withoutDefer();
        Http::fake(['http://127.0.0.1/enterprise' => Http::sequence()->push()->push([], 401)->push([], 401)]);
        $this->licenceVerification->enterpriseCheck($this->systemId, $this->secret);
        travel(25)->hours();

        expect($this->licenceVerification->enterpriseCheck($this->systemId, $this->secret))->toBeTrue()
            ->and($this->licenceVerification->enterpriseCheck($this->systemId, $this->secret))->toBeFalse();
    });

    it('keeps the machine when My fails in the background', function () {
        $this->withoutDefer();
        Http::fake(['http://127.0.0.1/enterprise' => Http::sequence()->push()->push([], 500)]);
        $this->licenceVerification->enterpriseCheck($this->systemId, $this->secret);
        travel(25)->hours();

        expect($this->licenceVerification->enterpriseCheck($this->systemId, $this->secret))->toBeTrue()
            ->and($this->licenceVerification->enterpriseCheck($this->systemId, $this->secret))->toBeTrue();

        Http::assertSentCount(2);
    });

    it('does not accept a machine verified only as community', function () {
        Http::fake([
            'http://127.0.0.1/community' => Http::response(['subscription' => ['valid_until' => now()->addDay()->toISOString()]]),
            'http://127.0.0.1/enterprise' => Http::response([], 401),
        ]);
        $this->licenceVerification->communityCheck($this->systemId, $this->secret);

        expect($this->licenceVerification->enterpriseCheck($this->systemId, $this->secret))->toBeFalse();
    });

    it('verifies a NETH- system key on the new My', function () {
        Http::fake(['http://127.0.0.1/enterprise-my' => Http::response(['data' => ['registered' => true]])]);

        expect($this->licenceVerification->enterpriseCheck('NETH-4B6B-ACFB-F7BF-40CB', $this->secret))->toBeTrue();

        Http::assertSent(function ($request) {
            return $request->url() === 'http://127.0.0.1/enterprise-my'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode('NETH-4B6B-ACFB-F7BF-40CB:'.$this->secret));
        });
    });

    it('refuses a NETH- system key the new My does not report as registered', function () {
        Http::fake(['http://127.0.0.1/enterprise-my' => Http::response(['data' => ['registered' => false]])]);

        expect($this->licenceVerification->enterpriseCheck('NETH-4B6B-ACFB-F7BF-40CB', $this->secret))->toBeFalse()
            ->and($this->licenceVerification->enterpriseCheck('NETH-4B6B-ACFB-F7BF-40CB', $this->secret))->toBeFalse();

        Http::assertSentCount(2);
    });

    it('can handle upstream server exceptions', function () {
        Http::fake([
            'http://127.0.0.1/enterprise' => Http::response([], 500),
        ]);

        expect($this->licenceVerification->enterpriseCheck($this->systemId, $this->secret))
            ->toBeFalse();
    });

    it('can handle http exceptions', function () {
        expect($this->licenceVerification->enterpriseCheck($this->systemId, $this->secret))
            ->toBeFalse();
    });
});

describe('community licence verification', function () {
    it('does not ask again until the subscription expires', function () {
        Http::fake(['http://127.0.0.1/community' => Http::response(['subscription' => ['valid_until' => now()->addDay()->toISOString()]])]);
        $this->licenceVerification->communityCheck($this->systemId, $this->secret);

        travel(23)->hours();
        expect($this->licenceVerification->communityCheck($this->systemId, $this->secret))->toBeTrue();
        Http::assertSentCount(1);

        travel(2)->hours();
        $this->licenceVerification->communityCheck($this->systemId, $this->secret);
        Http::assertSentCount(2);
    });

    it('asks again when the secret differs from the verified one', function () {
        Http::fake(['http://127.0.0.1/community' => Http::sequence()
            ->push(['subscription' => ['valid_until' => now()->addDay()->toISOString()]])
            ->push([], 401)]);
        $this->licenceVerification->communityCheck($this->systemId, $this->secret);

        expect($this->licenceVerification->communityCheck($this->systemId, 'wrong-secret'))->toBeFalse();

        Http::assertSentCount(2);
    });

    it('rejects an expired subscription without remembering it', function () {
        Http::fake(['http://127.0.0.1/community' => Http::response(['subscription' => ['valid_until' => now()->subDay()->toISOString()]])]);

        expect($this->licenceVerification->communityCheck($this->systemId, $this->secret))->toBeFalse()
            ->and($this->licenceVerification->communityCheck($this->systemId, $this->secret))->toBeFalse();

        Http::assertSentCount(2);
    });

    it('can handle upstream server exceptions', function () {
        Http::fake([
            'http://127.0.0.1/community' => Http::response([], 500),
        ]);

        expect($this->licenceVerification->communityCheck($this->systemId, $this->secret))
            ->toBeFalse();
    });

    it('can handle http exceptions', function () {
        expect($this->licenceVerification->communityCheck($this->systemId, $this->secret))
            ->toBeFalse();
    });

    it('rejects an invalid response from server', function () {
        Http::fake(['http://127.0.0.1/community' => Http::response(['subscription' => []])]);

        expect($this->licenceVerification->communityCheck($this->systemId, $this->secret))->toBeFalse()
            ->and($this->licenceVerification->communityCheck($this->systemId, $this->secret))->toBeFalse();

        Http::assertSentCount(2);
    });
});
