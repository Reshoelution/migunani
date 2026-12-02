<?php

namespace App\Filament\Resources\Tests;

use App\Filament\Resources\Tests\Pages\ManageTests;
use App\Models\Question;
use App\Models\Test;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class TestResource extends Resource
{
    protected static ?string $model = Test::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Tes';

    protected static ?string $navigationLabel = 'Tes JLPT';

    protected static ?string $modelLabel = 'Tes JLPT';

    protected static ?string $pluralModelLabel = 'Tes JLPT';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('level_id')
                ->label('Level')
                ->relationship('level', 'kode')
                ->required()
                ->searchable()
                ->preload(),
            TextInput::make('judul')
                ->label('Judul tes')
                ->required()
                ->maxLength(150)
                ->placeholder('Tes N5 1'),
            TextInput::make('durasi_menit')
                ->label('Durasi (menit)')
                ->numeric()
                ->required()
                ->minValue(1)
                ->maxValue(300),
            Repeater::make('questionLinks')
                ->relationship()
                ->label('Soal tes')
                ->schema([
                    Select::make('question_id')
                        ->label('Soal')
                        ->options(fn (): array => Question::query()
                            ->with('category.level')
                            ->orderBy('id')
                            ->get()
                            ->mapWithKeys(fn (Question $question): array => [
                                $question->id => $question->category->level->kode.' · '.$question->category->nama.' · '.Str::limit($question->teks, 60),
                            ])
                            ->all())
                        ->searchable()
                        ->required(),
                ])
                ->orderColumn('urutan')
                ->minItems(1)
                ->defaultItems(1)
                ->addActionLabel('Tambah soal')
                ->rules([
                    fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        $ids = collect($value)
                            ->pluck('question_id')
                            ->filter()
                            ->all();

                        if (count($ids) !== count(array_unique($ids))) {
                            $fail('Satu soal tidak boleh dipilih lebih dari sekali.');
                        }
                    },
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('judul')
                    ->label('Judul')
                    ->searchable(),
                TextColumn::make('level.kode')
                    ->label('Level')
                    ->badge()
                    ->searchable(),
                TextColumn::make('durasi_menit')
                    ->label('Durasi')
                    ->suffix(' menit')
                    ->sortable(),
                TextColumn::make('question_links_count')
                    ->label('Jumlah soal')
                    ->counts('questionLinks'),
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
            'index' => ManageTests::route('/'),
        ];
    }
}
