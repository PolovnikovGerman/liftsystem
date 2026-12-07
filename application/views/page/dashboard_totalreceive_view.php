<div class="brantotalarea">
    <?php if ($sbtotals['total']!=0) : ?>
        <div class="datarow">
            <div class="brandtotal">Stress Balls</div><div class="brandtotalvalue"><?=MoneyOutput($sbtotals['total'])?></div>
        </div>
        <?php $this->load->view('page/dashboard_receive_view',['data'=>$sbtotals]);?>
    <?php endif; ?>
    <?php if ($sbtotals['total']!=0 && $srtotals['total']!=0) : ?>
        <div class="datarow separaterow">&nbsp;</div>
    <?php endif ?>
    <?php if ($srtotals['total']!=0) : ?>
        <div class="datarow">
            <div class="brandtotal">Stress Relievers</div><div class="brandtotalvalue"><?=MoneyOutput($srtotals['total'])?></div>
        </div>
        <?php $this->load->view('page/dashboard_receive_view',['data'=>$srtotals]);?>
    <?php endif; ?>

</div>