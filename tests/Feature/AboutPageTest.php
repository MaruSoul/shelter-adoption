<?php

use App\Enums\AboutCounterKind;
use App\Enums\AnimalStatus;
use App\Livewire\Admin\About;
use App\Models\AboutCounter;
use App\Models\AboutPerson;
use App\Models\Animal;
use App\Models\Partner;
use App\Models\ShelterSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function counter(AboutCounterKind $kind, int $value = 0, array $attributes = []): AboutCounter
{
    return AboutCounter::create($attributes + ['kind' => $kind, 'value' => $value, 'position' => AboutCounter::count(), 'is_visible' => true]);
}

it('сторінка «Про нас» відкривається обома мовами й є в меню', function () {
    $this->get(route('about'))->assertOk()->assertSee('Хто ми і чим займаємося')->assertSee('href="'.route('about').'"', false);
    $this->get(enRoute('about'))->assertOk()->assertSee('Who we are and what we do');
});

it('лічильник «Знайшли дім» додає базове число до прилаштованих на сайті', function () {
    Animal::factory()->adopted()->count(3)->create();
    Animal::factory()->count(2)->create();
    counter(AboutCounterKind::Adopted, 1200);
    counter(AboutCounterKind::Looking);

    $this->get(route('about'))->assertOk()
        ->assertSee("1\u{00A0}203")->assertSee('тварин знайшли дім')
        ->assertSee('хвостиків шукають дім зараз');
    $this->get(enRoute('about'))->assertSee('1,203')->assertSee('animals found a home');
});

it('нова прилаштована тварина одразу змінює число, попри кеш', function () {
    $c = counter(AboutCounterKind::Adopted, 10);
    expect($c->total())->toBe(10);

    $animal = Animal::factory()->create();
    $animal->forceFill(['status' => AnimalStatus::Adopted, 'adopted_at' => now()])->save();

    expect($c->fresh()->total())->toBe(11);
});

it('волонтерів рахує за людьми, а не за картками', function () {
    $v = volunteer();
    Animal::factory()->fromVolunteer($v)->count(2)->create();
    Animal::factory()->fromVolunteer(volunteer())->create();

    expect(counter(AboutCounterKind::Volunteers, 5)->total())->toBe(7);
});

it('роки рахуються від року заснування', function () {
    $this->travelTo(now()->setDate(2030, 3, 1));
    expect(counter(AboutCounterKind::Years, 2019)->total())->toBe(11);
});

it('сховані записи й порожні розділи не показуються', function () {
    counter(AboutCounterKind::Manual, 7, ['label' => 'ярмарків', 'is_visible' => false]);
    AboutPerson::create(['group' => AboutPerson::TEAM, 'name' => 'Схована Людина', 'position' => 1, 'is_visible' => false]);

    $this->get(route('about'))->assertOk()
        ->assertDontSee('ярмарків')->assertDontSee('Схована Людина')
        ->assertDontSee('Наша команда')->assertDontSee('Наші партнери')->assertDontSee('Притулок у цифрах');
});

it('показує команду, помічників і партнерів; імʼя без перекладу транслітерується', function () {
    AboutPerson::create(['group' => AboutPerson::TEAM, 'name' => 'Олена Шевчук', 'role' => 'засновниця', 'role_en' => 'founder', 'position' => 1, 'is_visible' => true]);
    AboutPerson::create(['group' => AboutPerson::PET, 'name' => 'Мурка', 'name_en' => 'Murka the Boss', 'position' => 1, 'is_visible' => true]);
    Partner::create(['name' => 'ВетКлініка Плюс', 'url' => 'https://vet.example', 'note' => 'стерилізація', 'note_en' => 'spaying', 'position' => 1, 'is_visible' => true]);

    $this->get(route('about'))->assertOk()
        ->assertSee('Олена Шевчук')->assertSee('засновниця')->assertSee('Хвостаті помічники')->assertSee('Мурка')
        ->assertSee('href="https://vet.example" target="_blank" rel="noopener"', false);

    $this->get(enRoute('about'))->assertOk()
        ->assertSee('Olena Shevchuk')->assertSee('founder')->assertSee('Murka the Boss')->assertSee('spaying');
});

it('розділ «Про нас» у панелі доступний лише адміністратору', function () {
    $this->actingAs(volunteer())->get(route('admin.about'))->assertForbidden();
    $this->actingAs(admin())->get(route('admin.about'))->assertOk()->assertSee('Притулок у цифрах');
});

