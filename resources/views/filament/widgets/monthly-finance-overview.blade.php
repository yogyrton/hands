@php($s = $this->summary())
@php($prev = $this->previousSummary())
@php($panel = 'background:rgba(120,120,120,.08); border:1px solid rgba(120,120,120,.22); border-radius:.75rem;')
@php($rowBorder = 'border-top:1px solid rgba(120,120,120,.18);')

<x-filament-widgets::widget>
    <x-filament::section>
        {{-- Переключатель месяца --}}
        <div style="display:flex; align-items:center; flex-wrap:wrap; gap:.6rem 1rem; margin-bottom:1.25rem;">
            <div style="display:inline-flex; gap:.4rem;">
                <x-filament::button size="sm" color="gray" wire:click="prevMonth">‹ Предыдущий</x-filament::button>
                <x-filament::button size="sm" :color="$this->isCurrentMonth() ? 'primary' : 'gray'" wire:click="currentMonth">Текущий</x-filament::button>
                <x-filament::button size="sm" color="gray" wire:click="nextMonth">Следующий ›</x-filament::button>
            </div>
            <div style="font-size:1.2rem; font-weight:700; letter-spacing:.01em;">{{ $s->label }}</div>
        </div>

        {{-- Три ключевые цифры --}}
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(13rem, 1fr)); gap:1rem;">
            {{-- Прибыль --}}
            <div style="{{ $panel }} padding:1rem 1.1rem; position:relative; overflow:hidden;">
                <div style="position:absolute; inset:0 auto 0 0; width:4px; background:{{ $s->profit >= 0 ? '#22c55e' : '#ef4444' }};"></div>
                <div style="font-size:.78rem; opacity:.6; text-transform:uppercase; letter-spacing:.04em;">Прибыль за месяц</div>
                <div style="font-size:2rem; font-weight:800; line-height:1.15; margin-top:.3rem; color:{{ $s->profit >= 0 ? '#22c55e' : '#ef4444' }};">
                    {{ $this->money($s->profit) }} р
                </div>
                <div style="font-size:.78rem; opacity:.55; margin-top:.4rem;">выручка − зарплата − расходы</div>
                @php($dp = $this->changeText($s->profit, $prev->profit))
                <div style="font-size:.78rem; margin-top:.35rem; color:{{ $dp['up'] ? '#22c55e' : '#ef4444' }};">
                    {{ $dp['up'] ? '▲' : '▼' }} {{ $dp['text'] }}
                    <span style="opacity:.6;">к {{ $prev->label }} ({{ $this->money($prev->profit) }} р)</span>
                </div>
            </div>

            {{-- Выручка --}}
            <div style="{{ $panel }} padding:1rem 1.1rem;">
                <div style="font-size:.78rem; opacity:.6; text-transform:uppercase; letter-spacing:.04em;">Выручка (все деньги)</div>
                <div style="font-size:1.6rem; font-weight:700; margin-top:.3rem;">{{ $this->money($s->revenue) }} р</div>
                <div style="font-size:.78rem; opacity:.55; margin-top:.4rem;">визиты по кассе {{ $this->money($s->revenue_visits) }} + сертификаты {{ $this->money($s->revenue_certs) }}</div>
                @php($dr = $this->changeText($s->revenue, $prev->revenue))
                <div style="font-size:.78rem; margin-top:.35rem; color:{{ $dr['up'] ? '#22c55e' : '#ef4444' }};">
                    {{ $dr['up'] ? '▲' : '▼' }} {{ $dr['text'] }}
                    <span style="opacity:.6;">к {{ $prev->label }} ({{ $this->money($prev->revenue) }} р)</span>
                </div>
            </div>

            {{-- Все траты --}}
            <div style="{{ $panel }} padding:1rem 1.1rem;">
                <div style="font-size:.78rem; opacity:.6; text-transform:uppercase; letter-spacing:.04em;">Все траты за месяц</div>
                <div style="font-size:1.6rem; font-weight:700; margin-top:.3rem;">{{ $this->money($s->costs_total) }} р</div>
                <div style="font-size:.78rem; opacity:.55; margin-top:.4rem;">зарплата {{ $this->money($s->salary_total) }} + постоянные {{ $this->money($s->fixed_total) }}</div>
            </div>
        </div>

        {{-- Вариант «½ сертификатов»: для сравнения с рядом выше --}}
        @php($h = $s->half)
        @php($ph = $prev->half)
        @php($onDate = $this->isCurrentMonth() ? '' : ' (на сегодня)')
        <div style="font-size:.78rem; opacity:.6; margin:1.1rem 0 .5rem;">Вариант: с сертификата в прибыль сразу половина, вторая половина — мастерам за будущие визиты</div>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(13rem, 1fr)); gap:1rem;">
            {{-- Прибыль (½ сертификатов) --}}
            <div style="{{ $panel }} padding:1rem 1.1rem; position:relative; overflow:hidden;">
                <div style="position:absolute; inset:0 auto 0 0; width:4px; background:{{ $h->profit >= 0 ? '#22c55e' : '#ef4444' }};"></div>
                <div style="font-size:.78rem; opacity:.6; text-transform:uppercase; letter-spacing:.04em;">Прибыль за месяц</div>
                <div style="font-size:2rem; font-weight:800; line-height:1.15; margin-top:.3rem; color:{{ $h->profit >= 0 ? '#22c55e' : '#ef4444' }};">
                    {{ $this->money($h->profit) }} р
                </div>
                <div style="font-size:.78rem; opacity:.55; margin-top:.4rem; line-height:1.5;">
                    касса {{ $this->money($s->revenue_visits) }}<br>
                    + ½ сертификатов {{ $this->money($h->certs) }} <span style="opacity:.8;">(из {{ $this->money($s->revenue_certs) }})</span><br>
                    − зарплата {{ $this->money($h->salary) }} <span style="opacity:.8;">(без визитов по сертификатам)</span><br>
                    @if($h->cert_salary > 0)
                        <span style="color:#f59e0b; opacity:1;">зп по сертификатам {{ $this->money($h->cert_salary) }} (из отложенных)</span><br>
                    @endif
                    − постоянные {{ $this->money($s->fixed_total) }}
                </div>
                @php($dh = $this->changeText($h->profit, $ph->profit))
                <div style="font-size:.78rem; margin-top:.35rem; color:{{ $dh['up'] ? '#22c55e' : '#ef4444' }};">
                    {{ $dh['up'] ? '▲' : '▼' }} {{ $dh['text'] }}
                    <span style="opacity:.6;">к {{ $prev->label }} ({{ $this->money($ph->profit) }} р)</span>
                </div>
            </div>

            {{-- Выручка --}}
            <div style="{{ $panel }} padding:1rem 1.1rem;">
                <div style="font-size:.78rem; opacity:.6; text-transform:uppercase; letter-spacing:.04em;">Выручка (все деньги)</div>
                <div style="font-size:1.6rem; font-weight:700; margin-top:.3rem;">{{ $this->money($s->revenue) }} р</div>
                <div style="font-size:.78rem; opacity:.55; margin-top:.4rem;">визиты по кассе {{ $this->money($s->revenue_visits) }} + сертификаты {{ $this->money($s->revenue_certs) }}</div>
            </div>

            {{-- Траты --}}
            <div style="{{ $panel }} padding:1rem 1.1rem;">
                <div style="font-size:.78rem; opacity:.6; text-transform:uppercase; letter-spacing:.04em;">Траты за месяц</div>
                <div style="font-size:1.6rem; font-weight:700; margin-top:.3rem;">{{ $this->money($h->costs) }} р</div>
                <div style="font-size:.78rem; opacity:.55; margin-top:.4rem;">зарплата {{ $this->money($h->salary) }} + постоянные {{ $this->money($s->fixed_total) }}</div>
                @if($h->cert_salary > 0)
                    <div style="font-size:.78rem; margin-top:.35rem; color:#f59e0b;">вся зарплата {{ $this->money($s->salary_total) }}, из них {{ $this->money($h->cert_salary) }} за визиты по сертификатам — в траты месяца не входят: эти деньги отложены заранее, при продаже сертификатов</div>
                @endif
            </div>

            {{-- Сертификаты: отхожено за месяц и осталось --}}
            @php($obligations = $this->outstandingCerts())
            @php($row = 'font-size:.85rem; display:flex; justify-content:space-between; gap:.75rem;')
            <div style="{{ $panel }} padding:1rem 1.1rem;">
                <div style="font-size:.78rem; opacity:.6; text-transform:uppercase; letter-spacing:.04em;">Сертификаты</div>

                <div style="{{ $row }} margin-top:.55rem;">
                    <span style="opacity:.7;">отхожено за месяц</span><b>{{ $this->money($h->cert_covered) }} р</b>
                </div>
                <div style="{{ $row }} margin-top:.2rem; color:#f59e0b;">
                    <span>мастерам зп</span><b>{{ $this->money($h->cert_salary) }} р</b>
                </div>

                <div style="{{ $row }} margin-top:.7rem; padding-top:.6rem; {{ $rowBorder }}">
                    <span style="opacity:.7;">осталось отходить{{ $onDate }}</span><b>{{ $this->money($obligations) }} р</b>
                </div>
                <div style="{{ $row }} margin-top:.2rem; opacity:.75;">
                    <span>долг мастерам</span><span>{{ $this->money(round($obligations / 2, 2)) }} р</span>
                </div>
            </div>
        </div>

        {{-- Итог за всё время по варианту «½ сертификатов» --}}
        @php($t = $this->totalSummary())
        @php($th = $t->half)
        <div style="font-size:.78rem; opacity:.6; margin:1.1rem 0 .5rem;">За всё время: {{ $t->label }} ({{ $t->months }} мес.), тот же расчёт. Июль 2026 не входит — месяц перехода</div>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(13rem, 1fr)); gap:1rem;">
            {{-- Прибыль за всё время --}}
            <div style="{{ $panel }} padding:1rem 1.1rem; position:relative; overflow:hidden;">
                <div style="position:absolute; inset:0 auto 0 0; width:4px; background:{{ $th->profit >= 0 ? '#22c55e' : '#ef4444' }};"></div>
                <div style="font-size:.78rem; opacity:.6; text-transform:uppercase; letter-spacing:.04em;">Прибыль за всё время</div>
                <div style="font-size:2rem; font-weight:800; line-height:1.15; margin-top:.3rem; color:{{ $th->profit >= 0 ? '#22c55e' : '#ef4444' }};">
                    {{ $this->money($th->profit) }} р
                </div>
                <div style="font-size:.78rem; opacity:.55; margin-top:.4rem; line-height:1.5;">
                    касса {{ $this->money($t->revenue_visits) }}<br>
                    + ½ сертификатов {{ $this->money($th->certs) }} <span style="opacity:.8;">(из {{ $this->money($t->revenue_certs) }})</span><br>
                    − зарплата {{ $this->money($th->salary) }} <span style="opacity:.8;">(без визитов по сертификатам)</span><br>
                    @if($th->cert_salary > 0)
                        <span style="color:#f59e0b; opacity:1;">зп по сертификатам {{ $this->money($th->cert_salary) }} (из отложенных)</span><br>
                    @endif
                    − постоянные {{ $this->money($t->fixed_total) }}
                </div>
                @if($t->months > 0)
                    <div style="font-size:.78rem; opacity:.55; margin-top:.35rem;">в среднем {{ $this->money(round($th->profit / $t->months, 2)) }} р в месяц</div>
                @endif
            </div>

            {{-- Выручка за всё время --}}
            <div style="{{ $panel }} padding:1rem 1.1rem;">
                <div style="font-size:.78rem; opacity:.6; text-transform:uppercase; letter-spacing:.04em;">Выручка (все деньги)</div>
                <div style="font-size:1.6rem; font-weight:700; margin-top:.3rem;">{{ $this->money($t->revenue) }} р</div>
                <div style="font-size:.78rem; opacity:.55; margin-top:.4rem;">визиты по кассе {{ $this->money($t->revenue_visits) }} + сертификаты {{ $this->money($t->revenue_certs) }}</div>
            </div>

            {{-- Траты за всё время --}}
            <div style="{{ $panel }} padding:1rem 1.1rem;">
                <div style="font-size:.78rem; opacity:.6; text-transform:uppercase; letter-spacing:.04em;">Траты за всё время</div>
                <div style="font-size:1.6rem; font-weight:700; margin-top:.3rem;">{{ $this->money($th->costs) }} р</div>
                <div style="font-size:.78rem; opacity:.55; margin-top:.4rem;">зарплата {{ $this->money($th->salary) }} + постоянные {{ $this->money($t->fixed_total) }}</div>
                @if($th->cert_salary > 0)
                    <div style="font-size:.78rem; margin-top:.35rem; color:#f59e0b;">вся зарплата {{ $this->money($t->salary_total) }}, из них {{ $this->money($th->cert_salary) }} за визиты по сертификатам — в траты не входят: эти деньги отложены заранее, при продаже сертификатов</div>
                @endif
            </div>

            {{-- Сертификаты за всё время --}}
            <div style="{{ $panel }} padding:1rem 1.1rem;">
                <div style="font-size:.78rem; opacity:.6; text-transform:uppercase; letter-spacing:.04em;">Сертификаты</div>
                <div style="{{ $row }} margin-top:.55rem;">
                    <span style="opacity:.7;">отхожено за всё время</span><b>{{ $this->money($th->cert_covered) }} р</b>
                </div>
                <div style="{{ $row }} margin-top:.2rem; color:#f59e0b;">
                    <span>мастерам зп</span><b>{{ $this->money($th->cert_salary) }} р</b>
                </div>
                <div style="{{ $row }} margin-top:.7rem; padding-top:.6rem; {{ $rowBorder }}">
                    <span style="opacity:.7;">осталось отходить</span><b>{{ $this->money($obligations) }} р</b>
                </div>
                <div style="{{ $row }} margin-top:.2rem; opacity:.75;">
                    <span>долг мастерам</span><span>{{ $this->money(round($obligations / 2, 2)) }} р</span>
                </div>
            </div>
        </div>

        {{-- Две колонки: зарплата мастеров и постоянные расходы --}}
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(18rem, 1fr)); gap:1rem; margin-top:1rem;">
            {{-- Зарплата мастеров --}}
            <div style="{{ $panel }} padding:.9rem 1.1rem;">
                <div style="font-size:.85rem; font-weight:700; margin-bottom:.5rem;">Зарплата мастеров <span style="opacity:.5; font-weight:400;">≈½ наработанного, с налогами</span></div>
                @forelse($s->masters as $m)
                    <div style="display:flex; justify-content:space-between; align-items:baseline; gap:1rem; font-size:.875rem; padding:.4rem 0; {{ $rowBorder }}">
                        <span>{{ $m->name }}@unless($m->active) <span style="opacity:.45;">(ушёл)</span>@endunless</span>
                        <span style="white-space:nowrap; text-align:right;">
                            <span style="opacity:.5; font-size:.8rem;">наработал {{ $this->money($m->earned) }}</span>
                            <b style="margin-left:.35rem;">{{ $this->money($m->cost) }} р</b>
                        </span>
                    </div>
                @empty
                    <div style="font-size:.85rem; opacity:.55; padding:.3rem 0;">Нет визитов за месяц.</div>
                @endforelse
                @if($s->masters->isNotEmpty())
                    <div style="display:flex; justify-content:space-between; gap:1rem; font-size:.9rem; padding:.55rem 0 .1rem; border-top:2px solid rgba(120,120,120,.3); font-weight:700;">
                        <span>Итого зарплата</span>
                        <span>{{ $this->money($s->salary_total) }} р</span>
                    </div>
                @endif
            </div>

            {{-- Постоянные расходы --}}
            <div style="{{ $panel }} padding:.9rem 1.1rem;">
                <div style="font-size:.85rem; font-weight:700; margin-bottom:.5rem;">Постоянные расходы</div>
                @foreach($s->fixed_lines as $line)
                    <div style="display:flex; justify-content:space-between; gap:1rem; font-size:.875rem; padding:.4rem 0; {{ $rowBorder }}">
                        <span>{{ $line['title'] }}</span>
                        <span style="white-space:nowrap;">{{ $this->money($line['amount']) }} р</span>
                    </div>
                @endforeach
                <div style="display:flex; justify-content:space-between; gap:1rem; font-size:.9rem; padding:.55rem 0 .1rem; border-top:2px solid rgba(120,120,120,.3); font-weight:700;">
                    <span>Итого постоянные</span>
                    <span>{{ $this->money($s->fixed_total) }} р</span>
                </div>
                <div style="font-size:.72rem; opacity:.5; margin-top:.5rem;">Меняются в «Настройки студии → Постоянные расходы».</div>
            </div>
        </div>
    </x-filament::section>

    {{-- Особые условия: визиты, где по кассе прошла не итоговая стоимость
         (бартер, бесплатно клиенту, оплата только доли мастера). Ровно на эту
         сумму выручка расходится с наработкой мастеров, поэтому показываем
         списком — но только если за месяц такие визиты были. --}}
    @if($s->special_terms->isNotEmpty())
        <x-filament::section style="margin-top:1rem;">
            <div style="display:flex; align-items:baseline; flex-wrap:wrap; gap:.4rem .75rem; margin-bottom:.85rem;">
                <span style="font-size:1rem; font-weight:700;">Особые условия · {{ $s->special_terms->count() }}</span>
                <span style="opacity:.5;">{{ $s->label }} · не прошло по кассе</span>
                <span style="margin-left:auto; font-size:1.1rem; font-weight:700; color:#f59e0b;">−{{ $this->money($this->specialTermsTotal()) }} р</span>
            </div>

            <div style="display:flex; flex-direction:column; gap:.5rem;">
                @foreach($s->special_terms as $visit)
                    <a href="{{ $this->visitUrl($visit->id) }}"
                       style="{{ $panel }} display:flex; align-items:baseline; flex-wrap:wrap; gap:.3rem .75rem; padding:.5rem .7rem; font-size:.82rem; text-decoration:none; color:inherit; transition:border-color .15s;"
                       onmouseover="this.style.borderColor='#f59e0b'" onmouseout="this.style.borderColor='rgba(120,120,120,.22)'">
                        <b style="white-space:nowrap;">{{ $visit->performed_at->format('d.m') }}</b>
                        <span style="white-space:nowrap;">{{ $visit->master }}</span>
                        <span style="opacity:.55;">{{ $visit->service }}</span>
                        <span style="opacity:.4; white-space:nowrap;">{{ $visit->payment_type->label() }}</span>
                        <span style="margin-left:auto; white-space:nowrap; text-align:right;">
                            <span style="opacity:.5;">стоимость {{ $this->money($visit->service_price) }} · по кассе {{ $this->money($visit->paid_amount) }}</span>
                            <b style="margin-left:.4rem; color:#f59e0b;">−{{ $this->money($visit->shortfall) }}</b>
                        </span>
                        @if($visit->reason !== '' || $visit->comment !== '')
                            <span style="flex-basis:100%; opacity:.55; font-size:.78rem;">
                                @if($visit->reason !== ''){{ $visit->reason }}@endif
                                @if($visit->reason !== '' && $visit->comment !== '') · @endif
                                @if($visit->comment !== ''){{ $visit->comment }}@endif
                            </span>
                        @endif
                    </a>
                @endforeach
            </div>

            <div style="font-size:.72rem; opacity:.5; margin-top:.7rem;">
                В выручке месяца этих денег нет — их и не приходило. Но зарплата мастеру начисляется от итоговой стоимости,
                поэтому визит оплачен ему полностью. Отсюда же расхождение с выгрузкой сумм: там графа «Выручка» считается
                по стоимости услуг и за месяц даёт {{ $this->money($this->sheetRevenue()) }} против
                {{ $this->money($s->revenue_visits) }} по кассе (без визитов, отхоженных по сертификатам).
            </div>
        </x-filament::section>
    @endif

    {{-- Отдельный блок: проданные сертификаты + обязательства по действующим --}}
    <x-filament::section style="margin-top:1rem;">
        <div style="display:flex; align-items:baseline; flex-wrap:wrap; gap:.4rem .75rem; margin-bottom:.85rem;">
            <span style="font-size:1rem; font-weight:700;">Продано сертификатов · {{ $s->certs->count() }}</span>
            <span style="opacity:.5;">{{ $s->label }}</span>
            <span style="margin-left:auto; font-size:1.1rem; font-weight:700; color:#f59e0b;">{{ $this->money($s->revenue_certs) }} р</span>
        </div>

        @if($s->certs->isNotEmpty())
            <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(9.5rem, 1fr)); gap:.5rem;">
                @foreach($s->certs as $cert)
                    <a href="{{ $this->certUrl($cert) }}"
                       style="{{ $panel }} display:flex; justify-content:space-between; align-items:baseline; gap:.5rem; padding:.45rem .65rem; font-size:.82rem; text-decoration:none; color:inherit; transition:border-color .15s;"
                       onmouseover="this.style.borderColor='#f59e0b'" onmouseout="this.style.borderColor='rgba(120,120,120,.22)'">
                        <span style="white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                            <b>№{{ $cert->number }}</b>
                            <span style="opacity:.5;">{{ $this->soldShort($cert) }}</span>
                        </span>
                        <span style="white-space:nowrap; font-weight:600;">{{ $this->money((float) $cert->initial_amount) }}</span>
                    </a>
                @endforeach
            </div>
            <div style="font-size:.72rem; opacity:.5; margin-top:.7rem;">Деньги от продажи сертификатов входят в выручку месяца. Чтобы не задваивать, визиты, оплаченные этими сертификатами, в кассу не идут — только в зарплату мастера.</div>
        @else
            <div style="font-size:.85rem; opacity:.55;">За месяц не продано.</div>
        @endif
    </x-filament::section>

    {{-- Обязательства: остаток по действующим сертификатам (истёкшие исключены).
         Список — как «Продано», но с датой окончания и остатком; кто раньше
         сгорит, тот выше. --}}
    @php($outstandingList = $this->outstandingCertsList())
    <x-filament::section style="margin-top:1rem;">
        <div style="display:flex; align-items:baseline; flex-wrap:wrap; gap:.4rem .75rem; margin-bottom:.85rem;">
            <span style="font-size:1rem; font-weight:700;">Не отхожено — наши обязательства · {{ $outstandingList->count() }}</span>
            <span style="opacity:.5;">по всем действующим сертификатам, за всё время</span>
            <span style="margin-left:auto; font-size:1.1rem; font-weight:700; color:#f59e0b;">{{ $this->money($this->outstandingCerts()) }} р</span>
        </div>

        @if($outstandingList->isNotEmpty())
            {{-- Карточки авто-ширины по содержимому: длинные (абонемент + сумма)
                 шире, короткие уже, перенос сам. Ничего не обрезается. --}}
            <div style="display:flex; flex-wrap:wrap; gap:.5rem;">
                @foreach($outstandingList as $cert)
                    <a href="{{ $this->certUrl($cert) }}"
                       style="{{ $panel }} display:inline-flex; align-items:baseline; gap:.75rem; padding:.45rem .65rem; font-size:.82rem; white-space:nowrap; text-decoration:none; color:inherit; transition:border-color .15s;"
                       onmouseover="this.style.borderColor='#f59e0b'" onmouseout="this.style.borderColor='rgba(120,120,120,.22)'">
                        <span><b>№{{ $cert->number }}</b> <span style="opacity:.5;">{{ $this->daysLeftShort($cert) }}</span></span>
                        <span style="font-weight:600;">{{ $this->remainingShort($cert) }}</span>
                    </a>
                @endforeach
            </div>
        @else
            <div style="font-size:.85rem; opacity:.55;">Действующих сертификатов нет.</div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
