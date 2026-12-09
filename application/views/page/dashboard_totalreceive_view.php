<div class="brandpaidtotalarea">
    <div class="datarow">
        <div class="detailstitle paidtotal weekdata">For Week</div>
        <div class="detailstitle paidtotal daydata">Mon</div>
        <div class="detailstitle paidtotal daydata">Tue</div>
        <div class="detailstitle paidtotal daydata">Wed</div>
        <div class="detailstitle paidtotal daydata">Thu</div>
        <div class="detailstitle paidtotal daydata">Fri</div>
        <div class="detailstitle paidtotal daydata weekenddat">Sat</div>
        <div class="detailstitle paidtotal daydata weekenddat">Sun</div>
    </div>
    <div class="datarow">
        <div class="detailsleftpart">
            <div class="datarow">
                <div class="paidbrandtotallabel"><?=$sbtotals['label']?></div>
                <div class="paidbrandtotalvalue"><?=empty($sbtotals['total']) ? '&mdash;' : MoneyOutput($sbtotals['total'],0)?></div>
            </div>
            <?php foreach ($sbdetails as $sbdetail): ?>
                <div class="datarow">
                    <div class="paidtotalsublabel"><?=$sbdetail['label']?></div>
                    <div class="paidtotalsubvalue"><?=MoneyOutput($sbdetail['total'],0)?></div>
                </div>
            <?php endforeach;?>
        </div>
        <div class="detailsrightpart">
            <div class="datarow">
                <?php for ($i=1;$i<=5;$i++) : ?>
                    <div class="paidtotalweekday"><?=empty($sbtotals[$i]) ? '&mdash;' : MoneyOutput($sbtotals[$i],0)?></div>
                <?php endfor; ?>
                <div class="paidtotalweekday weekenddat"><?=empty($sbtotals[6]) ? '&mdash;' : MoneyOutput($sbtotals[6],0)?></div>
                <div class="paidtotalweekday weekenddat"><?=empty($sbtotals[0]) ? '&mdash;' : MoneyOutput($sbtotals[0],0)?></div>
            </div>
            <div class="paidweekdetailsarea">
                <?php foreach ($sbdetails as $sbdetail): ?>
                    <div class="datarow">
                        <?php for ($i=1;$i<=5;$i++) : ?>
                            <div class="paidtotalweekday"><?=empty($sbdetail[$i]) ? '&mdash;' : MoneyOutput($sbdetail[$i],0)?></div>
                        <?php endfor; ?>
                        <div class="paidtotalweekday weekenddat"><?=empty($sbdetail[6]) ? '&mdash;' : MoneyOutput($sbdetail[6],0)?></div>
                        <div class="paidtotalweekday weekenddat"><?=empty($sbdetail[0]) ? '&mdash;' : MoneyOutput($sbdetail[0],0)?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="datarow separaterow">&nbsp;</div>
    <div class="datarow">
        <div class="detailsleftpart">
            <div class="datarow">
                <div class="paidbrandtotallabel"><?=$srtotals['label']?></div>
                <div class="paidbrandtotalvalue"><?=empty($srtotals['total']) ? '&mdash;' : MoneyOutput($srtotals['total'],0)?></div>
            </div>
            <?php foreach ($srdetails as $srdetail): ?>
                <div class="datarow">
                    <div class="paidtotalsublabel"><?=$srdetail['label']?></div>
                    <div class="paidtotalsubvalue"><?=MoneyOutput($srdetail['total'],0)?></div>
                </div>
            <?php endforeach;?>
        </div>
        <div class="detailsrightpart">
            <div class="datarow">
                <?php for ($i=1;$i<=5;$i++) : ?>
                    <div class="paidtotalweekday"><?=empty($srtotals[$i]) ? '&mdash;' : MoneyOutput($srtotals[$i],0)?></div>
                <?php endfor; ?>
                <div class="paidtotalweekday weekenddat"><?=empty($srtotals[6]) ? '&mdash;' : MoneyOutput($srtotals[6],0)?></div>
                <div class="paidtotalweekday weekenddat"><?=empty($srtotals[0]) ? '&mdash;' : MoneyOutput($srtotals[0],0)?></div>
            </div>
            <div class="paidweekdetailsarea">
                <?php foreach ($srdetails as $srdetail): ?>
                    <div class="datarow">
                        <?php for ($i=1;$i<=5;$i++) : ?>
                            <div class="paidtotalweekday"><?=empty($srdetail[$i]) ? '&mdash;' : MoneyOutput($srdetail[$i],0)?></div>
                        <?php endfor; ?>
                        <div class="paidtotalweekday weekenddat"><?=empty($srdetail[6]) ? '&mdash;' : MoneyOutput($srdetail[6],0)?></div>
                        <div class="paidtotalweekday weekenddat"><?=empty($srdetail[0]) ? '&mdash;' : MoneyOutput($srdetail[0],0)?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="datarow separaterow border">&nbsp;</div>
    <div class="datarow">
        <div class="detailsleftpart">
            <div class="datarow">
                <div class="paidbrandtotallabel" style="color: #ffffff!important;">Total:</div>
                <div class="paidbrandtotalvalue"><?=empty($weektotal['total']) ? '&mdash;' : MoneyOutput($weektotal['total'],0)?></div>
            </div>
        </div>
        <div class="detailsrightpart noborder">
            <div class="datarow">
                <?php for ($i=1;$i<=5;$i++) : ?>
                    <div class="paidtotalweekday"><?=empty($weektotal[$i]) ? '&mdash;' : MoneyOutput($weektotal[$i],0)?></div>
                <?php endfor; ?>
                <div class="paidtotalweekday weekenddat"><?=empty($weektotal[6]) ? '&mdash;' : MoneyOutput($weektotal[6],0)?></div>
                <div class="paidtotalweekday weekenddat"><?=empty($weektotal[0]) ? '&mdash;' : MoneyOutput($weektotal[0],0)?></div>
            </div>
        </div>
    </div>
</div>