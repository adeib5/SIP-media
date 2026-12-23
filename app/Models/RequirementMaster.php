<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RequirementMaster extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'nama_dokumen',
        'tipe',
        'is_wajib',
        'bisa_tidak_berlaku',
        'versi',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_wajib' => 'boolean',
            'bisa_tidak_berlaku' => 'boolean',
            'versi' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function submissionDocuments(): HasMany
    {
        return $this->hasMany(SubmissionDocument::class);
    }

    public function submissions(): BelongsToMany
    {
        return $this->belongsToMany(Submission::class, 'submission_documents')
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
}
