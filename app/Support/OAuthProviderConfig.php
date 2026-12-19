<?php

namespace App\Support;

class OAuthProviderConfig
{
    public static function isReady(string $provider): bool
    {
        $clientId = trim((string) config("services.{$provider}.client_id"));
        $clientSecret = trim((string) config("services.{$provider}.client_secret"));

        if ($clientId === '' || $clientSecret === '') {
            return false;
        }

        foreach ([$clientId, $clientSecret] as $value) {
            if (preg_match('/(?:preview-disabled|changeme|your[_ -]|example|placeholder)/i', $value)) {
                return false;
            }
        }

        return true;
    }
}