it('адміністратор зберігає текст сторінки', function () {
    Livewire::actingAs(admin())->test(About::class)
        ->set('page.about_text', 'Ми рятуємо тварин з 2019 року.')
        ->set('page.about_text_en', 'We have been rescuing animals since 2019.')
        ->call('savePage')->assertHasNoErrors();

    expect(ShelterSetting::current()->fresh()->about_text)->toBe('Ми рятуємо тварин з 2019 року.');
    $this->get(enRoute('about'))->assertSee('We have been rescuing animals since 2019.');
});

it('адміністратор додає лічильники з перевіркою значень', function () {
    $lw = Livewire::actingAs(admin())->test(About::class);

    $lw->call('create', 'counter', 'years')->set('form.value', '1850')->call('save')->assertHasErrors('form.value');
    $lw->set('form.value', '2019')->call('save')->assertHasNoErrors();

    $lw->call('create', 'counter', 'manual')->set('form.value', '12')->call('save')->assertHasErrors('form.label');
    $lw->set('form.label', 'уроків у школах')->set('form.label_en', 'school lessons')->call('save')->assertHasNoErrors();

    $lw->call('create', 'counter', 'looking')->set('form.value', '999')->call('save')->assertHasNoErrors();

    expect(AboutCounter::pluck('value', 'kind')->all())->toBe(['years' => 2019, 'manual' => 12, 'looking' => 0]);
    $this->get(enRoute('about'))->assertSee('school lessons');
});

it('адміністратор додає людину з фото, змінює фото й видаляє – старі файли прибираються', function () {
    Storage::fake('public');
    $lw = Livewire::actingAs(admin())->test(About::class)
        ->call('create', 'team')
        ->set('form.name', 'Олена')->set('form.role', 'ветеринарка')
        ->set('image', UploadedFile::fake()->image('olena.jpg', 900, 700))
        ->call('save')->assertHasNoErrors();

    $person = AboutPerson::sole();
    expect($person->group)->toBe(AboutPerson::TEAM);
    Storage::disk('public')->assertExists($first = $person->photo_path);

    $lw->call('edit', 'team', $person->id)
        ->set('image', UploadedFile::fake()->image('new.png', 600, 600))
        ->call('save')->assertHasNoErrors();
    Storage::disk('public')->assertMissing($first);
    Storage::disk('public')->assertExists($second = $person->fresh()->photo_path);

    $lw->call('delete', 'team', $person->id);
    expect(AboutPerson::count())->toBe(0);
    Storage::disk('public')->assertMissing($second);
});

it('партнер приймає лише https-посилання', function () {
    Livewire::actingAs(admin())->test(About::class)
        ->call('create', 'partner')
        ->set('form.name', 'Зоомагазин')->set('form.url', 'http://shop.example')
        ->call('save')->assertHasErrors('form.url')
        ->set('form.url', 'https://shop.example')
        ->call('save')->assertHasNoErrors();

    expect(Partner::sole()->url)->toBe('https://shop.example');
});

it('переміщення й приховування працюють у межах розділу', function () {
    $a = AboutPerson::create(['group' => AboutPerson::PET, 'name' => 'Перший', 'position' => 0, 'is_visible' => true]);
    $b = AboutPerson::create(['group' => AboutPerson::PET, 'name' => 'Другий', 'position' => 1, 'is_visible' => true]);
    $team = AboutPerson::create(['group' => AboutPerson::TEAM, 'name' => 'Людина', 'position' => 0, 'is_visible' => true]);

    Livewire::actingAs(admin())->test(About::class)
        ->call('move', 'pet', $b->id, -1)
        ->call('toggle', 'pet', $a->id);

    expect(AboutPerson::shown(AboutPerson::PET)->pluck('name')->all())->toBe(['Другий'])
        ->and($b->fresh()->position)->toBeLessThan($a->fresh()->position)
        ->and($team->fresh()->position)->toBe(0);
});

it('не дає працювати з невідомим розділом чи чужим записом', function () {
    $pet = AboutPerson::create(['group' => AboutPerson::PET, 'name' => 'Мурка', 'position' => 0, 'is_visible' => true]);
    Livewire::actingAs(admin())->test(About::class)->call('toggle', 'users', 1)->assertStatus(404);
    Livewire::actingAs(admin())->test(About::class)->call('delete', 'team', $pet->id)->assertStatus(404);
    expect($pet->fresh())->not->toBeNull();
});
