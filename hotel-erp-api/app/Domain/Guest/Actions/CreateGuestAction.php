<?php

declare(strict_types=1);

namespace App\Domain\Guest\Actions;

use App\Domain\Guest\Actions\Inputs\CreateGuestInput;
use App\Domain\Guest\Events\GuestCreated;
use App\Domain\Guest\Models\Guest;
use App\Domain\Support\BaseAction;

final class CreateGuestAction extends BaseAction
{
    public function execute(CreateGuestInput $input): Guest
    {
        return $this->transaction(function () use ($input): Guest {
            $guest = Guest::create([
                'first_name' => $input->first_name,
                'last_name' => $input->last_name,
                'email' => $input->email !== null ? strtolower(trim($input->email)) : null,
                'phone' => $input->phone !== null ? preg_replace('/\s+/', '', $input->phone) : null,
                'nationality' => $input->nationality !== null ? strtoupper($input->nationality) : null,
                'language' => $input->language,
                'birth_date' => $input->birth_date,
                'vip_status' => $input->vip_status,
                'marketing_consent' => $input->marketing_consent,
                'data_processing_consent' => $input->data_processing_consent,
                'consent_updated_at' => now(),
            ]);

            $this->emit(new GuestCreated($guest));

            return $guest;
        });
    }
}
