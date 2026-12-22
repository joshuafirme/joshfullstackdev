<?php

namespace Database\Seeders;

use App\Models\Certification;
use App\Models\Education;
use App\Models\Experience;
use App\Models\Media;
use App\Models\Profile;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Setting;
use App\Models\Skill;
use App\Models\SkillCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PortfolioSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $this->profile();
            $this->skills();
            $this->projects();
            $this->career();
            Setting::firstOrCreate(['id' => 1], [
                'site_name' => 'Joshua Firme',
                'seo_title' => 'Joshua Firme — Full-Stack Software Developer',
                'seo_description' => 'Full-stack software developer based in the Philippines. Building reliable enterprise applications, payment integrations and business systems.',
                'footer_content' => 'Thoughtfully engineered. Built with Laravel & Vue.',
                'hidden_sections' => [],
            ]);
        });
    }

    private function profile(): void
    {
        $cv = null;
        $source = database_path('assets/Joshua_Firme_CV.pdf');
        if (is_file($source)) {
            $cv = Media::firstOrCreate(['path' => 'media/Joshua_Firme_CV.pdf'], [
                'name' => 'Joshua_Firme_CV.pdf', 'mime_type' => 'application/pdf', 'size' => filesize($source), 'disk' => 'local', 'alt' => 'Joshua Firme — professional CV',
            ]);
            if (! Storage::disk('local')->exists($cv->path)) {
                Storage::disk('local')->put($cv->path, file_get_contents($source));
            }
        }
        Profile::firstOrCreate(['id' => 1], [
            'name' => 'Joshua Firme',
            'headline' => 'Full-Stack Software Developer',
            'hero_heading' => 'Building reliable software for complex business needs.',
            'hero_description' => "I'm Joshua Firme, a Full-Stack Software Developer specializing in enterprise applications, payment integrations, and modern AI-assisted development.",
            'about' => "<p>I'm a Full-Stack Software Developer based in the Philippines with over five years of experience designing, developing, integrating, deploying, and maintaining web and mobile applications.</p><p>My expertise lies in building reliable business systems, payment integrations, recurring billing platforms, REST APIs, and enterprise software solutions.</p><p>I combine established software engineering practices with AI-assisted workflows to improve development efficiency, problem-solving, and software quality.</p><p>I enjoy transforming complex business requirements into practical, secure, scalable, and maintainable digital solutions.</p>",
            'email' => 'joshuafirme1@gmail.com',
            'location' => 'Nasugbu, Batangas, Philippines',
            'social_links' => ['github' => 'https://github.com/joshuafirme', 'linkedin' => 'https://www.linkedin.com/in/joshua-firme/', 'makopa' => 'https://makopa.online/'],
            'highlights' => ['5+ years of development experience', 'Full-stack software development', 'Enterprise and payment integrations', 'End-to-end application delivery', 'Production infrastructure management'],
            'ai_heading' => 'AI-assisted development. Engineering-driven decisions.',
            'ai_description' => 'I use AI-assisted workflows to support development, debugging, documentation, and problem-solving. Architecture, business understanding, security, code quality, and technical decisions remain human-led.',
            'cv_id' => $cv?->id,
        ]);
    }

    private function skills(): void
    {
        $groups = [
            ['Backend & APIs', 'server', ['PHP', 'Laravel', 'Node.js', 'Express.js', 'REST APIs', 'Eloquent ORM', 'Pusher', 'Queues', 'Jobs', 'Scheduled tasks']],
            ['Frontend', 'code', ['Vue.js', 'JavaScript', 'jQuery', 'Tailwind CSS', 'Bootstrap', 'HTML5', 'CSS3', 'Blade', 'Chart.js', 'AJAX']],
            ['Payments & enterprise', 'credit-card', ['Paynamics', 'PayMongo', 'WooCommerce', 'SAP API integration', 'Recurring billing', 'Card tokenization', 'Webhooks', 'Asynchronous transaction processing', '3PL APIs', 'Social media APIs']],
            ['Databases', 'database', ['MySQL', 'MariaDB', 'MSSQL', 'MongoDB', 'Firebase']],
            ['Cloud & infrastructure', 'cloud', ['DigitalOcean', 'Docker', 'Linux', 'Plesk', 'Cloudflare', 'Git', 'cPanel']],
            ['Mobile development', 'smartphone', ['Flutter', 'Android Java']],
            ['Modern development', 'workflow', ['AI-assisted development', 'AI integration fundamentals', 'Intelligent workflow automation', 'Python fundamentals']],
        ];
        foreach ($groups as $order => [$name,$icon,$names]) {
            $category = SkillCategory::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'icon' => $icon, 'display_order' => $order]);
            foreach ($names as $position => $skill) {
                Skill::firstOrCreate(['name' => $skill, 'skill_category_id' => $category->id], ['icon' => $icon, 'display_order' => $position, 'is_featured' => in_array($skill, ['Laravel', 'Vue.js', 'MySQL', 'Paynamics', 'Docker'])]);
            }
        }
    }

    private function projects(): void
    {
        $categories = [];
        foreach (['Enterprise & payments', 'Transportation', 'SaaS & platforms', 'Mobile & services'] as $order => $name) {
            $categories[$name] = ProjectCategory::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'display_order' => $order])->id;
        }
        $projects = [
            [
                'title' => 'ALIPayGate', 'slug' => 'alipaygate', 'client' => 'Ayala Land / Paynamics', 'category' => 'Enterprise & payments',
                'short_description' => 'A centralized payment platform connecting enterprise collection workflows, recurring billing, and SAP validation.',
                'overview' => '<p>Developing a centralized enterprise payment management platform for Ayala Land in collaboration with Paynamics.</p>',
                'business_problem' => '<p>The platform brings buyer and contract validation, enrollment, payments, and collection management into a centralized workflow.</p>',
                'solution' => '<p>Integrated payment and administration workflows supporting recurring and one-time transactions, multiple contracts, and primary and backup card arrangements.</p>',
                'role' => '<p>Full-stack development across enterprise integration, payment workflows, administration, and transaction processing.</p>',
                'features' => ['SAP buyer and contract validation', 'Credit card tokenization', 'Recurring and one-time payments', 'Multi-contract enrollment', 'Primary and backup card workflows', 'Collection management', 'Automated payment retries', 'Webhook-driven transaction processing', 'Role-based access control and audit logging', 'Bulk Excel imports and enrollment invitations', 'Disenrollment workflows'],
                'architecture' => '<p>Public overview: business-system validation, payment gateway integration, asynchronous transaction updates, and administration. The illustration is conceptual; proprietary implementation details are intentionally excluded.</p>',
                'illustration' => 'network', 'external_url' => 'https://securepay.ayalaland.com/', 'status' => 'Ongoing', 'start_date' => '2026-10-01', 'is_featured' => true,
                'skills' => ['Laravel', 'Paynamics', 'SAP API integration', 'Recurring billing', 'Card tokenization', 'Webhooks', 'REST APIs'],
            ],
            [
                'title' => 'GV Florida Transport', 'slug' => 'gv-florida-transport', 'client' => 'GV Florida Transport', 'category' => 'Transportation',
                'short_description' => 'Connected online booking and Android self-service ticketing for a transportation company.',
                'overview' => '<p>Developed online bus booking and Android self-service kiosk solutions, with ongoing enhancements and production support.</p>',
                'business_problem' => '<p>Online and kiosk passengers need coordinated trip discovery, seat allocation, reservations, and ticketing workflows.</p>',
                'solution' => '<p>Booking and ticketing workflows connect dynamic routes and trips with seat reservations, Paynamics payments, ticket validation, and ticket transfer operations.</p>',
                'role' => '<p>Application development, third-party payment integration, production troubleshooting, and infrastructure maintenance.</p>',
                'features' => ['Online bus booking', 'Android self-service kiosk', 'Seat allocation and reservation', 'Dynamic trip and route management', 'Ticket validation and transfer workflows', 'Paynamics payment gateway integration', 'Production troubleshooting and infrastructure maintenance'],
                'illustration' => 'transit', 'external_url' => 'https://www.gvfloridatransportinc.com/', 'status' => 'Ongoing', 'start_date' => '2025-06-01', 'is_featured' => true,
                'skills' => ['Android Java', 'Paynamics', 'REST APIs'],
            ],
            [
                'title' => 'Jesuit Communications', 'slug' => 'jesuit-communications', 'client' => 'Jesuit Communications (JesCom)', 'category' => 'Enterprise & payments',
                'short_description' => 'Recurring donation capabilities alongside an existing WooCommerce donation platform.',
                'overview' => '<p>Implementing recurring donation capabilities alongside an existing one-time WooCommerce donation checkout.</p>',
                'solution' => '<p>Paynamics tokenization and Laravel billing middleware support donation-frequency selection, recurring billing, and webhook handoff.</p>',
                'role' => '<p>Payment integration, billing middleware development, webhook workflows, and deployment in the client’s cPanel environment.</p>',
                'features' => ['WooCommerce integration', 'Paynamics tokenization', 'Laravel billing middleware', 'Donation frequency configuration', 'Automated recurring billing', 'Webhook integration'],
                'illustration' => 'billing', 'status' => 'Ongoing', 'start_date' => '2026-11-01', 'is_featured' => true,
                'skills' => ['Laravel', 'Paynamics', 'WooCommerce', 'Card tokenization', 'Recurring billing', 'Webhooks', 'cPanel'],
            ],
            [
                'title' => 'Online Installment Middleware', 'slug' => 'online-installment-middleware', 'client' => 'Security Bank / Paynamics', 'category' => 'Enterprise & payments',
                'short_description' => 'An interim middleware solution for installment transaction processing and enterprise system integration.',
                'overview' => '<p>Developing an interim middleware solution supporting installment transaction processing and enterprise system integration.</p>',
                'role' => '<p>Middleware architecture, transaction-processing workflows, API and database design, and ISO 8583 integration requirements.</p>',
                'features' => ['Middleware architecture', 'Transaction processing workflows', 'ISO 8583 integration requirements', 'API and database design'],
                'illustration' => 'middleware', 'status' => 'Ongoing', 'is_featured' => false,
                'skills' => ['REST APIs', 'Paynamics'],
            ],
            [
                'title' => 'MapWeave', 'slug' => 'mapweave', 'client' => 'MapWeave', 'category' => 'SaaS & platforms',
                'short_description' => 'Customizable, embeddable map widgets that bring interactive location experiences to business websites.',
                'overview' => '<p>A customizable map widget platform that enables businesses to embed interactive maps on their websites.</p>',
                'role' => '<p>Application development using Laravel, Vue.js, Tailwind CSS, and Pusher, alongside deployment and production infrastructure management.</p>',
                'features' => ['Customizable map widgets', 'Embeddable interactive maps', 'Real-time functionality', 'Application deployment and infrastructure management'],
                'illustration' => 'map', 'external_url' => 'https://getmapwidget.com/', 'status' => 'Ongoing', 'is_featured' => true,
                'skills' => ['Laravel', 'Vue.js', 'Tailwind CSS', 'Pusher'],
            ],
            [
                'title' => 'Maki Services', 'slug' => 'maki-services', 'client' => 'Maki Services', 'category' => 'Mobile & services',
                'short_description' => 'A household services platform for discovering, booking, and paying for everyday services.',
                'overview' => '<p>Developed service discovery, booking, and payment features for a household services platform using Laravel, Vue.js, MySQL, and PayMongo.</p>',
                'role' => '<p>Full-stack development of service discovery, online booking, and payment integration features.</p>',
                'features' => ['Service discovery', 'Online booking', 'PayMongo payment integration'],
                'illustration' => 'services', 'external_url' => 'https://makiservices.app/', 'status' => 'Completed', 'start_date' => '2024-10-01', 'end_date' => '2025-02-01', 'is_featured' => false,
                'skills' => ['Laravel', 'Vue.js', 'MySQL', 'PayMongo'],
            ],
            [
                'title' => 'Power Tools App', 'slug' => 'power-tools-app', 'client' => 'Power Tools App', 'category' => 'Mobile & services',
                'short_description' => 'Store and product discovery paired with preventive maintenance scheduling and service records.',
                'overview' => '<p>Built a store and tool discovery platform with preventive maintenance scheduling and records using Laravel, Vue.js, MySQL, and Flutter.</p>',
                'role' => '<p>Web and mobile application development for discovery and maintenance workflows.</p>',
                'features' => ['Store and product discovery', 'Preventive maintenance scheduling', 'Maintenance records management'],
                'illustration' => 'maintenance', 'external_url' => 'https://dartek.app/', 'status' => 'Completed', 'start_date' => '2023-10-01', 'end_date' => '2024-02-01', 'is_featured' => false,
                'skills' => ['Laravel', 'Vue.js', 'MySQL', 'Flutter'],
            ],
        ];
        foreach ($projects as $order => $data) {
            $names = $data['skills'];
            $category = $data['category'];
            unset($data['skills'],$data['category']);
            $project = Project::firstOrCreate(['slug' => $data['slug']], [
                ...$data, 'project_category_id' => $categories[$category], 'publication_status' => 'published', 'display_order' => $order, 'hidden_sections' => [],
            ]);
            if ($project->wasRecentlyCreated) {
                $project->skills()->sync(Skill::whereIn('name', $names)->pluck('id'));
            }
        }
    }

    private function career(): void
    {
        Experience::firstOrCreate(['company' => 'Freelance and Contract Projects / Makopa Innovations & Technologies', 'position' => 'Full-Stack Software Developer'], [
            'employment_type' => 'Freelance & contract', 'location' => 'Philippines', 'start_date' => '2021-11-01', 'display_order' => 0,
            'responsibilities' => '<ul><li>End-to-end application development.</li><li>Enterprise and payment systems.</li><li>Database and API architecture.</li><li>Application deployment and maintenance.</li><li>Third-party system integration.</li><li>Production troubleshooting.</li></ul>',
        ]);
        Experience::firstOrCreate(['company' => 'Codalify Software Development', 'position' => 'Software Engineer'], [
            'location' => 'Remote', 'start_date' => '2021-05-01', 'end_date' => '2023-06-01', 'display_order' => 1,
            'responsibilities' => '<ul><li>Client-facing widgets and web applications.</li><li>Social media API integrations and web data scraping workflows.</li><li>Debugging and code refactoring.</li><li>Performance improvements.</li><li>Technical documentation and testing.</li></ul>',
        ]);
        Education::firstOrCreate(['institution' => 'STI College, Balayan', 'degree' => 'Bachelor of Science in Information Technology'], [
            'period' => 'June 2017 – August 2021',
            'achievements' => '<ul><li>Programmer of the Year.</li><li>BSIT Special Project Commendation.</li><li>Recognition Award.</li><li>Tagisan ng Talino Codefest — Mobile App Development Local Champion.</li><li>Cluster 3rd Runner-Up.</li></ul>',
        ]);
        $certifications = [
            ['Back End Development and APIs', 'freeCodeCamp', '2025-05-01', 'https://www.freecodecamp.org/certification/fcc3a4ee8f6-4b4e-4798-b3be-9c80e17e5f8d/back-end-development-and-apis'],
            ['Huawei Certification — Cloud Computing', 'Huawei', '2021-07-01', 'https://drive.google.com/file/d/1O0t-XMO05Xi_AzdAp_ACO0j-OR3g6Lwh/view'],
            ['Microsoft Learn Student Ambassador', 'Microsoft', '2021-04-01', 'https://drive.google.com/file/d/1cJmd08-Qmv0T_VVRrIBEfvvx3pNFzEez/view?usp=sharing'],
            ['Responsive Web Design', 'freeCodeCamp', '2020-05-01', 'https://www.freecodecamp.org/certification/fcc3a4ee8f6-4b4e-4798-b3be-9c80e17e5f8d/responsive-web-design'],
        ];
        foreach ($certifications as $order => [$title,$issuer,$date,$url]) {
            Certification::firstOrCreate(['title' => $title], ['issuer' => $issuer, 'issued_at' => $date, 'credential_url' => $url, 'display_order' => $order]);
        }
    }
}
