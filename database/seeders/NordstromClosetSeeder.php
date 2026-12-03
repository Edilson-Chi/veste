<?php

namespace Database\Seeders;

use App\Enums\ClothingCategory;
use App\Models\ClothingItem;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Fills a closet with pieces modelled on what Nordstrom sells, for demos and manual testing.
 *
 * Names are representative, not scraped, and the pieces have no photos.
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
            ClothingItem::firstOrCreate(
                ['user_id' => $user->id, 'name' => $name],
                ['colour' => $colour, 'colour_hex' => $hex, 'category' => $category, 'image_path' => null],
            );
        }

        $this->command?->info('Seeded '.count(self::PIECES)." pieces for {$user->email}.");
    }
}
