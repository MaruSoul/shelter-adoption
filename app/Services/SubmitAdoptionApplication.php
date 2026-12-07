<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Exceptions\AnimalUnavailableException;
use App\Exceptions\DuplicateApplicationException;
use App\Mail\ApplicationReceivedMail;
use App\Mail\NewApplicationMail;
use App\Models\AdoptionApplication;
use App\Models\Animal;
use App\Models\ApplicationStatusChange;
use App\Models\ShelterSetting;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Подання анкети «Взяти додому» без обовʼязкової реєстрації (FR-03 – FR-05).
 *
 * Вхід: перевірені дані форми. Вихід: створена анкета зі статусом «Нова».
 * Обмеження: тварина має шукати дім; одна активна анкета з одного e-mail на тварину.
 *
 * Статус тварини перевіряється в транзакції під тим самим блокуванням рядка тварини
 * (SELECT … FOR UPDATE), що й у ApplicationWorkflow::adopt(). Тому подання й прилаштування
 * виконуються по черзі: анкета не з'явиться на тварину, яку щойно прилаштували, а анкету,
 * подану до прилаштування, алгоритм прилаштування побачить і закриє.
 */
class SubmitAdoptionApplication
{
    /**
     * @param  array{name: string, email: string, phone: string, region_id: int, contact_channels: list<string>, social_url?: ?string, comment?: ?string}  $data
     */
    public function handle(Animal $animal, array $data, ?User $user, ?string $ip): AdoptionApplication
    {
        $email = mb_strtolower(trim($data['email']));

        if ($this->hasActiveDuplicate($animal, $email)) {
            throw new DuplicateApplicationException;
        }

        try {
            $application = DB::transaction(function () use ($animal, $data, $user, $ip, $email) {
                $locked = Animal::query()->lockForUpdate()->findOrFail($animal->id);

                if (! $locked->acceptsApplications()) {
                    throw new AnimalUnavailableException;
                }

                $application = new AdoptionApplication([
                    ...$data,
                    'email' => $email,
                    'animal_id' => $animal->id,
                    'user_id' => $this->ownerId($email, $user),
                    'consent_at' => now(),
                    'ip_address' => $ip,
                ]);
                $application->status = ApplicationStatus::New;
                $application->save();

                ApplicationStatusChange::create([
                    'adoption_application_id' => $application->id,
                    'from_status' => null,
                    'to_status' => ApplicationStatus::New,
                ]);

                return $application;
            });
        } catch (UniqueConstraintViolationException) {
            // Паралельний дублікат, який перехопив частковий унікальний індекс БД
            throw new DuplicateApplicationException;
        }

        $this->notify($application);

        return $application;
    }

    /**
     * Кому належить анкета. Привʼязуємо лише до акаунта, у якому ця адреса вже підтверджена:
     * тоді анкету побачить справжній власник пошти, навіть якщо подав її, не увійшовши.
     * Для непідтвердженого акаунта привʼязка відбудеться після підтвердження (FR-09).
     */
    private function ownerId(string $email, ?User $user): ?int
    {
        if ($user?->hasVerifiedEmail() && mb_strtolower($user->email) === $email) {
            return $user->id;
        }

        return User::query()
            ->whereRaw('lower(email) = ?', [$email])
            ->whereNotNull('email_verified_at')
            ->value('id');
    }

    public function hasActiveDuplicate(Animal $animal, string $email): bool
    {
        return AdoptionApplication::query()
            ->where('animal_id', $animal->id)
            ->where('email', mb_strtolower(trim($email)))
            ->active()
            ->exists();
    }

    private function notify(AdoptionApplication $application): void
    {
        $recipient = ShelterSetting::current()->notification_email;

        if ($recipient) {
            Mail::to($recipient)->locale('uk')->queue(new NewApplicationMail($application));
        }

        // Лист заявнику – мовою, якою подано анкету
        Mail::to($application->email)->locale(app()->getLocale())->queue(new ApplicationReceivedMail($application));
    }
}
