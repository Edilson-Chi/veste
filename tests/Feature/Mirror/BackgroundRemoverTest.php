<?php

// bg remover: App\Mirror\BackgroundRemover talks to the rembg service.

use App\Mirror\BackgroundRemover;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

// bg remover client (BackgroundRemover): what it sends to the rembg service and how it handles bad replies.

function mirrorPng(): string
{
    return "\x89PNG\r\n\x1a\nrest-of-file";
}

test('remove posts the photo bytes to the configured service and returns the PNG', function () {
    config(['mirror.rembg.url' => 'http://rembg.test:9000']);
    Http::fake(['rembg.test:9000/remove' => Http::response(mirrorPng())]);

    expect(app(BackgroundRemover::class)->remove('photo-bytes'))->toBe(mirrorPng());

    Http::assertSent(fn (Request $request) => $request->method() === 'POST'
        && $request->url() === 'http://rembg.test:9000/remove'
        && $request->body() === 'photo-bytes'
        && $request->hasHeader('Content-Type', 'application/octet-stream'));
});

test('remove uses the local service by default', function () {
    expect(config('mirror.rembg.url'))->toBe('http://127.0.0.1:7000')
        ->and(config('mirror.rembg.timeout'))->toBe(60);
});

test('remove throws when the reply is not a PNG', function () {
    Http::fake(['*' => Http::response('<html>not an image</html>')]);

    app(BackgroundRemover::class)->remove('photo-bytes');
})->throws(RuntimeException::class, 'did not return a PNG');

test('remove throws when the service reports an error', function () {
    Http::fake(['*' => Http::response('could not process photo', 422)]);

    app(BackgroundRemover::class)->remove('photo-bytes');
})->throws(RequestException::class);

test('remove throws when the service cannot be reached', function () {
    Http::fake(['*' => fn () => throw new ConnectionException('refused')]);

    app(BackgroundRemover::class)->remove('photo-bytes');
})->throws(ConnectionException::class);
