<?php

namespace App\Filament\Resources\Jabatan\Pages;

use App\Filament\Resources\Jabatan\JabatanResource;
use App\Filament\Resources\Jabatan\Schemas\JabatanForm;
use App\Models\Jabatan;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditJabatan extends EditRecord
{
    protected static string $resource = JabatanResource::class;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Jabatan $record */
        return JabatanForm::simpanAtauGalat($record, $data);
    }

    /**
     * @return array<int, mixed>
     */
    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
