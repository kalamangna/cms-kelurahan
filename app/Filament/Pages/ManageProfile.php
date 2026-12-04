<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Schema;

class ManageProfile extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|\UnitEnum|null $navigationGroup = 'Profil';

    protected static ?string $title = 'Profil Kelurahan';

    protected static ?string $navigationLabel = 'Profil Kelurahan';

    protected static ?int $navigationSort = 1;

    public ?array $data = [];

    public function mount(): void
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        $this->form->fill($settings);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Profil & Wilayah')
                    ->tabs([
                        Tabs\Tab::make('Sejarah & Visi Misi')
                            ->icon('heroicon-o-book-open')
                            ->columns(2)
                            ->components([
                                RichEditor::make('village_history')->label('Sejarah Kelurahan')
                                    ->helperText('Uraian riwayat terbentuknya kelurahan.')
                                    ->columnSpanFull(),
                                TextInput::make('village_vision')->label('Visi Kelurahan')
                                    ->placeholder('Terwujudnya Kelurahan Samaenre yang Mandiri, Sejahtera, dan Berbudaya')
                                    ->helperText('Rumusan cita-cita utama pembangunan kelurahan.')
                                    ->columnSpanFull(),
                                RichEditor::make('village_mission')->label('Misi Kelurahan')
                                    ->helperText('Langkah-langkah strategis pencapaian visi.')
                                    ->columnSpanFull(),
                            ]),
                        Tabs\Tab::make('Karakteristik & Wilayah')
                            ->icon('heroicon-o-globe-asia-australia')
                            ->columns(2)
                            ->components([
                                TextInput::make('village_area')
                                    ->label('Luas Wilayah')
                                    ->placeholder('12,5')
                                    ->helperText('Luas total wilayah kelurahan.'),
                                Select::make('village_area_unit')
                                    ->label('Satuan Luas')
                                    ->placeholder('Pilih Satuan')
                                    ->helperText('Satuan pengukuran luas wilayah.')
                                    ->options([
                                        'km²' => 'km² - Kilometer Persegi',
                                        'Ha' => 'Ha - Hektar',
                                    ])
                                    ->default('km²')
                                    ->required(),
                                Select::make('village_topography')
                                    ->label('Topografi Wilayah')
                                    ->placeholder('Pilih Topografi')
                                    ->helperText('Bentuk bentang alam wilayah kelurahan.')
                                    ->options([
                                        'Dataran Rendah' => 'Dataran Rendah',
                                        'Dataran Tinggi' => 'Dataran Tinggi',
                                        'Pegunungan' => 'Pegunungan',
                                        'Perbukitan' => 'Perbukitan',
                                        'Pesisir / Pantai' => 'Pesisir atau Pantai',
                                        'Lembah' => 'Lembah',
                                        'Rawa' => 'Rawa',
                                        'Kepulauan' => 'Kepulauan',
                                    ])
                                    ->searchable()
                                    ->native(false),
                            ]),
                    ])->columnSpanFull(),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([
                    EmbeddedSchema::make('form'),
                ])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make($this->getFormActions()),
                    ]),
            ]);
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Simpan Profil')
                ->submit('save')
                ->color('primary'),
        ];
    }

    public function save(): void
    {
        $data = $this->form->getState();

        foreach ($data as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Notification::make()
            ->success()
            ->title('Berhasil')
            ->body('Profil, sejarah, dan karakteristik wilayah kelurahan berhasil disimpan.')
            ->send();
    }
}
