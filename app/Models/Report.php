<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Report extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'category_id',
        'district_id',
        'ticket_code',
        'description',
        'photo_url',
        'latitude',
        'longitude',
        'ai_validation',
        'ai_confidence',
        'status',
        'archived_at',
        'archive_reason',
    ];

    protected function casts(): array
    {
        return [
            'ai_validation' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
            'ai_confidence' => 'float',
            'archived_at' => 'datetime',
        ];
    }

    public static function supportsArchiving(): bool
    {
        return Schema::hasTable('reports') && Schema::hasColumn('reports', 'archived_at');
    }

    public function getIsArchivedAttribute(): bool
    {
        return ! is_null($this->attributes['archived_at'] ?? null);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'submitted' => 'Menunggu Verifikasi',
            'verified' => 'Terverifikasi',
            'in_progress' => 'Sedang Diperbaiki',
            'resolved' => 'Selesai Diperbaiki',
            'rejected' => 'Ditolak / Spam',
            default => ucfirst((string) $this->status),
        };
    }

    public function getPhotoSrcAttribute(): string
    {
        if (empty($this->photo_url)) {
            return asset('images/placeholder-road.jpg');
        }

        return str_starts_with((string) $this->photo_url, 'http')
            ? $this->photo_url
            : asset('storage/' . ltrim((string) $this->photo_url, '/'));
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function district()
    {
        return $this->belongsTo(District::class);
    }

    public function category()
    {
        return $this->belongsTo(ReportCategory::class, 'category_id');
    }

    public function workOrder()
    {
        return $this->hasOne(WorkOrder::class);
    }

    public function rating()
    {
        return $this->hasOne(Rating::class);
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class)->latest('created_at');
    }
}
