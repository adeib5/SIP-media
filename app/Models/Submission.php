<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Submission extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'nomor_registrasi',
        'media_profile_id',
        'category_id',
        'tahun_anggaran',
        'status',
        'jumlah_revisi',
        'batas_revisi',
        'rekomendasi_verifikator',
        'catatan_pimpinan',
        'submitted_at',
        'verified_at',
        'approved_at',
        'approved_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tahun_anggaran' => 'integer',
            'jumlah_revisi' => 'integer',
            'batas_revisi' => 'date',
            'submitted_at' => 'datetime',
            'verified_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function mediaProfile(): BelongsTo
    {
        return $this->belongsTo(MediaProfile::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(SubmissionDocument::class);
    }

    public function requirementMasters(): BelongsToMany
    {
        return $this->belongsToMany(RequirementMaster::class, 'submission_documents')
            ->withPivot([
                'file_path',
                'status_dokumen',
                'alasan_tidak_berlaku',
                'catatan_verifikator',
                'is_revised',
                'verified_by',
            ])
            ->withTimestamps();
    }

    public function partnership(): HasOne
    {
        return $this->hasOne(Partnership::class);
    }
}
