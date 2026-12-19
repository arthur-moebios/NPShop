<?php

namespace App\Services;

use App\Models\Game;
use App\Services\Storage\B2StorageProvider;
use Illuminate\Support\Facades\Http;

class GameLocalImageCache
{
    public function __construct(
        private B2StorageProvider $b2
    ) {
    }

    private function uploadToB2(string $remotePath, string $content): bool
    {
        $tmp = tempnam(sys_get_temp_dir(), 'nps_img_');
        if ($tmp === false) {
            return false;
        }

        try {
            file_put_contents($tmp, $content);
            return $this->b2->uploadLocalFile($tmp, $remotePath);
        } finally {
            @unlink($tmp);
        }
    }

    private function fetchAndUpload(string $titleid, string $type): bool
    {
        $sourceUrl = $type === 'banner'
            ? "https://tinfoil.media/thi/{$titleid}/0/0/"
            : "https://tinfoil.media/ti/{$titleid}/0/0/";

        try {
            $res = Http::timeout(10)->get($sourceUrl);

            if (!$res->successful()) {
                return false;
            }

            $remoteFile = "site/images/{$titleid}" .
                ($type === 'icon' ? '_icon' : '') .
                '.jpg';

            return $this->uploadToB2($remoteFile, $res->body());
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function propagateForTitleId(string $titleid): bool
    {
        $titleid = strtoupper(trim($titleid));
        if ($titleid === '') {
            return false;
        }

        $imageCdnUrl = (string) nps_b2_cdn_url("site/images/{$titleid}.jpg");
        $bannerCdnUrl = $imageCdnUrl;

        $this->fetchAndUpload($titleid, 'banner');
        $this->fetchAndUpload($titleid, 'icon');

        Game::where('titleid', $titleid)->update([
            'banner' => $bannerCdnUrl,
            'image' => $imageCdnUrl,
        ]);

        return true;
    }

    public function backfillUrlsOnly(string $titleid): bool
    {
        $titleid = strtoupper(trim($titleid));
        if ($titleid === '') {
            return false;
        }

        $imageCdnUrl = (string) nps_b2_cdn_url("site/images/{$titleid}.jpg");
        $bannerCdnUrl = $imageCdnUrl;

        Game::where('titleid', $titleid)->update([
            'banner' => $bannerCdnUrl,
            'image' => $imageCdnUrl,
        ]);

        return true;
    }
}
