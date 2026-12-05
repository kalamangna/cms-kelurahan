<?php

namespace App\Filament\Resources\Announcements\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AnnouncementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Pengumuman')
                    ->schema([
                        TextInput::make('title')->label('Judul')
                            ->placeholder('Himbauan Kebersihan Lingkungan dan Kerja Bakti Kelurahan')
                            ->helperText('Judul ringkas pengumuman resmi.')
                            ->required()
                            ->columnSpanFull(),
                        RichEditor::make('content')->label('Konten')
                            ->helperText('Uraian isi pengumuman atau instruksi resmi.')
                            ->required()
                            ->columnSpanFull(),
                        DateTimePicker::make('published_at')->label('Tanggal Publikasi')
                            ->placeholder('Kosongkan untuk terbit sekarang')
                            ->helperText('Isi untuk menjadwalkan publikasi.')
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }
}
