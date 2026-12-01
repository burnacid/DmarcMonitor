<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations, starting with the services the SPF editor offered
     * before its presets became configurable.
     */
    public function up(): void
    {
        Schema::create('spf_presets', function (Blueprint $table) {
            $table->id();
            $table->string('label')->unique();
            $table->string('mechanisms', 500);
            $table->timestamps();
        });

        $now = now();

        DB::table('spf_presets')->insert(array_map(fn (array $preset) => [...$preset, 'created_at' => $now, 'updated_at' => $now], [
            ['label' => 'Microsoft 365', 'mechanisms' => 'include:spf.protection.outlook.com'],
            ['label' => 'Google Workspace', 'mechanisms' => 'include:_spf.google.com'],
            ['label' => 'Mailchimp', 'mechanisms' => 'include:servers.mcsv.net'],
            ['label' => 'SendGrid', 'mechanisms' => 'include:sendgrid.net'],
            ['label' => 'Amazon SES', 'mechanisms' => 'include:amazonses.com'],
            ['label' => 'Mailgun', 'mechanisms' => 'include:mailgun.org'],
        ]));
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spf_presets');
    }
};
