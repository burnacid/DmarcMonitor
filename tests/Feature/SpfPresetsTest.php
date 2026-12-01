<?php

namespace Tests\Feature;

use App\Models\SpfPreset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class SpfPresetsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admins_can_open_the_tab(): void
    {
        $this->actingAs(User::factory()->editor()->create())->get(route('admin.settings', ['tab' => 'spf-presets']))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('admin.settings', ['tab' => 'spf-presets']))
            ->assertOk()
            ->assertSee('include:spf.protection.outlook.com');
    }

    public function test_admin_can_add_edit_and_delete_a_preset(): void
    {
        Volt::actingAs(User::factory()->create())->test('admin.spf-presets')
            ->call('create')
            ->set('label', 'Acme Mail')
            ->set('mechanisms', "  INCLUDE:_spf.Acme.test \n ip4:203.0.113.0/24  exists:%{I}._spf.acme.test ")
            ->call('save')
            ->assertHasNoErrors();

        $preset = SpfPreset::where('label', 'Acme Mail')->firstOrFail();
        $this->assertSame('include:_spf.acme.test ip4:203.0.113.0/24 exists:%{I}._spf.acme.test', $preset->mechanisms);

        Volt::actingAs(User::factory()->create())->test('admin.spf-presets')
            ->call('edit', $preset->id)
            ->set('mechanisms', 'include:mail.acme.test')
            ->call('save')
            ->assertHasNoErrors()
            ->call('delete', $preset->id);

        $this->assertDatabaseMissing('spf_presets', ['label' => 'Acme Mail']);
    }

    public function test_invalid_mechanisms_and_duplicate_labels_are_rejected(): void
    {
        $component = Volt::actingAs(User::factory()->create())->test('admin.spf-presets')->set('label', 'Acme Mail');

        foreach (['-all', 'redirect=_spf.acme.test', 'ip4:2001:db8::1', 'include:', 'include:not_a_domain', 'v=spf1 include:acme.test'] as $mechanisms) {
            $component->set('mechanisms', $mechanisms)->call('save')->assertHasErrors('mechanisms');
        }

        $component->set('label', 'Microsoft 365')->set('mechanisms', 'include:acme.test')->call('save')->assertHasErrors('label');

        $this->assertDatabaseMissing('spf_presets', ['mechanisms' => 'include:acme.test']);
    }
}
