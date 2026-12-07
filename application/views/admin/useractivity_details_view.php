<div class="useractivitydetailsarea">
    <div class="detailstablehead">
        <div class="parameterlabel">Parameter</div>
        <div class="parametervalue">Old Value</div>
        <div class="parametervalue">New Value</div>
    </div>
    <div class="detailstablebody">
        <?php $nrow=0;?>
        <?php foreach ($details as $detail) { ?>
            <div class="detailstablerow <?=($nrow%2==0 ? 'whitedatarow' : 'greydatarow')?>">
                <div class="parameterlabel border_r"><?=$detail['field']?></div>
                <div class="parametervalue border_r"><?=empty($detail['old_value']) ? '&nbsp' : $detail['old_value']?></div>
                <div class="parametervalue"><?=empty($detail['new_value']) ? '&nbsp;' : $detail['new_value']?></div>
            </div>
            <?php $nrow++?>
        <?php } ?>
    </div>
</div>
