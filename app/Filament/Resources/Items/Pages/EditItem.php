<?php

namespace App\Filament\Resources\Items\Pages;

use App\Filament\Resources\Items\ItemResource;
use App\Models\Item;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Enums\Width;

class EditItem extends EditRecord
{
    protected static string $resource = ItemResource::class;

    protected static ?string $title = 'Edit Item Materi';

    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * Samakan bank soal kuis dengan isi item materi.
     */
    protected function afterSave(): void
    {
        $item = $this->record;

        if ($item->interaksi !== Item::INTERAKSI_PILIHAN_GANDA) {
            $item->question()->delete();

            return;
        }

        $teksPilihan = [
            'A' => $item->pilihan_a,
            'B' => $item->pilihan_b,
            'C' => $item->pilihan_c,
            'D' => $item->pilihan_d,
        ];

        $jawaban = strtoupper((string) $item->jawaban_benar);

        if (blank($item->soal) || ! array_key_exists($jawaban, $teksPilihan)) {
            $item->question()->delete();

            return;
        }

        foreach ($teksPilihan as $teks) {
            if (blank($teks)) {
                $item->question()->delete();

                return;
            }
        }

        $question = $item->question()->updateOrCreate(
            ['item_id' => $item->id],
            [
                'category_id' => $item->category_id,
                'teks' => $item->soal,
                'penjelasan' => $item->pembahasan ?? '',
            ],
        );

        $existing = $question->options()->orderBy('id')->get()->values();

        foreach (array_keys($teksPilihan) as $index => $huruf) {
            $data = [
                'teks' => $teksPilihan[$huruf],
                'is_correct' => $huruf === $jawaban,
            ];

            $option = $existing->get($index);

            if ($option) {
                $option->update($data);
            } else {
                $question->options()->create($data);
            }
        }

        $idsToKeep = $question->options()->orderBy('id')->limit(4)->pluck('id');

        $question->options()->whereNotIn('id', $idsToKeep)->delete();
    }
}
