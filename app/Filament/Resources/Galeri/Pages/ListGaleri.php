<?php

namespace App\Filament\Resources\Galeri\Pages;

use App\Filament\Resources\Galeri\GaleriResource;
use App\Models\GalleryItem;
use App\Rules\GambarAsli;
use App\Support\GambarPublik;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListGaleri extends ListRecords
{
    protected static string $resource = GaleriResource::class;

    protected static ?string $title = 'Galeri';

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('unggah')
                ->label('Unggah foto')
                ->visible(fn (): bool => auth()->user()?->can('create', GalleryItem::class) ?? false)
                ->modalSubmitActionLabel('Unggah')
                ->schema([
                    FileUpload::make('foto')
                        ->label('Foto')
                        ->helperText('Bisa beberapa sekaligus, maksimal 10 foto, masing-masing 8 MB. Pastikan orang di foto tidak keberatan fotonya dipajang untuk umum.')
                        ->image()
                        ->multiple()
                        ->maxFiles(10)
                        ->maxSize(8192)
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->nestedRecursiveRules([new GambarAsli])
                        ->storeFiles(false)
                        ->required(),
                    TextInput::make('keterangan')->label('Keterangan')->helperText('Misalnya "Ujian kenaikan tingkat, Melak Ulu". Bisa diubah per foto sesudahnya.')->required()->maxLength(200),
                ])
                ->action(function (array $data): void {
                    $urutan = (int) GalleryItem::max('urutan');

                    foreach ($data['foto'] as $foto) {
                        GalleryItem::create([
                            'path' => GambarPublik::simpan($foto, 'galeri', 1600),
                            'path_thumb' => GambarPublik::simpan($foto, 'galeri', 640),
                            'keterangan' => $data['keterangan'],
                            'urutan' => ++$urutan,
                            'uploaded_by' => auth()->id(),
                        ]);
                    }

                    Notification::make()->success()->title(count($data['foto']).' foto masuk galeri')->send();
                }),
        ];
    }
}
