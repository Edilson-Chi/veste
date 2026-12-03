<?php

namespace Database\Seeders;

use App\Enums\ClothingCategory;
use App\Models\ClothingItem;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Fills a closet with pieces modelled on what Nordstrom sells, for demos and manual testing.
 *
 * Names are representative, not scraped. Each piece gets a generated silhouette image, not a photo.
 * Seeds the user whose email is in SEED_CLOSET_EMAIL, or the first user. Safe to run twice.
 */
class NordstromClosetSeeder extends Seeder
{
    /** @var list<array{string, string, string, ClothingCategory}> name, colour, hex, category */
    private const PIECES = [
        ['Nordstrom Slim Fit Oxford Shirt', 'White', '#F5F5F0', ClothingCategory::Tops],
        ['Zella Relaxed Crewneck Tee', 'Grey', '#9CA3AF', ClothingCategory::Tops],
        ['Treasure & Bond Cashmere Sweater', 'Cream', '#F3E9D2', ClothingCategory::Tops],
        ['Madewell Striped Breton Top', 'Navy', '#1F2A44', ClothingCategory::Tops],
        ['BP. Ribbed Tank Top', 'Black', '#111111', ClothingCategory::Tops],
        ['Levi\'s 501 Original Straight Jeans', 'Navy', '#27374D', ClothingCategory::Bottoms],
        ['Nordstrom Slim Fit Chinos', 'Beige', '#D8C3A5', ClothingCategory::Bottoms],
        ['Zella Live In High Waist Leggings', 'Black', '#121212', ClothingCategory::Bottoms],
        ['Vince Pleated Midi Skirt', 'Brown', '#6B4F3A', ClothingCategory::Bottoms],
        ['Reformation Linen Midi Dress', 'White', '#F8F6F0', ClothingCategory::Dresses],
        ['Eliza J Faux Wrap Dress', 'Green', '#2F5D50', ClothingCategory::Dresses],
        ['Barbour Beadnell Waxed Jacket', 'Brown', '#5A4632', ClothingCategory::Outerwear],
        ['Nordstrom Wool Blend Trench Coat', 'Beige', '#CDB79E', ClothingCategory::Outerwear],
        ['Patagonia Better Sweater Fleece Jacket', 'Grey', '#6B7280', ClothingCategory::Outerwear],
        ['Nike Air Force 1 \'07 Sneakers', 'White', '#FFFFFF', ClothingCategory::Shoes],
        ['Dr. Martens 1460 Leather Boots', 'Black', '#0F0F0F', ClothingCategory::Shoes],
        ['Vagabond Shoemakers Leather Loafers', 'Brown', '#7A5230', ClothingCategory::Shoes],
        ['Stuart Weitzman Block Heel Sandals', 'Beige', '#E3CBA8', ClothingCategory::Shoes],
        ['Fossil Leather Belt', 'Brown', '#5B3A24', ClothingCategory::Accessories],
        ['Ray-Ban Wayfarer Sunglasses', 'Black', '#161616', ClothingCategory::Accessories],
    ];

    public function run(): void
    {
        $email = env('SEED_CLOSET_EMAIL');
        $user = $email ? User::where('email', $email)->first() : User::query()->orderBy('id')->first();

        if (! $user) {
            $this->command?->warn('No user found. Sign up first, then run this seeder again.');

            return;
        }

        foreach (self::PIECES as [$name, $colour, $hex, $category]) {
            $piece = ClothingItem::firstOrCreate(
                ['user_id' => $user->id, 'name' => $name],
                ['colour' => $colour, 'colour_hex' => $hex, 'category' => $category],
            );

            $path = "closets/{$user->id}/seed-".Str::slug($name).'.png';

            if (! Storage::exists($path)) {
                Storage::put($path, $this->drawGarment($name, $hex, $category));
            }

            if ($piece->image_path !== $path) {
                $piece->update(['image_path' => $path]);
            }
        }

        $this->command?->info('Seeded '.count(self::PIECES)." pieces with images for {$user->email}.");
    }

