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
    public function generateAndStore(string $memberId, ?string $memberName = null): ?string
    {
        try {
            // --- 1) Generate the raw QR SVG (unchanged) ---
            $qrSize = 300;                // px
            $qrMargin = 2;                // modules margin in the QR lib
            $rawQrSvg = QrCode::format('svg')
                ->size($qrSize)
                ->errorCorrection('H')
                ->margin($qrMargin)
                ->generate($memberId);

            // --- 2) If name requested, wrap into a labeled SVG ---
            $finalSvg = $memberName
                ? $this->wrapWithLabel($rawQrSvg, $memberName, $qrSize)
                : $rawQrSvg;

            Log::debug("QR Code generated successfully. Size: " . strlen($finalSvg) . " bytes.");

            // --- 3) Store to the default filesystem disk ---
            $diskName = config('filesystems.default');
            $disk = Storage::disk($diskName);

            // Use .svg extension; keep the same naming convention
            $fileName = "member_{$memberId}.svg";
            Log::debug("Attempting to store QR code on disk: {$diskName} at path: {$fileName}");

            $stored = $disk->put($fileName, $finalSvg);
            if ($stored) {
                return Storage::url($fileName); // return public URL
            }

            return null;
        } catch (Exception $e) {
            Log::error('QR Code generation failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Wrap a QR SVG with a name label underneath in a single SVG.
     */
    private function wrapWithLabel(string $qrSvg, string $name, int $qrSize = 300): string
    {
        // Basic layout constants
        $padding = 16;     // px around content
        $fontSize = $this->autoFontSize($name); // shrink for very long names
        $labelSpacing = 10;

        // Total canvas height = QR + spacing + label + padding*2
        $totalWidth  = $qrSize + ($padding * 2);
        $totalHeight = $padding + $qrSize + $labelSpacing + $fontSize + $padding;

        // Calculate text y position
        $textY = $padding + $qrSize + $labelSpacing + $fontSize;

        // Escape name for SVG text node
        $safeName = htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        // Remove XML headers from inner QR if present (we’re embedding it)
        $qrInner = trim(preg_replace('/<\?xml.*?\?>/s', '', $qrSvg));

        // Build a clean, standalone SVG
        return <<<SVG
        <svg xmlns="http://www.w3.org/2000/svg" width="{$totalWidth}" height="{$totalHeight}" viewBox="0 0 {$totalWidth} {$totalHeight}">
        <style>
            .label { font: {$fontSize}px sans-serif; fill: #000; }
        </style>
        <!-- QR group -->
        <g transform="translate({$padding}, {$padding})">
            {$qrInner}
        </g>

        <!-- Centered label -->
        <text class="label"
                x="50%"
                y="{$textY}"
                text-anchor="middle">
            {$safeName}
        </text>
        </svg>
        SVG;
    }

    /**
     * Simple heuristic: shrink font for long names so it stays neat under the QR.
     */
    private function autoFontSize(string $name): int
    {
        $len = mb_strlen($name);
        if ($len > 36) return 12;
        if ($len > 24) return 14;
        return 18;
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
