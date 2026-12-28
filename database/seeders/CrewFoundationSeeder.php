<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Client;
use App\Models\CostCentre;
use App\Models\Course;
use App\Models\Entity;
use App\Models\SoftwareLicence;
use Illuminate\Database\Seeder;

class CrewFoundationSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Employing Entities (Sri Lanka & Australia)
        Entity::firstOrCreate(['code' => 'CTC-LK'], [
            'name' => 'CTC Lanka (Pvt) Ltd',
            'legal_name' => 'Ceylon Talent Connect Lanka (Pvt) Ltd',
            'country_code' => 'LK',
            'country_name' => 'Sri Lanka',
            'currency' => 'LKR',
            'timezone' => 'Asia/Colombo',
            'pay_frequency' => 'monthly',
        ]);
        Entity::firstOrCreate(['code' => 'CTC-AU'], [
            'name' => 'CTC Australia Pty Ltd',
            'legal_name' => 'Ceylon Talent Connect Pty Ltd',
            'country_code' => 'AU',
            'country_name' => 'Australia',
            'currency' => 'AUD',
            'timezone' => 'Australia/Melbourne',
            'pay_frequency' => 'fortnightly',
        ]);

        // 2. Cost Centres 100–900 (Exact Sheet 12 specification)
        $centres = [
            ['100', 'Executive & Administration', 'Director costs, accounting, legal, insurance, bank fees, ASIC/registrations', 'Indirect'],
            ['200', 'Sales & Business Development', 'Outbound sales salaries and commissions, CRM, LinkedIn Sales Nav, prospect meetings and travel', 'Indirect'],
            ['300', 'Marketing & Brand', 'Website, ads, content, design tools, collateral, sponsorships', 'Indirect'],
            ['400', 'Recruitment & Talent Acquisition', 'Job boards, sourcing, vetting and testing tools, candidate onboarding', 'Indirect'],
            ['500', 'Client Delivery: Offshore Staffing', 'Placed staff salaries, EPF/ETF, gratuity provisions, team leads, per-seat equipment (cost of sales)', 'Direct'],
            ['510', 'Client Delivery: Agency Services', 'Social media and marketing work delivered for clients, including contractor fees', 'Direct'],
            ['600', 'People & Culture', 'HR, training, L&D, engagement, Momentum and other team events', 'Indirect'],
            ['700', 'Colombo Operations & Facilities', 'Office rent, utilities, internet, power backup, security, cleaning', 'Indirect'],
            ['800', 'Technology & IT', 'Laptops, software licences, HR system, cybersecurity, IT support', 'Indirect'],
            ['900', 'Product Development', 'Products sitting inside CTC', 'Indirect'],
        ];
        foreach ($centres as [$code, $name, $desc, $cls]) {
            CostCentre::firstOrCreate(['code' => $code], [
                'name' => $name,
                'description' => $desc,
                'classification' => $cls,
            ]);
        }

        // 3. Mandatory Courses (2026 baseline)
        $courses = [
            ['CRS00001', 'Data Privacy 2026', 'Compliance', 1.5, true],
            ['CRS00002', 'Health and Safety', 'Compliance', 1.0, true],
            ['CRS00003', 'Code of Conduct', 'Compliance', 1.0, true],
            ['CRS00004', 'Client Confidentiality', 'Compliance', 1.0, true],
        ];
        foreach ($courses as [$code, $title, $cat, $hrs, $mand]) {
            Course::firstOrCreate(['course_code' => $code], [
                'title' => $title,
                'category' => $cat,
                'duration_hours' => $hrs,
                'is_mandatory' => $mand,
                'requirement_year' => 2026,
                'provider_type' => 'Internal',
                'format' => 'Online self-paced',
            ]);
        }

        // 4. Sample Software Licences
        $licences = [
            ['Microsoft 365 Business Standard', 15, 0, 'USD', 12.50],
            ['Xero', 3, 0, 'AUD', 35.00],
            ['Canva Pro', 3, 0, 'USD', 15.00],
            ['Zoom Pro', 2, 0, 'USD', 16.00],
        ];
        foreach ($licences as [$name, $seats, $used, $curr, $cost]) {
            SoftwareLicence::firstOrCreate(['software_name' => $name], [
                'total_seats' => $seats,
                'used_seats' => $used,
                'currency' => $curr,
                'cost_per_seat' => $cost,
            ]);
        }

        // 5. Welcome Announcement
        if (Announcement::count() === 0) {
            Announcement::create([
                'title' => 'Welcome to Crew — People, connected.',
                'body' => 'Complete your onboarding wizard, verify your placement schedule, and check upcoming Sri Lanka & Australia holidays.',
                'audience' => 'All',
                'published_at' => now(),
                'is_pinned' => true,
            ]);
        }

        // 6. Default AU Client placeholder (optional)
        Client::firstOrCreate(['code' => 'SAMPLE-AU'], [
            'name' => 'CTC Internal',
            'country_code' => 'LK',
            'timezone' => 'Asia/Colombo',
            'status' => 'Active',
        ]);
    }
}
