<?php

namespace Database\Seeders;

use App\Models\SubdomainRequest;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Demo data for a developer's own computer. Every account uses the password "password". */
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            $this->command?->error('The demo accounts have a public password, so they are only for local use.');

            return;
        }

        User::factory()->admin()->create(['name' => 'Local Admin', 'email' => 'admin@example.com']);

        $ayesha = User::factory()->create(['name' => 'Ayesha Khan', 'email' => 'ayesha@example.com', 'phone' => '+92 300 0000000']);
        SubdomainRequest::factory()->for($ayesha)->create([
            'subdomain' => 'khan-bakery',
            'purpose' => 'A page for my home bakery with the menu, prices and a WhatsApp button for orders.',
        ]);

        $bilal = User::factory()->create(['name' => 'Bilal Ahmed', 'email' => 'bilal@example.com']);
        SubdomainRequest::factory()->for($bilal)->create([
            'subdomain' => 'bilal-tutor',
            'purpose' => 'Maths tuition for classes 8 to 10. I want to show my timings and fees.',
        ]);
    }
}
