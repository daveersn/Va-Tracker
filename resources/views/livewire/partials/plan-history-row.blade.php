@if (isset($row['sale']))
    <x-ui.sale-history-row :sale="$row['sale']" :$plan :can-manage="$row['sale']->getKey() === $manageableSaleId" />
@else
    <x-ui.investment-history-row :$row :$plan :opening-period="$plan->opening_period?->format('Y-m')" :is-latest="$row['investment']?->id === $manageableInvestmentId" :can-manage="$manageableInvestmentId !== null" />
@endif
