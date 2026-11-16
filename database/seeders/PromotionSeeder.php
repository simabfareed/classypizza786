<?php

namespace Database\Seeders;

use App\Models\Coupon;
use App\Models\MenuItem;
use App\Models\Offer;
use Illuminate\Database\Seeder;

class PromotionSeeder extends Seeder
{
    public function run(): void
    {
        // Coupon carried over from the previous system (usage count preserved).
        Coupon::updateOrCreate(['code' => 'FREESHIP'], [
            'description' => '$5 off delivery orders over $25',
            'discount_type' => 'fixed', 'discount_value' => 5, 'min_order' => 25,
            'max_uses' => 500, 'used_count' => 8, 'applies_to' => 'delivery', 'is_active' => true,
        ]);

        $item = fn (string $slug) => MenuItem::where('slug', $slug)->first();

        $offers = [
            [
                'title' => 'Pizza + Wings Combo',
                'eyebrow' => 'Feed the crew',
                'subtitle' => '2 medium pizzas, 10 wings & a 2L pop',
                'price_label' => '$46.99',
                'theme' => 'brown',
                'menu' => 'classy-pizza-wings-combo',
            ],
            [
                'title' => 'Try Twin',
                'eyebrow' => 'Create your own',
                'subtitle' => '2 pizzas — 4 toppings on each',
                'price_label' => '$34.99',
                'badge_text' => 'Best value',
                'theme' => 'cream',
                'menu' => 'try-twin-create-your-own',
            ],
        ];

        foreach ($offers as $i => $offer) {
            $menuItem = $item($offer['menu']);
            unset($offer['menu']);

            Offer::updateOrCreate(['title' => $offer['title']], $offer + [
                'menu_item_id' => $menuItem?->id,
                'image' => $menuItem?->image,
                'sort_order' => $i,
                'is_active' => true,
            ]);
        }
    }
}
