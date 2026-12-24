<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\SatuMenu;
use App\Models\Materi;
use App\Support\Pedoman as IsiPedoman;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** BR-59: materi yang harus dikuasai di tiap kenaikan sabuk. */
class Pedoman extends Page
{
    use SatuMenu;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Latihan';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'pedoman-latihan';

    protected static ?string $title = 'Pedoman latihan';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', Materi::class) ?? false;
    }

    public function mount(): void
    {
        $this->form->fill(IsiPedoman::isi());
    }

    public function getSubheading(): string
    {
        return 'Satu materi satu baris. Terlihat oleh semua anggota yang masuk.';
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('simpan')
                ->footer([Actions::make([Action::make('simpan')->label('Simpan pedoman')->submit('simpan')])]),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components(collect(IsiPedoman::JENJANG)->map(fn (string $jenjang, int $n): Section => Section::make($jenjang)
            ->collapsible()
            ->columns(2)
            ->schema(collect(IsiPedoman::BAGIAN)->map(fn (string $nama, string $kunci): Textarea => Textarea::make("{$n}_{$kunci}")->label($nama)->rows(6)->autosize()->maxLength(3000))->values()->all()))->values()->all());
    }

    public function simpan(): void
    {
        abort_unless(static::canAccess(), 403);
        $berubah = IsiPedoman::simpan($this->form->getState());

        Notification::make()->success()->title($berubah ? 'Pedoman disimpan' : 'Tidak ada yang berubah')->send();
    }
}
