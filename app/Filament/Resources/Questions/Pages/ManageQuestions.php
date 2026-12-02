<?php

namespace App\Filament\Resources\Questions\Pages;

use App\Filament\Resources\Questions\QuestionResource;
use App\Models\Category;
use App\Support\QuizQuestionParser;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

class ManageQuestions extends ManageRecords
{
    protected static string $resource = QuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('import')
                ->label('Impor banyak soal')
                ->icon(Heroicon::OutlinedDocumentArrowUp)
                ->modalHeading('Impor banyak soal sekaligus')
                ->modalWidth(Width::FourExtraLarge)
                ->modalSubmitActionLabel('Impor')
                ->schema([
                    Select::make('category_id')
                        ->label('Kategori')
                        ->options(fn (): array => Category::query()
                            ->with('level')
                            ->get()
                            ->mapWithKeys(fn (Category $category): array => [
                                $category->id => $category->level->kode.' · '.$category->nama,
                            ])
                            ->all())
                        ->required()
                        ->searchable(),
                    Textarea::make('teks')
                        ->label('Daftar soal')
                        ->required()
                        ->rows(18)
                        ->helperText('Pisahkan tiap soal dengan satu baris kosong. Tiap soal berisi baris soal, lalu A. sampai D., lalu "Jawaban: B", lalu "Pembahasan: ..." (opsional).'),
                ])
                ->action(function (array $data): void {
                    $parsed = QuizQuestionParser::parse($data['teks']);

                    if ($parsed['errors'] !== []) {
                        $messages = collect($parsed['errors'])
                            ->map(fn (string $error, int $number): string => 'Soal '.$number.': '.$error)
                            ->take(5)
                            ->implode(' ');

                        $rest = count($parsed['errors']) - 5;

                        Notification::make()
                            ->title('Impor dibatalkan')
                            ->danger()
                            ->body($messages.($rest > 0 ? ' Dan '.$rest.' soal lain.' : ''))
                            ->send();

                        return;
                    }

                    $category = Category::findOrFail($data['category_id']);

                    DB::transaction(function () use ($category, $parsed): void {
                        foreach ($parsed['questions'] as $row) {
                            $question = $category->questions()->create([
                                'teks' => $row['teks'],
                                'penjelasan' => $row['penjelasan'],
                            ]);

                            foreach ($row['options'] as $letter => $optionText) {
                                $question->options()->create([
                                    'teks' => $optionText,
                                    'is_correct' => $letter === $row['answer'],
                                ]);
                            }
                        }
                    });

                    Notification::make()
                        ->title(count($parsed['questions']).' soal diimpor')
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
