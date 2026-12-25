<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Student;

interface StudentRepository
{
    public function save(Student $student): void;
    public function findByEmail(string $email): ?Student;
    /** @return Student[] */
    public function findAll(): array;
}