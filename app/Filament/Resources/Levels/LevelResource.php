<?php

namespace App\Filament\Resources\Levels;

use App\Filament\Resources\Levels\Pages\ManageLevels;
use App\Models\Level;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class LevelResource extends Resource
{
    protected static ?string $model = Level::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Materi';

    protected static ?string $navigationLabel = 'Level';

    protected static ?string $modelLabel = 'Level';

    protected static ?string $pluralModelLabel = 'Level';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('kode')
                ->label('Kode level')
                ->required()
                ->maxLength(10)
                ->unique(ignoreRecord: true)
                ->placeholder('N5')
                ->helperText('Kode JLPT: N5, N4, N3, N2, atau N1.'),
            TextInput::make('kuis_jumlah_soal')
                ->label('Jumlah soal kuis')
                ->numeric()
                ->minValue(1)
                ->maxValue(140)
                ->default(140)
                ->required()
                ->helperText('Maksimal 140 soal per pengerjaan kuis untuk level ini.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('kode', 'desc')
            ->columns([
                TextColumn::make('kode')
                    ->label('Kode')
                    ->badge()
                    ->searchable(),
                TextColumn::make('categories_count')
                    ->label('Jumlah kategori')
                    ->counts('categories'),
                TextColumn::make('kuis_jumlah_soal')
                    ->label('Soal kuis')
                    ->badge(),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageLevels::route('/'),
        ];
    }
}
