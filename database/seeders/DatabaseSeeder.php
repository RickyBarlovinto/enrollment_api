<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    private const STUDENT_ID_START = 202600001;

    public function run(): void
    {
        $adminEmail = trim((string) env('ADMIN_EMAIL', ''));
        $adminPassword = (string) env('ADMIN_PASSWORD', '');

        if ($adminEmail !== '' && strtolower($adminEmail) !== 'null' && $adminPassword !== '' && strtolower($adminPassword) !== 'null') {
            User::updateOrCreate(
                ['email' => $adminEmail],
                [
                    'name' => 'System Administrator',
                    'password' => Hash::make($adminPassword),
                    'role' => 'admin',
                ]
            );
        }

        $courses = [
            ['course_name' => 'BS Information Technology', 'description' => 'Modern computing, software engineering, and infrastructure.'],
            ['course_name' => 'BS Business Administration', 'description' => 'Business strategy, finance, and operations management.'],
            ['course_name' => 'BS Hospitality Management', 'description' => 'Service operations, events, and customer experience excellence.'],
        ];

        foreach ($courses as $courseData) {
            Course::firstOrCreate(['course_name' => $courseData['course_name']], $courseData);
        }

        $sampleStudents = [
            [
                'name' => 'Ariana Gomez',
                'email' => 'ariana.gomez@example.com',
                'gender' => 'Female',
                'birthdate' => '2004-04-12',
                'address' => 'Quezon City, Metro Manila',
                'contact_number' => '09171234567',
            ],
            [
                'name' => 'Daniel Cruz',
                'email' => 'daniel.cruz@example.com',
                'gender' => 'Male',
                'birthdate' => '2003-08-22',
                'address' => 'Cebu City, Cebu',
                'contact_number' => '09179876543',
            ],
        ];

        foreach ($sampleStudents as $index => $studentData) {
            $user = User::firstOrCreate(
                ['email' => $studentData['email']],
                [
                    'name' => $studentData['name'],
                    'password' => Hash::make('Student@12345'),
                    'role' => 'user',
                ]
            );

            $student = Student::firstOrCreate(
                ['email' => $studentData['email']],
                [
                    'user_id' => $user->id,
                    'student_number' => (string) (self::STUDENT_ID_START + $index),
                    'program_id' => null,
                    'year_level' => 1,
                    'status' => 'active',
                    'full_name' => $studentData['name'],
                    'gender' => $studentData['gender'],
                    'birthdate' => $studentData['birthdate'],
                    'address' => $studentData['address'],
                    'contact_number' => $studentData['contact_number'],
                ]
            );

            $course = Course::query()->skip($index)->first() ?? Course::query()->first();

            if ($course) {
                Enrollment::firstOrCreate(
                    [
                        'student_id' => $student->id,
                        'course_id' => $course->id,
                        'status' => $index === 0 ? 'enrolled' : 'pending',
                    ],
                    [
                        'enrollment_date' => now()->toDateString(),
                        'semester' => 'First Semester',
                        'school_year' => now()->format('Y').'-'.now()->addYear()->format('Y'),
                    ]
                );
            }
        }
    }
}
