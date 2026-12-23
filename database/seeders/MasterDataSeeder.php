<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\RequirementMaster;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'Media Cetak', 'slug' => 'media-cetak'],
            ['name' => 'Media Online', 'slug' => 'media-online'],
            ['name' => 'Radio', 'slug' => 'radio'],
            ['name' => 'Televisi', 'slug' => 'televisi'],
        ] as $categoryData) {
            Category::firstOrCreate(
                ['slug' => $categoryData['slug']],
                [
                    'name' => $categoryData['name'],
                    'target_berita_bulanan' => 0,
                    'is_active' => true,
                ],
            );
        }

        foreach ([
            'Nomor Induk Berusaha (NIB)',
            'Nomor Pokok Wajib Pajak (NPWP)',
            'Akta Pendirian Perusahaan',
            'Profil Perusahaan',
        ] as $documentName) {
            RequirementMaster::firstOrCreate(
                [
                    'category_id' => null,
                    'nama_dokumen' => $documentName,
                ],
                [
                    'tipe' => 'umum',
                    'is_wajib' => true,
                    'bisa_tidak_berlaku' => false,
                    'versi' => 1,
                    'is_active' => true,
                ],
            );
        }
    }
}
