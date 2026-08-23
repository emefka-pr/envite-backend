<?php

namespace App\Filament\Resources\Invitations\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class InvitationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('template_id')
                    ->relationship('template', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('slug')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                TextInput::make('groom_name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('bride_name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('groom_nickname')
                    ->maxLength(255),
                TextInput::make('bride_nickname')
                    ->maxLength(255),
                DateTimePicker::make('akad_date'),
                Textarea::make('akad_location')
                    ->columnSpanFull(),
                DateTimePicker::make('resepsi_date'),
                Textarea::make('resepsi_location')
                    ->columnSpanFull(),
                TextInput::make('location_map_url')
                    ->url()
                    ->maxLength(255),
                FileUpload::make('cover_image')
                    ->image()
                    ->directory('invitations/covers')
                    ->nullable(),
                TextInput::make('music_url')
                    ->url()
                    ->maxLength(255),
                Textarea::make('story')
                    ->columnSpanFull(),
                Toggle::make('is_published'),
                DatePicker::make('expired_at'),
            ]);
    }
}
