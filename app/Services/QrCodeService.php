<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Exception;

class QrCodeService
{
    /**
     * Generate and store QR code for member
     */
    public function generateAndStore(string $memberId): ?string
    {
        try {
            // Generate QR code with member UUID
            $qrCodeContent = $memberId;
            $qrCode = QrCode::format('svg')
                ->size(300)
                ->errorCorrection('H')
                ->margin(2)
                ->generate($qrCodeContent);


            Log::debug("QR Code generated successfully. Size: " . strlen($qrCode) . " bytes.");

            $disk = config('filesystems.default');
            $fileName = "member_{$memberId}.svg";
            Log::debug("Attempting to store QR code on disk: {$disk} at path: {$fileName}");

            // Define file path

            // Store QR code
            $disk = Storage::disk(config('filesystems.default'));
            $stored = $disk->put($fileName, $qrCode);
            if ($stored) {
                // Return public URL
                return Storage::url($fileName);
            }

            return null;
        } catch (Exception $e) {
            Log::error('QR Code generation failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Delete QR code file
     */
    public function deleteQrCode(?string $qrCodePath): bool
    {
        if (!$qrCodePath) {
            return true;
        }

        try {
            // Extract filename from URL
            $fileName = $this->extractFileNameFromUrl($qrCodePath);

            if ($fileName && Storage::disk(config('filesystems.default'))->exists($fileName)) {
                return Storage::disk(config('filesystems.default'))->delete($fileName);
            }

            return true; // File doesn't exist or couldn't be extracted, consider it "deleted"
        } catch (Exception $e) {
            Log::error('QR Code deletion failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Extract filename from storage URL
     */
    private function extractFileNameFromUrl(string $url): ?string
    {
        // For GCS URLs like: https://storage.googleapis.com/bucket-name/qr-codes/member_uuid.png
        if (strpos($url, 'storage.googleapis.com') !== false) {
            $parts = explode('/', $url);
            $bucketIndex = array_search(config('filesystems.disks.gcs.bucket'), $parts);
            if ($bucketIndex !== false && isset($parts[$bucketIndex + 1])) {
                return implode('/', array_slice($parts, $bucketIndex + 1));
            }
        }

        // For local URLs
        if (strpos($url, '/storage/') !== false) {
            return str_replace('/storage/', '', parse_url($url, PHP_URL_PATH));
        }

        return null;
    }

    /**
     * Generate QR code for scanning/testing purposes
     */
    public function generateForDisplay(string $memberId): string
    {
        return QrCode::format('svg')
            ->size(200)
            ->generate($memberId);
    }
}
