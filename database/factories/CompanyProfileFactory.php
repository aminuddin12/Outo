<?php

namespace Database\Factories;

use App\Models\System\CompanyProfile;
use App\Models\User\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CompanyProfileFactory extends Factory
{
    protected $model = CompanyProfile::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'company_name' => fake()->company(),
            'legal_name' => fake()->company().' Inc.',
            'industry' => 'technology',
            'company_size' => '11-50',
            'registration_number' => strtoupper(fake()->bothify('REG-####-??')),
            'tax_id' => fake()->numerify('##-#######'),
            'email' => fake()->companyEmail(),
            'phone' => fake()->phoneNumber(),
            'website' => 'https://'.fake()->domainName(),
            'address' => fake()->streetAddress(),
            'city' => fake()->city(),
            'state' => fake()->city(),
            'postal_code' => fake()->postcode(),
            'country' => fake()->country(),
            'timezone' => 'UTC',
            'currency' => 'USD',
            'description' => fake()->paragraph(),
            'logo_path' => null,
        ];
    }
}
