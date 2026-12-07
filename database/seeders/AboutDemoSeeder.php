<?php

namespace Database\Seeders;

use App\Enums\AboutCounterKind;
use App\Models\AboutCounter;
use App\Models\AboutPerson;
use App\Models\Partner;
use App\Models\ShelterSetting;
use Illuminate\Database\Seeder;

/**
 * Демо-вміст сторінки «Про нас»: текст, лічильники, команда, хвостаті помічники й партнери.
 *
 * Люди й партнери вигадані, без фото й логотипів (на сайті замість фото – перша літера імені).
 * Сідер можна запускати повторно й на вже наповненій базі: текст пишеться лише туди, де його ще
 * немає, лічильники – лише якщо їх ще немає, люди й партнери не дублюються.
 *
 *   php artisan db:seed --class=AboutDemoSeeder --force
 */
class AboutDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->text();
        $this->counters();

        $this->people(AboutPerson::TEAM, [
            ['Олена Шевчук', null, 'засновниця й директорка', 'founder and director'],
            ['Андрій Коваль', null, 'ветеринарний лікар', 'veterinarian'],
            ['Ірина Мельник', null, 'координаторка прилаштування', 'adoption coordinator'],
            ['Максим Бондар', null, 'координатор волонтерів', 'volunteer coordinator'],
            ['Софія Ткаченко', null, 'фотографка й соцмережі', 'photographer and social media'],
        ]);

        $this->people(AboutPerson::PET, [
            ['Мурка', 'Murka', 'головна по обіймах', 'chief cuddle officer'],
            ['Барон', 'Baron', 'охороняє вхід і зустрічає гостей', 'guards the door and greets visitors'],
            ['Пухнастик', 'Fluffy', 'перевіряє кожну нову коробку', 'inspects every new box'],
        ]);

        $partners = [
            ['ВетКлініка «Лапа»', 'https://example.com/lapa', 'стерилізація й лікування зі знижкою', 'discounted spaying and treatment'],
            ['Зоомагазин «Хвіст»', 'https://example.com/khvist', 'корм і наповнювач щомісяця', 'food and litter every month'],
            ['Друкарня «Літера»', null, 'листівки й банери для ярмарків', 'flyers and banners for fairs'],
        ];
        foreach ($partners as $i => [$name, $url, $note, $noteEn]) {
            Partner::query()->firstOrCreate(['name' => $name], [
                'url' => $url, 'note' => $note, 'note_en' => $noteEn, 'position' => $i + 1, 'is_visible' => true,
            ]);
        }
    }

    private function text(): void
    {
        $settings = ShelterSetting::query()->first();
        if (! $settings || filled($settings->about_text)) {
            return;
        }

        $settings->update([
            'about_text' => "«Клуб хвостики» – невеликий притулок для котів і собак в Одесі. Ми забираємо тварин з вулиці, лікуємо, стерилізуємо й шукаємо їм родини.\n\nУсі тварини на сайті щеплені й мають ветеринарний паспорт. Перед тим як віддати друга додому, ми знайомимося з майбутніми господарями й лишаємося на звʼязку після прилаштування.",
            'about_text_en' => "Club Khvostyky is a small cat and dog shelter in Odesa. We rescue animals from the street, treat and spay them, and look for their families.\n\nEvery animal on the site is vaccinated and has a vet passport. Before an animal goes home, we get to know the new owners and stay in touch after adoption.",
        ]);
    }

    private function counters(): void
    {
        if (AboutCounter::query()->exists()) {
            return;
        }

        $counters = [
            [AboutCounterKind::Adopted, 140, null, null],
            [AboutCounterKind::Looking, 0, null, null],
            [AboutCounterKind::Years, 2019, null, null],
            [AboutCounterKind::Manual, 12, 'благодійних ярмарків провели', 'charity fairs held'],
        ];
        foreach ($counters as $i => [$kind, $value, $label, $labelEn]) {
            AboutCounter::query()->create([
                'kind' => $kind, 'value' => $value, 'label' => $label, 'label_en' => $labelEn,
                'position' => $i + 1, 'is_visible' => true,
            ]);
        }
    }

    /** @param  list<array{0: string, 1: ?string, 2: string, 3: string}>  $rows імʼя, імʼя англійською, роль, роль англійською */
    private function people(string $group, array $rows): void
    {
        foreach ($rows as $i => [$name, $nameEn, $role, $roleEn]) {
            AboutPerson::query()->firstOrCreate(['group' => $group, 'name' => $name], [
                'name_en' => $nameEn, 'role' => $role, 'role_en' => $roleEn, 'position' => $i + 1, 'is_visible' => true,
            ]);
        }
    }
}
