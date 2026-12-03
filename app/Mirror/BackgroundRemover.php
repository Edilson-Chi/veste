<?php

namespace App\Mirror;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * bg remover: sends a photo to the free rembg service (services/rembg) and
 * gets back the same photo with its background removed, as a transparent PNG.
 *
 * For now this is used only by the Mirror page. Uploads are saved unchanged;
 * the cut-out is made the first time Mirror shows the piece.
 */
class BackgroundRemover
{
    /** The first 8 bytes of every PNG file, used to check the reply really is an image. */
    private const PNG_SIGNATURE = "\x89PNG\r\n\x1a\n";

    /**
     * Sends the photo's bytes to the service and returns the cut-out.
     *
     * @param  string  $photo  the original photo's bytes
     * @return string the cut-out as PNG bytes
     *
     * @throws \Throwable when the service is off, fails or replies with something other than a PNG
     */
    public function remove(string $photo): string
    {
        $png = Http::baseUrl(config('mirror.rembg.url'))
            ->connectTimeout(3)
            ->timeout(config('mirror.rembg.timeout'))
            ->withBody($photo, 'application/octet-stream')
            ->post('remove')
            ->throw()
            ->body();

        if (! str_starts_with($png, self::PNG_SIGNATURE)) {
            throw new RuntimeException('The rembg service did not return a PNG.');
        }

        return $png;
    }
}
