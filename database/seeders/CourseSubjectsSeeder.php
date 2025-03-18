<?php

namespace Database\Seeders;

use App\Models\CourseSubject;
use Illuminate\Database\Seeder;

class CourseSubjectsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    protected $categories = [
        'Diagnostic' => [
            101 => 'Diagnosis',
            102 => 'Treatment Planning',
            103 => 'Cephalometrics',
            104 => 'Radiography',
            105 => 'Photography',
            106 => 'Growth & Development',
            107 => 'Record Keeping',
            108 => 'Other',
        ],
        'Appliances' => [
            110 => 'Tip-Edge',
            111 => 'Edgewise',
            112 => 'Straight Wire',
            113 => 'Functional/Orthopedic',
            114 => 'Crozat',
            115 => 'Controlled Arch',
            116 => 'Combination',
            117 => 'Other',
        ],
        'Sciences' => [
            120 => 'Basic Sciences',
            121 => 'Anatomy',
            122 => 'Microbiology',
            123 => 'Biochemistry',
            124 => 'Kinesiology',
            125 => 'Nutrition',
            126 => 'Materials',
            127 => 'Physiology',
            128 => 'Pharmacology',
            129 => 'Other',
        ],
        'Related Codes' => [
            130 => 'Branding/Bracketing',
            131 => 'Occlusion',
            132 => 'Myofunctional Therapy',
            133 => 'TMJ/TMD Therapy',
            134 => 'Surgical Orthodontics',
            135 => 'Gnathology',
            136 => 'Anesthesia & Pain Control',
            137 => 'Practice Management',
            138 => 'Teaching',
            139 => 'Authorship',
            140 => 'Other',
        ],
    ];

    public function run(): void
    {
        foreach ($this->categories as $category => $subjects) {
            foreach ($subjects as $code => $name) {
                CourseSubject::updateOrCreate([
                    'code' => $code,
                ], [
                    'category' => $category,
                    'name' => $name,
                ]);
            }
        }
    }
}
