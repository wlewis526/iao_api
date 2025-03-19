<?php

namespace Database\Seeders;


use App\Models\CourseSubject;
use App\Models\MapToGformField;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    protected $forms = [
        [
            'wp_gf_form_id' => 7,
            'form_slug' => 'ce',
            'fields' => [
                'first_name' => "1.3",
                'last_name' => "1.6",
                'email' => "2",
                'member_id' => "14",
                "sponsor" => "5",
                "course_data" => "16",
                "certify" => "19"
            ],
        ], [
            'wp_gf_form_id' => 8,
            'form_slug' => 'user_update',
            'fields' => [
                'member_id' => "1",
                'email' => "2",
                'prefix' => "6.2",
                'first_name' => "6.3",
                'middle_name' => "6.4",
                'last_name' => "6.6",
                'suffix' => "6.8",
                'website' => "8",
                "address_1" => "10.1",
                "address_2" => "10.2",
                "city" => "10.3",
                "region" => "10.4",
                "postal_code" => "10.5",
                "country" => "10.6",
                "phone" => "11",
                "fax" => "12",
                "degrees" => "14",
                "technique_controlled_arch" => "15.1",
                "technique_cosmetic" => "15.2",
                "technique_edgewise" => "15.3",
                "technique_fast_braces_aligners" => "15.4",
                "technique_functionals" => "15.5",
                "technique_sleep_apnea" => "15.6",
                "technique_straight_wire" => "15.7",
                "technique_tip_edge" => "15.8",
                "technique_tmd" => "15.9",
            ],
        ],
    ];

    protected $courseCategories = [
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


    public function doCourseSubjects(): void
    {
        foreach ($this->courseCategories as $category => $subjects) {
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

    public function doMapToGformFields(): void
    {
        foreach ($this->forms as $form) {
            $wp_gf_form_id = $form['wp_gf_form_id'];
            $form_slug = $form['form_slug'];
            foreach ($form['fields'] as $field_slug => $meta_key) {
                MapToGformField::updateOrCreate([
                    'form_slug' => $form_slug,
                    'field_slug' => $field_slug,
                ], [
                    'wp_gf_form_id' => $wp_gf_form_id,
                    'meta_key' => $meta_key,
                ]);
            }
        }
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->doCourseSubjects();
        $this->doMapToGformFields();
    }
}
