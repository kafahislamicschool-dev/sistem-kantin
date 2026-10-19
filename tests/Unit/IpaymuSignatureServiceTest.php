<?php

use App\Services\IpaymuSignatureService;

/**
 * Vektor uji signature iPaymu — HARUS cocok dengan spesifikasi resmi:
 *   StringToSign = METHOD:VA:lower(sha256(body)):ApiKey
 *   Signature    = HMAC-SHA256(StringToSign, ApiKey), hex lowercase
 *
 * Nilai harapan dihitung independen (Python hashlib/hmac), bukan dari
 * implementasi PHP, sehingga bug implementasi tidak bisa "membenarkan diri".
 */
it('builds the exact official StringToSign', function () {
    $body = '{"account":"1179000899"}';
    $bodyHash = hash('sha256', $body);

    expect(IpaymuSignatureService::stringToSign('POST', '1179000899', $body, 'staticapikey'))
        ->toBe('POST:1179000899:' . $bodyHash . ':staticapikey');
});

it('produces lowercase hex HMAC-SHA256 matching the reference vector', function () {
    // Python: HMAC-SHA256('POST:1179000899:<sha256>:staticapikey', 'staticapikey')
    expect(IpaymuSignatureService::sign('POST', '1179000899', '{"account":"1179000899"}', 'staticapikey'))
        ->toBe('e4e650a09bd318517fa9653e849047bb5752b7cad01a5d3ea9efa382ce0db26b');
});

it('hashes the body exactly — different whitespace gives a different signature', function () {
    $a = IpaymuSignatureService::sign('POST', '1179000899', '{"account":"1179000899"}', 'k');
    $b = IpaymuSignatureService::sign('POST', '1179000899', '{"account": "1179000899"}', 'k');

    expect($a)->not->toBe($b);
});

it('uppercases the HTTP method in the StringToSign', function () {
    expect(IpaymuSignatureService::stringToSign('get', '123', '', 'k'))
        ->toBe(IpaymuSignatureService::stringToSign('GET', '123', '', 'k'));
});

it('verifies a correct signature and rejects tampered input', function () {
    $sig = IpaymuSignatureService::sign('POST', '123', '{"a":1}', 'secret');

    expect(IpaymuSignatureService::verify($sig, 'POST', '123', '{"a":1}', 'secret'))->toBeTrue()
        ->and(IpaymuSignatureService::verify(strtoupper($sig), 'POST', '123', '{"a":1}', 'secret'))->toBeTrue()
        ->and(IpaymuSignatureService::verify($sig, 'POST', '123', '{"a":2}', 'secret'))->toBeFalse()
        ->and(IpaymuSignatureService::verify($sig, 'POST', '124', '{"a":1}', 'secret'))->toBeFalse()
        ->and(IpaymuSignatureService::verify('', 'POST', '123', '{"a":1}', 'secret'))->toBeFalse()
        ->and(IpaymuSignatureService::verify($sig, 'POST', '123', '{"a":1}', ''))->toBeFalse();
});

it('formats the timestamp header as YYYYMMDDhhmmss', function () {
    expect(IpaymuSignatureService::timestamp(new DateTimeImmutable('2015-02-01 12:10:45')))
        ->toBe('20150201121045');
});
