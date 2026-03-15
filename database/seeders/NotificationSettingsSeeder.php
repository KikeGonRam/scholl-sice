<?php

namespace Database\Seeders;

use App\Models\School;
use App\Models\SchoolNotificationSetting;
use Illuminate\Database\Seeder;

class NotificationSettingsSeeder extends Seeder
{
    public function run(): void
    {
        School::all()->each(function (School $school) {
            SchoolNotificationSetting::firstOrCreate(
                ['school_id' => $school->id],
                ['admin_email' => $school->email]
            );
        });

        $this->command->info(
            '✅ Configuración de notificaciones aplicada.'
        );
    }
}
