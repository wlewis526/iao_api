<?php

namespace Database\Seeders;


use App\Models\Chat;
use App\Models\Country;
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

    protected $countries = [
        ["Afghanistan","Afghanistan","AF","AFG","4"],
        ["Aland Islands","Åland Islands","AX","ALA","248"],
        ["Albania","Albania","AL","ALB","8"],
        ["Algeria","Algeria","DZ","DZA","12"],
        ["American Samoa","American Samoa","AS","ASM","16"],
        ["Andorra","Andorra","AD","AND","20"],
        ["Angola","Angola","AO","AGO","24"],
        ["Anguilla","Anguilla","AI","AIA","660"],
        ["Antarctica","Antarctica","AQ","ATA","10"],
        ["Antigua and Barbuda","Antigua and Barbuda","AG","ATG","28"],
        ["Argentina","Argentina","AR","ARG","32"],
        ["Armenia","Armenia","AM","ARM","51"],
        ["Aruba","Aruba","AW","ABW","533"],
        ["Australia","Australia","AU","AUS","36"],
        ["Austria","Austria","AT","AUT","40"],
        ["Azerbaijan","Azerbaijan","AZ","AZE","31"],
        ["Bahamas","Bahamas","BS","BHS","44"],
        ["Bahrain","Bahrain","BH","BHR","48"],
        ["Bangladesh","Bangladesh","BD","BGD","50"],
        ["Barbados","Barbados","BB","BRB","52"],
        ["Belarus","Belarus","BY","BLR","112"],
        ["Belgium","Belgium","BE","BEL","56"],
        ["Belize","Belize","BZ","BLZ","84"],
        ["Benin","Benin","BJ","BEN","204"],
        ["Bermuda","Bermuda","BM","BMU","60"],
        ["Bhutan","Bhutan","BT","BTN","64"],
        ["Bolivia","Plurinational State of Bolivia","BO","BOL","68"],
        ["Bonaire","Bonaire, Sint Eustatius and Saba","BQ","BES","535"],
        ["Bosnia and Herzegovina","Bosnia and Herzegovina","BA","BIH","70"],
        ["Botswana","Botswana","BW","BWA","72"],
        ["Bouvet Island","Bouvet Island","BV","BVT","74"],
        ["Brazil","Brazil","BR","BRA","76"],
        ["British Indian Ocean Territory","British Indian Ocean Territory","IO","IOT","86"],
        ["Brunei","Brunei Darussalam","BN","BRN","96"],
        ["Bulgaria","Bulgaria","BG","BGR","100"],
        ["Burkina Faso","Burkina Faso","BF","BFA","854"],
        ["Burundi","Burundi","BI","BDI","108"],
        ["Cabo Verde","Cabo Verde","CV","CPV","132"],
        ["Cambodia","Cambodia","KH","KHM","116"],
        ["Cameroon","Cameroon","CM","CMR","120"],
        ["Canada","Canada","CA","CAN","124"],
        ["Cayman Islands","Cayman Islands","KY","CYM","136"],
        ["Central African Republic","Central African Republic","CF","CAF","140"],
        ["Chad","Chad","TD","TCD","148"],
        ["Chile","Chile","CL","CHL","152"],
        ["China","China","CN","CHN","156"],
        ["Christmas Island","Christmas Island","CX","CXR","162"],
        ["Cocos Islands","Cocos (Keeling) Islands","CC","CCK","166"],
        ["Colombia","Colombia","CO","COL","170"],
        ["Comoros","Comoros","KM","COM","174"],
        ["Congo","Congo","CG","COG","178"],
        ["Democratic Republic of the Congo","Democratic Republic of the Congo","CD","COD","180"],
        ["Cook Islands","Cook Islands","CK","COK","184"],
        ["Costa Rica","Costa Rica","CR","CRI","188"],
        ["Côte d'Ivoire","Côte d'Ivoire","CI","CIV","384"],
        ["Croatia","Croatia","HR","HRV","191"],
        ["Cuba","Cuba","CU","CUB","192"],
        ["Curaçao","Curaçao","CW","CUW","531"],
        ["Cyprus","Cyprus","CY","CYP","196"],
        ["Czechia","Czechia","CZ","CZE","203"],
        ["Denmark","Denmark","DK","DNK","208"],
        ["Djibouti","Djibouti","DJ","DJI","262"],
        ["Dominica","Dominica","DM","DMA","212"],
        ["Dominican Republic","Dominican Republic","DO","DOM","214"],
        ["Ecuador","Ecuador","EC","ECU","218"],
        ["Egypt","Egypt","EG","EGY","818"],
        ["El Salvador","El Salvador","SV","SLV","222"],
        ["Equatorial Guinea","Equatorial Guinea","GQ","GNQ","226"],
        ["Eritrea","Eritrea","ER","ERI","232"],
        ["Estonia","Estonia","EE","EST","233"],
        ["Eswatini","Eswatini","SZ","SWZ","748"],
        ["Ethiopia","Ethiopia","ET","ETH","231"],
        ["Falkland Islands","Falkland Islands (Malvinas)","FK","FLK","238"],
        ["Faroe Islands","Faroe Islands","FO","FRO","234"],
        ["Fiji","Fiji","FJ","FJI","242"],
        ["Finland","Finland","FI","FIN","246"],
        ["France","France","FR","FRA","250"],
        ["French Guiana","French Guiana","GF","GUF","254"],
        ["French Polynesia","French Polynesia","PF","PYF","258"],
        ["French Southern Territories","French Southern Territories","TF","ATF","260"],
        ["Gabon","Gabon","GA","GAB","266"],
        ["Gambia","Gambia","GM","GMB","270"],
        ["Georgia","Georgia","GE","GEO","268"],
        ["Germany","Germany","DE","DEU","276"],
        ["Ghana","Ghana","GH","GHA","288"],
        ["Gibraltar","Gibraltar","GI","GIB","292"],
        ["Greece","Greece","GR","GRC","300"],
        ["Greenland","Greenland","GL","GRL","304"],
        ["Grenada","Grenada","GD","GRD","308"],
        ["Guadeloupe","Guadeloupe","GP","GLP","312"],
        ["Guam","Guam","GU","GUM","316"],
        ["Guatemala","Guatemala","GT","GTM","320"],
        ["Guernsey","Guernsey","GG","GGY","831"],
        ["Guinea","Guinea","GN","GIN","324"],
        ["Guinea-Bissau","Guinea-Bissau","GW","GNB","624"],
        ["Guyana","Guyana","GY","GUY","328"],
        ["Haiti","Haiti","HT","HTI","332"],
        ["Heard Island and McDonald Islands","Heard Island and McDonald Islands","HM","HMD","334"],
        ["Holy See","Holy See","VA","VAT","336"],
        ["Honduras","Honduras","HN","HND","340"],
        ["Hong Kong","Hong Kong, SAR China","HK","HKG","344"],
        ["Hungary","Hungary","HU","HUN","348"],
        ["Iceland","Iceland","IS","ISL","352"],
        ["India","India","IN","IND","356"],
        ["Indonesia","Indonesia","ID","IDN","360"],
        ["Iran","Islamic Republic of Iran","IR","IRN","364"],
        ["Iraq","Iraq","IQ","IRQ","368"],
        ["Ireland","Ireland","IE","IRL","372"],
        ["Isle of Man","Isle of Man","IM","IMN","833"],
        ["Israel","Israel","IL","ISR","376"],
        ["Italy","Italy","IT","ITA","380"],
        ["Jamaica","Jamaica","JM","JAM","388"],
        ["Japan","Japan","JP","JPN","392"],
        ["Jersey","Jersey","JE","JEY","832"],
        ["Jordan","Jordan","JO","JOR","400"],
        ["Kazakhstan","Kazakhstan","KZ","KAZ","398"],
        ["Kenya","Kenya","KE","KEN","404"],
        ["Kiribati","Kiribati","KI","KIR","296"],
        ["North Korea","Democratic People's Republic of Korea","KP","PRK","408"],
        ["South Korea","Republic of Korea","KR","KOR","410"],
        ["Kuwait","Kuwait","KW","KWT","414"],
        ["Kyrgyzstan","Kyrgyzstan","KG","KGZ","417"],
        ["Laos","Lao People's Democratic Republic","LA","LAO","418"],
        ["Latvia","Latvia","LV","LVA","428"],
        ["Lebanon","Lebanon","LB","LBN","422"],
        ["Lesotho","Lesotho","LS","LSO","426"],
        ["Liberia","Liberia","LR","LBR","430"],
        ["Libya","Libya","LY","LBY","434"],
        ["Liechtenstein","Liechtenstein","LI","LIE","438"],
        ["Lithuania","Lithuania","LT","LTU","440"],
        ["Luxembourg","Luxembourg","LU","LUX","442"],
        ["Macao","Macao","MO","MAC","446"],
        ["Madagascar","Madagascar","MG","MDG","450"],
        ["Malawi","Malawi","MW","MWI","454"],
        ["Malaysia","Malaysia","MY","MYS","458"],
        ["Maldives","Maldives","MV","MDV","462"],
        ["Mali","Mali","ML","MLI","466"],
        ["Malta","Malta","MT","MLT","470"],
        ["Marshall Islands","Marshall Islands","MH","MHL","584"],
        ["Martinique","Martinique","MQ","MTQ","474"],
        ["Mauritania","Mauritania","MR","MRT","478"],
        ["Mauritius","Mauritius","MU","MUS","480"],
        ["Mayotte","Mayotte","YT","MYT","175"],
        ["Mexico","Mexico","MX","MEX","484"],
        ["Micronesia","Federated States of Micronesia","FM","FSM","583"],
        ["Moldova","Republic of Moldova","MD","MDA","498"],
        ["Monaco","Monaco","MC","MCO","492"],
        ["Mongolia","Mongolia","MN","MNG","496"],
        ["Montenegro","Montenegro","ME","MNE","499"],
        ["Montserrat","Montserrat","MS","MSR","500"],
        ["Morocco","Morocco","MA","MAR","504"],
        ["Mozambique","Mozambique","MZ","MOZ","508"],
        ["Myanmar","Myanmar","MM","MMR","104"],
        ["Namibia","Namibia","NA","NAM","516"],
        ["Nauru","Nauru","NR","NRU","520"],
        ["Nepal","Nepal","NP","NPL","524"],
        ["Netherlands","Kingdom of the Netherlands","NL","NLD","528"],
        ["New Caledonia","New Caledonia","NC","NCL","540"],
        ["New Zealand","New Zealand","NZ","NZL","554"],
        ["Nicaragua","Nicaragua","NI","NIC","558"],
        ["Niger","Niger","NE","NER","562"],
        ["Nigeria","Nigeria","NG","NGA","566"],
        ["Niue","Niue","NU","NIU","570"],
        ["Norfolk Island","Norfolk Island","NF","NFK","574"],
        ["North Macedonia","North Macedonia","MK","MKD","807"],
        ["Northern Mariana Islands","Northern Mariana Islands","MP","MNP","580"],
        ["Norway","Norway","NO","NOR","578"],
        ["Oman","Oman","OM","OMN","512"],
        ["Pakistan","Pakistan","PK","PAK","586"],
        ["Palau","Palau","PW","PLW","585"],
        ["Palestine","State of Palestine","PS","PSE","275"],
        ["Panama","Panama","PA","PAN","591"],
        ["Papua New Guinea","Papua New Guinea","PG","PNG","598"],
        ["Paraguay","Paraguay","PY","PRY","600"],
        ["Peru","Peru","PE","PER","604"],
        ["Philippines","Philippines","PH","PHL","608"],
        ["Pitcairn","Pitcairn","PN","PCN","612"],
        ["Poland","Poland","PL","POL","616"],
        ["Portugal","Portugal","PT","PRT","620"],
        ["Puerto Rico","Puerto Rico","PR","PRI","630"],
        ["Qatar","Qatar","QA","QAT","634"],
        ["Reunion","Réunion","RE","REU","638"],
        ["Romania","Romania","RO","ROU","642"],
        ["Russian Federation","Russian Federation","RU","RUS","643"],
        ["Rwanda","Rwanda","RW","RWA","646"],
        ["Saint Barthelemy","Saint Barthélemy","BL","BLM","652"],
        ["Saint Helena, Ascension and Tristan da Cunha","Saint Helena, Ascension and Tristan da Cunha","SH","SHN","654"],
        ["Saint Kitts and Nevis","Saint Kitts and Nevis","KN","KNA","659"],
        ["Saint Lucia","Saint Lucia","LC","LCA","662"],
        ["Saint Martin","Saint Martin (French part)","MF","MAF","663"],
        ["Saint Pierre and Miquelon","Saint Pierre and Miquelon","PM","SPM","666"],
        ["Saint Vincent and the Grenadines","Saint Vincent and the Grenadines","VC","VCT","670"],
        ["Samoa","Samoa","WS","WSM","882"],
        ["San Marino","San Marino","SM","SMR","674"],
        ["Sao Tome and Principe","Sao Tome and Principe","ST","STP","678"],
        ["Saudi Arabia","Saudi Arabia","SA","SAU","682"],
        ["Senegal","Senegal","SN","SEN","686"],
        ["Serbia","Serbia","RS","SRB","688"],
        ["Seychelles","Seychelles","SC","SYC","690"],
        ["Sierra Leone","Sierra Leone","SL","SLE","694"],
        ["Singapore","Singapore","SG","SGP","702"],
        ["Sint Maarten","Sint Maarten (Dutch part)","SX","SXM","534"],
        ["Slovakia","Slovakia","SK","SVK","703"],
        ["Slovenia","Slovenia","SI","SVN","705"],
        ["Solomon Islands","Solomon Islands","SB","SLB","90"],
        ["Somalia","Somalia","SO","SOM","706"],
        ["South Africa","South Africa","ZA","ZAF","710"],
        ["South Georgia and the South Sandwich Islands","South Georgia and the South Sandwich Islands","GS","SGS","239"],
        ["South Sudan","South Sudan","SS","SSD","728"],
        ["Spain","Spain","ES","ESP","724"],
        ["Sri Lanka","Sri Lanka","LK","LKA","144"],
        ["Sudan","Sudan","SD","SDN","729"],
        ["Suriname","Suriname","SR","SUR","740"],
        ["Svalbard and Jan Mayen","Svalbard and Jan Mayen","SJ","SJM","744"],
        ["Sweden","Sweden","SE","SWE","752"],
        ["Switzerland","Switzerland","CH","CHE","756"],
        ["Syria","Syrian Arab Republic","SY","SYR","760"],
        ["Taiwan","Taiwan, Province of China","TW","TWN","158"],
        ["Tajikistan","Tajikistan","TJ","TJK","762"],
        ["Tanzania","United Republic of Tanzania","TZ","TZA","834"],
        ["Thailand","Thailand","TH","THA","764"],
        ["Timor-Leste","Timor-Leste","TL","TLS","626"],
        ["Togo","Togo","TG","TGO","768"],
        ["Tokelau","Tokelau","TK","TKL","772"],
        ["Tonga","Tonga","TO","TON","776"],
        ["Trinidad and Tobago","Trinidad and Tobago","TT","TTO","780"],
        ["Tunisia","Tunisia","TN","TUN","788"],
        ["Turkey","Türkiye","TR","TUR","792"],
        ["Turkmenistan","Turkmenistan","TM","TKM","795"],
        ["Turks and Caicos Islands","Turks and Caicos Islands","TC","TCA","796"],
        ["Tuvalu","Tuvalu","TV","TUV","798"],
        ["Uganda","Uganda","UG","UGA","800"],
        ["Ukraine","Ukraine","UA","UKR","804"],
        ["United Arab Emirates","United Arab Emirates","AE","ARE","784"],
        ["United Kingdom","United Kingdom of Great Britain and Northern Ireland","GB","GBR","826"],
        ["United States","United States of America","US","USA","840"],
        ["United States Minor Outlying Islands","United States Minor Outlying Islands","UM","UMI","581"],
        ["Uruguay","Uruguay","UY","URY","858"],
        ["Uzbekistan","Uzbekistan","UZ","UZB","860"],
        ["Vanuatu","Vanuatu","VU","VUT","548"],
        ["Venezuela","Bolivarian Republic of Venezuela","VE","VEN","862"],
        ["Vietnam","Viet Nam","VN","VNM","704"],
        ["Virgin Islands (U.K.)","Virgin Islands (British)","VG","VGB","92"],
        ["Virgin Islands (U.S.)","Virgin Islands (U.S.)","VI","VIR","850"],
        ["Wallis and Futuna","Wallis and Futuna","WF","WLF","876"],
        ["Western Sahara","Western Sahara","EH","ESH","732"],
        ["Yemen","Yemen","YE","YEM","887"],
        ["Zambia","Zambia","ZM","ZMB","894"],
        ["Zimbabwe","Zimbabwe","ZW","ZWE","716"],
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

    public function doCountries() : void
    {
        foreach ($this->countries as $countryData) {
            Country::updateOrCreate([
                'alpha2' => $countryData[2],
            ], [
                'common_name' => $countryData[0],
                'formal_name' => $countryData[1],
                'alpha3' => $countryData[3],
                'numeric' => $countryData[4],
            ]);
        }
    }

    public function doPublicChat()
    {
        //seed the one and (if everything works correctly) only public chat
        $chat = Chat::where('chat_type', 'public')->first();
        if ($chat == null) {
            $chat = new Chat();
            $chat->chat_type = "public";
            $chat->title = "Anonymous";
            $chat->saveOrFail();
        }
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->doCourseSubjects();
        $this->doMapToGformFields();
        $this->doCountries();
        $this->doPublicChat();
    }
}
