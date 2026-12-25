<?php
declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ValidationException;
use App\Models\Student;
use App\Repositories\StudentRepository;

class RegistrationService
{
    public function __construct(
        private readonly StudentRepository $repository
    ) {}

    public function register(array $input): Student
    {
        $fullname = trim((string)($input['fullname'] ?? ''));
        $email    = trim((string)($input['email'] ?? ''));
        $phone    = trim((string)($input['phone'] ?? ''));
        $course   = trim((string)($input['course'] ?? ''));
        $password = (string)($input['password'] ?? '');

        $errors = [];
        if (!preg_match('/^[\p{L}\s]{2,60}$/u', $fullname)) {
            $errors[] = 'Họ tên chỉ gồm chữ cái và khoảng trắng (2–60 ký tự).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email không đúng định dạng.';
        }
        if (!preg_match('/^(0|\+84)[35789][0-9]{8}$/', $phone)) {
            $errors[] = 'Số điện thoại Việt Nam không hợp lệ.';
        }
        if (!in_array($course, ['FE', 'BE', 'Fullstack'], true)) {
            $errors[] = 'Khoá học không hợp lệ.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Mật khẩu phải có ít nhất 6 ký tự.';
        }
        if ($email !== '' && $this->repository->findByEmail($email) !== null) {
            $errors[] = 'Email này đã được đăng ký.';
        }

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        $student = new Student(
            id: uniqid('STD_', true),
            fullname: $fullname,
            email: $email,
            phone: $phone,
            course: $course,
            passwordHash: password_hash($password, PASSWORD_DEFAULT),
            createdAt: date('Y-m-d H:i:s'),
        );

        $this->repository->save($student);
        return $student;
    }

    /** @return Student[] */
    public function listAll(): array
    {
        return $this->repository->findAll();
    }
}