    /**
     * Draws a transparent 600x800 PNG silhouette of the garment in its own colour.
     * Drawn at double size, then scaled down for smooth edges.
     */
    private function drawGarment(string $name, string $hex, ClothingCategory $category): string
    {
        $big = imagecreatetruecolor(1200, 1600);
        imagealphablending($big, false);
        imagesavealpha($big, true);
        $clear = imagecolorallocatealpha($big, 0, 0, 0, 127);
        imagefill($big, 0, 0, $clear);

        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');
        $fill = imagecolorallocate($big, $r, $g, $b);
        $edge = imagecolorallocate($big, (int) ($r * 0.65), (int) ($g * 0.65), (int) ($b * 0.65));
        $fold = imagecolorallocate($big, (int) ($r * 0.85), (int) ($g * 0.85), (int) ($b * 0.85));

        $shape = function (array $points) use ($big, $fill, $edge): void {
            $flat = array_map(fn ($n) => $n * 2, array_merge(...$points));
            imagefilledpolygon($big, $flat, $fill);
            imagesetthickness($big, 6);
            imagepolygon($big, $flat, $edge);
        };
        $hole = fn (int $x, int $y, int $w, int $h) => imagefilledellipse($big, $x * 2, $y * 2, $w * 2, $h * 2, $clear);
        $line = function (int $x1, int $y1, int $x2, int $y2) use ($big, $fold): void {
            imagesetthickness($big, 5);
            imageline($big, $x1 * 2, $y1 * 2, $x2 * 2, $y2 * 2, $fold);
        };

        match ($category) {
            ClothingCategory::Tops => (function () use ($shape, $hole, $line) {
                $shape([[180, 100], [420, 100], [560, 230], [490, 320], [430, 270], [430, 720], [170, 720], [170, 270], [110, 320], [40, 230]]);
                $hole(300, 100, 120, 90);
                $line(300, 190, 300, 700);
            })(),
            ClothingCategory::Bottoms => (function () use ($shape, $line) {
                $shape([[170, 60], [430, 60], [470, 740], [330, 740], [300, 300], [270, 740], [130, 740]]);
                $line(170, 110, 430, 110);
            })(),
            ClothingCategory::Dresses => (function () use ($shape, $hole, $line) {
                $shape([[230, 60], [370, 60], [395, 270], [530, 740], [70, 740], [205, 270]]);
                $hole(300, 60, 90, 70);
                $line(205, 270, 395, 270);
            })(),
            ClothingCategory::Outerwear => (function () use ($shape, $hole, $line) {
                $shape([[170, 70], [430, 70], [540, 200], [570, 650], [495, 650], [440, 330], [440, 760], [160, 760], [160, 330], [105, 650], [30, 650], [60, 200]]);
                $hole(300, 70, 110, 80);
                $line(300, 140, 300, 750);
            })(),
            ClothingCategory::Shoes => (function () use ($shape, $big, $edge, $fold) {
                $shape([[70, 470], [230, 440], [300, 500], [470, 530], [545, 600], [545, 690], [70, 690]]);
                imagesetthickness($big, 5);
                imageline($big, 70 * 2, 640 * 2, 545 * 2, 640 * 2, $fold);
                imagefilledrectangle($big, 70 * 2, 650 * 2, 545 * 2, 690 * 2, $edge);
            })(),
            ClothingCategory::Accessories => str_contains($name, 'Belt')
                ? (function () use ($big, $fill, $edge) {
                    imagesetthickness($big, 6);
                    imagefilledrectangle($big, 40 * 2, 380 * 2, 560 * 2, 420 * 2, $fill);
                    imagerectangle($big, 40 * 2, 380 * 2, 560 * 2, 420 * 2, $edge);
                    imagerectangle($big, 270 * 2, 360 * 2, 340 * 2, 440 * 2, $edge);
                })()
                : (function () use ($big, $fill, $edge) {
                    imagesetthickness($big, 6);
                    imagefilledellipse($big, 180 * 2, 400 * 2, 200 * 2, 140 * 2, $fill);
                    imagefilledellipse($big, 420 * 2, 400 * 2, 200 * 2, 140 * 2, $fill);
                    imageellipse($big, 180 * 2, 400 * 2, 200 * 2, 140 * 2, $edge);
                    imageellipse($big, 420 * 2, 400 * 2, 200 * 2, 140 * 2, $edge);
                    imageline($big, 275 * 2, 380 * 2, 325 * 2, 380 * 2, $edge);
                })(),
        };

        $small = imagescale($big, 600, 800, IMG_BICUBIC);
        imagesavealpha($small, true);

        ob_start();
        imagepng($small);

        return (string) ob_get_clean();
    }
}
