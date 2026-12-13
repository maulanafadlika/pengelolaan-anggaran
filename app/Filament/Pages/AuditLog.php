<?php

namespace App\Filament\Pages;

use App\Enums\Peran;
use App\Models\Activity;
use App\Models\User;
use App\Services\FormatPerubahanAudit;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AuditLog extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.audit-log';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $title = 'Audit Log';

    public static function canAccess(): bool
    {
        /** @var User $pengguna */
        $pengguna = auth()->user();

        return $pengguna->hasRole([Peran::Cfo->value, Peran::AdminIt->value]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Activity::query()->with('causer'))
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i'),
                TextColumn::make('causer.name')
                    ->label('Pengguna')
                    ->placeholder('Sistem'),
                TextColumn::make('event')
                    ->label('Aksi')
                    ->badge(),
                TextColumn::make('subject_type')
                    ->label('Tabel')
                    ->formatStateUsing(fn (?string $state) => $state ? class_basename($state) : '-'),
                TextColumn::make('description')
                    ->label('Keterangan'),
            ])
            ->filters([
                SelectFilter::make('causer_id')
                    ->label('Pengguna')
                    ->options(fn () => User::pluck('name', 'id')),
                SelectFilter::make('event')
                    ->label('Aksi')
                    ->options(fn () => Activity::query()->distinct()->pluck('event', 'event')->filter()),
                Filter::make('tanggal')
                    ->schema([
                        DatePicker::make('dari')->label('Dari Tanggal'),
                        DatePicker::make('sampai')->label('Sampai Tanggal'),
                    ])
                    ->query(function (Builder $query, array $data) {
                        return $query
                            ->when($data['dari'] ?? null, fn ($q, $tanggal) => $q->whereDate('created_at', '>=', $tanggal))
                            ->when($data['sampai'] ?? null, fn ($q, $tanggal) => $q->whereDate('created_at', '<=', $tanggal));
                    }),
            ])
            ->recordActions([
                $this->detailAction(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    /** Hanya baca: tidak ada aksi ubah/hapus/massal (FR-30, NFR-15). */
    protected function detailAction(): Action
    {
        return Action::make('detail')
            ->label('Detail')
            ->icon(Heroicon::OutlinedEye)
            ->color('gray')
            ->modalHeading(fn (Activity $record) => $record->description ?? 'Detail Audit Log')
            ->modalContent(fn (Activity $record) => view('filament.pages.audit-log-detail', [
                'activity' => $record,
                'perubahan' => FormatPerubahanAudit::perubahan($record),
                'propertiTambahan' => FormatPerubahanAudit::propertiTambahan($record),
            ]))
            ->modalSubmitAction(false)
            ->modalCancelAction(false)
            ->modalWidth(Width::TwoExtraLarge);
    }
}
