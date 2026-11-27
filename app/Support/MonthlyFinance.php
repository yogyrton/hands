<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Certificate;
use App\Models\Master;
use App\Models\Setting;
use App\Models\Visit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Автоматический финансовый расчёт за календарный месяц — единый источник для
 * дашборда. Ничего не хранится и не создаётся вручную: всё считается на лету
 * из посещений, продаж сертификатов и постоянных расходов (из настроек).
 *
 * Модель прибыли (упрощённая, «примерно»):
 *   Прибыль = Выручка − Зарплата мастеров − Постоянные расходы
 *   Выручка = касса по визитам (нал/безнал/доплаты) + продажи сертификатов месяца.
 *   Визиты по сертификату в кассе = 0 (деньги пришли при продаже), двойного счёта нет.
 *   Зарплата мастера ≈ половина наработанного им (service_price ÷ 2) — сюда
 *   «зашиты» его процент, ФСЗН и налоги, детально не разбиваем.
 *   Постоянные расходы = аренда + квартплата + бухгалтер + прочие + мой ФСЗН.
 */
class MonthlyFinance
{
    private const MONTHS = [
        1 => 'Январь', 2 => 'Февраль', 3 => 'Март', 4 => 'Апрель',
        5 => 'Май', 6 => 'Июнь', 7 => 'Июль', 8 => 'Август',
        9 => 'Сентябрь', 10 => 'Октябрь', 11 => 'Ноябрь', 12 => 'Декабрь',
    ];

    public static function for(int $year, int $month): object
    {
        $start = Carbon::create($year, $month, 1)->startOfMonth();
        $end = (clone $start)->endOfMonth();

        // Выручка = реально пришедшие деньги: касса по визитам (нал/безнал/доплаты)
        // + продажи сертификатов месяца. Визиты, отхоженные по сертификату, в кассе
        // дают 0 (деньги пришли при продаже серта), поэтому двойного счёта нет.
        $revenueVisits = round(Visit::moneyRevenue($start, $end)['total'], 2);
        $revenueCerts = round(Certificate::soldTotal($start, $end), 2);
        $revenue = round($revenueVisits + $revenueCerts, 2);

        $masters = self::masters($start, $end);
        $salaryTotal = round((float) $masters->sum('cost'), 2);

        $fixedLines = self::fixedExpenses();
        $fixedTotal = round((float) collect($fixedLines)->sum('amount'), 2);

        $costsTotal = round($salaryTotal + $fixedTotal, 2);
        $profit = round($revenue - $costsTotal, 2);

        // Вариант «½ сертификатов» (сравнивается с основным на инфопанели):
        // с проданного сертификата в прибыль сразу идёт половина, вторая — мастерам
        // за будущие визиты. Поэтому зарплата за визиты по нашим сертификатам
        // платится из этой второй половины и прибыль месяца визита не уменьшает.
        // Старые сертификаты из Excel не в счёт: их продажи в системе нет.
        $certsHalf = round($revenueCerts / 2, 2);
        $certCovered = round(self::ownCertCovered($start, $end), 2);
        $certSalary = round($certCovered / 2, 2);
        $halfRevenue = round($revenueVisits + $certsHalf, 2);
        $halfSalary = round($salaryTotal - $certSalary, 2);
        $halfCosts = round($halfSalary + $fixedTotal, 2);

        return (object) [
            'year' => $year,
            'month' => $month,
            'label' => (self::MONTHS[$month] ?? (string) $month).' '.$year,
            'revenue' => $revenue,
            'revenue_visits' => $revenueVisits,
            'revenue_certs' => $revenueCerts,
            'masters' => $masters,
            'salary_total' => $salaryTotal,
            'fixed_lines' => $fixedLines,
            'fixed_total' => $fixedTotal,
            'costs_total' => $costsTotal,
            'profit' => $profit,
            'half' => (object) [
                'certs' => $certsHalf,
                'cert_covered' => $certCovered,
                'cert_salary' => $certSalary,
                'revenue' => $halfRevenue,
                'salary' => $halfSalary,
                'costs' => $halfCosts,
                'profit' => round($halfRevenue - $halfCosts, 2),
            ],
            'certs' => self::soldCertificates($start, $end),
            'special_terms' => self::specialTerms($start, $end),
        ];
    }

    /**
     * Итог за период с указанного месяца по текущий включительно: сумма
     * помесячных расчётов (постоянные расходы — за каждый месяц).
     */
    public static function totalSince(int $year, int $month): object
    {
        $from = Carbon::create($year, $month, 1)->startOfMonth();
        $last = Carbon::now()->startOfMonth();

        $sum = ['revenue' => 0.0, 'revenue_visits' => 0.0, 'revenue_certs' => 0.0, 'salary_total' => 0.0,
            'fixed_total' => 0.0, 'profit' => 0.0];
        $half = ['certs' => 0.0, 'cert_covered' => 0.0, 'cert_salary' => 0.0, 'revenue' => 0.0,
            'salary' => 0.0, 'costs' => 0.0, 'profit' => 0.0];
        $months = 0;

        for ($d = $from->copy(); $d <= $last; $d->addMonthNoOverflow()) {
            $f = self::for($d->year, $d->month);
            foreach ($sum as $k => $v) {
                $sum[$k] = $v + $f->{$k};
            }
            foreach ($half as $k => $v) {
                $half[$k] = $v + $f->half->{$k};
            }
            $months++;
        }

        $round = fn (array $a): array => array_map(fn (float $v): float => round($v, 2), $a);

        return (object) [
            ...$round($sum),
            'months' => $months,
            'label' => (self::MONTHS[$from->month] ?? '').' '.$from->year.' — '.(self::MONTHS[$last->month] ?? '').' '.$last->year,
            'half' => (object) $round($half),
        ];
    }

