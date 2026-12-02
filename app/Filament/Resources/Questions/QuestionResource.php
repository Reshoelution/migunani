<?php

namespace App\Filament\Resources\Questions;

use App\Filament\Resources\Questions\Pages\CreateQuestion;
use App\Filament\Resources\Questions\Pages\EditQuestion;
use App\Filament\Resources\Questions\Pages\ManageQuestions;
use App\Models\Category;
use App\Models\Question;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class QuestionResource extends Resource
{
    protected static ?string $model = Question::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Kuis';

    protected static ?string $navigationLabel = 'Soal Kuis';

    protected static ?string $modelLabel = 'Soal kuis';

    protected static ?string $pluralModelLabel = 'Soal kuis';

    /**
     * Soal bisa dibuat langsung di sini atau lewat Item Materi.
     */    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Select::make('category_id')
                    ->label('Kategori')
                    ->relationship(
                        'category',
                        'nama',
                        modifyQueryUsing: fn (Builder $query): Builder => $query->with('level'),
                    )
                    ->getOptionLabelFromRecordUsing(fn (Category $record): string => $record->level->kode.' · '.$record->nama)
                    ->required()
                    ->searchable()
                    ->preload()
                    ->columnSpanFull(),
                Textarea::make('teks')
                    ->label('Soal')
                    ->required()
                    ->rows(16)
                    ->maxLength(5000)
                    ->extraInputAttributes([
                        'style' => 'min-height: 18rem; max-height: 32rem; overflow-y: auto; resize: vertical;',
                    ])
                    ->columnSpanFull(),
                Textarea::make('penjelasan')
                    ->label('Pembahasan singkat (opsional)')
                    ->rows(4)
                    ->maxLength(2000)
                    ->helperText('Kosongkan kalau tidak perlu. Pembahasan hanya tampil di halaman hasil kalau diisi.')
                    ->dehydrateStateUsing(fn (?string $state): string => $state ?? '')
                    ->columnSpanFull(),
                Repeater::make('options')
                    ->relationship()
                    ->label('Pilihan jawaban')
                    ->schema([
                        TextInput::make('teks')
                            ->label('Teks pilihan')
                            ->required()
                            ->maxLength(255),
                        Toggle::make('is_correct')
                            ->label('Jawaban benar'),
                    ])
                    ->columns(2)
                    ->defaultItems(4)
                    ->minItems(4)
                    ->maxItems(4)
                    ->addable(false)
                    ->deletable(false)
                    ->reorderable(false)
                    ->columnSpanFull()
                    ->rules([
                        fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                            $checked = collect($value)
                                ->filter(fn (mixed $option): bool => (bool) ($option['is_correct'] ?? false))
                                ->count();

                            if ($checked !== 1) {
                                $fail('Tandai tepat satu pilihan sebagai jawaban benar.');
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
                TextColumn::make('teks')
                    ->label('Soal')
                    ->limit(80)
                    ->wrap()
                    ->searchable(),
                TextColumn::make('category.level.kode')
                    ->label('Level')
                    ->badge(),
                TextColumn::make('category.nama')
                    ->label('Kategori')
                    ->searchable(),
                TextColumn::make('options_count')
                    ->label('Pilihan')
                    ->counts('options'),
                TextColumn::make('correctOption.teks')
                    ->label('Jawaban benar')
                    ->limit(30),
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
            'index' => ManageQuestions::route('/'),
            'create' => CreateQuestion::route('/create'),
            'edit' => EditQuestion::route('/{record}/edit'),
        ];
    }
}
