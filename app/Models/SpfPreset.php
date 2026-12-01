<?php

namespace App\Models;

use App\Support\SpfRecord;
use Database\Factories\SpfPresetFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A sending service the SPF editor offers as a one-click "Add a service"
 * button, with the mechanisms it adds (e.g. "include:_spf.google.com").
 * Managed under Settings > SPF Presets.
 */
class SpfPreset extends Model
{
    /** @use HasFactory<SpfPresetFactory> */
    use HasFactory;

    protected $fillable = ['label', 'mechanisms'];

    /**
     * The preset's mechanisms as terms, ready to add to a record.
     *
     * @return list<array{qualifier: string, name: string, argument: string}>
     */
    public function terms(): array
    {
        return SpfRecord::parse($this->mechanisms);
    }
}
