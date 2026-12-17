<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Support\BackendRoleAssignments;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        /** @var list<string> $roles */
        $roles = array_values((array) ($this->data['roles'] ?? []));

        /** @var User $actor */
        $actor = Auth::user();
        BackendRoleAssignments::assertCanAssignRoles($actor, $roles);

        return DB::transaction(function () use ($data, $roles): User {
            /** @var User $user */
            $user = static::getModel()::create($data);
            $user->syncRoles($roles);

            return $user;
        });
    }
}
