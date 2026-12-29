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

        foreach (config('media_portals.portals') as $portal) {
            $category = Category::firstOrCreate(
                ['slug' => $portal['category_slug']],
                [
                    'name' => $portal['name'],
                    'target_berita_bulanan' => 0,
                    'is_active' => true,
                ],
            );

            if (! $category->is_active) {
                $category->update(['is_active' => true]);
            }
        }

        $legacyCommonTitles = [
            'Profil Perusahaan & Proposal' => 'Profil Perusahaan',
            'Akta Pendirian & SK Kemenkumham' => 'Akta Pendirian Perusahaan',
            'NIB & Kesesuaian Kode KBLI' => 'Nomor Induk Berusaha (NIB)',
            'NPWP & Dokumen Perpajakan' => 'Nomor Pokok Wajib Pajak (NPWP)',
        ];

        foreach (config('media_portals.common_requirements') as $requirement) {
            $title = $requirement['title'];
            $master = RequirementMaster::query()
                ->whereNull('category_id')
                ->where('nama_dokumen', $title)
                ->first();

            $legacyTitle = $legacyCommonTitles[$title] ?? null;

            if ($master !== null && $legacyTitle !== null) {
                RequirementMaster::query()
                    ->whereNull('category_id')
                    ->where('nama_dokumen', $legacyTitle)
                    ->where('is_active', true)
                    ->update(['is_active' => false]);
            } elseif ($master === null && $legacyTitle !== null) {
                $master = RequirementMaster::query()
                    ->whereNull('category_id')
                    ->where('nama_dokumen', $legacyTitle)
                    ->first();
            }

            $attributes = [
                'nama_dokumen' => $title,
                'tipe' => 'umum',
                'is_wajib' => true,
                'bisa_tidak_berlaku' => false,
                'versi' => 1,
                'is_active' => true,
            ];

            if ($master === null) {
                RequirementMaster::create(['category_id' => null, ...$attributes]);
            } else {
                $master->update($attributes);
            }
        }

        foreach (config('media_portals.portals') as $portal) {
            $category = Category::query()
                ->where('slug', $portal['category_slug'])
                ->firstOrFail();

            foreach ($portal['requirements'] as $requirement) {
                $optional = $requirement['optional'] ?? false;

                RequirementMaster::updateOrCreate(
                    [
                        'category_id' => $category->id,
                        'nama_dokumen' => $requirement['title'],
                    ],
                    [
                        'tipe' => 'khusus',
                        'is_wajib' => ! $optional,
                        'bisa_tidak_berlaku' => $optional,
                        'versi' => 1,
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}
