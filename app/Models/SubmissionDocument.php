<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionDocument extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'submission_id',
        'requirement_master_id',
        'file_path',
        'status_dokumen',
        'alasan_tidak_berlaku',
        'catatan_verifikator',
        'is_revised',
        'verified_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_revised' => 'boolean',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function requirementMaster(): BelongsTo
    {
        return $this->belongsTo(RequirementMaster::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
