<?php

namespace App\Services;

use App\Models\FormDraft;
use App\Models\User;

class FormDraftService
{
    public function save(User $user, string $formKey, array $payload): void
    {
        FormDraft::updateOrCreate(
            ['user_id' => $user->id, 'form_key' => $formKey],
            ['payload' => $payload]
        );
    }

    public function find(User $user, string $formKey): ?FormDraft
    {
        return FormDraft::query()->where('user_id', $user->id)->where('form_key', $formKey)->first();
    }

    public function forget(User $user, string $formKey): void
    {
        FormDraft::query()->where('user_id', $user->id)->where('form_key', $formKey)->delete();
    }
}
