<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $catalog = [
            'BSIT (Bachelor of Science in Information Technology)' => [
                1 => [
                    ['subject_code' => 'BSIT-101', 'subject_name' => 'Introduction to Computing'],
                    ['subject_code' => 'BSIT-102', 'subject_name' => 'Computer Programming 1'],
                    ['subject_code' => 'BSIT-103', 'subject_name' => 'Mathematics in the Modern World'],
                    ['subject_code' => 'BSIT-104', 'subject_name' => 'Understanding the Self'],
                    ['subject_code' => 'BSIT-105', 'subject_name' => 'Purposive Communication'],
                    ['subject_code' => 'BSIT-106', 'subject_name' => 'NSTP 1'],
                ],
                2 => [
                    ['subject_code' => 'BSIT-201', 'subject_name' => 'Data Structures & Algorithms'],
                    ['subject_code' => 'BSIT-202', 'subject_name' => 'Object-Oriented Programming'],
                    ['subject_code' => 'BSIT-203', 'subject_name' => 'Discrete Mathematics'],
                    ['subject_code' => 'BSIT-204', 'subject_name' => 'Database Management Systems'],
                    ['subject_code' => 'BSIT-205', 'subject_name' => 'Human-Computer Interaction'],
                    ['subject_code' => 'BSIT-206', 'subject_name' => 'NSTP 2'],
                ],
                3 => [
                    ['subject_code' => 'BSIT-301', 'subject_name' => 'Web Development'],
                    ['subject_code' => 'BSIT-302', 'subject_name' => 'Software Engineering'],
                    ['subject_code' => 'BSIT-303', 'subject_name' => 'Information Assurance & Security'],
                    ['subject_code' => 'BSIT-304', 'subject_name' => 'Networking 1'],
                    ['subject_code' => 'BSIT-305', 'subject_name' => 'Systems Analysis and Design'],
                ],
                4 => [
                    ['subject_code' => 'BSIT-401', 'subject_name' => 'Capstone Project'],
                    ['subject_code' => 'BSIT-402', 'subject_name' => 'IT Electives (AI, Mobile Dev, etc.)'],
                    ['subject_code' => 'BSIT-403', 'subject_name' => 'Practicum / Internship'],
                    ['subject_code' => 'BSIT-404', 'subject_name' => 'Professional Issues in IT'],
                ],
            ],
            'BSHM (Bachelor of Science in Hospitality Management)' => [
                1 => [
                    ['subject_code' => 'BSHM-101', 'subject_name' => 'Introduction to Hospitality Industry'],
                    ['subject_code' => 'BSHM-102', 'subject_name' => 'Food & Beverage Service'],
                    ['subject_code' => 'BSHM-103', 'subject_name' => 'Basic Culinary Skills'],
                    ['subject_code' => 'BSHM-104', 'subject_name' => 'Rizal’s Life and Works'],
                    ['subject_code' => 'BSHM-105', 'subject_name' => 'NSTP 1'],
                ],
                2 => [
                    ['subject_code' => 'BSHM-201', 'subject_name' => 'Front Office Operations'],
                    ['subject_code' => 'BSHM-202', 'subject_name' => 'Housekeeping Management'],
                    ['subject_code' => 'BSHM-203', 'subject_name' => 'Hospitality Marketing'],
                    ['subject_code' => 'BSHM-204', 'subject_name' => 'Nutrition & Menu Planning'],
                    ['subject_code' => 'BSHM-205', 'subject_name' => 'NSTP 2'],
                ],
                3 => [
                    ['subject_code' => 'BSHM-301', 'subject_name' => 'Events Management'],
                    ['subject_code' => 'BSHM-302', 'subject_name' => 'Tourism Planning'],
                    ['subject_code' => 'BSHM-303', 'subject_name' => 'Cost Control'],
                    ['subject_code' => 'BSHM-304', 'subject_name' => 'Hotel & Resort Operations'],
                ],
                4 => [
                    ['subject_code' => 'BSHM-401', 'subject_name' => 'Internship / On-the-Job Training'],
                    ['subject_code' => 'BSHM-402', 'subject_name' => 'Hospitality Strategic Management'],
                    ['subject_code' => 'BSHM-403', 'subject_name' => 'Research in Hospitality'],
                ],
            ],
            'BSED (Bachelor of Secondary Education)' => [
                1 => [
                    ['subject_code' => 'BSED-101', 'subject_name' => 'Foundations of Education'],
                    ['subject_code' => 'BSED-102', 'subject_name' => 'Child and Adolescent Development'],
                    ['subject_code' => 'BSED-103', 'subject_name' => 'Purposive Communication'],
                    ['subject_code' => 'BSED-104', 'subject_name' => 'NSTP 1'],
                ],
                2 => [
                    ['subject_code' => 'BSED-201', 'subject_name' => 'Principles of Teaching'],
                    ['subject_code' => 'BSED-202', 'subject_name' => 'Assessment of Learning 1'],
                    ['subject_code' => 'BSED-203', 'subject_name' => 'Curriculum Development'],
                    ['subject_code' => 'BSED-204', 'subject_name' => 'Educational Technology'],
                ],
                3 => [
                    ['subject_code' => 'BSED-301', 'subject_name' => 'Major Subjects (e.g., Math, English, Science)'],
                    ['subject_code' => 'BSED-302', 'subject_name' => 'Assessment of Learning 2'],
                    ['subject_code' => 'BSED-303', 'subject_name' => 'Classroom Management'],
                ],
                4 => [
                    ['subject_code' => 'BSED-401', 'subject_name' => 'Practice Teaching (Internship)'],
                    ['subject_code' => 'BSED-402', 'subject_name' => 'Research in Education'],
                    ['subject_code' => 'BSED-403', 'subject_name' => 'Teaching Profession Ethics'],
                ],
            ],
            'BSBA (Bachelor of Science in Business Administration)' => [
                1 => [
                    ['subject_code' => 'BSBA-101', 'subject_name' => 'Principles of Management'],
                    ['subject_code' => 'BSBA-102', 'subject_name' => 'Financial Accounting'],
                    ['subject_code' => 'BSBA-103', 'subject_name' => 'Business Mathematics'],
                    ['subject_code' => 'BSBA-104', 'subject_name' => 'NSTP 1'],
                ],
                2 => [
                    ['subject_code' => 'BSBA-201', 'subject_name' => 'Marketing Management'],
                    ['subject_code' => 'BSBA-202', 'subject_name' => 'Human Resource Management'],
                    ['subject_code' => 'BSBA-203', 'subject_name' => 'Business Law'],
                    ['subject_code' => 'BSBA-204', 'subject_name' => 'Cost Accounting'],
                    ['subject_code' => 'BSBA-205', 'subject_name' => 'NSTP 2'],
                ],
                3 => [
                    ['subject_code' => 'BSBA-301', 'subject_name' => 'Operations Management'],
                    ['subject_code' => 'BSBA-302', 'subject_name' => 'Financial Management'],
                    ['subject_code' => 'BSBA-303', 'subject_name' => 'Strategic Management'],
                    ['subject_code' => 'BSBA-304', 'subject_name' => 'Business Research'],
                ],
                4 => [
                    ['subject_code' => 'BSBA-401', 'subject_name' => 'Internship'],
                    ['subject_code' => 'BSBA-402', 'subject_name' => 'Entrepreneurship'],
                    ['subject_code' => 'BSBA-403', 'subject_name' => 'Business Policy'],
                ],
            ],
            'BEED (Bachelor of Elementary Education)' => [
                1 => [
                    ['subject_code' => 'BEED-101', 'subject_name' => 'Child Development'],
                    ['subject_code' => 'BEED-102', 'subject_name' => 'Foundations of Education'],
                    ['subject_code' => 'BEED-103', 'subject_name' => 'Purposive Communication'],
                    ['subject_code' => 'BEED-104', 'subject_name' => 'NSTP 1'],
                ],
                2 => [
                    ['subject_code' => 'BEED-201', 'subject_name' => 'Teaching Math in Elementary'],
                    ['subject_code' => 'BEED-202', 'subject_name' => 'Teaching English in Elementary'],
                    ['subject_code' => 'BEED-203', 'subject_name' => 'Assessment of Learning'],
                    ['subject_code' => 'BEED-204', 'subject_name' => 'Curriculum Development'],
                    ['subject_code' => 'BEED-205', 'subject_name' => 'NSTP 2'],
                ],
                3 => [
                    ['subject_code' => 'BEED-301', 'subject_name' => 'Teaching Science & Social Studies'],
                    ['subject_code' => 'BEED-302', 'subject_name' => 'Classroom Management'],
                    ['subject_code' => 'BEED-303', 'subject_name' => 'Educational Technology'],
                ],
                4 => [
                    ['subject_code' => 'BEED-401', 'subject_name' => 'Practice Teaching'],
                    ['subject_code' => 'BEED-402', 'subject_name' => 'Action Research'],
                    ['subject_code' => 'BEED-403', 'subject_name' => 'Professional Education'],
                ],
            ],
            'HRT (Hotel and Restaurant Technology)' => [
                1 => [
                    ['subject_code' => 'HRT-101', 'subject_name' => 'Basic Food Preparation'],
                    ['subject_code' => 'HRT-102', 'subject_name' => 'Housekeeping Procedures'],
                    ['subject_code' => 'HRT-103', 'subject_name' => 'Front Office Basics'],
                    ['subject_code' => 'HRT-104', 'subject_name' => 'NSTP 1'],
                ],
                2 => [
                    ['subject_code' => 'HRT-201', 'subject_name' => 'Food & Beverage Service Operations'],
                    ['subject_code' => 'HRT-202', 'subject_name' => 'Kitchen Essentials'],
                    ['subject_code' => 'HRT-203', 'subject_name' => 'Hospitality Accounting'],
                    ['subject_code' => 'HRT-204', 'subject_name' => 'NSTP 2'],
                ],
                3 => [
                    ['subject_code' => 'HRT-301', 'subject_name' => 'Restaurant Management'],
                    ['subject_code' => 'HRT-302', 'subject_name' => 'Catering Services'],
                    ['subject_code' => 'HRT-303', 'subject_name' => 'Bar and Beverage Management'],
                ],
                4 => [
                    ['subject_code' => 'HRT-401', 'subject_name' => 'Internship'],
                    ['subject_code' => 'HRT-402', 'subject_name' => 'Advanced Culinary / Hospitality Trends'],
                ],
            ],
            'DICT (Diploma in Information and Communications Technology)' => [
                1 => [
                    ['subject_code' => 'DICT-101', 'subject_name' => 'Basic Computer Operations'],
                    ['subject_code' => 'DICT-102', 'subject_name' => 'Programming Fundamentals'],
                    ['subject_code' => 'DICT-103', 'subject_name' => 'Computer Hardware Servicing'],
                    ['subject_code' => 'DICT-104', 'subject_name' => 'NSTP 1'],
                ],
                2 => [
                    ['subject_code' => 'DICT-201', 'subject_name' => 'Networking Basics'],
                    ['subject_code' => 'DICT-202', 'subject_name' => 'Web Design'],
                    ['subject_code' => 'DICT-203', 'subject_name' => 'Database Fundamentals'],
                    ['subject_code' => 'DICT-204', 'subject_name' => 'NSTP 2'],
                ],
                3 => [
                    ['subject_code' => 'DICT-301', 'subject_name' => 'Systems Administration'],
                    ['subject_code' => 'DICT-302', 'subject_name' => 'Mobile Application Development'],
                    ['subject_code' => 'DICT-303', 'subject_name' => 'IT Support Services'],
                ],
                4 => [
                    ['subject_code' => 'DICT-401', 'subject_name' => 'Internship / OJT'],
                    ['subject_code' => 'DICT-402', 'subject_name' => 'Capstone Project'],
                    ['subject_code' => 'DICT-403', 'subject_name' => 'IT Certifications Preparation'],
                ],
            ],
        ];

        foreach ($catalog as $courseName => $yearLevels) {
            $existingCourse = $this->findExistingCourse($courseName);

            if (! $existingCourse) {
                $courseId = DB::table('courses')->insertGetId([
                    'course_name' => $courseName,
                    'description' => $courseName.' structured curriculum',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $courseId = $existingCourse->id;
            }

            foreach ($yearLevels as $yearLevel => $subjects) {
                foreach ($subjects as $index => $subject) {
                    $semester = match (true) {
                        $index < 3 => 'First Semester',
                        $index < 5 => 'Second Semester',
                        default => 'Summer',
                    };

                    $existingSubject = DB::table('subjects')->where('subject_code', $subject['subject_code'])->first();
                    $units = $this->resolveUnits($subject['subject_name']);

                    if ($existingSubject) {
                        DB::table('subjects')
                            ->where('id', $existingSubject->id)
                            ->update([
                                'subject_name' => $subject['subject_name'],
                                'units' => $units,
                                'course_id' => $courseId,
                                'year_level' => $yearLevel,
                                'semester' => $semester,
                                'updated_at' => now(),
                            ]);
                    } else {
                        DB::table('subjects')->insert([
                            'subject_code' => $subject['subject_code'],
                            'subject_name' => $subject['subject_name'],
                            'units' => $units,
                            'course_id' => $courseId,
                            'year_level' => $yearLevel,
                            'semester' => $semester,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
    }

    private function findExistingCourse(string $courseName): ?object
    {
        $aliases = [
            'BSIT (Bachelor of Science in Information Technology)' => [
                'BSIT (Bachelor of Science in Information Technology)',
                'BS Information Technology',
                'Bachelor of Science in Information Technology',
                'BSIT',
            ],
            'BSHM (Bachelor of Science in Hospitality Management)' => [
                'BSHM (Bachelor of Science in Hospitality Management)',
                'BS Hospitality Management',
                'Bachelor of Science in Hospitality Management',
                'BSHM',
            ],
            'BSED (Bachelor of Secondary Education)' => [
                'BSED (Bachelor of Secondary Education)',
                'BS Secondary Education',
                'Bachelor of Secondary Education',
                'BSED',
            ],
            'BSBA (Bachelor of Science in Business Administration)' => [
                'BSBA (Bachelor of Science in Business Administration)',
                'BS Business Administration',
                'Bachelor of Science in Business Administration',
                'BSBA',
            ],
            'BEED (Bachelor of Elementary Education)' => [
                'BEED (Bachelor of Elementary Education)',
                'BS Elementary Education',
                'Bachelor of Elementary Education',
                'BEED',
            ],
            'HRT (Hotel and Restaurant Technology)' => [
                'HRT (Hotel and Restaurant Technology)',
                'Hotel and Restaurant Technology',
                'HRT',
            ],
            'DICT (Diploma in Information and Communications Technology)' => [
                'DICT (Diploma in Information and Communications Technology)',
                'Diploma in Information and Communications Technology',
                'DICT',
            ],
        ];

        $names = $aliases[$courseName] ?? [$courseName];

        return DB::table('courses')
            ->whereIn('course_name', $names)
            ->first();
    }

    private function resolveUnits(string $subjectName): int
    {
        $normalized = strtolower($subjectName);

        return match (true) {
            str_contains($normalized, 'internship'),
            str_contains($normalized, 'practicum'),
            str_contains($normalized, 'on-the-job training'),
            str_contains($normalized, 'ojt') => 6,
            str_contains($normalized, 'capstone') => 6,
            default => 3,
        };
    }
};
