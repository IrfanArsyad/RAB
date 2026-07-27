<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password = null;

    /**
     * Model hasil factory hanya memuat kolom yang ikut di-INSERT, sedangkan
     * `Model::shouldBeStrict()` melempar MissingAttributeException begitu kode
     * membaca kolom lain (mis. `avatar`, `last_login_at` yang berdefault DB).
     * Di produksi hal ini tidak terjadi karena guard mengambil baris utuh dari
     * DB — jadi muat ulang di sini supaya kondisi test menyerupai produksi.
     */
    public function configure(): static
    {
        return $this->afterCreating(fn (User $user) => $user->refresh());
    }

    public function definition(): array
    {
        return [
            'role_id' => Role::factory(),
            'name' => fake()->name(),
            // Faker menyisipkan titik ("rahimah.elisa"), padahal validasi profil
            // memakai alpha_dash. Slug-kan supaya data uji lolos aturan aplikasi.
            'username' => Str::slug(fake()->unique()->userName(), '_'),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'status' => User::STATUS_ACTIVE,
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }

    public function superAdmin(): static
    {
        return $this->state(fn () => [
            'role_id' => Role::factory()->superAdmin(),
        ]);
    }
}
