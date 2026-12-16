<div class="artbox_number"><?=$artlocation['art_ordnum']?>.</div>
<div class="artbox_filenameorg <?=$artlocation['locat_ready']==1 ? 'unactive' : ''?> truncateoverflowtext" data-artloc="<?=$artlocation['artwork_art_id']?>">
    <?=$artlocation['source_title']?>
</div>
<div class="artbox_rush <?=$edit==1 ? '' : 'unactive'?>">
    <input type="checkbox" class="artlockdata" data-artloc="<?=$artlocation['artwork_art_id']?>" <?=$artlocation['rush']==1 ? 'checked' : ''?> <?=$edit==0 ? 'disabled' : ''?>/>
    <label>RUSH</label>
</div>
<?php if ($artlocation['locat_ready'] == 1): ?>
    <div class="artbox_step tick">
        <img src="/img/leadorder/tick-blue.svg">
    </div>
    <div class="artbox_filenamevect readyfile truncateoverflowtext" data-artloc="<?=$artlocation['artwork_art_id']?>">
        <?=$artlocation['vector_title']?>
    </div>
    <div class="artbox_redraw <?=$edit==1 ? '' : 'unactive'?>">
        <input type="checkbox" class="artredrawlock" data-artloc="<?=$artlocation['artwork_art_id']?>" <?=$artlocation['redo']==1 ? 'checked' : ''?> <?=$edit==0 ? 'disabled' : ''?>/>
    </div>
    <div class="artbox_iconfile <?=empty($artlocation['redraw_message']) ? '' : 'notempty'?> <?=$edit==1 ? 'active' : '' ?>" title="Redraw Note" data-artloc="<?=$artlocation['artwork_art_id']?>">
        <i class="fa fa-file-text" aria-hidden="true"></i>
    </div>
<?php else : ?>
    <div class="artbox_step arrow">
        <img src="/img/leadorder/artbox-arrow.svg">
    </div>
    <div class="artbox_filenamevect redrawing">Redrawing...</div>
<?php endif; ?>
<?php if ($edit==1) : ?>
    <div class="artbox_remove" data-artloc="<?=$artlocation['artwork_art_id']?>" data-arttype="<?=$artlocation['art_type']?>">[&mdash;]</div>
<?php endif; ?>