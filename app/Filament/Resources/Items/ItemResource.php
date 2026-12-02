<?php

namespace App\Filament\Resources\Items;

use App\Filament\Resources\Items\Pages\EditItem;
use App\Filament\Resources\Items\Pages\ManageItems;
use App\Models\Category;
use App\Models\Item;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ItemResource extends Resource
{
    protected static ?string $model = Item::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Materi';

    protected static ?string $navigationLabel = 'Item Materi';

    protected static ?string $modelLabel = 'Item materi';

    protected static ?string $pluralModelLabel = 'Item materi';

    public static function form(Schema $schema): Schema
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
                Section::make('Soal pilihan ganda')
                    ->description('Satu item = satu soal pilihan ganda. Soal yang disimpan di sini otomatis muncul di halaman Kuis murid.')
                    ->hiddenOn('create')
                    ->columns(2)
                    ->schema([
                        Select::make('interaksi')
                            ->label('Jenis interaksi')
                            ->options([
                                Item::INTERAKSI_PILIHAN_GANDA => 'Pilihan ganda',
                            ])
                            ->default(Item::INTERAKSI_PILIHAN_GANDA)
                            ->required()
                            ->columnSpanFull(),
                        Textarea::make('soal')
                            ->label('Soal')
                            ->rows(16)
                            ->maxLength(5000)
                            ->required()
                            ->extraInputAttributes([
                                'style' => 'min-height: 18rem; max-height: 32rem; overflow-y: auto; resize: vertical;',
                            ])
                            ->columnSpanFull(),
                        TextInput::make('pilihan_a')
                            ->label('Pilihan A')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('pilihan_b')
                            ->label('Pilihan B')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('pilihan_c')
                            ->label('Pilihan C')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('pilihan_d')
                            ->label('Pilihan D')
                            ->required()
                            ->maxLength(255),
                        Select::make('jawaban_benar')
                            ->label('Jawaban benar')
                            ->options([
                                'A' => 'Pilihan A',
                                'B' => 'Pilihan B',
                                'C' => 'Pilihan C',
                                'D' => 'Pilihan D',
                            ])
                            ->required()
                            ->columnSpanFull(),
                        Textarea::make('pembahasan')
                            ->label('Pembahasan (opsional)')
                            ->helperText('Ditampilkan di halaman hasil setelah murid selesai mengerjakan.')
                            ->rows(4)
                            ->maxLength(2000)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('soal')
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
                TextColumn::make('jawaban_benar')
                    ->label('Jawaban')
                    ->badge(),
            ])
            ->recordActions([
                EditAction::make()
                    ->url(fn (Item $record): string => static::getUrl('edit', ['record' => $record])),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageItems::route('/'),
            'edit' => EditItem::route('/{record}/edit'),
        ];
    }
}
