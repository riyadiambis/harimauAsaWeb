<?php

namespace App\Filament\Resources\Jabatan\Pages;

use App\Filament\Resources\Jabatan\JabatanResource;
use App\Filament\Resources\Jabatan\Schemas\JabatanForm;
use App\Models\Jabatan;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateJabatan extends CreateRecord
{
    protected static string $resource = JabatanResource::class;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        return JabatanForm::simpanAtauGalat(new Jabatan, $data);
    }
}
