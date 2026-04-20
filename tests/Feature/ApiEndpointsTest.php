<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiEndpointsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Sanctum::actingAs(User::factory()->create([
            'role' => 'admin',
        ]));
    }

    public function test_students_can_be_created_via_api(): void
    {
        $response = $this->postJson('/api/students', [
            'full_name' => 'Jane Cruz',
            'year_level' => 1,
            'status' => 'active',
            'student_type' => 'new',
            'outstanding_balance' => 1250,
            'documents_complete' => false,
            'pending_requirements_count' => 2,
            'gender' => 'Female',
            'birthdate' => '2004-08-18',
            'address' => 'Manila City',
            'contact_number' => '09171234567',
            'email' => 'jane@example.com',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.full_name', 'Jane Cruz')
            ->assertJsonPath('data.student_number', '202600001');

        $this->assertDatabaseHas('students', [
            'email' => 'jane@example.com',
            'student_type' => 'new',
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'jane@example.com',
        ]);
    }

    public function test_subjects_can_be_fetched_via_api(): void
    {
        $course = Course::create([
            'course_name' => 'BS Information Technology',
            'description' => 'Technology program',
        ]);

        Subject::create([
            'subject_code' => 'QA101',
            'subject_name' => 'Introduction to Computing',
            'units' => 3,
            'course_id' => $course->id,
        ]);

        $response = $this->getJson('/api/subjects');

        $response
            ->assertOk()
            ->assertJsonFragment(['subject_code' => 'QA101']);
    }

    public function test_enrollments_can_be_created_via_api(): void
    {
        $user = User::create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
        ]);

        $student = Student::create([
            'user_id' => $user->id,
            'student_number' => '202600002',
            'year_level' => 1,
            'status' => 'active',
            'student_type' => 'old',
            'outstanding_balance' => 0,
            'documents_complete' => true,
            'pending_requirements_count' => 0,
            'full_name' => 'John Doe',
            'gender' => 'Male',
            'birthdate' => '2005-01-01',
            'address' => 'Quezon City',
            'contact_number' => '09991234567',
            'email' => 'john@example.com',
        ]);

        $course = Course::create([
            'course_name' => 'BS Computer Science',
            'description' => 'Computer science program',
        ]);

        $response = $this->postJson('/api/enrollments', [
            'student_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'pending',
            'enrollment_date' => '2026-04-06',
            'semester' => 'First Semester',
            'school_year' => '2026-2027',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.student_id', $student->id);

        $this->assertDatabaseHas('enrollments', [
            'student_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'pending',
        ]);
    }

    public function test_dashboard_stats_include_extended_monitoring_data(): void
    {
        $user = User::create([
            'name' => 'Ana Reyes',
            'email' => 'ana@example.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
        ]);

        Student::create([
            'user_id' => $user->id,
            'student_number' => '202600003',
            'year_level' => 1,
            'status' => 'pending',
            'student_type' => 'transferee',
            'outstanding_balance' => 500,
            'documents_complete' => false,
            'pending_requirements_count' => 3,
            'full_name' => 'Ana Reyes',
            'gender' => 'Female',
            'birthdate' => '2004-03-02',
            'address' => 'Pasig City',
            'contact_number' => '09170001111',
            'email' => 'ana@example.com',
        ]);

        $response = $this->getJson('/api/dashboard/stats');

        $response
            ->assertOk()
            ->assertJsonPath('data.summary_cards.pending_students', 1)
            ->assertJsonPath('data.balance_breakdown.with_balance', 1)
            ->assertJsonPath('data.monitoring.pending_requirements.0.full_name', 'Ana Reyes');
    }
}
