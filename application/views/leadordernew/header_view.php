<input type="hidden" id="leadorderdataid" value="<?=$order_id?>"/>
<input type="hidden" id="unlockedrec" value="<?=$unlocked?>"/>
<input type="hidden" id="ordersession" value="<?=$leadsession?>"/>
<input type="hidden" id="currentpage" value="<?=$callpage?>"/>
<input type="hidden" id="leadorderbrand" value="<?=$brand?>"/>
<?php if (isset($locrecid)) {?>
    <input type="hidden" id="locrecid" value="<?=$locrecid?>"/>
<?php } ?>
<?php if ($order_id > 0 && $edit==1) : ?>
<input type="hidden" id="loctimeout" value="<?=$timeout?>"/>
<?php endif; ?>
<input type="hidden" id="ordermapuse" value="<?=$mapuse?>"/>
<div class="neworder_header">
    <div class="namecustomer">
        <div class="namecustomer_title">Customer:</div>
        <?php if ($edit==0) : ?>
        <div class="namecustomer_box"><?=$customer?></div>
        <?php else: ?>
        <input type="text" class="ordercommondata namecustomer" data-entity="order" data-field="customer_name" value="<?=$customer?>"/>
        <?php endif; ?>
    </div>
    <div class="whiteline_btns">
        <div class="btnsbox">
            <div class="btnsbox-button prevorder <?=!empty($prvorder) ? '' : 'unactive'?>" data-order="<?=$prvorder?>"><span><i class="fa fa-caret-left" aria-hidden="true"></i></span>prev</div>
            <div class="btnsbox-button nxtorder <?=!empty($nxtorder) ? '' : 'unactive'?>" data-order="<?=$nxtorder?>">next <span><i class="fa fa-caret-right" aria-hidden="true"></i></span></div>
            <div class="btnsbox-button <?=$copyorder==0 ? 'unactive' : ''?> duplicateorder" data-order="<?=$order_id?>"><?=$brand=='SR' ? 'copy cust ' : 'duplicate '?><span><i class="fa fa-caret-up" aria-hidden="true"></i></span></div>
            <div class="btnsbox-button sendpdf <?=$edit==0 ? '' : 'unactive'?>">send</div>
            <div class="btnsbox-button viewpdf <?=$edit==0 ? '' : 'unactive'?>">pdf</div>
        </div>
        <?php if ($edit==0) : ?>
        <div class="btnsbox-btnedit">edit</div>
        <?php else : ?>
        <div class="btnsbox-btnsave">save</div>
        <?php endif; ?>
    </div>
</div>
<div class="neworder_whiteline">
    <div class="whiteline_title">ORDER</div>
        <div class="whiteline_ordnumberbox">
        <div class="ordnumberbox_title">order:</div>
        <div class="ordnumberbox_number"><?=$order_num?></div>
        <div class="ordnumberbox_title">conf:</div>
        <div class="ordnumberbox_code"><?=$order_confirm?></div>
    </div>
    <div class="whiteline_datebox"><?=date('D - M j, Y', $order_date)?></div>
    <div class="timeroutarea"></div>
</div>
