<?php

namespace App\Models;

use App\Services\Dns\DomainAuthenticationChecker;
use App\Support\DmarcRecord;
use App\Support\MailProvider;
use Database\Factories\DomainFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Domain extends Model
{
    /** @use HasFactory<DomainFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'organisation_id', 'fqdn', 'is_active', 'notes',
        'dmarc_status', 'dmarc_record', 'dmarc_report_authorizations', 'spf_status', 'spf_record', 'spf_lookup_count',
        'dkim_status', 'dkim_selector', 'dkim_record', 'dkim_selectors', 'dkim_manual_selectors', 'mail_provider', 'dkim_expected_selectors', 'dns_checked_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'dmarc_report_authorizations' => 'array',
        'dkim_selectors' => 'array',
        'dkim_manual_selectors' => 'array',
        'mail_provider' => MailProvider::class,
        'dkim_expected_selectors' => 'array',
        'dns_checked_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Every DKIM selector whose DNS record existed at the last check. Falls back
     * to the single selector stored before all of them were tracked.
     *
     * @return list<array{selector: string, record: ?string}>
     */
    public function configuredDkimSelectors(): array
    {
        if ($this->dkim_selectors !== null) {
            return $this->dkim_selectors;
        }

        if ($this->dkim_status === 'valid' && $this->dkim_selector) {
            return [['selector' => $this->dkim_selector, 'record' => $this->dkim_record]];
        }

        return [];
    }

    /**
     * Selectors added by hand, for mail that hasn't shown up in reports
     * yet. Each DNS check looks them up like the selectors seen in reports.
     *
     * @return list<string>
     */
    public function manualDkimSelectors(): array
    {
        return $this->dkim_manual_selectors ?? [];
    }

    /**
     * The DKIM selectors the mail provider detected from the MX records signs
     * with, and whether each one's record was found at the last check. A
     * missing selector that already is a CNAME carries its target: the DNS
     * side is done and DKIM signing only needs turning on at the provider.
     *
     * @return list<array{selector: string, found: bool, cname?: string}>
     */
    public function expectedDkimSelectors(): array
    {
        return $this->dkim_expected_selectors ?? [];
    }

    /**
     * Expected selectors with neither a key nor a CNAME to the provider. One
     * that is a CNAME without a key is not missing: providers that rotate
     * keys (Microsoft 365, Proton Mail) only publish the keys in use, so
     * the other one is a standby while DKIM works, and while it does not,
     * the domain is reported as DKIM missing instead.
     *
     * @return list<string>
     */
    public function missingExpectedDkimSelectors(): array
    {
        return array_column(array_filter($this->expectedDkimSelectors(), fn (array $expected) => ! $expected['found'] && ! isset($expected['cname'])), 'selector');
    }

    /**
     * An expected selector that is a CNAME to the provider without a
     * published key, while another selector's key is live: the provider's
     * standby key for its next rotation.
     *
     * @param  array{selector: string, found: bool, cname?: string}  $expected
     */
    public function isStandbyDkimSelector(array $expected): bool
    {
        return ! $expected['found'] && isset($expected['cname']) && $this->dkim_status === 'valid';
    }

    /**
     * The Dashboard filtered on this domain. The organisation is passed along
     * because the Dashboard only lists the selected organisation's domains.
     */
    public function dashboardUrl(): string
    {
        return route('dashboard', array_filter([
            'organisation' => $this->organisation_id,
            'domain' => $this->id,
        ]));
    }

    public function spfRecordTooLong(): bool
    {
        return strlen((string) $this->spf_record) > DomainAuthenticationChecker::SPF_MAX_RECOMMENDED_LENGTH;
    }

    /**
     * @return array<string, string>
     */
    public function dmarcTags(): array
    {
        return DmarcRecord::parse($this->dmarc_record);
    }

    /**
     * The published DMARC policy (none, quarantine or reject), or null
     * without a usable DMARC record.
     */
    public function dmarcPolicy(): ?string
    {
        $policy = $this->dmarcTags()['p'] ?? null;

        return in_array($policy, ['none', 'quarantine', 'reject'], true) ? $policy : null;
    }

    /**
     * Whether the DMARC record sends aggregate reports to this tool's
     * mailbox or one of its active ingestion mailboxes; null when the
     * report address isn't configured.
     */
    public function reportsToThisTool(): ?bool
    {
        $ruaAddress = strtolower(trim((string) config('dmarc.rua_address')));

        if ($ruaAddress === '') {
            return null;
        }

        $recordAddresses = DmarcRecord::addresses($this->dmarcTags()['rua'] ?? null);

        if (in_array($ruaAddress, $recordAddresses, true)) {
            return true;
        }

        return array_intersect($recordAddresses, self::ingestionAddresses()) !== [];
    }

    /**
     * The DMARC record to publish so aggregate reports reach this app: the
     * current record (or p=none without one) with DMARC_RUA_ADDRESS added
     * to its rua tag; null when that address isn't configured.
     */
    public function recommendedDmarcRecord(): ?string
    {
        $ruaAddress = strtolower(trim((string) config('dmarc.rua_address')));

        if ($ruaAddress === '') {
            return null;
        }

        $tags = $this->dmarcTags();
        $addresses = DmarcRecord::addresses($tags['rua'] ?? null);

        if (! in_array($ruaAddress, $addresses, true)) {
            $addresses[] = $ruaAddress;
        }

        return DmarcRecord::build([
            ...$tags,
            'p' => $this->dmarcPolicy() ?? 'none',
            'rua' => DmarcRecord::uriList($addresses),
        ]);
    }

    /**
     * Lowercased addresses of the active mailboxes reports are ingested from,
     * memoised for the request so domain lists query them only once.
     *
     * @return list<string>
     */
    public static function ingestionAddresses(): array
    {
        return once(fn () => ImapAccount::query()->where('is_active', true)->pluck('username')
            ->merge(Microsoft365MailAccount::query()->where('is_active', true)->pluck('mailbox'))
            ->map(fn (?string $address) => strtolower(trim((string) $address)))
            ->filter(fn (string $address) => str_contains($address, '@'))
            ->unique()
            ->values()
            ->all());
    }

    /**
     * The "v=DMARC1" records other domains must publish before providers
     * send this domain's reports there (RFC 7489 §7.1), as found at the last
     * DNS check. in_record is false for this app's own report address when
     * the domain's DMARC record doesn't list it yet.
     *
     * @return list<array{report_domain: string, host: string, authorized: bool, in_record: bool}>
     */
    public function reportAuthorizations(): array
    {
        return $this->dmarc_report_authorizations ?? [];
    }

    /**
     * @return list<array{report_domain: string, host: string, authorized: bool, in_record: bool}>
     */
    public function missingReportAuthorizations(): array
    {
        return array_values(array_filter($this->reportAuthorizations(), fn (array $authorization) => ! $authorization['authorized']));
    }

    /**
     * Missing authorizations that actually stop reports reaching this app:
     * those for a report domain one of the ingestion mailboxes (or the
     * configured report address) lives on and that the DMARC record lists.
     * Third-party report destinations (other DMARC services) are the domain
     * owner's business and not flagged.
     *
     * @return list<array{report_domain: string, host: string, authorized: bool, in_record: bool}>
     */
    public function missingIngestionReportAuthorizations(): array
    {
        $ingestionDomains = collect([...static::ingestionAddresses(), strtolower(trim((string) config('dmarc.rua_address')))])
            ->filter(fn (string $address) => str_contains($address, '@'))
            ->map(fn (string $address) => rtrim(substr(strrchr($address, '@'), 1), '.'))
            ->unique()
            ->all();

        return array_values(array_filter(
            $this->missingReportAuthorizations(),
            fn (array $authorization) => $authorization['in_record'] && in_array(strtolower($authorization['report_domain']), $ingestionDomains, true),
        ));
    }

    public function organisation()
    {
        return $this->belongsTo(Organisation::class);
    }

    public function imapAccounts()
    {
        return $this->belongsToMany(ImapAccount::class, 'imap_account_domain');
    }

    public function aggregateReports()
    {
        return $this->hasMany(AggregateReport::class);
    }

    public function forensicReports()
    {
        return $this->hasMany(ForensicReport::class);
    }

    /**
     * The DMARC and SPF records this domain published before, newest first.
     */
    public function recordHistories()
    {
        return $this->hasMany(DomainRecordHistory::class)->latest()->latest('id');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $organisationIds = $user->scopedOrganisationIds();

        if ($organisationIds === null) {
            return $query;
        }

        return $query->whereIn('organisation_id', $organisationIds);
    }
}
