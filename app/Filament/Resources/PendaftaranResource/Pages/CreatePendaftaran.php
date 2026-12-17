<?php

namespace App\Filament\Resources\PendaftaranResource\Pages;

use App\Filament\Resources\PendaftaranResource;
use App\Filament\Traits\HasSmartCancelAction;
use Filament\Resources\Pages\CreateRecord;

class CreatePendaftaran extends CreateRecord
{
    use HasSmartCancelAction;

    protected static string $resource = PendaftaranResource::class;

    /**
     * Sinkronkan program_belajar dan bersihkan ukuran kaos bila memilih Hanya Pendaftaran.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (($data['paket_pendaftaran'] ?? null) === 'Hanya Pendaftaran') {
            $data['ukuran_kaos'] = null;
        }

        $minat = $data['minat_program'] ?? null;
        if (is_string($minat) && array_key_exists($minat, PendaftaranResource::flatProgramOptions())) {
            $data['program_belajar'] ??= $minat;
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
