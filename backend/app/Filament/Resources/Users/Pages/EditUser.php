<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Support\BackendRoleAssignments;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var User $record */
        /** @var list<string> $roles */
        $roles = array_values((array) ($this->data['roles'] ?? []));

        /** @var User $actor */
        $actor = Auth::user();
        BackendRoleAssignments::assertCanAssignRoles($actor, $roles, $record);

        return DB::transaction(function () use ($record, $data, $roles): User {
            $record->update($data);
            $record->syncRoles($roles);

            return $record;
        });
    }
}
