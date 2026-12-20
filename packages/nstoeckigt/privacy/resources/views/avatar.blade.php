{{--
    SPDX-FileCopyrightText: 2026 Nico Stöckigt <nico@nstoeckigt.de>
    SPDX-License-Identifier: LGPL-3.0-or-later WITH LicenseRef-froxlor-Extension-Package-Exception

    Part of nstoeckigt/froxlor-privacy, an unofficial froxlor extension package of the fork
    https://github.com/nstoeckigt/froxlor (not by the froxlor Team). Built only from the
    <x-ui::…> components of froxlor/ui (public API).
--}}<x-ui::auth-layout>
    <x-ui::main>
        <x-ui::heading>
            <div>
                <x-ui::title>{{ trans('nstoeckigt-privacy::generic.title') }}</x-ui::title>
            </div>

            <x-slot name="actions">
                <x-ui::button as="a" href="{{ route('profile.edit') }}" variant="secondary">
                    {{ trans('nstoeckigt-privacy::generic.back') }}
                </x-ui::button>
            </x-slot>
        </x-ui::heading>

        <x-ui::alert.status class="mb-6" :status="session('status')" />

        <x-ui::card>
            <x-ui::card.content class="py-6 space-y-4">
                <p>
                    @if($consentedAt)
                        {{ trans('nstoeckigt-privacy::generic.state_on', ['date' => $consentedAt->isoFormat('LLL')]) }}
                    @else
                        {{ trans('nstoeckigt-privacy::generic.state_off') }}
                    @endif
                </p>

                <x-ui::alert variant="info" id="gravatar-privacy-notice">
                    <x-ui::icon name="info"/>
                    <x-ui::alert.title>{{ trans('nstoeckigt-privacy::generic.notice_title') }}</x-ui::alert.title>
                    <x-ui::alert.description>
                        <p>{{ trans('nstoeckigt-privacy::generic.notice') }}</p>
                        <p class="mt-2">{{ trans('nstoeckigt-privacy::generic.notice_voluntary') }}</p>
                    </x-ui::alert.description>
                </x-ui::alert>

                <form method="POST" action="{{ route('nstoeckigt-privacy.avatar.update') }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    @if($consentedAt)
                        <input type="hidden" name="gravatar" value="0">
                        <x-ui::button>{{ trans('nstoeckigt-privacy::generic.disable') }}</x-ui::button>
                    @else
                        <input type="hidden" name="gravatar" value="1">
                        <div>
                            <x-ui::input.checkbox name="consent" value="1" required
                                :label="trans('nstoeckigt-privacy::generic.consent')" />
                            <x-ui::input.error :messages="$errors->get('consent')" class="mt-2" />
                        </div>
                        <x-ui::button>{{ trans('nstoeckigt-privacy::generic.enable') }}</x-ui::button>
                    @endif
                </form>
            </x-ui::card.content>
        </x-ui::card>
    </x-ui::main>
</x-ui::auth-layout>
