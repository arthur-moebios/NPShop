<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Torrent extends Model
{
    use HasFactory;

    public const SOURCE_FILE = 'file';
    public const SOURCE_MAGNET = 'magnet';

    public const STATUS_QUEUED = 'queued';
    public const STATUS_DOWNLOADING = 'downloading';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_UPLOADING = 'uploading';
    public const STATUS_LIBRARY_SYNC = 'library_sync';
    public const STATUS_UPLOADED = 'uploaded';
    public const STATUS_FAILED = 'failed';

    public const LIBRARY_STATUS_PENDING = 'pending';
    public const LIBRARY_STATUS_SYNCING = 'syncing';
    public const LIBRARY_STATUS_SYNCED = 'synced';
    public const LIBRARY_STATUS_FAILED = 'failed';

    protected $fillable = [
        'name',
        'hash',
        'source_type',
        'status',
        'progress',
        'download_progress',
        'upload_progress',
        'library_status',
        'uploaded_files',
        'chunk_status',
        'save_path',
        'force_download',
        'error',
        'archived_at',
    ];

    protected $casts = [
        'progress' => 'float',
        'download_progress' => 'float',
        'upload_progress' => 'float',
        'uploaded_files' => 'array',
        'chunk_status' => 'array',
        'force_download' => 'boolean',
        'archived_at' => 'datetime',
    ];
}
