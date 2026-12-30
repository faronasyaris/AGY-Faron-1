<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ReceiptStorageService
{
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function store(UploadedFile $file, int $userId): string
    {
        if ($file->getSize() > 5 * 1024 * 1024) {
            throw new InvalidArgumentException('Ukuran foto struk maksimal 5MB.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $realMime = $finfo->file($file->getRealPath());

        if (! isset(self::ALLOWED_MIMES[$realMime])) {
            throw new InvalidArgumentException('Format foto struk harus JPG, PNG, atau WebP.');
        }

        $ext = self::ALLOWED_MIMES[$realMime];
        $filename = Str::uuid()->toString() . '.' . $ext;
        $relativePath = "receipts/{$userId}/{$filename}";

        Storage::disk('local')->putFileAs("receipts/{$userId}", $file, $filename);

        return $relativePath;
    }

    public function delete(?string $relativePath): void
    {
        if ($relativePath && Storage::disk('local')->exists($relativePath)) {
            Storage::disk('local')->delete($relativePath);
        }
    }
}
