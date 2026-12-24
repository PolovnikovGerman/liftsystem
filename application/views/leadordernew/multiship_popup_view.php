<div class="multishippopuparea">
    <input type="hidden" id="shipsession" value="<?=$shipsession?>"/>
    <div class="datarow multishipsubtitle">
        <div class="eventdate">Event Date:</div>
        <div class="eventdatevalue">
            <input type="text" value="<?=empty($shipping['event_date']) ? '' : date('m/d/Y', $shipping['event_date'])?>" <?=$edit==0 ? 'readonly="readonly"' : ''?> data-field="event_date"' class="inpt_border eventdatevalue"/>
        </div>
        <div class="rushselectarea">Production Time - Ships on:</div>
        <div id="rushdatalistarea" class="rushdataselect">
            <?php $this->load->view('leadordernew/multiship_rushlist_view', ['rushlists' => $rushlist, 'edit' => $edit, 'rush_idx' => $rush_idx])?>
        </div>
        <div class="rushpricevalue">
            <?php if ($edit==0) { ?>
                <input type="text" class="shiprushcost inpt_border" value="<?=($shipping['rush_price']==0 ? '' : MoneyOutput($shipping['rush_price']))?>" readonly="readonly"/>
            <?php } else { ?>
                <input type="text" class="shiprushcost inpt_border" value="<?=$shipping['rush_price']?>" data-field="rush_price"/>
            <?php } ?>
        </div>
    </div>
    <div class="datarow multishiptitle">
        <div class="numaddress"><?=$numadderss?> Addresses</div>
        <div class="manageship <?=$edit==0 ? 'edit' : 'save'?>">save</div>
    </div>
    <div class="datarow multishipadressarea" id="multishipadressarea"><?=$shipaddrview?></div>
    <div id="multishiptotals" class="multishiptotalsrow"><?=$totals_view?></div>
</div>