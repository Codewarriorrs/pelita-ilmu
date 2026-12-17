<?php

namespace App\Filament\Resources\PendaftaranResource\Pages;

use App\Filament\Resources\PendaftaranResource;
use App\Filament\Traits\HasSmartCancelAction;
use App\Models\Pendaftaran;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPendaftaran extends EditRecord
{
    use HasSmartCancelAction;

    protected static string $resource = PendaftaranResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * Kunci Pilihan Pendaftaran, Ukuran Kaos, dan Minat Program ketika status DITERIMA.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var Pendaftaran $record */
        $record = $this->getRecord();

        if (PendaftaranResource::isLockedAfterAccepted($record)) {
            foreach (Pendaftaran::LOCKED_AFTER_ACCEPTED_FIELDS as $field) {
                $data[$field] = $record->getOriginal($field);
            }

            return $data;
        }

        if (($data['paket_pendaftaran'] ?? null) === 'Hanya Pendaftaran') {
            $data['ukuran_kaos'] = null;
        }

        $newMinat = $data['minat_program'] ?? null;
        if (
            is_string($newMinat)
            && array_key_exists($newMinat, PendaftaranResource::flatProgramOptions($record->kategori_kelas))
            && $newMinat !== $record->getOriginal('minat_program')
        ) {
            $data['program_belajar'] = $newMinat;
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
