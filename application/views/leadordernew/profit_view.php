<div class="fulflm_profit <?=$profit_class?>">
    <div class="fulflmprofit_price">
        <?=$profit_view=='points' ? $profit : MoneyOutput($profit)?>
    </div>
    <div class="fulflmprofit_interest"><?=round($profit_perc,1)?>%</div>
</div>
