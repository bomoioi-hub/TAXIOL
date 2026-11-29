<?php

namespace App\Services\Driver;

use App\Models\Driver;
use App\Models\DriverDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DriverDocumentService
{
    // Dokumen disimpan di disk 'local' (storage/app/private), tidak bisa diakses lewat URL publik.
    private const DISK = 'local';

    private const ALLOWED_TYPES = ['ktp', 'sim', 'stnk', 'vehicle_photo'];

    private const ALLOWED_MIME = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'application/pdf' => 'pdf',
    ];

    private const MAX_KILOBYTES = 5120; // 5 MB

    /**
     * Menyimpan satu dokumen. Jika jenis dokumen yang sama sudah ada, file lama dihapus dan diganti.
     *
     * @throws ValidationException
     */
    public function store(Driver $driver, string $docType, UploadedFile $file): DriverDocument
    {
        if (! in_array($docType, self::ALLOWED_TYPES, true)) {
            throw ValidationException::withMessages(['doc_type' => 'Jenis dokumen tidak dikenal.']);
        }

        $mime = $file->getMimeType();

        if (! array_key_exists($mime, self::ALLOWED_MIME)) {
            throw ValidationException::withMessages([
                'file' => 'Format dokumen harus JPG, PNG, atau PDF.',
            ]);
        }

        if ($file->getSize() > self::MAX_KILOBYTES * 1024) {
            throw ValidationException::withMessages([
                'file' => 'Ukuran dokumen maksimal 5 MB.',
            ]);
        }

        return DB::transaction(function () use ($driver, $docType, $file, $mime) {
            $existing = DriverDocument::where('driver_id', $driver->id)
                ->where('doc_type', $docType)
                ->first();

            // Nama file dibuat acak, supaya nama asli tidak bisa ditebak dari luar.
            $path = Storage::disk(self::DISK)->putFileAs(
                "driver-docs/{$driver->id}",
                $file,
                $docType.'-'.bin2hex(random_bytes(12)).'.'.self::ALLOWED_MIME[$mime],
            );

            if ($existing) {
                Storage::disk(self::DISK)->delete($existing->file_path);
                $existing->delete();
            }

            return DriverDocument::create([
                'driver_id' => $driver->id,
                'doc_type' => $docType,
                'file_path' => $path,
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                'mime_type' => $mime,
                'size_bytes' => $file->getSize(),
                'status' => 'pending',
            ]);
        });
    }

    /**
     * Mengambil file untuk ditampilkan kepada administrator. Hanya dipanggil dari rute yang sudah dilindungi.
     */
    public function read(DriverDocument $document): string
    {
        return Storage::disk(self::DISK)->get($document->file_path);
    }
}
