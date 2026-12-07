<?php

namespace App\Http\Controllers;

use App\Models\AboutCounter;
use App\Models\AboutPerson;
use App\Models\Partner;
use App\Models\SeoPage;
use App\Models\ShelterSetting;
use Illuminate\View\View;

/** Сторінка «Про нас»: текст про притулок, лічильники, команда, хвостаті помічники й партнери. */
class AboutController extends Controller
{
    public function __invoke(): View
    {
        return view('pages.about', [
            'shelter' => ShelterSetting::current(),
            'counters' => AboutCounter::query()->shown()->get(),
            'team' => AboutPerson::query()->shown(AboutPerson::TEAM)->get(),
            'pets' => AboutPerson::query()->shown(AboutPerson::PET)->get(),
            'partners' => Partner::query()->shown()->get(),
            'seo' => SeoPage::for('about'),
        ]);
    }
}
