<?php

namespace App\Filament\Resources\UserDevices;

use App\Filament\Resources\UserDevices\Pages\ManageUserDevices;
use App\Models\UserDevice;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UserDeviceResource extends Resource
{
    protected static ?string $model = UserDevice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static ?string $navigationLabel = 'Device';

    protected static ?string $modelLabel = 'Device';

    protected static ?string $pluralModelLabel = 'Device';

    public static function getNavigationBadge(): ?string
    {
        $pending = UserDevice::query()->where('status', UserDevice::STATUS_MENUNGGU)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('last_used_at', 'desc')
            ->columns([
                TextColumn::make('user.name')
                    ->label('Murid')
                    ->searchable(),
                TextColumn::make('name')
                    ->label('Device')
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        UserDevice::STATUS_MENUNGGU => 'warning',
                        UserDevice::STATUS_DISETUJUI => 'success',
                        UserDevice::STATUS_DITOLAK => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('last_used_at')
                    ->label('Terakhir dipakai')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Diminta')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Setujui')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (UserDevice $record): bool => $record->status === UserDevice::STATUS_MENUNGGU)
                    ->action(function (Action $action, UserDevice $record): void {
                        $approved = $record->user->devices()
                            ->where('status', UserDevice::STATUS_DISETUJUI)
                            ->count();

                        if ($approved >= UserDevice::MAX_APPROVED) {
                            $action->failure();

                            Notification::make()
                                ->title('Batas device tercapai')
                                ->body('Murid ini sudah punya '.UserDevice::MAX_APPROVED.' device disetujui. Tolak atau hapus salah satu dulu.')
                                ->danger()
                                ->send();

                            return;
                        }

                        $record->forceFill(['status' => UserDevice::STATUS_DISETUJUI])->save();
                    })
                    ->successNotificationTitle('Device disetujui'),
                Action::make('reject')
                    ->label('Tolak')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (UserDevice $record): bool => $record->status !== UserDevice::STATUS_DITOLAK)
                    ->action(fn (UserDevice $record) => $record->forceFill(['status' => UserDevice::STATUS_DITOLAK, 'reject_reason' => null])->save())
                    ->successNotificationTitle('Device ditolak'),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUserDevices::route('/'),
        ];
    }
}
