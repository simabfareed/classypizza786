<?php

namespace App\Livewire\Store;

use App\Services\Settings;
use App\Services\StoreHours;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Contact & Hours in Calgary')]
class Contact extends Component
{
    public function render(Settings $settings, StoreHours $hours)
    {
        return view('livewire.store.contact', [
            'store' => $settings,
            'hours' => $hours,
            'mapEmbed' => 'https://www.google.com/maps?output=embed&q='.urlencode($settings->get('store_name').', '.$settings->fullAddress()),
        ]);
    }
}
