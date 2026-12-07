<?php

namespace App\Livewire\Admin;

use App\Enums\AboutCounterKind;
use App\Models\AboutCounter;
use App\Models\AboutPerson;
use App\Models\Partner;
use App\Models\ShelterSetting;
use App\Services\AboutImages;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Розділ «Про нас»: текст про притулок, лічильники, команда, хвостаті помічники й партнери.
 *
 * Чотири списки мають однакові дії (додати, змінити, перемістити, сховати, видалити), тому
 * компонент працює з ними через ключ розділу: counter, team, pet, partner.
 * Одночасно відкрита лише одна форма.
 */
class About extends Component
{
    use WithFileUploads;

    public const SECTIONS = ['counter', 'team', 'pet', 'partner'];

    /** Розділ відкритої форми; null – форму закрито. */
    public ?string $section = null;

    /** Запис, що редагується: 0 – новий. */
    public int $editingId = 0;

    public array $form = [];

    /** Нове фото чи логотип з форми. */
    public $image = null;

    public array $page = ['about_text' => '', 'about_text_en' => ''];

    public ?string $flash = null;

    public function mount(): void
    {
        $settings = ShelterSetting::current();
        $this->page = ['about_text' => (string) $settings->about_text, 'about_text_en' => (string) $settings->about_text_en];
    }

    #[Computed]
    public function lists(): array
    {
        return collect(self::SECTIONS)->mapWithKeys(fn ($s) => [$s => $this->query($s)->orderBy('position')->orderBy('id')->get()])->all();
    }

    public function create(string $section, ?string $kind = null): void
    {
        $this->open($section, null);
        if ($section === 'counter') {
            $this->form['kind'] = AboutCounterKind::from($kind ?? 'manual')->value;
        }
    }

    public function edit(string $section, int $id): void
    {
        $this->open($section, $this->query($section)->findOrFail($id));
    }

    public function cancel(): void
    {
        $this->section = null;
        $this->image = null;
        $this->resetValidation();
    }

    public function save(AboutImages $images): void
    {
        $section = $this->guard($this->section);
        $this->validate(...$this->rules($section));

        $model = $this->editingId ? $this->query($section)->findOrFail($this->editingId) : $this->newModel($section);
        $data = array_map(fn ($v) => is_string($v) && trim($v) === '' ? null : (is_string($v) ? trim($v) : $v), $this->form);

        if ($section === 'counter') {
            $kind = AboutCounterKind::from($data['kind']);
            $data['value'] = $kind->valueLabel() === null ? 0 : (int) ($data['value'] ?? 0);
        }

        if ($this->image) {
            $column = $section === 'partner' ? 'logo_path' : 'photo_path';
            $old = $model->{$column};
            $model->{$column} = $section === 'partner' ? $images->storeLogo($this->image) : $images->storePhoto($this->image);
            $images->delete($old);
        }

        $model->fill($data)->save();

        $this->flash = '«'.$this->title($section, $model).'» збережено.';
        $this->cancel();
        unset($this->lists);
    }

    /** Прибирає фото чи логотип із запису, не видаляючи сам запис. */
    public function removeImage(AboutImages $images): void
    {
        $section = $this->guard($this->section);
        if (! $this->editingId || $section === 'counter') {
            return;
        }
        $model = $this->query($section)->findOrFail($this->editingId);
        $column = $section === 'partner' ? 'logo_path' : 'photo_path';
        $images->delete($model->{$column});
        $model->update([$column => null]);
        $this->flash = $section === 'partner' ? 'Логотип прибрано.' : 'Фото прибрано.';
        unset($this->lists);
    }

    public function toggle(string $section, int $id): void
    {
        $model = $this->query($this->guard($section))->findOrFail($id);
        $model->update(['is_visible' => ! $model->is_visible]);
        $this->flash = '«'.$this->title($section, $model).'» '.($model->is_visible ? 'знову показується на сайті.' : 'сховано з сайту.');
        unset($this->lists);
    }

    /** Переміщує запис на одну позицію вгору (-1) чи вниз (1) у межах розділу. */
    public function move(string $section, int $id, int $direction): void
    {
        $ids = $this->lists[$this->guard($section)]->pluck('id')->all();
        $from = array_search($id, $ids, true);
        $to = $from === false ? false : $from + ($direction < 0 ? -1 : 1);
        if ($from === false || ! isset($ids[$to])) {
            return;
        }
        [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];

        DB::transaction(function () use ($section, $ids) {
            foreach ($ids as $position => $rowId) {
                $this->query($section)->whereKey($rowId)->update(['position' => $position]);
            }
        });
        unset($this->lists);
    }

    public function delete(string $section, int $id, AboutImages $images): void
    {
        $model = $this->query($this->guard($section))->findOrFail($id);
        if ($section !== 'counter') {
            $images->delete($model->{$section === 'partner' ? 'logo_path' : 'photo_path'});
        }
        $model->delete();
        $this->flash = '«'.$this->title($section, $model).'» видалено.';
        if ($this->section === $section && $this->editingId === $id) {
            $this->cancel();
        }
        unset($this->lists);
    }

