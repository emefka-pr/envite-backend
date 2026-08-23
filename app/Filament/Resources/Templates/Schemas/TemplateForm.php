<?php

namespace App\Filament\Resources\Templates\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class TemplateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (Set $set, ?string $state) {
                        $set('slug', Str::slug($state ?? ''));
                    }),
                TextInput::make('slug')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                TextInput::make('component_slug')
                    ->required()
                    ->maxLength(255)
                    ->helperText('Harus sama dengan nama folder template di project Astro.'),
                FileUpload::make('thumbnail')
                    ->image()
                    ->directory('template-thumbnails')
                    ->nullable(),
                TextInput::make('preview_url')
                    ->url()
                    ->label('Preview URL')
                    ->maxLength(255),
                TextInput::make('category')
                    ->maxLength(255),
                Toggle::make('is_premium'),
                TextInput::make('price')
                    ->numeric()
                    ->prefix('Rp')
                    ->visible(fn (Get $get) => $get('is_premium') === true),
                Select::make('status')
                    ->options(['active' => 'Active', 'inactive' => 'Inactive'])
                    ->default('active')
                    ->required(),
            ]);
    }
}