    /**
     * Стоимость услуг за период, покрытая нашими сертификатами (без доплаты
     * клиента). Визиты по старым сертификатам из Excel сюда не входят.
     */
    private static function ownCertCovered(Carbon $start, Carbon $end): float
    {
        return (float) Visit::query()
            ->whereNotNull('certificate_id')
            ->whereBetween('performed_at', [$start, $end])
            ->toBase()
            ->selectRaw('COALESCE(SUM(service_price - paid_amount), 0) as total')
            ->value('total');
    }

    /**
     * Визиты на «особых условиях» за месяц: бартер, бесплатно клиенту, оплата
     * только доли мастера — там, где по кассе прошла не итоговая стоимость.
     * Именно на эту разницу выручка расходится с наработкой мастеров, поэтому
     * её видно отдельным списком, а не приходится искать руками.
     *
     * Визиты с доплатой по сертификату сюда не попадают: у них paid_amount —
     * это сама доплата, и расхождение там нормальное.
     *
     * @return Collection<int, object>
     */
    private static function specialTerms(Carbon $start, Carbon $end): Collection
    {
        return Visit::query()
            ->with(['master', 'service'])
            ->whereBetween('performed_at', [$start, $end])
            ->whereIn('payment_type', ['cash', 'card'])
            ->whereColumn('paid_amount', '!=', 'service_price')
            ->orderBy('performed_at')
            ->get()
            ->map(fn (Visit $visit): object => (object) [
                'id' => $visit->id,
                'performed_at' => $visit->performed_at,
                'master' => $visit->master?->name ?? 'Мастер',
                'service' => $visit->service?->name ?? 'Услуга',
                'payment_type' => $visit->payment_type,
                'service_price' => (float) $visit->service_price,
                'paid_amount' => (float) $visit->paid_amount,
                'shortfall' => round((float) $visit->service_price - (float) $visit->paid_amount, 2),
                'reason' => trim((string) $visit->discount_reason),
                'comment' => trim((string) $visit->comment),
            ]);
    }

    /**
     * Наработка каждого мастера за месяц (полная стоимость услуг) и затраты на
     * него ≈ половина. Только мастера с визитами, по сортировке.
     *
     * @return Collection<int, object>
     */
    private static function masters(Carbon $start, Carbon $end): Collection
    {
        $rows = Visit::query()
            ->whereBetween('performed_at', [$start, $end])
            ->toBase()
            ->selectRaw('master_id, COALESCE(SUM(service_price), 0) as earned, COUNT(*) as cnt')
            ->groupBy('master_id')
            ->get();

        if ($rows->isEmpty()) {
            return collect();
        }

        $masters = Master::query()->whereIn('id', $rows->pluck('master_id'))->get()->keyBy('id');

        return $rows
            ->map(function (object $row) use ($masters): object {
                $master = $masters->get($row->master_id);
                $earned = round((float) $row->earned, 2);

                return (object) [
                    'name' => $master?->name ?? 'Мастер',
                    'earned' => $earned,
                    'cost' => round($earned / 2, 2),
                    'count' => (int) $row->cnt,
                    'active' => (bool) ($master?->is_active ?? false),
                    'sort' => $master?->sort_order ?? 999,
                ];
            })
            ->sortBy('sort')
            ->values();
    }

    /**
     * Постоянные расходы месяца из настроек студии.
     *
     * @return array<int, array{title: string, amount: float}>
     */
    private static function fixedExpenses(): array
    {
        return [
            ['title' => 'Аренда', 'amount' => (float) Setting::get('expense_rent', '1880')],
            ['title' => 'Квартплата', 'amount' => (float) Setting::get('expense_utilities', '200')],
            ['title' => 'Услуги бухгалтера', 'amount' => (float) Setting::get('expense_accountant', '250')],
            ['title' => 'Прочие траты', 'amount' => (float) Setting::get('other_expenses', '600')],
            ['title' => 'Мой ФСЗН', 'amount' => (float) Setting::get('owner_fszn', '300')],
        ];
    }

    /**
     * Проданные за месяц сертификаты (по дате продажи).
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Certificate>
     */
    private static function soldCertificates(Carbon $start, Carbon $end): \Illuminate\Database\Eloquent\Collection
    {
        return Certificate::query()
            ->whereDate('sold_at', '>=', $start->toDateString())
            ->whereDate('sold_at', '<=', $end->toDateString())
            ->orderBy('sold_at')
            ->get();
    }
}
