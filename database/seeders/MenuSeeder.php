<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\ModifierGroup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Imports the restaurant menu from database/data/menu.json
 * (captured from the live classypizza786.com ordering menu).
 */
class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('data/menu.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($data) {
            $categories = collect($data['categories'])->mapWithKeys(fn ($c) => [
                $c['slug'] => Category::updateOrCreate(['slug' => $c['slug']], [
                    'name' => $c['name'],
                    'label' => $c['label'],
                    'description' => $c['description'],
                    'sort_order' => $c['sort_order'],
                    'is_active' => true,
                ]),
            ]);

            $groups = collect($data['modifier_groups'])->mapWithKeys(function ($g) {
                $group = ModifierGroup::updateOrCreate(['name' => $g['name']], [
                    'admin_note' => $g['admin_note'],
                    'min_selections' => $g['min'],
                    'max_selections' => $g['max'],
                ]);

                $group->modifiers()->delete();

                foreach ($g['modifiers'] as $i => $m) {
                    $group->modifiers()->create([
                        'name' => $m['name'],
                        'price' => $m['price'],
                        'is_default' => $m['default'],
                        'sort_order' => $i,
                    ]);
                }

                return [$g['key'] => $group];
            });

            foreach ($data['items'] as $row) {
                $item = MenuItem::updateOrCreate(['external_id' => $row['external_id']], [
                    'category_id' => $categories[$row['category']]->id,
                    'name' => $row['name'],
                    'slug' => Str::slug($row['name']),
                    'description' => $row['description'] ?: null,
                    'image' => $row['image'],
                    'badge' => $row['badge'],
                    'is_available' => $row['available'],
                    'is_featured' => $row['featured'],
                    'accepts_special_requests' => $row['special_requests'],
                    'sort_order' => $row['sort_order'],
                ]);

                $item->variants()->delete();

                foreach ($row['variants'] as $i => $variant) {
                    $item->variants()->create(['name' => $variant['name'], 'price' => $variant['price'], 'sort_order' => $i]);
                }

                $item->modifierGroups()->sync(
                    collect($row['modifier_groups'])->mapWithKeys(fn ($key, $i) => [$groups[$key]->id => ['sort_order' => $i]])->all()
                );
            }

            // Category tiles use a representative dish photo.
            $covers = [
                'pizzas' => 'pepperoni', 'combos' => 'try-twin-create-your-own', 'wings-sides' => 'chicken-wings',
                'donair-shawarma' => 'beef-donair', 'burgers' => 'beef-burger', 'meals' => 'butter-chicken-with-rice',
                'salads' => 'caesar-salad',
            ];

            foreach ($covers as $slug => $itemSlug) {
                $image = MenuItem::where('slug', $itemSlug)->value('image');
                $categories[$slug]->update(['image' => $image]);
            }
        });
    }
}
