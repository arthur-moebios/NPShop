<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Save extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id', 'device_id', 'title_id', 'game_name', 'slot_name', 'size_bytes', 'sha256', 'path',
        'gdrive_file_id', 'gdrive_path', 'storage_provider', 'content_type',
        'save_data_size', 'journal_size', 'save_data_type', 'save_data_rank', 'save_data_index',
        'owner_id', 'save_space_id', 'save_revision', 'save_timestamp',
        'parsed_format', 'parsed_tools', 'parsed_profiles', 'parsed_stats',
        'progress_percent', 'progress_updated_at',
    ];

    protected $casts = [
        'parsed_tools' => 'array',
        'parsed_profiles' => 'array',
        'parsed_stats' => 'array',
        'progress_updated_at' => 'datetime',
        'save_timestamp' => 'datetime',
    ];

    public static function latestFor($userId, string $titleId, ?string $slotName = null): ?self
    {
        $q = static::where('user_id', $userId)
            ->where('title_id', $titleId);

        if ($slotName !== null) {
            $q->where('slot_name', $slotName);
        }

        // 'latest()' ordena por created_at desc por padrão; garanta o índice no DB.
        return $q->latest('created_at')->first();
    }

    /**
     * URL de download do último save. Retorna null se não houver.
     * Se o disco for S3, gera URL temporária; caso contrário usa Storage::url().
     */
    public static function downloadUrl(string $titleId, ?string $slotName = null, $user = null): ?string
    {
        $user = $user ?: \Auth::user();
        if (!$user) return null;

        $save = static::latestFor($user->id, $titleId, $slotName);
        if (!$save) return null;

        $disk = config('filesystems.default', 'local');

        if ($disk === 's3') {
            /** @var \Illuminate\Filesystem\FilesystemAdapter $s3 */
            $s3 = \Storage::disk('s3');
            return $s3->temporaryUrl($save->path, now()->addMinutes(10));
        }

        // Local/public etc.
        return url(\Storage::url($save->path));
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
