<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component
{
    //
}; ?>

<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-100 leading-tight">{{ __('Help: DMARC, SPF & DKIM') }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-[100rem] mx-auto sm:px-6 lg:px-8 space-y-6">
            <a href="{{ route('help.index') }}" wire:navigate class="inline-flex items-center gap-1 text-sm text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300">
                &larr; {{ __('Back to Help') }}
            </a>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 space-y-4 text-sm text-gray-600 dark:text-gray-300">
                <h3 id="what-these-mechanisms-do" class="text-base font-medium text-gray-900 dark:text-gray-100">{{ __('What these mechanisms do') }}</h3>
                <p>
                    {{ __('SPF, DKIM and DMARC exist to stop other people from sending email that pretends to come from your domain. Mailbox providers check them on every message and use the result to decide whether to deliver it, flag it as spam, or reject it.') }}
                </p>

                <dl class="space-y-4">
                    <div>
                        <dt class="font-medium text-gray-900 dark:text-gray-100">SPF ({{ __('Sender Policy Framework') }})</dt>
                        <dd class="mt-1">{{ __('A DNS TXT record listing which mail servers are allowed to send email for your domain. The receiving server checks the IP address the message actually came from against this list.') }}</dd>
                    </div>
                    <div>
                        <dt class="font-medium text-gray-900 dark:text-gray-100">DKIM ({{ __('DomainKeys Identified Mail') }})</dt>
                        <dd class="mt-1">{{ __('Your mail server cryptographically signs outgoing messages. The public key needed to verify that signature is published in DNS at a "selector" address, e.g. selector._domainkey.yourdomain.com. The receiving server fetches that key and checks the signature.') }}</dd>
                    </div>
                    <div>
                        <dt class="font-medium text-gray-900 dark:text-gray-100">DMARC ({{ __('Domain-based Message Authentication, Reporting & Conformance') }})</dt>
                        <dd class="mt-1">{{ __('A policy record that tells receivers what to do when a message fails SPF and DKIM (none / quarantine / reject), and where to send aggregate and forensic reports about the mail they see claiming to be from your domain. This app exists to collect and make sense of those reports.') }}</dd>
                    </div>
                </dl>
            </div>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 space-y-4 text-sm text-gray-600 dark:text-gray-300">
                <h3 id="status-badges" class="text-base font-medium text-gray-900 dark:text-gray-100">{{ __('Status badges on the Domains page') }}</h3>
                <p>{{ __('Each domain shows a status badge for DMARC, SPF and DKIM, based on the most recent DNS check (use the "Recheck" button to refresh it):') }}</p>
                <ul class="space-y-2">
                    <li class="flex items-start gap-2">
                        <span class="mt-0.5 inline-flex items-center rounded-full bg-green-100 dark:bg-green-900 px-2 py-0.5 text-xs font-medium text-green-800 dark:text-green-200 shrink-0">{{ __('Valid') }}</span>
                        <span>{{ __('A record was found in DNS and it looks correctly configured.') }}</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="mt-0.5 inline-flex items-center rounded-full bg-amber-100 dark:bg-amber-900 px-2 py-0.5 text-xs font-medium text-amber-800 dark:text-amber-200 shrink-0">{{ __('Weak') }}</span>
                        <span>{{ __('A record exists but is not very protective — most commonly a DMARC record with p=none, which only monitors and does not tell receivers to quarantine or reject failing mail.') }}</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="mt-0.5 inline-flex items-center rounded-full bg-gray-100 dark:bg-gray-700 px-2 py-0.5 text-xs font-medium text-gray-600 dark:text-gray-300 shrink-0">{{ __('Missing') }}</span>
                        <span>{{ __('No record was found in DNS for this mechanism.') }}</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="mt-0.5 inline-flex items-center rounded-full bg-red-100 dark:bg-red-900 px-2 py-0.5 text-xs font-medium text-red-800 dark:text-red-200 shrink-0">{{ __('Too many lookups') }}</span>
                        <span>{{ __('The SPF record needs more than :max DNS lookups (include, a, mx, ptr, exists and redirect, counted through nested includes). Receivers then return a permanent error and SPF fails for all mail.', ['max' => \App\Services\Dns\DomainAuthenticationChecker::SPF_MAX_LOOKUPS]) }}</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="mt-0.5 inline-flex items-center rounded-full bg-red-100 dark:bg-red-900 px-2 py-0.5 text-xs font-medium text-red-800 dark:text-red-200 shrink-0">{{ __('Broken split') }}</span>
                        <span>{{ __('A TXT string holds at most 255 characters, so a longer SPF record is split into several strings. Receivers join them without adding spaces; when a string ends right before the next term starts (e.g. "…include:a.example" "include:b.example"), the two terms are glued together and SPF fails for all mail.') }}</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="mt-0.5 inline-flex items-center rounded-full bg-amber-100 dark:bg-amber-900 px-2 py-0.5 text-xs font-medium text-amber-800 dark:text-amber-200 shrink-0">{{ __('Unknown') }}</span>
                        <span>{{ __('For DKIM specifically: no selector has been seen yet, so we don\'t know where to look in DNS. Once an aggregate report mentions a selector for this domain, a DNS lookup for it becomes possible.') }}</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="mt-0.5 inline-flex items-center rounded-full bg-gray-100 dark:bg-gray-700 px-2 py-0.5 text-xs font-medium text-gray-400 dark:text-gray-500 shrink-0">{{ __('Not checked') }}</span>
                        <span>{{ __('This domain has never had a DNS check run.') }}</span>
                    </li>
                </ul>
                <p>{{ __('When a DNS check finds that the DMARC or SPF record has changed or been removed, the old record is kept. Expand a domain and open "Previous records" under the current one to see them, each with the date it was replaced. They are deleted after the data retention period (DATA_RETENTION_DAYS).') }}</p>
            </div>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 space-y-4 text-sm text-gray-600 dark:text-gray-300">
                <h3 id="spf-editor" class="text-base font-medium text-gray-900 dark:text-gray-100">{{ __('The SPF editor') }}</h3>
                <p>{{ __('Expand a domain and click "SPF editor" (or "Fix lookups" when the record needs too many) to build or change its SPF record. Each term shows how many DNS lookups it costs, including the includes nested inside it, and the total is checked against the limit of :max as you type.', ['max' => \App\Services\Dns\DomainAuthenticationChecker::SPF_MAX_LOOKUPS]) }}</p>
                <p>{{ __('Add terms one at a time (include, ip4, ip6, a, mx or exists), or click a service under "Add a service" to add the mechanisms it needs. Admins manage those services under Settings > SPF Presets.') }}</p>
                <p>{{ __('Suggestions offer a complete replacement record: removing duplicate, broken or ptr terms, removing includes that none of the source IPs in the last 90 days of aggregate reports belongs to, and flattening includes into the ip4/ip6 ranges they resolve to now. Flattened ranges are a snapshot: providers change their addresses, so recheck a flattened record regularly. Nothing is changed in DNS; copy the record and publish it yourself.') }}</p>
            </div>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 space-y-4 text-sm text-gray-600 dark:text-gray-300">
                <h3 id="dkim-selectors" class="text-base font-medium text-gray-900 dark:text-gray-100">{{ __('DKIM selectors, and the "Configured" badge') }}</h3>
                <p>
                    {{ __('Because a DKIM key lives at selector._domainkey.yourdomain.com, you first need to know which selector name to look up. Expand a domain on the Domains page to see a "Selectors seen in reports" list — every selector name that has actually shown up in aggregate reports for that domain, with pass/fail counts and when it was last seen.') }}
                </p>
                <p>
                    {{ __('Every selector marked "Configured" has a DKIM record published in your DNS. On each DNS check, every selector seen in reports is looked up again: those whose record exists are marked Configured, and a selector whose record has been removed loses the badge. A domain can have several, for example when it sends through more than one mail platform, or while a key is being rotated.') }}
                </p>
                <p>
                    {{ __('If you know a selector that hasn\'t shown up in reports yet, for example for a new mail platform or a domain that sends little mail, add it under "Added by hand". It is checked right away and on every later DNS check, like the selectors seen in reports.') }}
                </p>
                <p>
                    {{ __('Some mail providers rotate between several selectors: Microsoft 365 uses selector1 and selector2, Proton Mail uses protonmail, protonmail2 and protonmail3. Every selector needs a CNAME in your DNS, but the provider only publishes the keys it is currently using. While DKIM works, a selector whose CNAME is in place but has no key yet is shown as "Standby" and is not reported as a problem.') }}
                </p>
                <p>
                    {{ __('It is completely normal to see other, unfamiliar selectors in that list with 0 passes and every message failing. Spammers who forge your domain in the From header often invent a random-looking selector name (or reuse one from elsewhere); since it was never published in your DNS, DKIM fails for that mail. That is expected and does not indicate a problem with your own setup — it is exactly the kind of abuse DMARC reporting is meant to surface.') }}
                </p>
            </div>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 space-y-4 text-sm text-gray-600 dark:text-gray-300">
                <h3 id="moving-to-enforcement" class="text-base font-medium text-gray-900 dark:text-gray-100">{{ __('Moving to enforcement') }}</h3>
                <p>
                    {{ __('A DMARC policy of p=none only monitors: spoofed mail is still delivered. The goal is p=reject, reached in steps (none → quarantine → reject, optionally raising pct along the way) so legitimate senders that aren\'t set up yet are found before their mail is blocked.') }}
                </p>
                <p>
                    {{ __('The Policy column on the Domains page shows each domain\'s published policy and whether it is ready for the next step. Expand a domain to see the checklist, judged on the last :window days:', ['window' => \App\Services\Analytics\DomainHealthService::READINESS_WINDOW_DAYS]) }}
                </p>
                <ul class="list-disc pl-5 space-y-1">
                    <li>{{ __('at least :days days of reports, and at least :messages messages;', ['days' => \App\Services\Analytics\DomainHealthService::READINESS_MIN_HISTORY_DAYS, 'messages' => \App\Services\Analytics\DomainHealthService::READINESS_MIN_MESSAGES]) }}</li>
                    <li>{{ __('a DMARC pass rate of at least :quarantine% before quarantine, and :reject% before reject;', ['quarantine' => \App\Services\Analytics\DomainHealthService::READINESS_PASS_FOR_QUARANTINE, 'reject' => \App\Services\Analytics\DomainHealthService::READINESS_PASS_FOR_REJECT]) }}</li>
                    <li>{{ __('a published SPF record and a DKIM key found for a selector seen in reports.') }}</li>
                </ul>
                <p>
                    {{ __('Forwarded mail and mailing lists often fail DMARC through no fault of your own, so check the failing sources on the Dashboard before tightening the policy even when the checklist is green.') }}
                </p>
                <p>
                    {{ __('The "Generate record" button builds the DMARC TXT record to publish, keeping any report addresses already in it and adding this app\'s (DMARC_RUA_ADDRESS). When reports go to an address on a different domain than the one being monitored, mailbox providers only send them if that other domain authorises it with a TXT record "v=DMARC1" at <monitored domain>._report._dmarc.<report domain>. The generator shows that record too; without it, reports silently never arrive. Every DNS check looks these records up: a missing one flags the domain with "Report authorisation missing", and the Domains page can export every missing record as a zone file or CSV, grouped by the domain they must be published in. This app\'s own report address is included even before a client\'s record lists it, so the records can be published ahead of the switch. A second export lists the DMARC record to publish for every active domain whose reports don\'t reach this app yet (no DMARC record, or a rua tag without this app\'s address): the current record with DMARC_RUA_ADDRESS added, or p=none when there is no record.') }}
                </p>
            </div>

            <x-help.topic-nav current="dns-authentication" />
        </div>
    </div>
</div>