    public function savePage(): void
    {
        $data = $this->validate([
            'page.about_text' => ['nullable', 'string', 'max:5000'],
            'page.about_text_en' => ['nullable', 'string', 'max:5000'],
        ], [], ['page.about_text' => 'текст про притулок', 'page.about_text_en' => 'текст англійською'])['page'];

        $settings = ShelterSetting::query()->first() ?? new ShelterSetting([
            'name' => config('app.name'), 'notification_email' => config('mail.from.address'),
        ]);
        $settings->fill(array_map(fn ($v) => trim((string) $v) === '' ? null : trim($v), $data))->save();
        $this->flash = 'Текст збережено.';
    }

    /** Підпис запису в списку панелі. */
    public function title(string $section, Model $model): string
    {
        return match ($section) {
            'counter' => $model->label ?: ($model->kind->defaultLabel() ?: $model->kind->label()),
            'partner' => $model->name,
            default => $model->name,
        };
    }

    /** @return array{0: array, 1: array, 2: array} правила, повідомлення, назви полів */
    private function rules(string $section): array
    {
        $image = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192', 'dimensions:min_width=200,min_height=100'];

        return match ($section) {
            'counter' => [[
                'form.kind' => ['required', 'in:'.implode(',', array_column(AboutCounterKind::cases(), 'value'))],
                'form.value' => AboutCounterKind::tryFrom($this->form['kind'] ?? '')?->valueRules() ?? ['nullable'],
                'form.label' => [($this->form['kind'] ?? '') === 'manual' ? 'required' : 'nullable', 'string', 'max:120'],
                'form.label_en' => ['nullable', 'string', 'max:120'],
            ], [], [
                'form.value' => mb_strtolower(AboutCounterKind::tryFrom($this->form['kind'] ?? '')?->valueLabel() ?? 'число'),
                'form.label' => 'підпис', 'form.label_en' => 'підпис англійською',
            ]],
            'team', 'pet' => [[
                'form.name' => ['required', 'string', 'max:80'],
                'form.name_en' => ['nullable', 'string', 'max:80'],
                'form.role' => ['nullable', 'string', 'max:120'],
                'form.role_en' => ['nullable', 'string', 'max:120'],
                'image' => $image,
            ], [], [
                'form.name' => $section === 'pet' ? 'кличка' : 'імʼя', 'form.name_en' => 'імʼя англійською',
                'form.role' => $section === 'pet' ? 'опис' : 'посада', 'form.role_en' => 'переклад',
                'image' => 'фото',
            ]],
            'partner' => [[
                'form.name' => ['required', 'string', 'max:80'],
                'form.url' => ['nullable', 'url:https', 'max:255'],
                'form.note' => ['nullable', 'string', 'max:160'],
                'form.note_en' => ['nullable', 'string', 'max:160'],
                'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            ], [], ['form.name' => 'назва', 'form.url' => 'посилання', 'form.note' => 'опис', 'form.note_en' => 'опис англійською', 'image' => 'логотип']],
        };
    }

    private function open(string $section, ?Model $model): void
    {
        $this->guard($section);
        $this->resetValidation();
        $this->flash = null;
        $this->image = null;
        $this->section = $section;
        $this->editingId = $model?->id ?? 0;
        $fields = match ($section) {
            'counter' => ['kind', 'value', 'label', 'label_en'],
            'team', 'pet' => ['name', 'name_en', 'role', 'role_en'],
            'partner' => ['name', 'url', 'note', 'note_en'],
        };
        $this->form = collect($fields)->mapWithKeys(function ($f) use ($model) {
            $v = $model?->{$f};

            return [$f => $v instanceof \BackedEnum ? $v->value : (string) $v];
        })->all();
    }

    private function query(string $section): Builder
    {
        return match ($this->guard($section)) {
            'counter' => AboutCounter::query(),
            'team' => AboutPerson::query()->where('group', AboutPerson::TEAM),
            'pet' => AboutPerson::query()->where('group', AboutPerson::PET),
            'partner' => Partner::query(),
        };
    }

    private function newModel(string $section): Model
    {
        $model = match ($section) {
            'counter' => new AboutCounter,
            'team' => new AboutPerson(['group' => AboutPerson::TEAM]),
            'pet' => new AboutPerson(['group' => AboutPerson::PET]),
            'partner' => new Partner,
        };
        $model->position = (int) $this->query($section)->max('position') + 1;
        $model->is_visible = true;

        return $model;
    }

    /** Назва розділу приходить із браузера, тому перевіряється перед кожною дією. */
    private function guard(?string $section): string
    {
        abort_unless(in_array($section, self::SECTIONS, true), 404);

        return $section;
    }

    public function render()
    {
        return view('livewire.admin.about', [
            'kinds' => AboutCounterKind::cases(),
            'editingKind' => $this->section === 'counter' ? AboutCounterKind::tryFrom($this->form['kind'] ?? '') : null,
            'usedKinds' => $this->lists['counter']->pluck('kind')->map->value->all(),
        ])->title('Про нас');
    }
}
